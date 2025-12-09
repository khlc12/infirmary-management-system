<?php
require 'db.php';

echo "<h1>Admin User Diagnostic</h1>";
echo "<hr>";

try {
    // Check if admin user exists
    $stmt = $pdo->query("SELECT * FROM user_tab WHERE username = 'admin'");
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo "<h2 style='color: green;'>✓ Admin user EXISTS</h2>";
        echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
        echo "<tr><th>Field</th><th>Value</th></tr>";
        echo "<tr><td>ID</td><td>" . $admin['id'] . "</td></tr>";
        echo "<tr><td>Username</td><td>" . $admin['username'] . "</td></tr>";
        echo "<tr><td>Full Name</td><td>" . ($admin['full_name'] ?? 'Not set') . "</td></tr>";
        echo "<tr><td>Role ID</td><td>" . $admin['role_id'] . "</td></tr>";
        echo "<tr><td>Status</td><td>" . $admin['status'] . "</td></tr>";
        echo "<tr><td>Email</td><td>" . ($admin['email'] ?? 'Not set') . "</td></tr>";
        echo "</table>";
        
        echo "<br><h3>Password Test:</h3>";
        // Test password
        if (password_verify('admin123', $admin['password'])) {
            echo "<p style='color: green; font-size: 18px;'><strong>✓ Password 'admin123' is CORRECT</strong></p>";
        } else {
            echo "<p style='color: red; font-size: 18px;'><strong>✗ Password 'admin123' does NOT match</strong></p>";
            echo "<p><strong>Fix:</strong> Click the button below to reset the password</p>";
            echo "<form method='post'>";
            echo "<button type='submit' name='reset_password' style='padding: 10px 20px; background: #dc3545; color: white; border: none; border-radius: 5px; cursor: pointer;'>Reset Password to 'admin123'</button>";
            echo "</form>";
        }
        
        // Check role
        $role_stmt = $pdo->prepare("SELECT * FROM roles WHERE id = ?");
        $role_stmt->execute([$admin['role_id']]);
        $role = $role_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($role) {
            echo "<h3>Role Information:</h3>";
            echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
            echo "<tr><th>Field</th><th>Value</th></tr>";
            echo "<tr><td>Role ID</td><td>" . $role['id'] . "</td></tr>";
            echo "<tr><td>Role Name</td><td>" . $role['role_name'] . "</td></tr>";
            echo "<tr><td>Description</td><td>" . ($role['description'] ?? 'None') . "</td></tr>";
            echo "</table>";
        } else {
            echo "<p style='color: red;'>✗ Role not found! Role ID " . $admin['role_id'] . " doesn't exist.</p>";
        }
        
        // Handle password reset
        if (isset($_POST['reset_password'])) {
            $new_password = password_hash('admin123', PASSWORD_BCRYPT);
            $update = $pdo->prepare("UPDATE user_tab SET password = ? WHERE username = 'admin'");
            $update->execute([$new_password]);
            echo "<p style='color: green; font-weight: bold; font-size: 18px;'>✓ Password has been reset to 'admin123'</p>";
            echo "<p><a href='login.php' style='padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px;'>Go to Login Page</a></p>";
        }
        
    } else {
        echo "<h2 style='color: red;'>✗ Admin user DOES NOT EXIST</h2>";
        echo "<p>The admin user is missing from the database.</p>";
        
        echo "<h3>Create Admin User:</h3>";
        echo "<form method='post'>";
        echo "<button type='submit' name='create_admin' style='padding: 15px 30px; background: #28a745; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 16px;'>Create Admin User Now</button>";
        echo "</form>";
        
        // Handle admin creation
        if (isset($_POST['create_admin'])) {
            // Check if admin role exists
            $role_check = $pdo->query("SELECT id FROM roles WHERE role_name = 'admin' OR id = 1");
            $admin_role = $role_check->fetch(PDO::FETCH_ASSOC);
            
            if (!$admin_role) {
                // Create admin role first
                $pdo->exec("INSERT INTO roles (id, role_name, description) VALUES (1, 'admin', 'System Administrator')");
                $admin_role_id = 1;
                echo "<p style='color: green;'>✓ Created admin role</p>";
            } else {
                $admin_role_id = $admin_role['id'];
                echo "<p style='color: green;'>✓ Admin role exists (ID: $admin_role_id)</p>";
            }
            
            // Create admin user
            $password_hash = password_hash('admin123', PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("
                INSERT INTO user_tab (username, password, role_id, full_name, email, status, created_at) 
                VALUES ('admin', ?, ?, 'System Administrator', 'admin@essu.edu.ph', 'active', NOW())
            ");
            $stmt->execute([$password_hash, $admin_role_id]);
            
            echo "<h3 style='color: green;'>✓ Admin user created successfully!</h3>";
            echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
            echo "<tr><th>Credential</th><th>Value</th></tr>";
            echo "<tr><td>Username</td><td><strong>admin</strong></td></tr>";
            echo "<tr><td>Password</td><td><strong>admin123</strong></td></tr>";
            echo "<tr><td>Role</td><td>Administrator</td></tr>";
            echo "</table>";
            echo "<br>";
            echo "<p><a href='login.php' style='padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px;'>Go to Login Page</a></p>";
        }
    }
    
} catch (Exception $e) {
    echo "<h2 style='color: red;'>Database Error</h2>";
    echo "<p style='color: red;'>" . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<a href='test_setup.php'>← Back to System Test</a>";
?>
