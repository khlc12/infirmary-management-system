<?php
/**
 * OAuth client configuration for HR System SSO integration.
 * Fill these with the values provided by the SSO provider.
 */
$oauthConfig = [
    // Base URL of the OAuth provider, e.g. https://hr-production-eaf1.up.railway.app
    'provider_url'   => getenv('OAUTH_PROVIDER_URL') ?: 'https://hr-production-eaf1.up.railway.app',
    // Client credentials issued by the provider
    'client_id'      => getenv('OAUTH_CLIENT_ID') ?: '019b0446-574a-7085-b36b-e721908ec91d',
    'client_secret'  => getenv('OAUTH_CLIENT_SECRET') ?: 'Ik3PixMwUeaj6TS642x6SS4AwM1QXduXQ0ayEM0P',
    // Redirect URI registered with the provider (must match exactly)
    'redirect_uri'   => getenv('OAUTH_REDIRECT_URI') ?: 'http://localhost:8000/oauth_callback.php',
    // Requested scopes
    'scopes'         => 'openid profile email',
    // CA bundle location for TLS verification; override with OAUTH_CA_BUNDLE if needed
    // Local copy included at certs/ca-certificates.crt for environments without system CAs (e.g., Windows PHP)
    'ca_bundle'      => getenv('OAUTH_CA_BUNDLE') ?: __DIR__ . '/certs/ca-certificates.crt',
    // Allow toggling verification via env (default secure)
    'verify_ssl'     => getenv('OAUTH_VERIFY_SSL') !== '0',
    // Allowed departments for SSO access (comma-separated via OAUTH_ALLOWED_DEPARTMENTS)
    // Defaults include common infirmary labels; adjust as needed.
    'allowed_departments' => array_filter(array_map('trim', explode(',', getenv('OAUTH_ALLOWED_DEPARTMENTS') ?: 'Infirmary,Infirmary Office,Clinic,Health Services'))),
];
