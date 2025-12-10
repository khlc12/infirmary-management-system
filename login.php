<?php
session_start();
require 'db.php';
require 'auth_helper.php';

// Prevent logged-in users from accessing login page
preventAuthPages();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = isset($_POST["username"]) ? trim($_POST["username"]) : '';
    $password = isset($_POST["password"]) ? $_POST["password"] : '';

    if (empty($username) || empty($password)) {
        $_SESSION["error"] = "Please enter both username and password!";
    } else {
        try {
            // Get user with role information
            $stmt = $pdo->prepare("
                SELECT u.*, r.role_name 
                FROM user_tab u 
                JOIN roles r ON u.role_id = r.id 
                WHERE u.username = ?
            ");
            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                // Check if account is active
                if ($user["status"] !== 'active') {
                    $_SESSION["error"] = "Your account has been deactivated. Please contact the administrator.";
                } 
                // Verify password
                else if (password_verify($password, $user["password"])) {
                    // Set session variables
                    $_SESSION["user_id"] = $user["id"];
                    $_SESSION["username"] = $user["username"];
                    $_SESSION["role_id"] = $user["role_id"];
                    $_SESSION["role_name"] = $user["role_name"];
                    $_SESSION["full_name"] = $user["full_name"] ?? $user["username"];
                    $_SESSION['last_activity'] = time();
                    
                    // Update last login timestamp
                    updateLastLogin($user["id"]);
                    
                    // Log the login activity
                    logActivity(
                        $user["id"], 
                        'login', 
                        'User logged into the system as ' . $user["role_name"]
                    );
                    
                    // Set success message
                    $_SESSION["success"] = "Welcome back, " . ($user["full_name"] ?? $user["username"]) . "!";
                    
                    // Check if there's a redirect URL stored
                    $redirect = isset($_SESSION['redirect_after_login']) 
                        ? $_SESSION['redirect_after_login'] 
                        : 'index.php';
                    unset($_SESSION['redirect_after_login']);
                    
                    header("Location: " . $redirect);
                    exit;
                } else {
                    $_SESSION["error"] = "Invalid Username or Password!";
                    
                    // Log failed login attempt
                    if ($user) {
                        logActivity(
                            $user["id"], 
                            'login_failed', 
                            'Failed login attempt for username: ' . $username
                        );
                    }
                }
            } else {
                $_SESSION["error"] = "Invalid Username or Password!";
            }
        } catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            $_SESSION["error"] = "An error occurred. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login - ESSU Infirmary</title>
    <link rel="stylesheet" href="loginreg.css">
    <style>
        .role-notice {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 4px;
            font-size: 14px;
            color: #1565c0;
        }
        
        .role-notice strong {
            display: block;
            margin-bottom: 5px;
        }
        
        .default-credentials {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 12px;
            margin-top: 20px;
            border-radius: 4px;
            font-size: 13px;
            color: #856404;
        }
        
        .default-credentials strong {
            color: #dc3545;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <div class="header">
            <div class="brand">Infirmary Records</div>
            <div class="tagline">Eastern Samar State University</div>
        </div>
        
        <div class="login-form">
            <h2 class="form-title">Staff Login</h2>
            
            <?php if (isset($_SESSION["error"])): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($_SESSION["error"]); unset($_SESSION["error"]); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION["success"])): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($_SESSION["success"]); unset($_SESSION["success"]); ?>
                </div>
            <?php endif; ?>
            
            <div class="role-notice">
                <strong>🏥 Staff Access Only</strong>
                This system is for authorized healthcare staff only (Doctors/Admins and Nurses).
            </div>
            
            <form method="POST" autocomplete="off">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" 
                           id="username" 
                           name="username" 
                           class="form-control" 
                           placeholder="Enter your username" 
                           autocomplete="username"
                           required 
                           autofocus>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           class="form-control" 
                           placeholder="Enter your password" 
                           autocomplete="current-password"
                           required>
                </div>
                
                <div class="remember-me">
                    <input type="checkbox" id="remember" name="remember">
                    <label for="remember">Remember me</label>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-login">Login</button>
                </div>
            </form>
            
            <div style="text-align: center; margin-top: 12px;">
                <a href="oauth_redirect.php" class="btn btn-register" style="display: inline-block;">
                    Login with HR System SSO
                </a>
            </div>
            
            <!-- REMOVE THIS IN PRODUCTION - Only for initial setup -->
            <div class="default-credentials">
                <strong>⚠️ FIRST TIME SETUP ONLY:</strong><br>
                Default Admin: <code>admin</code> / <code>admin123</code><br>
                <small>Change this password immediately after first login!</small>
            </div>
        </div>
    </div>
    
    <script>
        // Prevent back button after login
        window.onload = function() {
            if (window.history && window.history.pushState) {
                window.history.pushState('forward', null, window.location.pathname);
                window.onpopstate = function() {
                    window.history.pushState('forward', null, window.location.pathname);
                };
            }
        };
    </script>
</body>
</html>
