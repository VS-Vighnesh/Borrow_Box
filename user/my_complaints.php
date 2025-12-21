<?php
// user/my_complaints.php
session_start();
require_once "../db.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "user") {
    header("Location: ../auth/login.php");
    exit;
}

$userId   = $_SESSION["user_id"];
$fullName = $_SESSION["full_name"] ?? "";

// Fetch user's complaints
$complaints = [];
$sql = "
    SELECT c.*, r.id AS rental_id_ref, i.name AS item_name
    FROM complaints c
    LEFT JOIN rentals r ON c.rental_id = r.id
    LEFT JOIN items i ON r.item_id = i.id
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
";
$stmt = mysqli_prepare($conn, $sql);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $complaints[] = $row;
        }
        mysqli_free_result($res);
    }
    mysqli_stmt_close($stmt);
}

// Count unread resolved complaints
$unreadResolved = 0;
foreach ($complaints as $c) {
    if ($c["status"] === "resolved") {
        $unreadResolved++;
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <title>BorrowBox - My Complaints</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="../assets/script.js" defer></script>
    <style>
        .complaint-card {
            background: var(--bg-card);
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            margin-bottom: 1.5rem;
            border: 2px solid var(--border);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }
        
        .complaint-card.resolved {
            border-color: var(--success);
            background: linear-gradient(135deg, var(--success-light), var(--bg-card));
        }
        
        .complaint-card.resolved::before {
            content: '✓ RESOLVED';
            position: absolute;
            top: 10px;
            right: -30px;
            background: var(--success);
            color: white;
            padding: 0.25rem 3rem;
            transform: rotate(45deg);
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 1px;
        }
        
        .complaint-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .complaint-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .complaint-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .complaint-date {
            font-size: 0.875rem;
            color: var(--text-tertiary);
        }
        
        .complaint-message {
            background: var(--bg-secondary);
            padding: 1rem;
            border-radius: var(--radius-md);
            margin: 1rem 0;
            color: var(--text-secondary);
            line-height: 1.6;
        }
        
        .complaint-meta {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: center;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--border);
        }
        
        .status-timeline {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        
        .timeline-step {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .timeline-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: var(--border);
        }
        
        .timeline-dot.active {
            background: var(--primary);
            box-shadow: 0 0 10px var(--primary);
            animation: pulse 2s infinite;
        }
        
        .timeline-dot.completed {
            background: var(--success);
        }
        
        .timeline-line {
            width: 40px;
            height: 2px;
            background: var(--border);
        }
        
        .timeline-line.completed {
            background: var(--success);
        }
        
        .notification-banner {
            background: linear-gradient(135deg, var(--success), #059669);
            color: white;
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: var(--shadow-lg);
            animation: slideDown 0.5s ease;
        }
        
        .notification-banner .icon {
            font-size: 2rem;
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--text-tertiary);
        }
        
        .empty-state-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.3;
        }
    </style>
</head>
<body>
<div class="container">
    <header class="main-header">
        <div>
            <h1>My Complaints</h1>
            <p>Track and manage your complaints</p>
        </div>
        <div class="header-actions">
            <a href="add_complaint.php" class="btn primary small">+ New Complaint</a>
            <button type="button" class="btn secondary small" id="themeToggleMain">
                Toggle Dark / Light
            </button>
            <a href="index.php" class="btn secondary small">Back to Home</a>
        </div>
    </header>

    <?php if ($unreadResolved > 0): ?>
        <div class="notification-banner">
            <span class="icon">🎉</span>
            <div>
                <strong>Good News!</strong>
                <p>You have <?php echo $unreadResolved; ?> resolved complaint<?php echo $unreadResolved > 1 ? 's' : ''; ?>!</p>
            </div>
        </div>
    <?php endif; ?>

    <section class="card-section">
        <?php if (count($complaints) === 0): ?>
            <div class="empty-state">
                <div class="empty-state-icon">📋</div>
                <h3>No complaints yet</h3>
                <p>When you submit a complaint, it will appear here.</p>
                <a href="add_complaint.php" class="btn primary" style="margin-top: 1rem;">Submit Your First Complaint</a>
            </div>
        <?php else: ?>
            <?php foreach ($complaints as $c): ?>
                <div class="complaint-card <?php echo $c["status"] === "resolved" ? "resolved" : ""; ?>">
                    <div class="complaint-header">
                        <div class="complaint-title">
                            <?php if ($c["item_name"]): ?>
                                Complaint about: <?php echo htmlspecialchars($c["item_name"]); ?>
                            <?php else: ?>
                                General Complaint
                            <?php endif; ?>
                        </div>
                        <div class="complaint-date">
                            Submitted: <?php echo date("M d, Y", strtotime($c["created_at"])); ?>
                        </div>
                    </div>
                    
                    <div class="complaint-message">
                        <?php echo nl2br(htmlspecialchars($c["message"])); ?>
                    </div>
                    
                    <div class="status-timeline">
                        <div class="timeline-step">
                            <div class="timeline-dot completed"></div>
                            <span style="font-size: 0.875rem; color: var(--text-secondary);">Submitted</span>
                        </div>
                        <div class="timeline-line <?php echo $c["status"] !== "open" ? "completed" : ""; ?>"></div>
                        <div class="timeline-step">
                            <div class="timeline-dot <?php echo $c["status"] === "in_progress" ? "active" : ($c["status"] === "resolved" ? "completed" : ""); ?>"></div>
                            <span style="font-size: 0.875rem; color: var(--text-secondary);">In Progress</span>
                        </div>
                        <div class="timeline-line <?php echo $c["status"] === "resolved" ? "completed" : ""; ?>"></div>
                        <div class="timeline-step">
                            <div class="timeline-dot <?php echo $c["status"] === "resolved" ? "completed" : ""; ?>"></div>
                            <span style="font-size: 0.875rem; color: var(--text-secondary);">Resolved</span>
                        </div>
                    </div>
                    
                    <div class="complaint-meta">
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
                        
                        <?php if ($c["rental_id_ref"]): ?>
                            <span style="font-size: 0.875rem; color: var(--text-tertiary);">
                                Rental ID: #<?php echo (int)$c["rental_id_ref"]; ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</div>
</body>
</html>