<?php
require 'config.php';
if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}
$user = $_SESSION['user'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0">
    <title>3D People Table</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body class="table-page">

    <div id="worth-key">
        <span class="swatch red"></span>&lt; $100K
        <span class="swatch orange"></span>$100K – $200K
        <span class="swatch green"></span>&gt; $200K
    </div>

   <div id="legend">
        <span>LOW</span>
        <div class="gradient"></div>
        <span>High</span>
    </div>

    <div id="user-bar">
        <?php if ($user['picture']): ?>
            <img src="<?= htmlspecialchars($user['picture']) ?>" alt="" referrerpolicy="no-referrer">
        <?php endif; ?>
        <span><?= htmlspecialchars($user['name']) ?></span>
        <a href="logout.php">Sign out</a>
    </div>

    <div id="loading">Loading data…</div>
    <div id="container"></div>

    <div id="menu">
        <button id="table" class="active">TABLE</button>
        <button id="sphere">SPHERE</button>
        <button id="helix">HELIX</button>
        <button id="grid">GRID</button>
    </div>

    <script type="importmap">
    {
        "imports": {
            "three": "https://unpkg.com/three@0.170.0/build/three.module.js",
            "three/addons/": "https://unpkg.com/three@0.170.0/examples/jsm/"
        }
    }
    </script>
    <script type="module" src="app.js"></script>
</body>
</html>