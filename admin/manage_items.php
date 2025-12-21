<?php
// admin/manage_items.php
session_start();
require_once "../db.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../auth/login.php");
    exit;
}

$message = "";
$uploadDir = "../uploads/items/";

// Create upload directory if it doesn't exist
$uploadDir = "../uploads/items/";
if (!file_exists($uploadDir)) {
    if (!file_exists("../uploads/")) {
        mkdir("../uploads/", 0777, true);
    }
    mkdir($uploadDir, 0777, true);
}

// Verify directory exists and is writable
if (!is_dir($uploadDir)) {
    die("Error: Upload directory does not exist. Please create: C:/xampp/htdocs/borrowbox/uploads/items/");
}
if (!is_writable($uploadDir)) {
    die("Error: Upload directory is not writable. Please set permissions to 777 for: C:/xampp/htdocs/borrowbox/uploads/items/");
}

// Handle POST actions
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";

    if ($action === "add") {
        $name   = $_POST["name"]   ?? "";
        $cat    = $_POST["category"] ?? "";
        $desc   = $_POST["description"] ?? "";
        $rate   = $_POST["rate_per_day"] ?? "0";
        $total  = $_POST["total_quantity"] ?? "1";
        $avail  = $_POST["available_quantity"] ?? $total;
        $loc    = $_POST["location"] ?? "";
        
        $imagePath = null;
        
        // Handle image upload
        if (isset($_FILES["image"]) && $_FILES["image"]["error"] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES["image"]["tmp_name"];
            $fileName = $_FILES["image"]["name"];
            $fileSize = $_FILES["image"]["size"];
            $fileType = $_FILES["image"]["type"];
            $fileNameCmps = explode(".", $fileName);
            $fileExtension = strtolower(end($fileNameCmps));
            
            $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (in_array($fileExtension, $allowedExts) && $fileSize < 5000000) { // 5MB max
                $newFileName = uniqid() . '_' . time() . '.' . $fileExtension;
                $destPath = $uploadDir . $newFileName;
                
                if (move_uploaded_file($fileTmpPath, $destPath)) {
                    $imagePath = 'uploads/items/' . $newFileName;
                } else {
                    $message = "Error uploading image.";
                }
            } else {
                $message = "Invalid file type or size. Use JPG, PNG, GIF, WEBP under 5MB.";
            }
        }

        if ($name && $cat && empty($message)) {
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO items (name, category, description, image, rate_per_day, total_quantity, available_quantity, location, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)"
            );
            if ($stmt) {
                mysqli_stmt_bind_param(
                    $stmt,
                    "ssssdiis",
                    $name,
                    $cat,
                    $desc,
                    $imagePath,
                    $rate,
                    $total,
                    $avail,
                    $loc
                );
                if (mysqli_stmt_execute($stmt)) {
                    $message = "Item added successfully with image!";
                } else {
                    $message = "Error adding item.";
                }
                mysqli_stmt_close($stmt);
            }
        }
    } elseif ($action === "update") {
        $id     = $_POST["id"] ?? "";
        $rate   = $_POST["rate_per_day"] ?? "0";
        $total  = $_POST["total_quantity"] ?? "1";
        $avail  = $_POST["available_quantity"] ?? "1";
        $loc    = $_POST["location"] ?? "";
        $active = isset($_POST["is_active"]) ? 1 : 0;
        
        $imagePath = $_POST["existing_image"] ?? null;
        
        // Handle new image upload for update
        if (isset($_FILES["image_" . $id]) && $_FILES["image_" . $id]["error"] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES["image_" . $id]["tmp_name"];
            $fileName = $_FILES["image_" . $id]["name"];
            $fileSize = $_FILES["image_" . $id]["size"];
            $fileNameCmps = explode(".", $fileName);
            $fileExtension = strtolower(end($fileNameCmps));
            
            $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (in_array($fileExtension, $allowedExts) && $fileSize < 5000000) {
                $newFileName = uniqid() . '_' . time() . '.' . $fileExtension;
                $destPath = $uploadDir . $newFileName;
                
                if (move_uploaded_file($fileTmpPath, $destPath)) {
                    // Delete old image if exists
                    if ($imagePath && file_exists("../" . $imagePath)) {
                        unlink("../" . $imagePath);
                    }
                    $imagePath = 'uploads/items/' . $newFileName;
                }
            }
        }

        if ($id) {
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE items
                 SET rate_per_day = ?, total_quantity = ?, available_quantity = ?, location = ?, is_active = ?, image = ?
                 WHERE id = ?"
            );
            if ($stmt) {
                mysqli_stmt_bind_param(
                    $stmt,
                    "diisisi",
                    $rate,
                    $total,
                    $avail,
                    $loc,
                    $active,
                    $imagePath,
                    $id
                );
                if (mysqli_stmt_execute($stmt)) {
                    $message = "Item updated successfully!";
                } else {
                    $message = "Error updating item.";
                }
                mysqli_stmt_close($stmt);
            }
        }
    } elseif ($action === "delete_image") {
        $id = $_POST["id"] ?? "";
        if ($id) {
            // Get current image path
            $stmt = mysqli_prepare($conn, "SELECT image FROM items WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            if ($row = mysqli_fetch_assoc($result)) {
                if ($row["image"] && file_exists("../" . $row["image"])) {
                    unlink("../" . $row["image"]);
                }
            }
            mysqli_free_result($result);
            mysqli_stmt_close($stmt);
            
            // Update database
            $stmt = mysqli_prepare($conn, "UPDATE items SET image = NULL WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $message = "Image deleted successfully.";
        }
    }
}

// Fetch all items
$items = [];
$res = mysqli_query($conn, "SELECT * FROM items ORDER BY category, name");
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $items[] = $row;
    }
    mysqli_free_result($res);
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <title>BorrowBox - Manage Items</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="../assets/script.js" defer></script>
    <style>
        .image-preview {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: var(--radius-md);
            border: 2px solid var(--border);
            transition: var(--transition);
        }
        
        .image-preview:hover {
            transform: scale(1.5);
            z-index: 10;
            box-shadow: var(--shadow-xl);
        }
        
        .image-upload-wrapper {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .image-upload-btn {
            padding: 0.5rem 1rem;
            background: var(--primary-light);
            border: 2px dashed var(--primary);
            border-radius: var(--radius-md);
            cursor: pointer;
            text-align: center;
            transition: var(--transition);
        }
        
        .image-upload-btn:hover {
            background: var(--primary);
            color: white;
        }
        
        .no-image {
            width: 100px;
            height: 100px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--bg-tertiary);
            border-radius: var(--radius-md);
            border: 2px dashed var(--border);
            font-size: 2rem;
        }
        
        .delete-image-btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
            background: var(--danger);
            color: white;
            border: none;
            border-radius: var(--radius-sm);
            cursor: pointer;
        }
    </style>
</head>
<body>
<div class="container">
    <header class="main-header">
        <div>
            <h1>Manage Items</h1>
            <p>Add and update tools & equipment with images.</p>
        </div>
        <div class="header-actions">
            <button type="button" class="btn secondary small" id="themeToggleMain">
                Toggle Dark / Light
            </button>
            <a href="dashboard.php" class="btn secondary small">Back to Dashboard</a>
        </div>
    </header>

    <section class="card-section">
        <h2>Add New Item</h2>
        <?php if ($message): ?>
            <div class="alert <?php echo strpos($message, 'success') !== false ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        <form method="POST" enctype="multipart/form-data" class="item-form">
            <input type="hidden" name="action" value="add">

            <div class="field">
                <label>Name</label>
                <input type="text" name="name" required>
            </div>
            <div class="field">
                <label>Category</label>
                <input type="text" name="category" required>
            </div>
            <div class="field">
                <label>Description</label>
                <input type="text" name="description">
            </div>
            <div class="field">
                <label>Item Image</label>
                <input type="file" name="image" accept="image/*" class="image-upload-btn">
                <span style="font-size: 0.75rem; color: var(--text-tertiary);">
                    JPG, PNG, GIF, WEBP - Max 5MB
                </span>
            </div>
            <div class="field">
                <label>Rate per Day (₹)</label>
                <input type="number" step="0.01" name="rate_per_day" value="0" required>
            </div>
            <div class="field">
                <label>Total Quantity</label>
                <input type="number" name="total_quantity" value="1" required>
            </div>
            <div class="field">
                <label>Available Quantity</label>
                <input type="number" name="available_quantity" value="1" required>
            </div>
            <div class="field">
                <label>Location</label>
                <input type="text" name="location">
            </div>

            <button type="submit" class="btn primary" style="grid-column: span 2;">Add Item</button>
        </form>
    </section>

    <section class="card-section">
        <h2>All Items</h2>
        <div class="table-wrapper">
            <table>
                <thead>
                <tr>
                    <th>Image</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Rate / Day</th>
                    <th>Total</th>
                    <th>Available</th>
                    <th>Location</th>
                    <th>Active</th>
                    <th>Update</th>
                </tr>
                </thead>
                <tbody>
                <?php if (count($items) === 0): ?>
                    <tr><td colspan="9" class="empty">No items.</td></tr>
                <?php else: ?>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <form method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="id" value="<?php echo (int)$item["id"]; ?>">
                                <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($item["image"] ?? ""); ?>">
                                
                                <td>
                                    <?php if ($item["image"] && file_exists("../" . $item["image"])): ?>
                                        <img src="../<?php echo htmlspecialchars($item["image"]); ?>" 
                                             alt="<?php echo htmlspecialchars($item["name"]); ?>"
                                             class="image-preview"
                                             title="Click to zoom">
                                        <form method="POST" style="display: inline;" 
                                              onsubmit="return confirm('Delete this image?');">
                                            <input type="hidden" name="action" value="delete_image">
                                            <input type="hidden" name="id" value="<?php echo (int)$item["id"]; ?>">
                                            <button type="submit" class="delete-image-btn">Delete</button>
                                        </form>
                                    <?php else: ?>
                                        <div class="no-image">📷</div>
                                    <?php endif; ?>
                                    <input type="file" name="image_<?php echo (int)$item["id"]; ?>" 
                                           accept="image/*" 
                                           style="font-size: 0.75rem; margin-top: 0.5rem;">
                                </td>
                                
                                <td><?php echo htmlspecialchars($item["name"]); ?></td>
                                <td><?php echo htmlspecialchars($item["category"]); ?></td>
                                <td>
                                    <input type="number" step="0.01" name="rate_per_day"
                                           value="<?php echo (float)$item["rate_per_day"]; ?>">
                                </td>
                                <td>
                                    <input type="number" name="total_quantity"
                                           value="<?php echo (int)$item["total_quantity"]; ?>">
                                </td>
                                <td>
                                    <input type="number" name="available_quantity"
                                           value="<?php echo (int)$item["available_quantity"]; ?>">
                                </td>
                                <td>
                                    <input type="text" name="location"
                                           value="<?php echo htmlspecialchars($item["location"]); ?>">
                                </td>
                                <td>
                                    <input type="checkbox" name="is_active"
                                        <?php if ($item["is_active"]) echo "checked"; ?>>
                                </td>
                                <td>
                                    <button type="submit" class="btn primary small">Save</button>
                                </td>
                            </form>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
</body>
</html>