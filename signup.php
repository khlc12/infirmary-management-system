<?php
session_start();
require 'db.php';
require 'auth_helper.php';

// If user is already logged in, redirect to dashboard
if (isLoggedIn()) {
    header("Location: index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"]);
    $password = $_POST["password"];
    $confirm = $_POST["confirm_password"];

    if ($password !== $confirm) {
        $_SESSION["error"] = "Passwords do not match!";
        header("Location: signup.php");
        exit;
    }

    $stmt = $pdo->prepare("SELECT id FROM user_tab WHERE username = ?");
    $stmt->execute([$username]);

    if ($stmt->rowCount() > 0) {
        $_SESSION["error"] = "Username already exists!";
        header("Location: signup.php");
        exit;
    }

    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    $stmt = $pdo->prepare("INSERT INTO user_tab (username, password) VALUES (?, ?)");
    if ($stmt->execute([$username, $hashedPassword])) {
        $_SESSION["success"] = "Registration successful! You can now login.";
        header("Location: login.php");
        exit;
    } else {
        $_SESSION["error"] = "Something went wrong!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Signup</title>
    <link rel="stylesheet" href="loginreg.css">
</head>
<body>
    <div class="form-container">
        <div class="header">
            <div class="brand">Infirmary Records</div>
            <div class="tagline">Eastern Samar State University</div>
        </div>
        
        <div class="login-form">
            <h2 class="form-title">Register Form</h2>
            
            <?php if (isset($_SESSION["error"])): ?>
                <div class="alert alert-error"><?php echo $_SESSION["error"]; unset($_SESSION["error"]); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION["success"])): ?>
                <div class="alert alert-success"><?php echo $_SESSION["success"]; unset($_SESSION["success"]); ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-control" placeholder="Username" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="Password" required>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Confirm your password" required>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-login">Register</button>
                    <a href="login.php" class="btn btn-register">Login</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>