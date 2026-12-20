<?php
require_once 'includes/functions.php';
require_login();
$id = uid();
$u  = current_user($pdo);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'profile') {
        $d = [];
        foreach (['name', 'phone', 'gender', 'dob', 'height_cm', 'target_weight', 'goal', 'activity_level'] as $k) $d[$k] = trim($_POST[$k] ?? '');
        if (strlen($d['name']) < 3) $errors[] = 'Name must be at least 3 characters.';
        if ($d['phone'] !== '' && !preg_match('/^[0-9+\-\s]{10,15}$/', $d['phone'])) $errors[] = 'Invalid phone number.';
        if (!in_array($d['gender'], ['male', 'female'], true)) $errors[] = 'Invalid gender.';
        if (!valid_date($d['dob'])) $errors[] = 'Invalid date of birth.';
        if ($d['height_cm'] < 100 || $d['height_cm'] > 250) $errors[] = 'Height must be 100–250 cm.';
        if ($d['target_weight'] !== '' && ($d['target_weight'] < 25 || $d['target_weight'] > 300)) $errors[] = 'Target weight must be 25–300 kg.';
        if (!isset(goals()[$d['goal']])) $errors[] = 'Invalid goal.';
        if (!isset(activity_levels()[$d['activity_level']])) $errors[] = 'Invalid activity level.';
        if (!$errors) {
            $pdo->prepare("UPDATE users SET name=?, phone=?, gender=?, dob=?, height_cm=?, target_weight=?, goal=?, activity_level=? WHERE user_id=?")
                ->execute([$d['name'], $d['phone'], $d['gender'], $d['dob'], $d['height_cm'], $d['target_weight'] !== '' ? $d['target_weight'] : null, $d['goal'], $d['activity_level'], $id]);
            $_SESSION['user']['name'] = $d['name'];
            flash('success', 'Profile updated. Your targets have been recalculated.');
            redirect('profile.php');
        }
    } elseif ($action === 'password') {
        if (!password_verify($_POST['old'] ?? '', $u['password_hash'])) $errors[] = 'Current password is incorrect.';
        if (strlen($_POST['new'] ?? '') < 6) $errors[] = 'New password must be at least 6 characters.';
        if (($_POST['new'] ?? '') !== ($_POST['confirm'] ?? '')) $errors[] = 'New passwords do not match.';
        if (!$errors) {
            $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?")->execute([password_hash($_POST['new'], PASSWORD_DEFAULT), $id]);
            flash('success', 'Password changed successfully.');
            redirect('profile.php');
        }
    }
}
$fp = fitness_profile($pdo, $u);
$st = $pdo->prepare("SELECT (SELECT COUNT(*) FROM workout_logs WHERE user_id = ?) w, (SELECT COUNT(*) FROM progress_logs WHERE user_id = ?) p, (SELECT COUNT(DISTINCT log_date) FROM meal_logs WHERE user_id = ?) m");
$st->execute([$id, $id, $id]);
$counts = $st->fetch();

$pageTitle = 'My Profile';
require_once 'includes/header.php';
?>
<section class="page-head small"><div class="container"><h1>MY <span>PROFILE</span></h1></div></section>
<section class="section">
    <div class="container">
        <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
        <div class="profile-top card">
            <div class="big-avatar"><?= e(strtoupper(substr($u['name'], 0, 1))) ?></div>
            <div class="grow">
                <h2><?= e($u['name']) ?></h2>
                <p class="muted"><?= e($u['email']) ?> · Member since <?= nice_date($u['created_at'], 'M Y') ?></p>
                <div class="badges"><?= goal_badge($u['goal']) ?> <span class="badge badge-info"><?= $fp['age'] ?> yrs</span> <span class="badge badge-<?= $fp['bmi_cat'][1] ?>">BMI <?= $fp['bmi'] ?></span></div>
            </div>
            <div class="profile-counts">
                <div><b><?= (int)$counts['w'] ?></b><small>Workouts</small></div>
                <div><b><?= (int)$counts['m'] ?></b><small>Days Tracked</small></div>
                <div><b><?= (int)$counts['p'] ?></b><small>Weigh-ins</small></div>
            </div>
        </div>
        <div class="dash-grid">
            <form method="post" class="card validate-form" novalidate>
                <?= csrf_field() ?><input type="hidden" name="action" value="profile">
                <h3>Personal &amp; Fitness Info</h3>
                <div class="form-row">
                    <div class="form-group"><label>Full Name</label><input type="text" name="name" value="<?= e($u['name']) ?>" required minlength="3"></div>
                    <div class="form-group"><label>Phone</label><input type="tel" name="phone" value="<?= e($u['phone']) ?>" pattern="[0-9+\-\s]{10,15}"></div>
                </div>
                <div class="form-row three">
                    <div class="form-group"><label>Gender</label><select name="gender"><option value="male" <?= $u['gender'] === 'male' ? 'selected' : '' ?>>Male</option><option value="female" <?= $u['gender'] === 'female' ? 'selected' : '' ?>>Female</option></select></div>
                    <div class="form-group"><label>Date of Birth</label><input type="date" name="dob" value="<?= e($u['dob']) ?>" required></div>
                    <div class="form-group"><label>Height (cm)</label><input type="number" name="height_cm" value="<?= e($u['height_cm']) ?>" min="100" max="250" step="0.1" required></div>
                </div>
                <div class="form-row three">
                    <div class="form-group"><label>Target Weight (kg)</label><input type="number" name="target_weight" value="<?= e($u['target_weight']) ?>" min="25" max="300" step="0.1"></div>
                    <div class="form-group"><label>Goal</label><select name="goal"><?php foreach (goals() as $k => $g): ?><option value="<?= $k ?>" <?= $u['goal'] === $k ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?></select></div>
                    <div class="form-group"><label>Activity</label><select name="activity_level"><?php foreach (activity_levels() as $k => $a): ?><option value="<?= $k ?>" <?= $u['activity_level'] === $k ? 'selected' : '' ?>><?= e(explode(' (', $a[0])[0]) ?></option><?php endforeach; ?></select></div>
                </div>
                <p class="muted small">Current weight is taken from your latest Progress entry (<?= e($fp['weight']) ?> kg).</p>
                <button class="btn">Save Changes</button>
            </form>
            <div>
                <div class="card">
                    <h3>Your Daily Targets</h3>
                    <div class="targets">
                        <div><small>Calories</small><b class="red"><?= $fp['calories'] ?></b><em>kcal</em></div>
                        <div><small>Protein</small><b><?= $fp['macros']['protein'] ?></b><em>g</em></div>
                        <div><small>Water</small><b><?= $fp['water'] ?></b><em>glasses</em></div>
                    </div>
                </div>
                <form method="post" class="card validate-form" novalidate>
                    <?= csrf_field() ?><input type="hidden" name="action" value="password">
                    <h3>Change Password</h3>
                    <div class="form-group"><label>Current Password</label><input type="password" name="old" required></div>
                    <div class="form-group"><label>New Password</label><input type="password" name="new" id="newPass" required minlength="6"></div>
                    <div class="form-group"><label>Confirm New Password</label><input type="password" name="confirm" required minlength="6" data-match="newPass"></div>
                    <button class="btn">Update Password</button>
                </form>
            </div>
        </div>
    </div>
</section>
<?php require_once 'includes/footer.php'; ?>
