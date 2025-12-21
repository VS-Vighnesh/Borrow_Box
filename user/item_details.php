<?php
// user/item_details.php
session_start();
require_once "../db.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "user") {
    header("Location: ../auth/login.php");
    exit;
}

$userId   = $_SESSION["user_id"];
$fullName = $_SESSION["full_name"] ?? "";
$itemId   = (int)($_GET["id"] ?? 0);

if (!$itemId) {
    header("Location: index.php");
    exit;
}

// Fetch item details
$item = null;
$stmt = mysqli_prepare($conn, "SELECT * FROM items WHERE id = ? AND is_active = 1");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $itemId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $item = mysqli_fetch_assoc($res);
    mysqli_free_result($res);
    mysqli_stmt_close($stmt);
}

if (!$item) {
    header("Location: index.php");
    exit;
}

// Fetch reviews for this item
$reviews = [];
$avgRating = 0;
$totalReviews = 0;

$sqlReviews = "
    SELECT r.*, u.full_name, u.username
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    WHERE r.item_id = ?
    ORDER BY r.created_at DESC
";
$stmtReviews = mysqli_prepare($conn, $sqlReviews);
if ($stmtReviews) {
    mysqli_stmt_bind_param($stmtReviews, "i", $itemId);
    mysqli_stmt_execute($stmtReviews);
    $resReviews = mysqli_stmt_get_result($stmtReviews);
    if ($resReviews) {
        $ratingSum = 0;
        while ($row = mysqli_fetch_assoc($resReviews)) {
            $reviews[] = $row;
            $ratingSum += (int)$row["rating"];
        }
        $totalReviews = count($reviews);
        if ($totalReviews > 0) {
            $avgRating = $ratingSum / $totalReviews;
        }
        mysqli_free_result($resReviews);
    }
    mysqli_stmt_close($stmtReviews);
}

// Calculate rating distribution
$ratingDist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
foreach ($reviews as $review) {
    $ratingDist[(int)$review["rating"]]++;
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <title>BorrowBox - <?php echo htmlspecialchars($item["name"]); ?></title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="../assets/script.js" defer></script>
    <style>
        .item-detail-grid {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .item-main-card {
            background: var(--bg-card);
            padding: 2rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-lg);
            border: 2px solid var(--border);
        }
        
        .item-image-placeholder {
            width: 100%;
            height: 400px;
            background: linear-gradient(135deg, var(--primary-light), var(--bg-secondary));
            border-radius: var(--radius-lg);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
            margin-bottom: 1.5rem;
            border: 2px solid var(--primary);
            overflow: hidden;
        }
        
        .item-image-placeholder img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }
        
        .item-image-placeholder img:hover {
            transform: scale(1.05);
        }
        
        .item-image-zoom {
            cursor: zoom-in;
        }
        
        .item-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .item-category-badge {
            display: inline-block;
            padding: 0.5rem 1rem;
            background: var(--primary-light);
            color: var(--primary);
            border-radius: var(--radius-lg);
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
        }
        
        .item-description {
            color: var(--text-secondary);
            line-height: 1.8;
            margin-bottom: 2rem;
            font-size: 1.05rem;
        }
        
        .item-specs {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .spec-item {
            background: var(--bg-secondary);
            padding: 1rem;
            border-radius: var(--radius-md);
            border: 2px solid var(--border);
        }
        
        .spec-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            color: var(--text-tertiary);
            letter-spacing: 1px;
            margin-bottom: 0.5rem;
        }
        
        .spec-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
        }
        
        .rating-summary {
            background: var(--bg-card);
            padding: 2rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-lg);
            border: 2px solid var(--border);
            text-align: center;
        }
        
        .rating-score {
            font-size: 4rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--warning), #f59e0b);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }
        
        .rating-stars {
            font-size: 2rem;
            color: var(--warning);
            margin-bottom: 0.5rem;
        }
        
        .rating-count {
            color: var(--text-tertiary);
            font-size: 0.875rem;
        }
        
        .rating-bars {
            margin-top: 2rem;
            text-align: left;
        }
        
        .rating-bar-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 0.75rem;
        }
        
        .rating-bar-label {
            font-size: 0.875rem;
            color: var(--text-secondary);
            width: 60px;
        }
        
        .rating-bar {
            flex: 1;
            height: 8px;
            background: var(--bg-secondary);
            border-radius: 4px;
            overflow: hidden;
        }
        
        .rating-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--warning), #f59e0b);
            transition: width 0.5s ease;
        }
        
        .rating-bar-count {
            font-size: 0.875rem;
            color: var(--text-tertiary);
            width: 30px;
            text-align: right;
        }
        
        .review-card {
            background: var(--bg-card);
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            margin-bottom: 1.5rem;
            border: 2px solid var(--border);
            transition: var(--transition);
        }
        
        .review-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary);
        }
        
        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .reviewer-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .reviewer-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1.25rem;
        }
        
        .reviewer-name {
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .review-date {
            font-size: 0.875rem;
            color: var(--text-tertiary);
        }
        
        .review-rating {
            color: var(--warning);
            font-size: 1.25rem;
        }
        
        .review-comment {
            color: var(--text-secondary);
            line-height: 1.6;
        }
        
        @media (max-width: 1024px) {
            .item-detail-grid {
                grid-template-columns: 1fr;
            }
            
            .item-specs {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <header class="main-header">
        <div>
            <h1><?php echo htmlspecialchars($item["name"]); ?></h1>
            <p>Item Details & Reviews</p>
        </div>
        <div class="header-actions">
            <button type="button" class="btn secondary small" id="themeToggleMain">
                Toggle Dark / Light
            </button>
            <a href="index.php" class="btn secondary small">Back to Catalog</a>
        </div>
    </header>

    <div class="item-detail-grid">
        <!-- Item Details -->
        <div class="item-main-card">
            <div class="item-image-placeholder">
                <?php if (!empty($item["image"]) && file_exists("../" . $item["image"])): ?>
                        <img src="../<?php echo htmlspecialchars($item["image"]); ?>"
                         alt="<?php echo htmlspecialchars($item["name"]); ?>"
                         class="item-image-zoom"
                         onclick="this.requestFullscreen()"
                         title="Click to view fullscreen">
                <?php else: ?>
                    🛠️
                <?php endif; ?>
            </div>
            
            <h2 class="item-title"><?php echo htmlspecialchars($item["name"]); ?></h2>
            <span class="item-category-badge"><?php echo htmlspecialchars($item["category"]); ?></span>
            
            <p class="item-description">
                <?php echo htmlspecialchars($item["description"]) ?: "No description available."; ?>
            </p>
            
            <div class="item-specs">
                <div class="spec-item">
                    <div class="spec-label">Rate per Day</div>
                    <div class="spec-value">₹<?php echo number_format((float)$item["rate_per_day"], 2); ?></div>
                </div>
                
                <div class="spec-item">
                    <div class="spec-label">Available Now</div>
                    <div class="spec-value"><?php echo (int)$item["available_quantity"]; ?> / <?php echo (int)$item["total_quantity"]; ?></div>
                </div>
                
                <div class="spec-item">
                    <div class="spec-label">Location</div>
                    <div class="spec-value" style="font-size: 1rem;">
                        <?php echo htmlspecialchars($item["location"]) ?: "Not specified"; ?>
                    </div>
                </div>
                
                <div class="spec-item">
                    <div class="spec-label">Average Rating</div>
                    <div class="spec-value"><?php echo number_format($avgRating, 1); ?> ⭐</div>
                </div>
            </div>
            
            <a href="index.php#item-<?php echo $item["id"]; ?>" class="btn primary btn-full">
                Rent This Item
            </a>
        </div>
        
        <!-- Rating Summary -->
        <div class="rating-summary">
            <div class="rating-score"><?php echo number_format($avgRating, 1); ?></div>
            <div class="rating-stars">
                <?php
                $fullStars = floor($avgRating);
                $hasHalfStar = ($avgRating - $fullStars) >= 0.5;
                
                for ($i = 0; $i < $fullStars; $i++) {
                    echo "⭐";
                }
                if ($hasHalfStar) {
                    echo "⭐";
                }
                for ($i = $fullStars + ($hasHalfStar ? 1 : 0); $i < 5; $i++) {
                    echo "☆";
                }
                ?>
            </div>
            <div class="rating-count"><?php echo $totalReviews; ?> review<?php echo $totalReviews !== 1 ? 's' : ''; ?></div>
            
            <div class="rating-bars">
                <?php for ($star = 5; $star >= 1; $star--): ?>
                    <?php
                    $count = $ratingDist[$star];
                    $percentage = $totalReviews > 0 ? ($count / $totalReviews) * 100 : 0;
                    ?>
                    <div class="rating-bar-item">
                        <div class="rating-bar-label"><?php echo $star; ?> ⭐</div>
                        <div class="rating-bar">
                            <div class="rating-bar-fill" style="width: <?php echo $percentage; ?>%"></div>
                        </div>
                        <div class="rating-bar-count"><?php echo $count; ?></div>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
    </div>

    <!-- Reviews Section -->
    <section class="card-section">
        <h2>User Reviews (<?php echo $totalReviews; ?>)</h2>
        <p class="section-subtitle">See what others are saying about this item</p>
        
        <?php if ($totalReviews === 0): ?>
            <div style="text-align: center; padding: 3rem; color: var(--text-tertiary);">
                <div style="font-size: 3rem; margin-bottom: 1rem;">📝</div>
                <h3>No reviews yet</h3>
                <p>Be the first to review this item after renting it!</p>
            </div>
        <?php else: ?>
            <?php foreach ($reviews as $review): ?>
                <div class="review-card">
                    <div class="review-header">
                        <div class="reviewer-info">
                            <div class="reviewer-avatar">
                                <?php echo strtoupper(substr($review["full_name"], 0, 1)); ?>
                            </div>
                            <div>
                                <div class="reviewer-name"><?php echo htmlspecialchars($review["full_name"]); ?></div>
                                <div class="review-date">
                                    <?php echo date("M d, Y", strtotime($review["created_at"])); ?>
                                </div>
                            </div>
                        </div>
                        <div class="review-rating">
                            <?php
                            $rating = (int)$review["rating"];
                            for ($i = 0; $i < $rating; $i++) echo "⭐";
                            for ($i = $rating; $i < 5; $i++) echo "☆";
                            ?>
                        </div>
                    </div>
                    
                    <?php if ($review["comment"]): ?>
                        <div class="review-comment">
                            <?php echo nl2br(htmlspecialchars($review["comment"])); ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</div>

<script>
// Animate rating bars on load
document.addEventListener('DOMContentLoaded', () => {
    const bars = document.querySelectorAll('.rating-bar-fill');
    bars.forEach((bar, index) => {
        const width = bar.style.width;
        bar.style.width = '0%';
        setTimeout(() => {
            bar.style.width = width;
        }, 100 + (index * 100));
    });
});
</script>
</body>
</html>