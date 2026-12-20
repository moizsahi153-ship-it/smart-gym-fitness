<?php
require_once 'includes/functions.php';
if (is_logged_in()) redirect(is_admin() ? 'admin/index.php' : 'dashboard.php');

$email = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    // simple brute-force protection: 5 failed attempts -> wait 2 minutes
    $_SESSION['login_fails'] = $_SESSION['login_fails'] ?? 0;
    if ($_SESSION['login_fails'] >= 5 && time() - ($_SESSION['login_last'] ?? 0) < 120) {
        $error = 'Too many failed attempts. Please wait 2 minutes and try again.';
    } else {
        $st = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $st->execute([$email]);
        $u = $st->fetch();
        if (!$u || !password_verify($pass, $u['password_hash'])) {
            $_SESSION['login_fails']++;
            $_SESSION['login_last'] = time();
            $error = 'Invalid email or password.';
        } elseif ($u['status'] !== 'active') {
            $error = 'Your account has been blocked. Please contact the gym admin.';
        } else {
            $_SESSION['login_fails'] = 0;
            session_regenerate_id(true);
            $_SESSION['user'] = ['user_id' => $u['user_id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role']];
            $pdo->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?")->execute([$u['user_id']]);
            flash('success', 'Welcome back, ' . $u['name'] . '! 💪');
            redirect($u['role'] === 'admin' ? 'admin/index.php' : 'dashboard.php');
        }
    }
}

$pageTitle = 'Login';
require_once 'includes/header.php';
?>
<section class="auth-section">
    <div class="auth-wrap">
        <div class="auth-side">
            <h2>WELCOME <span>BACK</span></h2>
            <p>Log in to continue your workouts, track your meals and check your progress.</p>
            <ul class="auth-points">
                <li>✅ Personalized calorie &amp; macro targets</li>
                <li>✅ Day-by-day workout plans</li>
                <li>✅ Weight &amp; body progress charts</li>
            </ul>
        </div>
        <div class="auth-card card">
            <h2>Login</h2>
            <p class="muted small">Enter your email and password</p>
            <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
            <form method="post" class="validate-form" novalidate>
                <?= csrf_field() ?>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" value="<?= e($email) ?>" required placeholder="you@example.com" autocomplete="username">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <div class="pass-wrap">
                        <input type="password" name="password" required minlength="6" placeholder="••••••" autocomplete="current-password">
                        <button type="button" class="pass-toggle" aria-label="Show password">👁️</button>
                    </div>
                </div>
                <button class="btn btn-block btn-lg">Login</button>
            </form>
            <p class="center small mt">New here? <a href="register.php" class="link">Create an account</a></p>
            <div class="demo-box small">
                <b>Demo accounts</b><br>
                Member: ahmed@example.com / member123<br>
                Admin: admin@smartgym.com / admin123
            </div>
        </div>
    </div>
</section>
<?php require_once 'includes/footer.php'; ?>
