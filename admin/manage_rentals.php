<?php
// admin/manage_rentals.php
session_start();
require_once "../db.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../auth/login.php");
    exit;
}

$message = "";

// Handle actions
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action   = $_POST["action"]    ?? "";
    $rentalId = $_POST["rental_id"] ?? "";

    if ($rentalId && $action) {
        if ($action === "approve") {
            // Approve requested rental, if available quantity is sufficient
            $stmt = mysqli_prepare(
                $conn,
                "SELECT r.item_id, r.status, r.quantity, i.available_quantity
                 FROM rentals r
                 JOIN items i ON r.item_id = i.id
                 WHERE r.id = ?"
            );
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $rentalId);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                if ($row = mysqli_fetch_assoc($res)) {
                    $itemId         = (int)$row["item_id"];
                    $status         = $row["status"];
                    $requestedQty   = isset($row["quantity"]) ? (int)$row["quantity"] : 1;
                    $available      = (int)$row["available_quantity"];

                    if ($status === "requested" && $available >= $requestedQty) {
                        mysqli_begin_transaction($conn);
                        try {
                            // Set rental to active
                            $stmtU = mysqli_prepare(
                                $conn,
                                "UPDATE rentals SET status = 'active' WHERE id = ?"
                            );
                            mysqli_stmt_bind_param($stmtU, "i", $rentalId);
                            mysqli_stmt_execute($stmtU);
                            mysqli_stmt_close($stmtU);

                            // Decrease availability by requested quantity
                            $stmtI = mysqli_prepare(
                                $conn,
                                "UPDATE items SET available_quantity = available_quantity - ? WHERE id = ?"
                            );
                            mysqli_stmt_bind_param($stmtI, "ii", $requestedQty, $itemId);
                            mysqli_stmt_execute($stmtI);
                            mysqli_stmt_close($stmtI);

                            mysqli_commit($conn);
                            $message = "Rental approved. {$requestedQty} unit(s) allocated.";
                        } catch (Exception $e) {
                            mysqli_rollback($conn);
                            $message = "Error approving rental.";
                        }
                    } elseif ($available < $requestedQty) {
                        $message = "Cannot approve: Only {$available} unit(s) available, but {$requestedQty} requested.";
                    }
                }
                mysqli_free_result($res);
                mysqli_stmt_close($stmt);
            }

        } elseif ($action === "decline") {
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE rentals SET status = 'declined' WHERE id = ? AND status = 'requested'"
            );
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $rentalId);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $message = "Rental declined.";
            }

        } elseif ($action === "mark_returned") {
            // Mark rental as returned and increase availability by quantity
            $stmt = mysqli_prepare(
                $conn,
                "SELECT r.item_id, r.status, r.quantity
                 FROM rentals r
                 WHERE r.id = ?"
            );
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $rentalId);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                if ($row = mysqli_fetch_assoc($res)) {
                    $itemId   = (int)$row["item_id"];
                    $status   = $row["status"];
                    $quantity = isset($row["quantity"]) ? (int)$row["quantity"] : 1;

                    if (in_array($status, ["active", "overdue", "approved"])) {
                        mysqli_begin_transaction($conn);
                        try {
                            $stmtU = mysqli_prepare(
                                $conn,
                                "UPDATE rentals SET status = 'returned' WHERE id = ?"
                            );
                            mysqli_stmt_bind_param($stmtU, "i", $rentalId);
                            mysqli_stmt_execute($stmtU);
                            mysqli_stmt_close($stmtU);

                            // Increase availability by returned quantity
                            $stmtI = mysqli_prepare(
                                $conn,
                                "UPDATE items SET available_quantity = available_quantity + ? WHERE id = ?"
                            );
                            mysqli_stmt_bind_param($stmtI, "ii", $quantity, $itemId);
                            mysqli_stmt_execute($stmtI);
                            mysqli_stmt_close($stmtI);

                            mysqli_commit($conn);
                            $message = "Rental marked as returned. {$quantity} unit(s) returned to inventory.";
                        } catch (Exception $e) {
                            mysqli_rollback($conn);
                            $message = "Error marking rental as returned.";
                        }
                    }
                }
                mysqli_free_result($res);
                mysqli_stmt_close($stmt);
            }

        } elseif ($action === "mark_overdue") {
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE rentals SET status = 'overdue'
                 WHERE id = ? AND status = 'active'"
            );
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $rentalId);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $message = "Rental marked as overdue.";
            }
        }
    }
}

// Fetch all rentals
$rentals = [];
$sql = "
    SELECT r.*, u.username, u.full_name, i.name AS item_name, i.category
    FROM rentals r
    JOIN users u ON r.user_id = u.id
    JOIN items i ON r.item_id = i.id
    ORDER BY r.created_at DESC
";
$res = mysqli_query($conn, $sql);
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $rentals[] = $row;
    }
    mysqli_free_result($res);
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <title>BorrowBox - Manage Rentals</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="../assets/script.js" defer></script>
</head>
<body>
<div class="container">
    <header class="main-header">
        <div>
            <h1>Manage Rentals & Requests</h1>
            <p>Approve, decline, and track rental statuses.</p>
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
            <div class="alert <?php echo strpos($message, 'Cannot') !== false || strpos($message, 'Error') !== false ? 'error' : 'success'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="table-wrapper">
            <table>
                <thead>
                <tr>
                    <th>User</th>
                    <th>Item</th>
                    <th>Category</th>
                    <th>Qty</th>
                    <th>From</th>
                    <th>To</th>
                    <th>Days</th>
                    <th>Total (₹)</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php if (count($rentals) === 0): ?>
                    <tr><td colspan="10" class="empty">No rentals yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($rentals as $r): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($r["full_name"]); ?>
                                (<?php echo htmlspecialchars($r["username"]); ?>)</td>
                            <td><?php echo htmlspecialchars($r["item_name"]); ?></td>
                            <td><?php echo htmlspecialchars($r["category"]); ?></td>
                            <td><strong><?php echo isset($r["quantity"]) ? (int)$r["quantity"] : 1; ?></strong></td>
                            <td><?php echo htmlspecialchars($r["start_date"]); ?></td>
                            <td><?php echo htmlspecialchars($r["end_date"]); ?></td>
                            <td><?php echo (int)$r["days"]; ?></td>
                            <td><?php echo number_format((float)$r["total_cost"], 2); ?></td>
                            <td>
                                <?php
                                $status = $r["status"];
                                $label  = ucfirst($status);
                                $class  = "badge";
                                if ($status === "requested") $class .= " badge-requested";
                                elseif ($status === "approved" || $status === "active") $class .= " badge-active";
                                elseif ($status === "returned") $class .= " badge-returned";
                                elseif ($status === "declined") $class .= " badge-declined";
                                elseif ($status === "overdue") $class .= " badge-overdue";
                                ?>
                                <span class="<?php echo $class; ?>"><?php echo htmlspecialchars($label); ?></span>
                            </td>
                            <td>
                                <?php if ($status === "requested"): ?>
                                    <form method="POST" class="inline-form"
                                          onsubmit="return confirmApprove();">
                                        <input type="hidden" name="rental_id"
                                               value="<?php echo (int)$r["id"]; ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="btn primary small">Approve</button>
                                    </form>
                                    <form method="POST" class="inline-form"
                                          onsubmit="return confirmDecline();">
                                        <input type="hidden" name="rental_id"
                                               value="<?php echo (int)$r["id"]; ?>">
                                        <input type="hidden" name="action" value="decline">
                                        <button type="submit" class="btn secondary small">Decline</button>
                                    </form>
                                <?php elseif (in_array($status, ["active", "approved", "overdue"])): ?>
                                    <form method="POST" class="inline-form"
                                          onsubmit="return confirmMarkReturned();">
                                        <input type="hidden" name="rental_id"
                                               value="<?php echo (int)$r["id"]; ?>">
                                        <input type="hidden" name="action" value="mark_returned">
                                        <button type="submit" class="btn secondary small">Mark Returned</button>
                                    </form>
                                    <?php if ($status === "active"): ?>
                                        <form method="POST" class="inline-form"
                                              onsubmit="return confirmMarkOverdue();">
                                            <input type="hidden" name="rental_id"
                                                   value="<?php echo (int)$r["id"]; ?>">
                                            <input type="hidden" name="action" value="mark_overdue">
                                            <button type="submit" class="btn secondary small">Mark Overdue</button>
                                        </form>
                                    <?php endif; ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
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