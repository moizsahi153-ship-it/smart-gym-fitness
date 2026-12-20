<?php
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? SITE_NAME;
$cur = basename($_SERVER['PHP_SELF']);
function nav_active($files)
{
    global $cur;
    return in_array($cur, (array)$files, true) ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= SITE_NAME ?></title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>💪</text></svg>">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <?php if (!empty($useCharts)): ?>
        <script src="assets/js/chart.umd.min.js"></script>
    <?php endif; ?>
</head>
<body class="<?= is_logged_in() ? 'logged' : 'guest' ?>">
<header class="navbar" id="navbar">
    <div class="container nav-inner">
        <a href="<?= is_logged_in() ? 'dashboard.php' : 'index.php' ?>" class="logo">SMART<span>GYM</span></a>
        <button class="nav-toggle" id="navToggle" aria-label="Open menu">☰</button>
        <nav class="nav-links" id="navLinks">
            <?php if (is_logged_in()): ?>
                <a href="dashboard.php" class="<?= nav_active('dashboard.php') ?>">Dashboard</a>
                <a href="workouts.php" class="<?= nav_active(['workouts.php', 'workout_plan.php']) ?>">Workouts</a>
                <a href="exercises.php" class="<?= nav_active('exercises.php') ?>">Exercises</a>
                <a href="log_workout.php" class="<?= nav_active(['log_workout.php', 'workout_history.php']) ?>">Log</a>
                <a href="meal_planner.php" class="<?= nav_active(['meal_planner.php', 'diet.php']) ?>">Diet</a>
                <a href="progress.php" class="<?= nav_active('progress.php') ?>">Progress</a>
                <a href="bmi.php" class="<?= nav_active('bmi.php') ?>">Calculators</a>
                <div class="nav-user">
                    <button class="avatar" id="userMenuBtn" type="button"><?= e(strtoupper(substr($_SESSION['user']['name'], 0, 1))) ?></button>
                    <div class="user-menu" id="userMenu">
                        <div class="um-head"><b><?= e($_SESSION['user']['name']) ?></b><small><?= e($_SESSION['user']['email']) ?></small></div>
                        <a href="profile.php">👤 My Profile</a>
                        <a href="workout_history.php">📜 Workout History</a>
                        <a href="diet.php">🥗 Diet Plans</a>
                        <?php if (is_admin()): ?><a href="admin/index.php">🛠️ Admin Panel</a><?php endif; ?>
                        <a href="logout.php" class="danger">🚪 Logout</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="index.php" class="<?= nav_active('index.php') ?>">Home</a>
                <a href="workouts.php" class="<?= nav_active(['workouts.php', 'workout_plan.php']) ?>">Workout Plans</a>
                <a href="exercises.php" class="<?= nav_active('exercises.php') ?>">Exercises</a>
                <a href="diet.php" class="<?= nav_active('diet.php') ?>">Diet Plans</a>
                <a href="bmi.php" class="<?= nav_active('bmi.php') ?>">BMI Calculator</a>
                <a href="contact.php" class="<?= nav_active('contact.php') ?>">Contact</a>
                <a href="login.php" class="btn btn-outline btn-sm">Login</a>
                <a href="register.php" class="btn btn-sm">Join Now</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main>
<div class="container flash-wrap"><?php show_flash(); ?></div>
