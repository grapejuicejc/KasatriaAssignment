<?php
require 'config.php';

//CHECKS GOOGLE TOKEN

function fail($msg) {
    header('Location: index.php?error=' . urlencode($msg));
    exit;
}

// 1. CSRF check: Google sends the same token in a cookie and in the POST body.
$csrfCookie = $_COOKIE['g_csrf_token'] ?? '';
$csrfPost   = $_POST['g_csrf_token'] ?? '';
if (!$csrfCookie || $csrfCookie !== $csrfPost) {
    fail('Invalid sign-in request. Please try again.');
}

// 2. The ID token from Google.
$idToken = $_POST['credential'] ?? '';
if (!$idToken) {
    fail('No credential received from Google.');
}

// 3. Ask Google to verify the token.
$ch = curl_init('https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($idToken));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$response = curl_exec($ch);
$status   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($response === false) {
    fail('Could not reach Google: ' . $curlErr);
}
$payload = json_decode($response, true);
if ($status !== 200 || !$payload) {
    fail('Google could not verify your sign-in.');
}

// 4. Make sure the token was issued for THIS app and is still valid.
if (($payload['aud'] ?? '') !== GOOGLE_CLIENT_ID) fail('Token was not issued for this app.');
if (!in_array($payload['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)) fail('Invalid token issuer.');
if (($payload['exp'] ?? 0) < time()) fail('Sign-in expired. Please try again.');
if (($payload['email_verified'] ?? '') !== 'true') fail('Your Google email is not verified.');

// 5. Signed in: save the user in the session.
session_regenerate_id(true);
$_SESSION['user'] = [
    'id'      => $payload['sub'],
    'email'   => $payload['email'],
    'name'    => $payload['name'] ?? $payload['email'],
    'picture' => $payload['picture'] ?? '',
];

header('Location: table.php');
exit;