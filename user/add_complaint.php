<?php
// user/addcomplaint.php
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

// Handle complaint submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $rentalId = $_POST["rental_id"] ?? "";
    $message  = trim($_POST["message"] ?? "");

    if ($message === "") {
        $error = "Please enter a complaint message.";
    } else {
        // Rental ID is optional, can be empty
        if ($rentalId === "") {
            $rentalId = null;
        }

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO complaints (user_id, rental_id, message, status) VALUES (?, ?, ?, 'open')"
        );
        if ($stmt) {
            // rental_id can be NULL
            mysqli_stmt_bind_param($stmt, "iis", $userId, $rentalId, $message);
            if (mysqli_stmt_execute($stmt)) {
                $success = "Complaint submitted successfully.";
            } else {
                $error = "Error submitting complaint.";
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = "Database error.";
        }
    }
}

// Fetch user's rentals to optionally link complaint
$rentals = [];
$sql = "
    SELECT r.id, r.start_date, r.end_date, r.status, i.name AS item_name
    FROM rentals r
    JOIN items i ON r.item_id = i.id
    WHERE r.user_id = ?
    ORDER BY r.created_at DESC
";
$stmtRentals = mysqli_prepare($conn, $sql);
if ($stmtRentals) {
    mysqli_stmt_bind_param($stmtRentals, "i", $userId);
    mysqli_stmt_execute($stmtRentals);
    $res = mysqli_stmt_get_result($stmtRentals);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $rentals[] = $row;
        }
        mysqli_free_result($res);
    }
    mysqli_stmt_close($stmtRentals);
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <title>BorrowBox - Submit Complaint</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="../assets/script.js" defer></script>
</head>
<body>
<div class="container">
    <header class="main-header">
        <div>
            <h1>Submit Complaint / Feedback</h1>
            <p>Hi, <?php echo htmlspecialchars($fullName); ?>. Help us improve BorrowBox.</p>
        </div>
        <div class="header-actions">
            <button type="button" class="btn secondary small" id="themeToggleMain">
                Toggle Dark / Light
            </button>
            <a href="index.php" class="btn secondary small">Back to Home</a>
        </div>
    </header>

    <section class="card-section">
        <?php if ($error): ?>
            <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="POST" class="item-form" style="grid-template-columns: 1fr;">
            <div class="field">
                <label for="rental_id">Related Rental (optional)</label>
                <select name="rental_id" id="rental_id">
                    <option value="">General complaint (no specific rental)</option>
                    <?php foreach ($rentals as $r): ?>
                        <option value="<?php echo (int)$r["id"]; ?>">
                            #<?php echo (int)$r["id"]; ?> - <?php echo htmlspecialchars($r["item_name"]); ?>
                            (<?php echo htmlspecialchars($r["start_date"]); ?> to <?php echo htmlspecialchars($r["end_date"]); ?>,
                            <?php echo htmlspecialchars(ucfirst($r["status"])); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="message">Complaint / Feedback</label>
                <textarea id="message" name="message" rows="5"
                          style="resize: vertical; border-radius: 8px; border: 1px solid var(--border); padding: 8px; background: transparent; color: var(--text);"
                          placeholder="Describe the issue or feedback in detail" required><?php
                    echo isset($_POST["message"]) ? htmlspecialchars($_POST["message"]) : "";
                ?></textarea>
            </div>

            <button type="submit" class="btn primary">Submit Complaint</button>
        </form>
    </section>
</div>
</body>
</html>
