<?php
require 'config.php';

// Already signed in? Go straight to the table.
if (isset($_SESSION['user'])) {
    header('Location: table.php');
    exit;
}

$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in – 3D People Table</title>
    <link rel="stylesheet" href="styles.css">
    <script src="https://accounts.google.com/gsi/client" async></script>
</head>
<body class="login-page">
    <div class="login-box">
        <h1>3D People Table</h1>
        <p>Sign in with your Google account to continue.</p>

        <div id="g_id_onload"
             data-client_id="222909931978-8odjbqcr38uu9aa6i6qnf07gaeuoonpb.apps.googleusercontent.com"
             data-login_uri="<?= base_url() ?>/auth.php"
             data-ux_mode="redirect"
             data-auto_prompt="false">
        </div>
        <div class="g_id_signin"
             data-type="standard"
             data-theme="filled_blue"
             data-size="large"
             data-text="signin_with"
             data-shape="rectangular">
        </div>

        <?php if ($error): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
    </div>
</body>
</html>