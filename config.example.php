<?php
// Copy this file to config.php and fill in your own values.
define('GOOGLE_CLIENT_ID', 'YOUR_CLIENT_ID.apps.googleusercontent.com');
define('SHEET_ID', 'YOUR_SHEET_ID');
define('SHEET_RANGE', 'Sheet1!A:F');
define('SERVICE_ACCOUNT_KEY', __DIR__ . '/private/service-account.json');

function is_https() {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}
function base_url() {
    return (is_https() ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
}

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => is_https(),
]);
session_start();