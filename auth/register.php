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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BorrowBox - Register</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="../assets/script.js" defer></script>
    <style>
        /* Override for register page to make it scrollable */
        .auth-body {
            display: flex;
            align-items: flex-start;
            justify-content: center;
            min-height: 100vh;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            padding: 2rem 1rem;
            overflow-y: auto;
        }

        .auth-container {
            width: 100%;
            max-width: 500px;
            padding: 1rem;
            margin: auto;
        }

        .auth-container h1 {
            text-align: center;
            font-size: 2.5rem;
            color: white;
            margin-bottom: 1.5rem;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        .auth-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 2rem;
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-xl);
            margin-bottom: 2rem;
        }

        [data-theme="dark"] .auth-card {
            background: rgba(30, 41, 59, 0.95);
        }

        .auth-card h2 {
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            text-align: center;
            color: var(--text-primary);
        }

        .auth-form {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
        }

        .field label {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-secondary);
        }

        .field input {
            padding: 0.75rem;
            border: 2px solid var(--border);
            border-radius: var(--radius-md);
            font-size: 0.95rem;
            background: var(--bg-secondary);
            color: var(--text-primary);
            transition: var(--transition);
        }

        .field input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-light);
        }

        .btn-full {
            width: 100%;
            justify-content: center;
            padding: 0.875rem;
            margin-top: 0.5rem;
        }

        .hint {
            text-align: center;
            margin-top: 1rem;
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .hint a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }

        .hint a:hover {
            text-decoration: underline;
        }

        .theme-toggle-wrapper {
            margin-top: 1rem;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            color: var(--text-secondary);
        }

        .alert {
            padding: 0.875rem;
            border-radius: var(--radius-md);
            margin-bottom: 1rem;
            font-size: 0.9rem;
        }

        .alert.error {
            background: var(--danger-light);
            color: var(--danger);
            border: 2px solid var(--danger);
        }

        .alert.success {
            background: var(--success-light);
            color: var(--success);
            border: 2px solid var(--success);
        }

        /* Make it mobile responsive */
        @media (max-width: 640px) {
            .auth-container h1 {
                font-size: 2rem;
            }

            .auth-card {
                padding: 1.5rem;
            }

            .auth-card h2 {
                font-size: 1.3rem;
            }
        }

        /* Ensure page is scrollable */
        html, body {
            height: auto;
            min-height: 100vh;
        }
    </style>
</head>
<body class="auth-body">
<div class="auth-container">
    <h1>🛠️ BorrowBox</h1>
    <div class="auth-card">
        <h2>Create Your Account</h2>

        <?php if ($error): ?>
            <div class="alert error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="POST" class="auth-form">
            <div class="field">
                <label for="full_name">Full Name *</label>
                <input type="text" id="full_name" name="full_name" 
                       value="<?= isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : '' ?>"
                       placeholder="Enter your full name" required>
            </div>

            <div class="field">
                <label for="username">Username *</label>
                <input type="text" id="username" name="username" 
                       value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>"
                       placeholder="Choose a username" required>
            </div>

            <div class="field">
                <label for="email">Email Address *</label>
                <input type="email" id="email" name="email" 
                       value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>"
                       placeholder="your@email.com" required>
            </div>

            <div class="field">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" 
                       value="<?= isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : '' ?>"
                       placeholder="+91 1234567890">
            </div>

            <div class="field">
                <label for="password">Password *</label>
                <input type="password" id="password" name="password" 
                       placeholder="Create a strong password" required>
            </div>

            <div class="field">
                <label for="confirm_password">Confirm Password *</label>
                <input type="password" id="confirm_password" name="confirm_password" 
                       placeholder="Re-enter your password" required>
            </div>

            <button class="btn primary btn-full" type="submit">
                Create Account
            </button>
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