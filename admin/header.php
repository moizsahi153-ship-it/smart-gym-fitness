<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$cur = basename($_SERVER['PHP_SELF']);
$unread = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();
$links = [
    'index.php'      => ['📊', 'Dashboard', []],
    'users.php'      => ['👥', 'Members', ['user_view.php']],
    'plans.php'      => ['🗓️', 'Workout Plans', ['plan_form.php']],
    'exercises.php'  => ['🏋️', 'Exercises', []],
    'foods.php'      => ['🍎', 'Foods', []],
    'diet_plans.php' => ['🥗', 'Diet Plans', ['diet_form.php']],
    'messages.php'   => ['✉️', 'Messages', []],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Admin') ?> | <?= SITE_NAME ?> Admin</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>💪</text></svg>">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <?php if (!empty($useCharts)): ?><script src="../assets/js/chart.umd.min.js"></script><?php endif; ?>
</head>
<body class="admin-body">
<aside class="sidebar" id="sidebar">
    <a href="index.php" class="logo">SMART<span>GYM</span></a>
    <p class="side-label">Admin Panel</p>
    <nav>
        <?php foreach ($links as $file => $l): ?>
            <a href="<?= $file ?>" class="<?= $cur === $file || in_array($cur, $l[2], true) ? 'active' : '' ?>"><?= $l[0] ?> <?= $l[1] ?>
                <?php if ($file === 'messages.php' && $unread): ?><span class="side-badge"><?= $unread ?></span><?php endif; ?></a>
        <?php endforeach; ?>
        <hr>
        <a href="../index.php" target="_blank">🌐 View Website</a>
        <a href="../logout.php">🚪 Logout</a>
    </nav>
</aside>
<div class="admin-main">
    <header class="admin-top">
        <button class="nav-toggle dark" id="sideToggle" type="button">☰</button>
        <h2><?= e($pageTitle ?? 'Dashboard') ?></h2>
        <span class="muted">👤 <?= e($_SESSION['user']['name']) ?></span>
    </header>
    <div class="admin-content">
        <?php show_flash(); ?>
