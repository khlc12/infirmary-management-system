<?php
session_start();
require 'db.php';
require 'auth_helper.php';
require 'oauth_config.php';

function failAndRedirect($message) {
    $_SESSION['error'] = $message;
    header('Location: login.php?error=oauth_failed');
    exit;
}

if (empty($_GET['code']) || empty($_GET['state'])) {
    failAndRedirect('Missing authorization response from provider.');
}

if (!isset($_SESSION['oauth_state']) || $_GET['state'] !== $_SESSION['oauth_state']) {
    failAndRedirect('Invalid state parameter.');
}

unset($_SESSION['oauth_state']);

$code = $_GET['code'];
$providerBase = rtrim($oauthConfig['provider_url'], '/');
$tokenUrl = $providerBase . '/oauth/token';
$userinfoUrl = $providerBase . '/oauth/userinfo';

// Exchange authorization code for token
$tokenPayload = http_build_query([
    'grant_type'    => 'authorization_code',
    'client_id'     => $oauthConfig['client_id'],
    'client_secret' => $oauthConfig['client_secret'],
    'code'          => $code,
    'redirect_uri'  => $oauthConfig['redirect_uri'],
]);

$tokenCh = curl_init($tokenUrl);
$tokenCurlOpts = [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $tokenPayload,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ['Accept: application/json'],
    CURLOPT_SSL_VERIFYPEER => $oauthConfig['verify_ssl'],
    CURLOPT_SSL_VERIFYHOST => $oauthConfig['verify_ssl'] ? 2 : 0,
];
if (!empty($oauthConfig['ca_bundle']) && file_exists($oauthConfig['ca_bundle'])) {
    $tokenCurlOpts[CURLOPT_CAINFO] = $oauthConfig['ca_bundle'];
}
curl_setopt_array($tokenCh, $tokenCurlOpts);
$tokenResponse = curl_exec($tokenCh);
$tokenError    = curl_error($tokenCh);
curl_close($tokenCh);

if ($tokenResponse === false) {
    failAndRedirect('Token request failed: ' . $tokenError);
}

$tokenData = json_decode($tokenResponse, true);
if (!$tokenData || empty($tokenData['access_token'])) {
    failAndRedirect('Invalid token response from provider.');
}

// Fetch user info
$userCh = curl_init($userinfoUrl);
$userCurlOpts = [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => [
        'Accept: application/json',
        'Authorization: Bearer ' . $tokenData['access_token'],
    ],
    CURLOPT_SSL_VERIFYPEER => $oauthConfig['verify_ssl'],
    CURLOPT_SSL_VERIFYHOST => $oauthConfig['verify_ssl'] ? 2 : 0,
];
if (!empty($oauthConfig['ca_bundle']) && file_exists($oauthConfig['ca_bundle'])) {
    $userCurlOpts[CURLOPT_CAINFO] = $oauthConfig['ca_bundle'];
}
curl_setopt_array($userCh, $userCurlOpts);
$userResponse = curl_exec($userCh);
$userError    = curl_error($userCh);
curl_close($userCh);

if ($userResponse === false) {
    failAndRedirect('User info request failed: ' . $userError);
}

$userInfo = json_decode($userResponse, true);
// Debug: log the raw userinfo payload for inspection (remove in production)
error_log('[SSO userinfo] ' . json_encode($userInfo));

// Department-based access control
$department = $userInfo['department'] ?? null;
$allowedDepartments = $oauthConfig['allowed_departments'] ?? [];

function departmentAllowed($department, $allowedDepartments) {
    $deptLower = strtolower(trim($department));
    $allowedLower = array_map(function ($d) { return strtolower(trim($d)); }, $allowedDepartments);
    foreach ($allowedLower as $allowed) {
        if ($deptLower === $allowed) {
            return true;
        }
        // Allow substring matches for variations like "Infirmary Office"
        if (strpos($deptLower, $allowed) !== false || strpos($allowed, $deptLower) !== false) {
            return true;
        }
    }
    return false;
}

if (empty($department)) {
    failAndRedirect('Your account has no department and cannot access this system.');
}
if (!empty($allowedDepartments) && !departmentAllowed($department, $allowedDepartments)) {
    failAndRedirect('Access denied: your department is not authorized for this system.');
}
if (!$userInfo || empty($userInfo['email']) && empty($userInfo['sub'])) {
    failAndRedirect('Invalid user info returned by provider.');
}

// Get a safe default role ID (prefers 'nurse' or 'user'; otherwise first available)
function getDefaultRoleId(PDO $pdo) {
    $preferred = ['nurse', 'user'];
    foreach ($preferred as $name) {
        $stmt = $pdo->prepare('SELECT id FROM roles WHERE LOWER(role_name) = LOWER(?) LIMIT 1');
        $stmt->execute([$name]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return (int) $row['id'];
        }
    }
    $stmt = $pdo->query('SELECT id FROM roles ORDER BY id ASC LIMIT 1');
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? (int) $row['id'] : null;
}

function getRoleIdByName(PDO $pdo, $name) {
    $stmt = $pdo->prepare('SELECT id FROM roles WHERE LOWER(role_name) = LOWER(?) LIMIT 1');
    $stmt->execute([$name]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? (int) $row['id'] : null;
}

function getRoleNameById(PDO $pdo, $id) {
    $stmt = $pdo->prepare('SELECT role_name FROM roles WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? $row['role_name'] : null;
}

// Map provider roles and position to local role_id (fall back to existing user role or default)
function mapRoleId(PDO $pdo, $providerRoles, $position = null, $existingRoleId = null) {
    $positionLower = strtolower(trim($position ?? ''));

    // Position-based overrides
    if ($positionLower !== '') {
        if (strpos($positionLower, 'doctor') !== false) {
            $roleId = getRoleIdByName($pdo, 'admin');
            if (!$roleId) {
                failAndRedirect('Required role "admin" is not configured in the system.');
            }
            return $roleId;
        }
        if (strpos($positionLower, 'nurse') !== false) {
            $roleId = getRoleIdByName($pdo, 'nurse');
            if (!$roleId) {
                failAndRedirect('Required role "nurse" is not configured in the system.');
            }
            return $roleId;
        }
    }

    if (!empty($providerRoles) && !is_array($providerRoles)) {
        $providerRoles = [$providerRoles];
    }

    if (!empty($providerRoles)) {
        foreach ($providerRoles as $roleName) {
            $stmt = $pdo->prepare('SELECT id FROM roles WHERE LOWER(role_name) = LOWER(?) LIMIT 1');
            $stmt->execute([$roleName]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return (int) $row['id'];
            }
        }
    }

    if ($existingRoleId) {
        return (int) $existingRoleId;
    }

    return getDefaultRoleId($pdo);
}

$email = $userInfo['email'] ?? null;
$usernameFromEmail = $email ? explode('@', $email)[0] : null;
$username = $userInfo['employee_number'] ?? $usernameFromEmail ?? ($userInfo['sub'] ?? null);
$fullName = $userInfo['name'] ?? $username ?? 'SSO User';
$providerRoles = $userInfo['roles'] ?? $userInfo['role'] ?? [];
$position = $userInfo['position'] ?? null;

if (!$username) {
    failAndRedirect('Could not derive username from SSO profile.');
}

// Look up existing user by email first, then username
$stmt = $pdo->prepare("
    SELECT u.*, r.role_name 
    FROM user_tab u
    JOIN roles r ON u.role_id = r.id
    WHERE u.email = ? OR u.username = ?
    LIMIT 1
");
$stmt->execute([$email, $username]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

try {
    $roleId = mapRoleId($pdo, $providerRoles, $position, $user['role_id'] ?? null);
    if (!$roleId) {
        failAndRedirect('No roles are configured in the system. Please create at least one role.');
    }

    if ($user) {
        if ($user['status'] !== 'active') {
            failAndRedirect('Your account is inactive. Please contact an administrator.');
        }
        // Update role if it differs from mapped role
        if ($roleId && $roleId !== (int) $user['role_id']) {
            $update = $pdo->prepare('UPDATE user_tab SET role_id = ? WHERE id = ?');
            $update->execute([$roleId, $user['id']]);
            $user['role_id'] = $roleId;
            $user['role_name'] = getRoleNameById($pdo, $roleId) ?? $user['role_name'];
        }
        // Sync name/email if changed
        $update = $pdo->prepare('UPDATE user_tab SET full_name = ?, email = ? WHERE id = ?');
        $update->execute([$fullName, $email, $user['id']]);
    } else {
        // Create user record for SSO login
        $insert = $pdo->prepare("
            INSERT INTO user_tab (username, password, role_id, full_name, email, status, created_at)
            VALUES (?, ?, ?, ?, ?, 'active', NOW())
        ");
        $randomPassword = bin2hex(random_bytes(16));
        $insert->execute([
            $username,
            password_hash($randomPassword, PASSWORD_BCRYPT),
            $roleId,
            $fullName,
            $email,
        ]);
        $userId = $pdo->lastInsertId();
        $roleRow = getRoleNameById($pdo, $roleId);
        $user = [
            'id'        => $userId,
            'username'  => $username,
            'role_id'   => $roleId,
            'role_name' => $roleRow ?: 'user',
            'full_name' => $fullName,
            'email'     => $email,
            'status'    => 'active',
        ];
    }

    // Refresh role_name if missing after updates
    if (empty($user['role_name'])) {
        $roleRow = getRoleNameById($pdo, $user['role_id']);
        $user['role_name'] = $roleRow ?: 'user';
    }

    // Set session variables (mirror password login flow)
    $_SESSION['user_id']    = $user['id'];
    $_SESSION['username']   = $user['username'];
    $_SESSION['role_id']    = $user['role_id'];
    $_SESSION['role_name']  = $user['role_name'];
    $_SESSION['full_name']  = $user['full_name'] ?? $user['username'];
    $_SESSION['last_activity'] = time();

    updateLastLogin($user['id']);
    logActivity($user['id'], 'login', 'User logged into the system via SSO as ' . $user['role_name']);

    $redirect = $_SESSION['redirect_after_login'] ?? 'index.php';
    unset($_SESSION['redirect_after_login']);
    $_SESSION['success'] = 'Welcome, ' . htmlspecialchars($_SESSION['full_name']);
    header('Location: ' . $redirect);
    exit;
} catch (Exception $e) {
    failAndRedirect('SSO login failed: ' . $e->getMessage());
}
