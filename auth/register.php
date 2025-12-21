<?php
session_start();
require_once "../db.php";

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $full_name = $_POST["full_name"] ?? "";
    $username  = $_POST["username"] ?? "";
    $email     = $_POST["email"] ?? "";
    $phone     = $_POST["phone"] ?? "";
    $password  = $_POST["password"] ?? "";
    $confirm   = $_POST["confirm_password"] ?? "";

    if (!$full_name || !$username || !$email || !$password || !$confirm) {
        $error = "Please fill all required fields.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        // (Optional) You can use password_hash($password, PASSWORD_DEFAULT)
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO users (username, password, full_name, email, phone, role)
             VALUES (?, ?, ?, ?, ?, 'user')"
        );
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "sssss", $username, $password, $full_name, $email, $phone);
            if (mysqli_stmt_execute($stmt)) {
                $success = "Registration successful. You can now log in.";
            } else {
                $error = "Username or email already exists.";
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = "Database error.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <title>BorrowBox - Register</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="../assets/script.js" defer></script>
</head>
<body class="auth-body">
<div class="auth-container">
    <h1>BorrowBox</h1>
    <div class="auth-card">
        <h2>Create Account</h2>

        <?php if ($error): ?><div class="alert error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

        <form method="POST" class="auth-form">
            <div class="field">
                <label>Full Name</label>
                <input type="text" name="full_name" required>
            </div>
            <div class="field">
                <label>Username</label>
                <input type="text" name="username" required>
            </div>
            <div class="field">
                <label>Email</label>
                <input type="email" name="email" required>
            </div>
            <div class="field">
                <label>Phone</label>
                <input type="text" name="phone">
            </div>
            <div class="field">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <div class="field">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" required>
            </div>
            <button class="btn primary btn-full" type="submit">Register</button>
        </form>

        <p class="hint">
            Already have an account? <a href="login.php">Login here</a>
        </p>

        <div class="theme-toggle-wrapper">
            <span>Theme:</span>
            <button type="button" class="btn secondary small" id="themeToggleLogin">
                Toggle Dark / Light
            </button>
        </div>
    </div>
</div>
</body>
</html>
