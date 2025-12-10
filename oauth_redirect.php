<?php
session_start();
require 'db.php';
require 'auth_helper.php';
require 'oauth_config.php';

// Basic validation of configuration
if (empty($oauthConfig['client_id']) || empty($oauthConfig['redirect_uri']) || empty($oauthConfig['provider_url'])) {
    die('OAuth is not configured. Please set OAUTH_CLIENT_ID, OAUTH_CLIENT_SECRET, OAUTH_PROVIDER_URL, and OAUTH_REDIRECT_URI.');
}

$state = bin2hex(random_bytes(16));
$_SESSION['oauth_state'] = $state;

$params = [
    'client_id'     => $oauthConfig['client_id'],
    'redirect_uri'  => $oauthConfig['redirect_uri'],
    'response_type' => 'code',
    'scope'         => $oauthConfig['scopes'],
    'state'         => $state,
];

$authorizeUrl = rtrim($oauthConfig['provider_url'], '/') . '/oauth/authorize?' . http_build_query($params);

header('Location: ' . $authorizeUrl);
exit;
