<?php
session_start();
require 'auth_helper.php';

// RBAC: Require login and admin permission
requireLogin();
requirePermission('view_activity_logs');

// Get current user info for welcome message
$current_user_name = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'User';
$current_user_role = $_SESSION['role_name'] ?? 'Staff';

// Get filter parameters
$filter_user = $_GET['user_id'] ?? '';
$filter_date_from = $_GET['date_from'] ?? '';
$filter_date_to = $_GET['date_to'] ?? '';

// Build query - Only show login activities
$query = "SELECT al.*, u.username 
          FROM activity_logs al 
          JOIN user_tab u ON al.user_id = u.id 
          WHERE al.activity_type = 'login'";
$params = [];

if (!empty($filter_user)) {
    $query .= " AND al.user_id = ?";
    $params[] = $filter_user;
}

if (!empty($filter_date_from)) {
    $query .= " AND DATE(al.created_at) >= ?";
    $params[] = $filter_date_from;
}

if (!empty($filter_date_to)) {
    $query .= " AND DATE(al.created_at) <= ?";
    $params[] = $filter_date_to;
}

$query .= " ORDER BY al.created_at DESC";

// Execute query
require 'db.php';
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all users for filter dropdown
$users_stmt = $pdo->query("SELECT id, username FROM user_tab ORDER BY username");
$users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Activity Log - ESSU Infirmary</title>
    <link rel="stylesheet" href="dashbor.css">
    <style>
        .activity-container {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin: 20px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .activity-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #054d00;
        }

        .activity-title {
            font-family: Jomhuria, serif;
            font-size: 48px;
            color: #054d00;
            margin: 0;
        }

        .filters-container {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            border: 1px solid #dee2e6;
        }

        .filters-row {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: end;
        }

        .filter-group {
            flex: 1;
            min-width: 150px;
        }

        .filter-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #054d00;
        }

        .filter-group select,
        .filter-group input {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ced4da;
            border-radius: 5px;
            font-size: 14px;
        }

        .filter-buttons {
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn-apply {
            background: #054d00;
            color: white;
        }

        .btn-apply:hover {
            background: #0b6305;
        }

        .btn-clear {
            background: #6c757d;
            color: white;
        }

        .btn-clear:hover {
            background: #5a6268;
        }

        .activity-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 14px;
        }

        .activity-table th {
            background: #054d00;
            color: white;
            padding: 12px 15px;
            text-align: left;
            font-weight: 600;
        }

        .activity-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #dee2e6;
        }

        .activity-table tr:hover {
            background: #f8f9fa;
        }

        .activity-table tr:nth-child(even) {
            background: #f8f9fa;
        }

        .activity-table tr:nth-child(even):hover {
            background: #e9ecef;
        }

        .no-activities {
            text-align: center;
            padding: 40px;
            color: #6c757d;
            font-style: italic;
        }

        .login-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
            background: #d4edda;
            color: #155724;
        }

        .user-info {
            font-weight: 600;
            color: #054d00;
        }

        .timestamp {
            color: #6c757d;
            font-size: 13px;
        }

        .login-count {
            background: #054d00;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: bold;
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

        @media (max-width: 768px) {
            .filters-row {
                flex-direction: column;
            }
            
            .filter-group {
                min-width: 100%;
            }
            
            .filter-buttons {
                width: 100%;
                justify-content: space-between;
            }
            
            .activity-table {
                font-size: 12px;
            }
            
            .activity-table th,
            .activity-table td {
                padding: 8px 10px;
            }
        }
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
                    <div class="menu-item active" role="menuitem" onclick="navigateToActivityLog(this)">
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
                <div class="activity-container">
                    <div class="activity-header">
                        <h1 class="activity-title">Login Activity Log</h1>
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <span style="background: #054d00; color: white; padding: 8px 16px; border-radius: 20px; font-size: 14px;">
                                <?= getRoleBadge() ?>
                            </span>
                            <div class="login-count">
                                Total Logins: <?= count($activities) ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Filters -->
                    <div class="filters-container">
                        <form method="GET">
                            <div class="filters-row">
                                <div class="filter-group">
                                    <label for="user_id">User</label>
                                    <select name="user_id" id="user_id">
                                        <option value="">All Users</option>
                                        <?php foreach ($users as $user): ?>
                                            <option value="<?= $user['id'] ?>" <?= $filter_user == $user['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($user['username']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="filter-group">
                                    <label for="date_from">Date From</label>
                                    <input type="date" name="date_from" id="date_from" value="<?= $filter_date_from ?>">
                                </div>
                                
                                <div class="filter-group">
                                    <label for="date_to">Date To</label>
                                    <input type="date" name="date_to" id="date_to" value="<?= $filter_date_to ?>">
                                </div>
                                
                                <div class="filter-buttons">
                                    <button type="submit" class="btn btn-apply">Apply Filters</button>
                                    <a href="activity_log.php" class="btn btn-clear">Clear</a>
                                </div>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Activity Table -->
                    <?php if (count($activities) > 0): ?>
                        <table class="activity-table">
                            <thead>
                                <tr>
                                    <th>Date & Time</th>
                                    <th>User</th>
                                    <th>Activity</th>
                                    <th>Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($activities as $activity): ?>
                                    <tr>
                                        <td class="timestamp">
                                            <?= date('M j, Y g:i A', strtotime($activity['created_at'])) ?>
                                        </td>
                                        <td class="user-info">
                                            <?= htmlspecialchars($activity['username']) ?>
                                        </td>
                                        <td>
                                            <span class="login-badge">
                                                LOGIN
                                            </span>
                                        </td>
                                        <td>
                                            User <strong><?= htmlspecialchars($activity['username']) ?></strong> 
                                            logged into the system
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="no-activities">
                            <p>No login activities found matching your criteria.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <script>
        // Your existing JavaScript functions remain the same
        function navigateToStudent(element) {
            element.classList.add('clicked');
            setTimeout(() => {
                element.classList.remove('clicked');
                window.location.href = 'index.php';
            }, 300);
        }

        function navigateToFaculty(element) {
            element.classList.add('clicked');
            setTimeout(() => {
                element.classList.remove('clicked');
                window.location.href = 'dashfaculty.php';
            }, 300);
        }

        function navigateToMedicalCertificate(element) {
            element.classList.add('clicked');
            setTimeout(() => {
                element.classList.remove('clicked');
                window.location.href = 'medical_cert.php';
            }, 300);
        }

        function logout(element) {
            element.classList.add('clicked');
            setTimeout(() => {
                element.classList.remove('clicked');
                window.location.href = 'logout.php';
            }, 300);
        }
    </script>
</body>
</html>