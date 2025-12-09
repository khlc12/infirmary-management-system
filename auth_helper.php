<?php
// Include guard to prevent double-loading
if (!function_exists('isLoggedIn')) {

require_once 'db.php';

// ==========================================
// SESSION MANAGEMENT
// ==========================================

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && 
           isset($_SESSION['role_id']) && 
           !empty($_SESSION['user_id']);
}

// Require login - redirect to login page if not authenticated
function requireLogin() {
    if (!isLoggedIn()) {
        // Store the requested page to redirect after login
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        
        // Redirect to login page
        header("Location: login.php");
        exit;
    }
}

// Prevent logged-in users from accessing login/signup pages
function preventAuthPages() {
    if (isLoggedIn()) {
        header("Location: index.php");
        exit;
    }
}

// Get current user data with role information
function getCurrentUser() {
    global $pdo;
    
    if (!isLoggedIn()) {
        return null;
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                u.id, 
                u.username, 
                u.full_name,
                u.email,
                u.role_id,
                u.status,
                u.last_login,
                u.created_at,
                r.role_name,
                r.description as role_description
            FROM user_tab u
            JOIN roles r ON u.role_id = r.id
            WHERE u.id = ? AND u.status = 'active'
        ");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Get current user error: " . $e->getMessage());
        return null;
    }
}

// ==========================================
// ROLE CHECKING FUNCTIONS
// ==========================================

function isAdmin() {
    return isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1;
}

function isNurse() {
    return isset($_SESSION['role_id']) && $_SESSION['role_id'] == 2;
}

function getRoleName() {
    return $_SESSION['role_name'] ?? 'Unknown';
}

// ==========================================
// PERMISSION CHECKING FUNCTIONS
// ==========================================

// Check if user has a specific permission
function hasPermission($permission_name) {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role_id'])) {
        return false;
    }
    
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as has_permission
            FROM role_permissions rp
            JOIN permissions p ON rp.permission_id = p.id
            WHERE rp.role_id = ? AND p.permission_name = ?
        ");
        $stmt->execute([$_SESSION['role_id'], $permission_name]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result['has_permission'] > 0;
    } catch (PDOException $e) {
        error_log("Permission check error: " . $e->getMessage());
        return false;
    }
}

// Require a specific permission or redirect
function requirePermission($permission_name, $redirect = 'index.php') {
    if (!hasPermission($permission_name)) {
        $_SESSION['error'] = "Access Denied: You don't have permission to perform this action.";
        
        // Log unauthorized access attempt
        if (isset($_SESSION['user_id'])) {
            logActivity(
                $_SESSION['user_id'], 
                'unauthorized_access', 
                "Attempted to access: $permission_name"
            );
        }
        
        header("Location: " . $redirect);
        exit;
    }
}

// Check multiple permissions (user needs ALL of them)
function hasAllPermissions($permission_names) {
    foreach ($permission_names as $permission) {
        if (!hasPermission($permission)) {
            return false;
        }
    }
    return true;
}

// Check multiple permissions (user needs ANY of them)
function hasAnyPermission($permission_names) {
    foreach ($permission_names as $permission) {
        if (hasPermission($permission)) {
            return true;
        }
    }
    return false;
}

// Get all permissions for current user
function getUserPermissions() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role_id'])) {
        return [];
    }
    
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT p.permission_name, p.description
            FROM role_permissions rp
            JOIN permissions p ON rp.permission_id = p.id
            WHERE rp.role_id = ?
            ORDER BY p.permission_name
        ");
        $stmt->execute([$_SESSION['role_id']]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Get user permissions error: " . $e->getMessage());
        return [];
    }
}

// ==========================================
// SPECIALIZED PERMISSION CHECKS
// ==========================================

function canDelete() {
    return isAdmin(); // Only admins can delete
}

function canManageUsers() {
    return hasPermission('manage_users');
}

function canViewLogs() {
    return hasPermission('view_activity_logs');
}

function canExportReports() {
    return hasPermission('export_reports');
}

function canIssueCertificates() {
    return hasPermission('issue_certificates');
}

function canDeleteRecords() {
    return hasPermission('delete_medical_records') || 
           hasPermission('delete_dental_records');
}

// ==========================================
// ACTIVITY LOGGING (ENHANCED)
// ==========================================

function logActivity($user_id, $activity_type, $description, $target_type = null, $target_id = null) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs 
            (user_id, activity_type, description, target_type, target_id, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $user_id,
            $activity_type,
            $description,
            $target_type,
            $target_id
        ]);
        
        return true;
    } catch (PDOException $e) {
        error_log("Activity log error: " . $e->getMessage());
        return false;
    }
}

// Log with automatic user detection
function logUserActivity($activity_type, $description, $target_type = null, $target_id = null) {
    if (isset($_SESSION['user_id'])) {
        return logActivity(
            $_SESSION['user_id'], 
            $activity_type, 
            $description, 
            $target_type, 
            $target_id
        );
    }
    return false;
}

// ==========================================
// SESSION SECURITY
// ==========================================

// Update last activity time
function updateLastActivity() {
    $_SESSION['last_activity'] = time();
}

// Check session timeout (30 minutes default)
function checkSessionTimeout($timeout = 1800) {
    if (isset($_SESSION['last_activity']) && 
        (time() - $_SESSION['last_activity'] > $timeout)) {
        
        // Log timeout
        if (isset($_SESSION['user_id'])) {
            logActivity(
                $_SESSION['user_id'], 
                'session_timeout', 
                'Session expired due to inactivity'
            );
        }
        
        // Destroy session
        session_unset();
        session_destroy();
        
        $_SESSION['error'] = 'Your session has expired. Please login again.';
        header('Location: login.php');
        exit;
    }
    
    updateLastActivity();
}

// Update last login timestamp
function updateLastLogin($user_id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("UPDATE user_tab SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$user_id]);
        return true;
    } catch (PDOException $e) {
        error_log("Update last login error: " . $e->getMessage());
        return false;
    }
}

// ==========================================
// USER MANAGEMENT (ADMIN ONLY)
// ==========================================

function createUser($username, $password, $role_id, $full_name, $email, $created_by) {
    global $pdo;
    
    // Only admins can create users
    if (!isAdmin()) {
        return ['success' => false, 'message' => 'Permission denied'];
    }
    
    try {
        // Check if username exists
        $stmt = $pdo->prepare("SELECT id FROM user_tab WHERE username = ?");
        $stmt->execute([$username]);
        
        if ($stmt->rowCount() > 0) {
            return ['success' => false, 'message' => 'Username already exists'];
        }
        
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        
        // Insert user
        $stmt = $pdo->prepare("
            INSERT INTO user_tab 
            (username, password, role_id, full_name, email, status, created_by) 
            VALUES (?, ?, ?, ?, ?, 'active', ?)
        ");
        
        $stmt->execute([
            $username,
            $hashedPassword,
            $role_id,
            $full_name,
            $email,
            $created_by
        ]);
        
        $new_user_id = $pdo->lastInsertId();
        
        // Log user creation
        logActivity(
            $created_by, 
            'user_created', 
            "Created new user: $username ($full_name)",
            'user',
            $new_user_id
        );
        
        return ['success' => true, 'user_id' => $new_user_id];
        
    } catch (PDOException $e) {
        error_log("Create user error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

function deactivateUser($user_id) {
    global $pdo;
    
    if (!isAdmin()) {
        return ['success' => false, 'message' => 'Permission denied'];
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE user_tab SET status = 'inactive' WHERE id = ?");
        $stmt->execute([$user_id]);
        
        logUserActivity(
            'user_deactivated', 
            "Deactivated user ID: $user_id",
            'user',
            $user_id
        );
        
        return ['success' => true];
    } catch (PDOException $e) {
        error_log("Deactivate user error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Database error'];
    }
}

function activateUser($user_id) {
    global $pdo;
    
    if (!isAdmin()) {
        return ['success' => false, 'message' => 'Permission denied'];
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE user_tab SET status = 'active' WHERE id = ?");
        $stmt->execute([$user_id]);
        
        logUserActivity(
            'user_activated', 
            "Activated user ID: $user_id",
            'user',
            $user_id
        );
        
        return ['success' => true];
    } catch (PDOException $e) {
        error_log("Activate user error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Database error'];
    }
}

// ==========================================
// HELPER FUNCTIONS
// ==========================================

// Display role badge HTML
function getRoleBadge($role_name = null) {
    $role = $role_name ?? getRoleName();
    
    $badges = [
        'admin' => '<span style="background: #dc3545; color: white; padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: 600;">ADMIN</span>',
        'nurse' => '<span style="background: #28a745; color: white; padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: 600;">NURSE</span>'
    ];
    
    return $badges[strtolower($role)] ?? '<span style="background: #6c757d; color: white; padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: 600;">USER</span>';
}

// Get welcome message based on role
function getWelcomeMessage() {
    $user = getCurrentUser();
    if (!$user) return 'Welcome';
    
    $name = $user['full_name'] ?? $user['username'];
    $role = $user['role_name'];
    
    return "Welcome, " . htmlspecialchars($name) . " (" . ucfirst($role) . ")";
}

} // End of include guard
?>