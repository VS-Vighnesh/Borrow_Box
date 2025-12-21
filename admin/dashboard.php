<?php
// admin/dashboard.php
session_start();
require_once "../db.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../auth/login.php");
    exit;
}

// Total users (not admins)
$totalUsers = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users WHERE role = 'user'");
if ($res && $row = mysqli_fetch_assoc($res)) {
    $totalUsers = (int)$row["c"];
    mysqli_free_result($res);
}

// Total active items
$totalItems = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS c FROM items WHERE is_active = 1");
if ($res && $row = mysqli_fetch_assoc($res)) {
    $totalItems = (int)$row["c"];
    mysqli_free_result($res);
}

// Active rentals (approved + active)
$activeRentals = 0;
$res = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS c FROM rentals WHERE status IN ('approved','active')"
);
if ($res && $row = mysqli_fetch_assoc($res)) {
    $activeRentals = (int)$row["c"];
    mysqli_free_result($res);
}

// Overdue rentals
$overdueRentals = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS c FROM rentals WHERE status = 'overdue'");
if ($res && $row = mysqli_fetch_assoc($res)) {
    $overdueRentals = (int)$row["c"];
    mysqli_free_result($res);
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <title>BorrowBox - Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="../assets/script.js" defer></script>
</head>
<body>
<div class="container">
    <header class="main-header">
        <div>
            <h1>BorrowBox - Admin</h1>
            <p>Dashboard overview</p>
        </div>
        <div class="header-actions">
            <button type="button" class="btn secondary small" id="themeToggleMain">
                Toggle Dark / Light
            </button>
            <a href="../auth/logout.php" class="btn secondary small">Logout</a>
        </div>
    </header>

    <section class="card-section">
        <h2>Summary</h2>
        <div class="summary-grid">
            <div class="card summary-card">
                <h3>Users</h3>
                <p><?php echo $totalUsers; ?></p>
            </div>
            <div class="card summary-card">
                <h3>Active Items</h3>
                <p><?php echo $totalItems; ?></p>
            </div>
            <div class="card summary-card">
                <h3>Active Rentals</h3>
                <p><?php echo $activeRentals; ?></p>
            </div>
            <div class="card summary-card">
                <h3>Overdue Rentals</h3>
                <p><?php echo $overdueRentals; ?></p>
            </div>
        </div>
    </section>

    <section class="card-section">
        <h2>Management</h2>
        <div class="admin-links">
            <a href="manage_items.php" class="btn primary">Manage Items</a>
            <a href="manage_rentals.php" class="btn primary">Manage Rentals / Requests</a>
            <a href="manage_complaints.php" class="btn primary">Manage Complaints</a>
        </div>
    </section>
</div>
</body>
</html>
