<?php
// admin/manage_complaints.php
session_start();
require_once "../db.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../auth/login.php");
    exit;
}

$message = "";

// Handle status updates
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $complaintId = $_POST["complaint_id"] ?? "";
    $newStatus   = $_POST["status"] ?? "";

    if ($complaintId && in_array($newStatus, ["open", "in_progress", "resolved"])) {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE complaints SET status = ? WHERE id = ?"
        );
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "si", $newStatus, $complaintId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $message = "Complaint status updated.";
        }
    }
}

// Fetch complaints
$complaints = [];
$sql = "
    SELECT c.*, u.full_name, u.username, r.id AS rental_id_ref
    FROM complaints c
    JOIN users u ON c.user_id = u.id
    LEFT JOIN rentals r ON c.rental_id = r.id
    ORDER BY c.created_at DESC
";
$res = mysqli_query($conn, $sql);
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $complaints[] = $row;
    }
    mysqli_free_result($res);
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <title>BorrowBox - Manage Complaints</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="../assets/script.js" defer></script>
</head>
<body>
<div class="container">
    <header class="main-header">
        <div>
            <h1>Manage Complaints</h1>
            <p>Handle user complaints and feedback.</p>
        </div>
        <div class="header-actions">
            <button type="button" class="btn secondary small" id="themeToggleMain">
                Toggle Dark / Light
            </button>
            <a href="dashboard.php" class="btn secondary small">Back to Dashboard</a>
        </div>
    </header>

    <section class="card-section">
        <?php if ($message): ?>
            <div class="alert success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="table-wrapper">
            <table>
                <thead>
                <tr>
                    <th>User</th>
                    <th>Rental ID</th>
                    <th>Message</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Update</th>
                </tr>
                </thead>
                <tbody>
                <?php if (count($complaints) === 0): ?>
                    <tr><td colspan="6" class="empty">No complaints.</td></tr>
                <?php else: ?>
                    <?php foreach ($complaints as $c): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($c["full_name"]); ?>
                                (<?php echo htmlspecialchars($c["username"]); ?>)</td>
                            <td>
                                <?php
                                echo $c["rental_id_ref"] ? (int)$c["rental_id_ref"] : "-";
                                ?>
                            </td>
                            <td><?php echo nl2br(htmlspecialchars($c["message"])); ?></td>
                            <td>
                                <?php
                                $status = $c["status"];
                                $class = "badge";
                                if ($status === "open") $class .= " badge-requested";
                                elseif ($status === "in_progress") $class .= " badge-active";
                                elseif ($status === "resolved") $class .= " badge-returned";
                                ?>
                                <span class="<?php echo $class; ?>">
                                    <?php echo htmlspecialchars(ucfirst(str_replace("_", " ", $status))); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($c["created_at"]); ?></td>
                            <td>
                                <form method="POST" class="inline-form">
                                    <input type="hidden" name="complaint_id"
                                           value="<?php echo (int)$c["id"]; ?>">
                                    <select name="status">
                                        <option value="open"
                                            <?php if ($status === "open") echo "selected"; ?>>Open</option>
                                        <option value="in_progress"
                                            <?php if ($status === "in_progress") echo "selected"; ?>>In Progress</option>
                                        <option value="resolved"
                                            <?php if ($status === "resolved") echo "selected"; ?>>Resolved</option>
                                    </select>
                                    <button type="submit" class="btn primary small">Save</button>
                                </form>
                            </td>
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
