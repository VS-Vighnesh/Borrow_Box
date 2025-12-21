<?php
// user/addreview.php
session_start();
require_once "../db.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "user") {
    header("Location: ../auth/login.php");
    exit;
}

$userId   = $_SESSION["user_id"];
$fullName = $_SESSION["full_name"] ?? "";

$error = "";
$success = "";

// Handle review submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $rentalId = $_POST["rental_id"] ?? "";
    $rating   = (int)($_POST["rating"] ?? 0);
    $comment  = trim($_POST["comment"] ?? "");

    if (!$rentalId) {
        $error = "Please select a rental to review.";
    } elseif ($rating < 1 || $rating > 5) {
        $error = "Rating must be between 1 and 5.";
    } else {
        // Verify rental belongs to user, is returned, and not already reviewed
        $stmt = mysqli_prepare(
            $conn,
            "SELECT r.item_id, i.name
             FROM rentals r
             JOIN items i ON r.item_id = i.id
             WHERE r.id = ? AND r.user_id = ? AND r.status = 'returned'"
        );
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ii", $rentalId, $userId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);

            if ($rental = mysqli_fetch_assoc($res)) {
                $itemId = (int)$rental["item_id"];

                // Check if already reviewed
                $stmtCheck = mysqli_prepare(
                    $conn,
                    "SELECT id FROM reviews WHERE user_id = ? AND item_id = ? LIMIT 1"
                );
                if ($stmtCheck) {
                    mysqli_stmt_bind_param($stmtCheck, "ii", $userId, $itemId);
                    mysqli_stmt_execute($stmtCheck);
                    $resCheck = mysqli_stmt_get_result($stmtCheck);

                    if (mysqli_fetch_assoc($resCheck)) {
                        $error = "You have already reviewed this item.";
                    } else {
                        // Insert review
                        $stmtIns = mysqli_prepare(
                            $conn,
                            "INSERT INTO reviews (user_id, item_id, rating, comment)
                             VALUES (?, ?, ?, ?)"
                        );
                        if ($stmtIns) {
                            mysqli_stmt_bind_param($stmtIns, "iiis", $userId, $itemId, $rating, $comment);
                            if (mysqli_stmt_execute($stmtIns)) {
                                $success = "Thank you! Your review has been submitted.";
                            } else {
                                $error = "Error submitting review.";
                            }
                            mysqli_stmt_close($stmtIns);
                        } else {
                            $error = "Database error while inserting review.";
                        }
                    }

                    mysqli_free_result($resCheck);
                    mysqli_stmt_close($stmtCheck);
                }
            } else {
                $error = "Invalid rental selected or rental is not returned yet.";
            }

            mysqli_free_result($res);
            mysqli_stmt_close($stmt);
        } else {
            $error = "Database error while checking rental.";
        }
    }
}

// Fetch rentals that are returned and not yet reviewed
$reviewableRentals = [];
$sql = "
    SELECT r.id AS rental_id, r.start_date, r.end_date, i.id AS item_id, i.name AS item_name
    FROM rentals r
    JOIN items i ON r.item_id = i.id
    LEFT JOIN reviews v ON v.user_id = r.user_id AND v.item_id = r.item_id
    WHERE r.user_id = ? AND r.status = 'returned' AND v.id IS NULL
    ORDER BY r.created_at DESC
";
$stmtList = mysqli_prepare($conn, $sql);
if ($stmtList) {
    mysqli_stmt_bind_param($stmtList, "i", $userId);
    mysqli_stmt_execute($stmtList);
    $resList = mysqli_stmt_get_result($stmtList);
    if ($resList) {
        while ($row = mysqli_fetch_assoc($resList)) {
            $reviewableRentals[] = $row;
        }
        mysqli_free_result($resList);
    }
    mysqli_stmt_close($stmtList);
}

// Fetch existing reviews (to show below form)
$myReviews = [];
$sqlR = "
    SELECT v.*, i.name AS item_name
    FROM reviews v
    JOIN items i ON v.item_id = i.id
    WHERE v.user_id = ?
    ORDER BY v.created_at DESC
";
$stmtR = mysqli_prepare($conn, $sqlR);
if ($stmtR) {
    mysqli_stmt_bind_param($stmtR, "i", $userId);
    mysqli_stmt_execute($stmtR);
    $resR = mysqli_stmt_get_result($stmtR);
    if ($resR) {
        while ($row = mysqli_fetch_assoc($resR)) {
            $myReviews[] = $row;
        }
        mysqli_free_result($resR);
    }
    mysqli_stmt_close($stmtR);
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <title>BorrowBox - Add Review</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="../assets/script.js" defer></script>
</head>
<body>
<div class="container">
    <header class="main-header">
        <div>
            <h1>Rate & Review Items</h1>
            <p>Share your experience with tools you’ve borrowed.</p>
        </div>
        <div class="header-actions">
            <button type="button" class="btn secondary small" id="themeToggleMain">
                Toggle Dark / Light
            </button>
            <a href="index.php" class="btn secondary small">Back to Home</a>
        </div>
    </header>

    <section class="card-section">
        <h2>Add a New Review</h2>
        <?php if ($error): ?>
            <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <?php if (count($reviewableRentals) === 0): ?>
            <p class="empty">You currently have no returned rentals waiting for review.</p>
        <?php else: ?>
            <form method="POST" class="item-form" style="grid-template-columns: 1fr;">
                <div class="field">
                    <label for="rental_id">Select Rental</label>
                    <select name="rental_id" id="rental_id" required>
                        <option value="">-- Choose a returned rental --</option>
                        <?php foreach ($reviewableRentals as $r): ?>
                            <option value="<?php echo (int)$r["rental_id"]; ?>">
                                #<?php echo (int)$r["rental_id"]; ?> - <?php echo htmlspecialchars($r["item_name"]); ?>
                                (<?php echo htmlspecialchars($r["start_date"]); ?> to <?php echo htmlspecialchars($r["end_date"]); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="rating">Rating (1–5)</label>
                    <select id="rating" name="rating" required>
                        <option value="">-- Select rating --</option>
                        <option value="1">1 - Very Poor</option>
                        <option value="2">2 - Poor</option>
                        <option value="3">3 - Average</option>
                        <option value="4">4 - Good</option>
                        <option value="5">5 - Excellent</option>
                    </select>
                </div>

                <div class="field">
                    <label for="comment">Comment (optional but helpful)</label>
                    <textarea id="comment" name="comment" rows="4"
                              style="resize: vertical; border-radius: 8px; border: 1px solid var(--border); padding: 8px; background: transparent; color: var(--text);"
                              placeholder="Share your feedback about the tool and its condition."><?php
                        echo isset($_POST["comment"]) ? htmlspecialchars($_POST["comment"]) : "";
                    ?></textarea>
                </div>

                <button type="submit" class="btn primary">Submit Review</button>
            </form>
        <?php endif; ?>
    </section>

    <section class="card-section">
        <h2>My Reviews</h2>
        <div class="table-wrapper">
            <table>
                <thead>
                <tr>
                    <th>Item</th>
                    <th>Rating</th>
                    <th>Comment</th>
                    <th>Submitted</th>
                </tr>
                </thead>
                <tbody>
                <?php if (count($myReviews) === 0): ?>
                    <tr><td colspan="4" class="empty">You have not submitted any reviews yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($myReviews as $rev): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($rev["item_name"]); ?></td>
                            <td><?php echo (int)$rev["rating"]; ?>/5</td>
                            <td><?php echo nl2br(htmlspecialchars($rev["comment"])); ?></td>
                            <td><?php echo htmlspecialchars($rev["created_at"]); ?></td>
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
