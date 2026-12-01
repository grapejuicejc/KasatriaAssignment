<?php
require 'config.php';
header('Content-Type: application/json; charset=utf-8');

function respond($code, $data) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

// Only signed-in users can get the data.
if (!isset($_SESSION['user'])) {
    respond(401, ['error' => 'Not signed in']);
}

function base64url($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function http_request($url, $postFields = null, $headers = []) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    if ($postFields !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
    }
    $body   = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err    = curl_error($ch);
    curl_close($ch);
    if ($body === false) {
        respond(502, ['error' => 'Network error: ' . $err]);
    }
    return [$status, json_decode($body, true)];
}

// Get an access token for the service account.
// Tokens last 1 hour, so it's cached in the session and reused.
function get_access_token() {
    if (!empty($_SESSION['sa_token']) && $_SESSION['sa_token_exp'] > time() + 60) {
        return $_SESSION['sa_token'];
    }

    if (!is_readable(SERVICE_ACCOUNT_KEY)) {
        respond(500, ['error' => 'Service account key file not found']);
    }
    $key = json_decode(file_get_contents(SERVICE_ACCOUNT_KEY), true);

    // Build and sign a JWT (RS256) to exchange for an access token.
    $now = time();
    $header = ['alg' => 'RS256', 'typ' => 'JWT'];
    $claims = [
        'iss'   => $key['client_email'],
        'scope' => 'https://www.googleapis.com/auth/spreadsheets.readonly',
        'aud'   => 'https://oauth2.googleapis.com/token',
        'iat'   => $now,
        'exp'   => $now + 3600,
    ];
    $unsigned = base64url(json_encode($header)) . '.' . base64url(json_encode($claims));

    $privateKey = openssl_pkey_get_private($key['private_key']);
    if (!$privateKey || !openssl_sign($unsigned, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
        respond(500, ['error' => 'Could not sign the token request']);
    }
    $jwt = $unsigned . '.' . base64url($signature);

    [$status, $json] = http_request(
        'https://oauth2.googleapis.com/token',
        http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion'  => $jwt,
        ]),
        ['Content-Type: application/x-www-form-urlencoded']
    );
    if ($status !== 200 || empty($json['access_token'])) {
        respond(502, ['error' => 'Could not get access token', 'details' => $json]);
    }

    $_SESSION['sa_token']     = $json['access_token'];
    $_SESSION['sa_token_exp'] = $now + ($json['expires_in'] ?? 3600);
    return $json['access_token'];
}

// Read the sheet.
$token = get_access_token();
$url = 'https://sheets.googleapis.com/v4/spreadsheets/' . SHEET_ID
     . '/values/' . rawurlencode(SHEET_RANGE);

[$status, $json] = http_request($url, null, ['Authorization: Bearer ' . $token]);
if ($status !== 200) {
    respond(502, ['error' => $json['error']['message'] ?? 'Could not read the sheet']);
}

$rows = $json['values'] ?? [];
if (count($rows) < 2) {
    respond(200, []);
}

// Match columns by header name (so column order in the sheet doesn't matter).
$header = array_map(fn($h) => strtolower(trim($h)), array_shift($rows));
$col = fn($name) => array_search($name, $header, true);
$iName = $col('name');  $iPhoto = $col('photo');       $iAge = $col('age');
$iCountry = $col('country'); $iInterest = $col('interest'); $iWorth = $col('net worth');

if ($iName === false || $iWorth === false) {
    respond(500, ['error' => 'Sheet is missing the Name or Net Worth column']);
}

$people = [];
foreach ($rows as $r) {
    $name = trim($r[$iName] ?? '');
    if ($name === '') continue;

    $worthText = $r[$iWorth] ?? '0';
    $people[] = [
        'name'      => $name,
        'photo'     => $iPhoto    !== false ? ($r[$iPhoto] ?? '')    : '',
        'age'       => $iAge      !== false ? (int)($r[$iAge] ?? 0)  : 0,
        'country'   => $iCountry  !== false ? ($r[$iCountry] ?? '')  : '',
        'interest'  => $iInterest !== false ? ($r[$iInterest] ?? '') : '',
        'netWorth'  => (float) preg_replace('/[^0-9.\-]/', '', $worthText),
        'netWorthText' => $worthText,
    ];
}

respond(200, $people);