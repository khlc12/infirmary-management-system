<?php
session_start();
require 'auth_helper.php';
require 'db.php';

// Require login and admin permission
requireLogin();
requirePermission('manage_users');

// Handle form submissions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create_user':
                $username = trim($_POST['username']);
                $password = $_POST['password'];
                $role_id = intval($_POST['role_id']);
                $full_name = trim($_POST['full_name']);
                $email = trim($_POST['email']);
                
                $result = createUser(
                    $username, 
                    $password, 
                    $role_id, 
                    $full_name, 
                    $email, 
                    $_SESSION['user_id']
                );
                
                if ($result['success']) {
                    $message = "User created successfully!";
                    $message_type = 'success';
                } else {
                    $message = $result['message'];
                    $message_type = 'error';
                }
                break;
                
            case 'toggle_status':
                $user_id = intval($_POST['user_id']);
                $current_status = $_POST['current_status'];
                
                if ($current_status === 'active') {
                    $result = deactivateUser($user_id);
                    $message = "User deactivated successfully!";
                } else {
                    $result = activateUser($user_id);
                    $message = "User activated successfully!";
                }
                
                $message_type = $result['success'] ? 'success' : 'error';
                if (!$result['success']) {
                    $message = $result['message'];
                }
                break;
        }
    }
}

// Get all users
try {
    $stmt = $pdo->query("
        SELECT 
            u.id,
            u.username,
            u.full_name,
            u.email,
            u.status,
            u.last_login,
            u.created_at,
            r.role_name,
            creator.username as created_by_username
        FROM user_tab u
        JOIN roles r ON u.role_id = r.id
        LEFT JOIN user_tab creator ON u.created_by = creator.id
        ORDER BY u.created_at DESC
    ");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $users = [];
    $message = "Error loading users: " . $e->getMessage();
    $message_type = 'error';
}

// Get roles for dropdown
try {
    $stmt = $pdo->query("SELECT id, role_name, description FROM roles ORDER BY id");
    $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $roles = [];
}

// Get current user info for welcome message
$current_user_name = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'User';
$current_user_role = $_SESSION['role_name'] ?? 'Staff';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - ESSU Infirmary</title>
    <link rel="stylesheet" href="dashbor.css">
    <style>
        .user-management-container {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin: 20px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #054d00;
        }

        .page-title {
            font-family: Jomhuria, serif;
            font-size: 48px;
            color: #054d00;
            margin: 0;
        }

        .btn-add-user {
            background: #054d00;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }

        .btn-add-user:hover {
            background: #0b6305;
        }

        .message {
            padding: 12px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .users-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .users-table th {
            background: #054d00;
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: 600;
        }

        .users-table td {
            padding: 12px;
            border-bottom: 1px solid #dee2e6;
        }

        .users-table tr:hover {
            background: #f8f9fa;
        }

        .status-badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .role-badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .role-admin {
            background: #dc3545;
            color: white;
        }

        .role-nurse {
            background: #28a745;
            color: white;
        }

        .btn-toggle {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }

        .btn-deactivate {
            background: #ffc107;
            color: #000;
        }

        .btn-activate {
            background: #28a745;
            color: white;
        }

        /* Welcome Message Styles */
        .welcome-container {
            margin-top: auto;
            padding: 20px 15px;
            background: linear-gradient(135deg, #054d00 0%, #0b6305 100%);
            border-radius: 8px;
            margin-left: 15px;
            margin-right: 15px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .welcome-divider {
            width: 100%;
            height: 2px;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            margin: 15px 0;
        }

        .welcome-greeting {
            color: #ffffff;
            font-size: 14px;
            font-weight: 300;
            margin-bottom: 5px;
            opacity: 0.9;
        }

        .welcome-name {
            color: #ffffff;
            font-size: 20px;
            font-weight: 700;
            margin: 5px 0;
            text-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        .welcome-role {
            color: #b8e6b5;
            font-size: 13px;
            font-weight: 500;
            margin-top: 5px;
            padding: 4px 10px;
            background: rgba(255,255,255,0.15);
            border-radius: 12px;
            display: inline-block;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            overflow-y: auto;
        }

        .modal-content {
            background-color: white;
            margin: 50px auto;
            padding: 30px;
            border-radius: 8px;
            width: 90%;
            max-width: 600px;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #054d00;
        }

        .modal-title {
            font-size: 24px;
            color: #054d00;
            margin: 0;
        }

        .close {
            font-size: 28px;
            font-weight: bold;
            color: #999;
            cursor: pointer;
        }

        .close:hover {
            color: #000;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #054d00;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ced4da;
            border-radius: 5px;
            font-size: 14px;
        }

        .form-group small {
            display: block;
            margin-top: 5px;
            color: #6c757d;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .btn-cancel {
            background: #6c757d;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .btn-submit {
            background: #054d00;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .password-strength {
            height: 5px;
            margin-top: 5px;
            border-radius: 3px;
            transition: all 0.3s;
        }

        .strength-weak { background: #dc3545; width: 33%; }
        .strength-medium { background: #ffc107; width: 66%; }
        .strength-strong { background: #28a745; width: 100%; }
    </style>
</head>
<body>
    <div class="main-container">
        <div class="content-wrapper">
            <aside class="sidebar" role="navigation" aria-label="Main navigation">
                <div class="sidebar-content">
                    <img src="image/essu-logo.png" alt="Eastern Samar State University Logo" class="logo" />
                    <h2 class="patient-records-title" style="font-size: 30px !important;">Patient Records</h2>
                    <div class="sidebar-line"></div>
                </div>
                <h3 class="dashboard-title" style="font-size: 27px !important;">Dashboard</h3>
                <nav class="sidebar-menu" role="menu">
                    <div class="menu-item" role="menuitem" onclick="navigateToStudent(this)">
                        <span class="menu-text" style="font-size: 15px !important;">STUDENT</span>
                    </div>
                    <div class="menu-item" role="menuitem" onclick="navigateToFaculty(this)">
                        <span class="menu-text" style="font-size: 15px !important;">FACULTY & STAFF</span>
                    </div>
                    <div class="menu-item" role="menuitem" onclick="navigateToActivityLog(this)">
                        <span class="menu-text" style="font-size: 15px !important;">LOGIN ACTIVITY</span>
                    </div>
                    <div class="menu-item" role="menuitem" onclick="navigateToMedicalCertificate(this)">
                        <span class="menu-text" style="font-size: 15px !important;">MEDICAL CERTIFICATE</span>
                    </div>
                    <?php if (isAdmin()): ?>
                    <div class="menu-item" role="menuitem" onclick="window.location.href='user_management.php'">
                        <span class="menu-text" style="font-size: 15px !important;">USER MANAGEMENT</span>
                    </div>
                    <?php endif; ?>
                    <div class="menu-item" role="menuitem" onclick="logout(this)">
                        <span class="menu-text" style="font-size: 15px !important;">LOGOUT</span>
                    </div>
                </nav>
                
                <!-- Welcome Message at Bottom -->
                <div class="welcome-container">
                    <div class="welcome-greeting">Welcome back,</div>
                    <div class="welcome-name"><?= htmlspecialchars($current_user_name) ?></div>
                    <div class="welcome-role"><?= htmlspecialchars(ucfirst($current_user_role)) ?></div>
                </div>
            </aside>
            
            <main class="main-content">
                <div class="user-management-container">
                    <div class="page-header">
                        <h1 class="page-title">User Management</h1>
                        <button class="btn-add-user" onclick="openAddUserModal()">
                            + Add New User
                        </button>
                    </div>
                    
                    <?php if ($message): ?>
                        <div class="message <?= $message_type ?>">
                            <?= htmlspecialchars($message) ?>
                        </div>
                    <?php endif; ?>
                    
                    <table class="users-table">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Last Login</th>
                                <th>Created By</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?= htmlspecialchars($user['username']) ?></td>
                                    <td><?= htmlspecialchars($user['full_name'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($user['email'] ?? '-') ?></td>
                                    <td>
                                        <span class="role-badge role-<?= strtolower($user['role_name']) ?>">
                                            <?= strtoupper($user['role_name']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?= $user['status'] ?>">
                                            <?= strtoupper($user['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= $user['last_login'] 
                                            ? date('M j, Y g:i A', strtotime($user['last_login'])) 
                                            : 'Never' ?>
                                    </td>
                                    <td><?= htmlspecialchars($user['created_by_username'] ?? 'System') ?></td>
                                    <td>
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                <input type="hidden" name="current_status" value="<?= $user['status'] ?>">
                                                <button type="submit" 
                                                        class="btn-toggle <?= $user['status'] === 'active' ? 'btn-deactivate' : 'btn-activate' ?>"
                                                        onclick="return confirm('Are you sure?')">
                                                    <?= $user['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <em style="color: #6c757d;">Current User</em>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </main>
        </div>
    </div>

    <!-- Add User Modal -->
    <div id="addUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Add New User</h2>
                <span class="close" onclick="closeAddUserModal()">&times;</span>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="create_user">
                
                <div class="form-group">
                    <label for="username">Username *</label>
                    <input type="text" id="username" name="username" required>
                    <small>Lowercase letters and numbers only, 4-20 characters</small>
                </div>
                
                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email">
                </div>
                
                <div class="form-group">
                    <label for="role_id">Role *</label>
                    <select id="role_id" name="role_id" required>
                        <option value="">-- Select Role --</option>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?= $role['id'] ?>">
                                <?= htmlspecialchars(ucfirst($role['role_name'])) ?> 
                                - <?= htmlspecialchars($role['description']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           required 
                           minlength="8"
                           onkeyup="checkPasswordStrength()">
                    <div id="passwordStrength" class="password-strength"></div>
                    <small>Minimum 8 characters, include uppercase, lowercase, and numbers</small>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="closeAddUserModal()">Cancel</button>
                    <button type="submit" class="btn-submit">Create User</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddUserModal() {
            document.getElementById('addUserModal').style.display = 'block';
        }

        function closeAddUserModal() {
            document.getElementById('addUserModal').style.display = 'none';
        }

        function checkPasswordStrength() {
            const password = document.getElementById('password').value;
            const strengthBar = document.getElementById('passwordStrength');
            
            let strength = 0;
            if (password.length >= 8) strength++;
            if (password.match(/[a-z]/)) strength++;
            if (password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;
            
            strengthBar.className = 'password-strength';
            if (strength <= 2) {
                strengthBar.classList.add('strength-weak');
            } else if (strength <= 4) {
                strengthBar.classList.add('strength-medium');
            } else {
                strengthBar.classList.add('strength-strong');
            }
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('addUserModal');
            if (event.target == modal) {
                closeAddUserModal();
            }
        }

        function navigateToStudent(element) {
            window.location.href = 'index.php';
        }

        function navigateToFaculty(element) {
            window.location.href = 'dashfaculty.php';
        }

        function navigateToActivityLog(element) {
            window.location.href = 'activity_log.php';
        }

        function navigateToMedicalCertificate(element) {
            window.location.href = 'medical_cert.php';
        }

        function logout(element) {
            window.location.href = 'logout.php';
        }
    </script>
</body>
</html>