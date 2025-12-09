<?php
session_start();
require 'auth_helper.php';

// Check if confirmation was received
if (isset($_POST['confirm_logout']) && $_POST['confirm_logout'] === 'yes') {
    if (isset($_SESSION['user_id'])) {
        // Log the logout activity
        logActivity($_SESSION['user_id'], 'logout', 'User logged out of the system');
        
        // Clear all session variables
        $_SESSION = array();
        
        // Destroy the session
        session_destroy();
    }

    // Redirect to login page
    header("Location: login.php");
    exit;
} else {
    // Show confirmation page
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Confirm Logout</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                max-width: 500px;
                margin: 100px auto;
                padding: 20px;
                text-align: center;
            }
            .confirmation-box {
                background: #f8f9fa;
                border: 1px solid #dee2e6;
                border-radius: 8px;
                padding: 30px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            }
            .buttons {
                margin-top: 20px;
            }
            .btn {
                padding: 10px 20px;
                margin: 0 10px;
                border: none;
                border-radius: 4px;
                cursor: pointer;
                text-decoration: none;
                display: inline-block;
                font-size: 14px;
            }
            .btn-logout {
                background: #dc3545;
                color: white;
            }
            .btn-cancel {
                background: #6c757d;
                color: white;
            }
            .btn:hover {
                opacity: 0.9;
            }
        </style>
    </head>
    <body>
        <div class="confirmation-box">
            <h2>Confirm Logout</h2>
            <p>Are you sure you want to log out?</p>
            <div class="buttons">
                <form method="post" style="display: inline;">
                    <input type="hidden" name="confirm_logout" value="yes">
                    <button type="submit" class="btn btn-logout">Yes, Logout</button>
                </form>
                <a href="javascript:history.back()" class="btn btn-cancel">Cancel</a>
            </div>
        </div>
    </body>
    </html>
    <?php
}
?>