<?php
// user/index.php
session_start();
require_once "../db.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "user") {
    header("Location: ../auth/login.php");
    exit;
}

$userId   = $_SESSION["user_id"];
$username = $_SESSION["username"] ?? "";
$fullName = $_SESSION["full_name"] ?? "";

// Handle rental request
$message = "";
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["action"]) && $_POST["action"] === "rent") {
    $itemId    = $_POST["item_id"]    ?? "";
    $startDate = $_POST["start_date"] ?? "";
    $endDate   = $_POST["end_date"]   ?? "";
    $quantity  = (int)($_POST["quantity"] ?? 1);

    if ($itemId && $startDate && $endDate && $quantity > 0) {
        $start = new DateTime($startDate);
        $end   = new DateTime($endDate);

        if ($end < $start) {
            $end = clone $start;
            $endDate = $end->format("Y-m-d");
        }

        $interval = $start->diff($end);
        $days = $interval->days + 1;

        // Get item rate and availability
        $stmtItem = mysqli_prepare(
            $conn,
            "SELECT rate_per_day, available_quantity, name FROM items WHERE id = ? AND is_active = 1"
        );
        if ($stmtItem) {
            mysqli_stmt_bind_param($stmtItem, "i", $itemId);
            mysqli_stmt_execute($stmtItem);
            $resultItem = mysqli_stmt_get_result($stmtItem);

            if ($item = mysqli_fetch_assoc($resultItem)) {
                $rate      = (float)$item["rate_per_day"];
                $available = (int)$item["available_quantity"];
                $itemName  = $item["name"];

                if ($available >= $quantity && $days > 0 && $rate >= 0) {
                    $totalCost = $days * $rate * $quantity;

                    // Insert rental as "requested"
                    $stmtRental = mysqli_prepare(
                        $conn,
                        "INSERT INTO rentals (user_id, item_id, start_date, end_date, days, total_cost, quantity, status)
                         VALUES (?, ?, ?, ?, ?, ?, ?, 'requested')"
                    );
                    if ($stmtRental) {
                        mysqli_stmt_bind_param(
                            $stmtRental,
                            "iissidi",
                            $userId,
                            $itemId,
                            $startDate,
                            $endDate,
                            $days,
                            $totalCost,
                            $quantity
                        );
                        if (mysqli_stmt_execute($stmtRental)) {
                            $message = "Rental request submitted for {$itemName}! Waiting for admin approval.";
                        } else {
                            $message = "Error submitting rental request.";
                        }
                        mysqli_stmt_close($stmtRental);
                    }
                } else {
                    if ($available < $quantity) {
                        $message = "Only {$available} unit(s) available. Please reduce quantity.";
                    } else {
                        $message = "Invalid rental parameters.";
                    }
                }
            } else {
                $message = "Item not found or unavailable.";
            }

            mysqli_free_result($resultItem);
            mysqli_stmt_close($stmtItem);
        }
    }
}

// Fetch available items with search and filter
$search = $_GET["search"] ?? "";
$category = $_GET["category"] ?? "";

$sql = "SELECT * FROM items WHERE is_active = 1";
$params = [];
$types = "";

if ($search) {
    $sql .= " AND (name LIKE ? OR description LIKE ?)";
    $searchParam = "%{$search}%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= "ss";
}

if ($category) {
    $sql .= " AND category = ?";
    $params[] = $category;
    $types .= "s";
}

$sql .= " ORDER BY name ASC";

$items = [];
if (count($params) > 0) {
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $items[] = $row;
    }
    mysqli_free_result($res);
    mysqli_stmt_close($stmt);
} else {
    $res = mysqli_query($conn, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $items[] = $row;
        }
        mysqli_free_result($res);
    }
}

// Get unique categories
$categories = [];
$catRes = mysqli_query($conn, "SELECT DISTINCT category FROM items WHERE is_active = 1 ORDER BY category");
if ($catRes) {
    while ($row = mysqli_fetch_assoc($catRes)) {
        $categories[] = $row["category"];
    }
    mysqli_free_result($catRes);
}

// Fetch user's rentals
$rentals = [];
$sqlRentals = "
    SELECT r.*, i.name AS item_name, i.category, i.image
    FROM rentals r
    JOIN items i ON r.item_id = i.id
    WHERE r.user_id = ?
    ORDER BY r.created_at DESC
    LIMIT 10
";
$stmtRentals = mysqli_prepare($conn, $sqlRentals);
if ($stmtRentals) {
    mysqli_stmt_bind_param($stmtRentals, "i", $userId);
    mysqli_stmt_execute($stmtRentals);
    $resRentals = mysqli_stmt_get_result($stmtRentals);
    if ($resRentals) {
        while ($row = mysqli_fetch_assoc($resRentals)) {
            $rentals[] = $row;
        }
        mysqli_free_result($resRentals);
    }
    mysqli_stmt_close($stmtRentals);
}

// Count rentals by status
$activeCount = 0;
$requestedCount = 0;
$overdueCount = 0;

foreach ($rentals as $r) {
    if ($r["status"] === "active") $activeCount++;
    if ($r["status"] === "requested") $requestedCount++;
    if ($r["status"] === "overdue") $overdueCount++;
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <title>BorrowBox - Browse Tools</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="../assets/script.js" defer></script>
    <style>
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .items-section {
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }

        .items-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 2rem;
        }

        .item-card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-md);
            transition: var(--transition);
            border: 2px solid var(--border);
            cursor: pointer;
        }

        .item-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-xl);
            border-color: var(--primary);
        }

        .item-image-container {
            width: 100%;
            height: 200px;
            background: linear-gradient(135deg, var(--primary-light), var(--bg-secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }

        .item-image-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }

        .item-card:hover .item-image-container img {
            transform: scale(1.1);
        }

        .item-image-placeholder {
            font-size: 4rem;
        }

        .item-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: var(--success);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: var(--radius-lg);
            font-size: 0.75rem;
            font-weight: 700;
            box-shadow: var(--shadow-md);
        }

        .item-badge.limited {
            background: var(--warning);
        }

        .item-badge.unavailable {
            background: var(--danger);
        }

        .item-content {
            padding: 1.5rem;
        }

        .item-category {
            color: var(--primary);
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 0.5rem;
        }

        .item-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.75rem;
        }

        .item-description {
            color: var(--text-secondary);
            font-size: 0.9rem;
            line-height: 1.6;
            margin-bottom: 1rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .item-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid var(--border);
        }

        .item-price {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
        }

        .item-price span {
            font-size: 0.875rem;
            color: var(--text-tertiary);
            font-weight: 400;
        }

        .item-availability {
            font-size: 0.875rem;
            color: var(--text-secondary);
        }

        .sidebar {
            display: flex;
            flex-direction: column;
            gap: 2rem;
            position: sticky;
            top: 2rem;
            max-height: calc(100vh - 4rem);
            overflow-y: auto;
        }

        .quick-stats {
            background: var(--bg-card);
            padding: 2rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-lg);
            border: 2px solid var(--border);
        }

        .quick-stats h3 {
            margin-bottom: 1.5rem;
            font-size: 1.25rem;
        }

        .stat-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background: var(--bg-secondary);
            border-radius: var(--radius-md);
            margin-bottom: 0.75rem;
            transition: var(--transition);
        }

        .stat-row:hover {
            transform: translateX(5px);
            background: var(--bg-hover);
        }

        .stat-label {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
        }

        .recent-rentals {
            background: var(--bg-card);
            padding: 2rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-lg);
            border: 2px solid var(--border);
        }

        .rental-item {
            display: flex;
            gap: 1rem;
            padding: 1rem;
            background: var(--bg-secondary);
            border-radius: var(--radius-md);
            margin-bottom: 1rem;
            transition: var(--transition);
            align-items: center;
        }

        .rental-item:hover {
            background: var(--bg-hover);
        }

        .rental-thumb {
            width: 60px;
            height: 60px;
            border-radius: var(--radius-md);
            object-fit: cover;
            background: var(--primary-light);
        }

        .rental-info {
            flex: 1;
        }

        .rental-name {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }

        .rental-dates {
            font-size: 0.75rem;
            color: var(--text-tertiary);
        }

        .no-image {
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--primary-light);
            border-radius: var(--radius-md);
            font-size: 1.5rem;
        }

        @media (max-width: 1024px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }

            .sidebar {
                position: static;
                max-height: none;
            }
        }

        @media (max-width: 768px) {
            .items-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <header class="main-header">
        <div>
            <h1>Welcome, <?php echo htmlspecialchars($fullName); ?>! 👋</h1>
            <p>Browse and rent professional tools for your projects</p>
        </div>
        <div class="header-actions">
            <a href="add_review.php" class="btn secondary small">⭐ Add Review</a>
            <a href="add_complaint.php" class="btn secondary small">📝 Complaint</a>
            <a href="my_complaints.php" class="btn secondary small">📋 My Complaints</a>
            <button type="button" class="btn secondary small" id="themeToggleMain">
                🌓 Toggle Theme
            </button>
            <a href="../auth/logout.php" class="btn secondary small">🚪 Logout</a>
        </div>
    </header>

    <?php if ($message): ?>
        <div class="alert <?php echo strpos($message, 'submitted') !== false ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="dashboard-grid">
        <!-- Main Content: Items -->
        <div class="items-section">
            <!-- Filter Bar -->
            <section class="card-section">
                <h2>🔍 Browse Available Tools</h2>
                <form method="GET" class="filter-bar">
                    <div class="field">
                        <label for="search">Search Tools</label>
                        <input type="text" id="search" name="search" 
                               placeholder="Search by name or description..."
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="field">
                        <label for="category">Filter by Category</label>
                        <select id="category" name="category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat); ?>"
                                    <?php echo $category === $cat ? "selected" : ""; ?>>
                                    <?php echo htmlspecialchars($cat); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field field-button">
                        <button type="submit" class="btn primary">Search</button>
                    </div>
                </form>
            </section>

            <!-- Items Grid -->
            <section class="card-section">
                <h2>📦 Available Tools (<?php echo count($items); ?>)</h2>
                
                <?php if (count($items) === 0): ?>
                    <div style="text-align: center; padding: 3rem; color: var(--text-tertiary);">
                        <div style="font-size: 4rem; margin-bottom: 1rem;">🔍</div>
                        <h3>No tools found</h3>
                        <p>Try adjusting your search or filter criteria</p>
                    </div>
                <?php else: ?>
                    <div class="items-grid">
                        <?php foreach ($items as $item): ?>
                            <div class="item-card" id="item-<?php echo $item["id"]; ?>">
                                <div class="item-image-container">
                                    <?php if (!empty($item["image"]) && file_exists("../" . $item["image"])): ?>
                                        <img src="../<?php echo htmlspecialchars($item["image"]); ?>" 
                                             alt="<?php echo htmlspecialchars($item["name"]); ?>">
                                    <?php else: ?>
                                        <div class="item-image-placeholder">🛠️</div>
                                    <?php endif; ?>
                                    
                                    <?php
                                    $avail = (int)$item["available_quantity"];
                                    if ($avail > 5): ?>
                                        <span class="item-badge">Available</span>
                                    <?php elseif ($avail > 0): ?>
                                        <span class="item-badge limited">Limited</span>
                                    <?php else: ?>
                                        <span class="item-badge unavailable">Out of Stock</span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="item-content">
                                    <div class="item-category"><?php echo htmlspecialchars($item["category"]); ?></div>
                                    <h3 class="item-title"><?php echo htmlspecialchars($item["name"]); ?></h3>
                                    <p class="item-description">
                                        <?php echo htmlspecialchars($item["description"] ?: "Professional tool available for rent"); ?>
                                    </p>
                                    
                                    <div class="item-meta">
                                        <div class="item-price">
                                            ₹<?php echo number_format((float)$item["rate_per_day"], 2); ?>
                                            <span>/day</span>
                                        </div>
                                        <div class="item-availability">
                                            📦 <?php echo $avail; ?>/<?php echo (int)$item["total_quantity"]; ?> available
                                        </div>
                                    </div>
                                    
                                    <div style="margin-top: 1rem; display: flex; gap: 0.5rem;">
                                        <a href="item_details.php?id=<?php echo $item["id"]; ?>" 
                                           class="btn secondary small" style="flex: 1;">
                                            📄 Details
                                        </a>
                                        
                                        <?php if ($avail > 0): ?>
                                            <button onclick="openRentalForm(<?php echo $item["id"]; ?>, '<?php echo htmlspecialchars($item["name"]); ?>', <?php echo $item["rate_per_day"]; ?>, <?php echo $avail; ?>)" 
                                                    class="btn primary small" style="flex: 1;">
                                                🛒 Rent Now
                                            </button>
                                        <?php else: ?>
                                            <button class="btn secondary small" style="flex: 1; opacity: 0.5;" disabled>
                                                ❌ Unavailable
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>

        <!-- Sidebar -->
        <aside class="sidebar">
            <!-- Quick Stats -->
            <div class="quick-stats">
                <h3>📊 Your Stats</h3>
                <div class="stat-row">
                    <span class="stat-label">Active Rentals</span>
                    <span class="stat-value"><?php echo $activeCount; ?></span>
                </div>
                <div class="stat-row">
                    <span class="stat-label">Pending Requests</span>
                    <span class="stat-value"><?php echo $requestedCount; ?></span>
                </div>
                <div class="stat-row">
                    <span class="stat-label">Overdue Items</span>
                    <span class="stat-value" style="color: var(--danger);"><?php echo $overdueCount; ?></span>
                </div>
            </div>

            <!-- Recent Rentals -->
            <div class="recent-rentals">
                <h3>📋 Recent Rentals</h3>
                <?php if (count($rentals) === 0): ?>
                    <p class="empty" style="padding: 1rem;">No rentals yet</p>
                <?php else: ?>
                    <?php foreach (array_slice($rentals, 0, 5) as $r): ?>
                        <div class="rental-item">
                            <?php if (!empty($r["image"]) && file_exists("../" . $r["image"])): ?>
                                <img src="../<?php echo htmlspecialchars($r["image"]); ?>" 
                                     alt="<?php echo htmlspecialchars($r["item_name"]); ?>"
                                     class="rental-thumb">
                            <?php else: ?>
                                <div class="no-image">🛠️</div>
                            <?php endif; ?>
                            
                            <div class="rental-info">
                                <div class="rental-name"><?php echo htmlspecialchars($r["item_name"]); ?></div>
                                <div class="rental-dates">
                                    <?php echo date("M d", strtotime($r["start_date"])); ?> - 
                                    <?php echo date("M d", strtotime($r["end_date"])); ?>
                                </div>
                            </div>
                            
                            <?php
                            $status = $r["status"];
                            $class = "badge";
                            if ($status === "requested") $class .= " badge-requested";
                            elseif ($status === "active") $class .= " badge-active";
                            elseif ($status === "returned") $class .= " badge-returned";
                            elseif ($status === "overdue") $class .= " badge-overdue";
                            ?>
                            <span class="<?php echo $class; ?>"><?php echo ucfirst($status); ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</div>

<!-- Rental Form Modal -->
<div id="rentalModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.8); z-index: 9999; align-items: center; justify-content: center;">
    <div style="background: var(--bg-card); padding: 2rem; border-radius: var(--radius-lg); max-width: 500px; width: 90%; box-shadow: var(--shadow-xl);">
        <h2 style="margin-bottom: 1.5rem;">Rent: <span id="modalItemName"></span></h2>
        
        <form method="POST">
            <input type="hidden" name="action" value="rent">
            <input type="hidden" name="item_id" id="modalItemId">
            
            <div class="field">
                <label for="quantity">Quantity</label>
                <input type="number" id="quantity" name="quantity" value="1" min="1" max="1" 
                       onchange="calculateCost()" required>
            </div>
            
            <div class="field">
                <label for="start_date">Start Date</label>
                <input type="date" id="start_date" name="start_date" required 
                       onchange="calculateCost()">
            </div>
            
            <div class="field">
                <label for="end_date">End Date</label>
                <input type="date" id="end_date" name="end_date" required 
                       onchange="calculateCost()">
            </div>
            
            <div class="preview-box" style="margin: 1.5rem 0;">
                <p>Days: <span id="previewDays">0</span></p>
                <p>Quantity: <span id="previewQty">1</span></p>
                <p>Rate: ₹<span id="previewRate">0</span>/day</p>
                <p>Total Cost: ₹<span id="previewCost">0.00</span></p>
            </div>
            
            <div style="display: flex; gap: 1rem;">
                <button type="button" onclick="closeRentalForm()" class="btn secondary" style="flex: 1;">
                    Cancel
                </button>
                <button type="submit" class="btn primary" style="flex: 1;">
                    Submit Request
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let currentRate = 0;
let maxQuantity = 1;

function openRentalForm(itemId, itemName, rate, availableQty) {
    currentRate = rate;
    maxQuantity = availableQty;
    
    document.getElementById('modalItemId').value = itemId;
    document.getElementById('modalItemName').textContent = itemName;
    document.getElementById('previewRate').textContent = rate.toFixed(2);
    document.getElementById('quantity').max = availableQty;
    document.getElementById('quantity').value = 1;
    
    // Set min dates to today
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('start_date').min = today;
    document.getElementById('end_date').min = today;
    document.getElementById('start_date').value = today;
    document.getElementById('end_date').value = today;
    
    document.getElementById('rentalModal').style.display = 'flex';
    calculateCost();
}

function closeRentalForm() {
    document.getElementById('rentalModal').style.display = 'none';
}

function calculateCost() {
    const quantity = parseInt(document.getElementById('quantity').value) || 1;
    const startDate = document.getElementById('start_date').value;
    const endDate = document.getElementById('end_date').value;
    
    if (startDate && endDate) {
        const start = new Date(startDate);
        const end = new Date(endDate);
        
        if (end >= start) {
            const diffTime = Math.abs(end - start);
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
            const totalCost = diffDays * currentRate * quantity;
            
            document.getElementById('previewDays').textContent = diffDays;
            document.getElementById('previewQty').textContent = quantity;
            document.getElementById('previewCost').textContent = totalCost.toFixed(2);
        }
    }
}

// Close modal on outside click
document.getElementById('rentalModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeRentalForm();
    }
});

// Close modal on ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeRentalForm();
    }
});
</script>
</body>
</html>