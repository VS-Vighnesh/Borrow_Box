<?php
session_start();
require_once "../db.php";

// If already logged in, redirect based on role
if (isset($_SESSION["user_id"])) {
    if (($_SESSION["role"] ?? "") === "admin") {
        header("Location: ../admin/dashboard.php");
    } else {
        header("Location: ../user/index.php");
    }
    exit;
}

$error = "";

// Handle login form submit
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Safely read inputs
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {
        $error = "Please enter both username and password.";
    } else {
        // Look up user by username
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id, username, password, full_name, role FROM users WHERE username = ?"
        );

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            $row = mysqli_fetch_assoc($result); // may be null if no user

            if ($row && $password === $row["password"]) {
                // Login success → save data in session
                $_SESSION["user_id"]   = $row["id"];
                $_SESSION["username"]  = $row["username"];
                $_SESSION["full_name"] = $row["full_name"];
                $_SESSION["role"]      = $row["role"];

                // Redirect based on role
                if ($row["role"] === "admin") {
                    header("Location: ../admin/dashboard.php");
                } else {
                    header("Location: ../user/index.php");
                }
                exit;
            } else {
                $error = "Invalid username or password.";
            }

            mysqli_stmt_close($stmt);
        } else {
            $error = "Database error while checking user.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <title>BorrowBox - Login</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="../assets/script.js" defer></script>
</head>
<body class="auth-body">
<div class="auth-container">
    <h1>BorrowBox</h1>
    <div class="auth-card">
        <h2>Login</h2>

        <?php if (!empty($error)): ?>
            <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" class="auth-form">
            <div class="field">
                <label>Username</label>
                <input type="text" name="username"
                       value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                       required>
            </div>
            <div class="field">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <button class="btn primary btn-full" type="submit">Login</button>
        </form>

        <p class="hint">
            New user? <a href="register.php">Register here</a><br>
            Admin demo: <strong>admin / admin123</strong>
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
