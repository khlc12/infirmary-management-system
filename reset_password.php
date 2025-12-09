<?php
session_start();
require 'db.php';

if (!isset($_GET["token"])) {
    die("Invalid request.");
}

$token = $_GET["token"];

// Verify token
$stmt = $pdo->prepare("SELECT * FROM users WHERE reset_token = ? AND reset_expires > NOW()");
$stmt->execute([$token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("Invalid or expired reset link.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $password = $_POST["password"];
    $confirm = $_POST["confirm_password"];

    if ($password !== $confirm) {
        $_SESSION["error"] = "Passwords do not match!";
    } else {
        $hashed = password_hash($password, PASSWORD_BCRYPT);

        // Update password and clear token
        $stmt = $pdo->prepare("UPDATE users SET password=?, reset_token=NULL, reset_expires=NULL WHERE id=?");
        $stmt->execute([$hashed, $user["id"]]);

        $_SESSION["success"] = "Password reset successful! You can now login.";
        header("Location: login.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reset Password</title>
</head>
<body>
<h2>Reset Password</h2>
<?php 
if (isset($_SESSION["error"])) { echo "<p style='color:red'>".$_SESSION["error"]."</p>"; unset($_SESSION["error"]); } 
?>
<form method="POST">
    <input type="password" name="password" placeholder="New Password" required><br><br>
    <input type="password" name="confirm_password" placeholder="Confirm Password" required><br><br>
    <button type="submit">Reset Password</button>
</form>
</body>
</html>