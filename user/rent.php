<?php
// user/rent.php
session_start();
require_once "../db.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "user") {
    header("Location: ../auth/login.php");
    exit;
}

$userId = $_SESSION["user_id"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $itemId    = $_POST["item_id"]    ?? "";
    $startDate = $_POST["start_date"] ?? "";
    $endDate   = $_POST["end_date"]   ?? "";

    if ($itemId && $startDate && $endDate) {
        $start = new DateTime($startDate);
        $end   = new DateTime($endDate);

        if ($end < $start) {
            $end = clone $start;
            $endDate = $end->format("Y-m-d");
        }

        $interval = $start->diff($end);
        $days = $interval->days + 1; // include both start and end

        // Get item rate and availability
        $stmtItem = mysqli_prepare(
            $conn,
            "SELECT rate_per_day, available_quantity FROM items WHERE id = ? AND is_active = 1"
        );
        if ($stmtItem) {
            mysqli_stmt_bind_param($stmtItem, "i", $itemId);
            mysqli_stmt_execute($stmtItem);
            $resultItem = mysqli_stmt_get_result($stmtItem);

            if ($item = mysqli_fetch_assoc($resultItem)) {
                $rate      = (float)$item["rate_per_day"];
                $available = (int)$item["available_quantity"];

                if ($available > 0 && $days > 0 && $rate >= 0) {
                    $totalCost = $days * $rate;

                    // Insert rental as "requested"
                    $stmtRental = mysqli_prepare(
                        $conn,
                        "INSERT INTO rentals (user_id, item_id, start_date, end_date, days, total_cost, status)
                         VALUES (?, ?, ?, ?, ?, ?, 'requested')"
                    );
                    if ($stmtRental) {
                        mysqli_stmt_bind_param(
                            $stmtRental,
                            "iissid",
                            $userId,
                            $itemId,
                            $startDate,
                            $endDate,
                            $days,
                            $totalCost
                        );
                        mysqli_stmt_execute($stmtRental);
                        mysqli_stmt_close($stmtRental);
                    }
                }
            }

            mysqli_free_result($resultItem);
            mysqli_stmt_close($stmtItem);
        }
    }
}

header("Location: index.php");
exit;
