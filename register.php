<?php
require_once 'includes/functions.php';
if (is_logged_in()) redirect('dashboard.php');

$d = ['name' => '', 'email' => '', 'phone' => '', 'gender' => 'male', 'dob' => '', 'height_cm' => '', 'weight_kg' => '',
      'target_weight' => '', 'goal' => 'general_fitness', 'activity_level' => 'moderate'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach ($d as $k => $v) $d[$k] = trim($_POST[$k] ?? '');
    $pass = $_POST['password'] ?? '';

    if (strlen($d['name']) < 3) $errors[] = 'Name must be at least 3 characters.';
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if ($d['phone'] !== '' && !preg_match('/^[0-9+\-\s]{10,15}$/', $d['phone'])) $errors[] = 'Please enter a valid phone number.';
    if (!in_array($d['gender'], ['male', 'female'], true)) $errors[] = 'Please select your gender.';
    if (!valid_date($d['dob']) || age_from_dob($d['dob']) < 12 || age_from_dob($d['dob']) > 90) $errors[] = 'Please enter a valid date of birth (age 12–90).';
    if ($d['height_cm'] < 100 || $d['height_cm'] > 250) $errors[] = 'Height must be between 100 and 250 cm.';
    if ($d['weight_kg'] < 25 || $d['weight_kg'] > 300) $errors[] = 'Weight must be between 25 and 300 kg.';
    if ($d['target_weight'] !== '' && ($d['target_weight'] < 25 || $d['target_weight'] > 300)) $errors[] = 'Target weight must be between 25 and 300 kg.';
    if (!isset(goals()[$d['goal']])) $errors[] = 'Please select a fitness goal.';
    if (!isset(activity_levels()[$d['activity_level']])) $errors[] = 'Please select your activity level.';
    if (strlen($pass) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($pass !== ($_POST['confirm'] ?? '')) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $st = $pdo->prepare("SELECT 1 FROM users WHERE email = ?");
        $st->execute([$d['email']]);
        if ($st->fetch()) $errors[] = 'An account with this email already exists.';
    }

    if (!$errors) {
        $pdo->beginTransaction();
        $st = $pdo->prepare("INSERT INTO users (name, email, password_hash, phone, gender, dob, height_cm, weight_kg, target_weight, goal, activity_level, role)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'member')");
        $st->execute([$d['name'], $d['email'], password_hash($pass, PASSWORD_DEFAULT), $d['phone'], $d['gender'], $d['dob'],
                      $d['height_cm'], $d['weight_kg'], $d['target_weight'] !== '' ? $d['target_weight'] : null, $d['goal'], $d['activity_level']]);
        $newId = (int)$pdo->lastInsertId();
        // first progress entry = starting weight
        $pdo->prepare("INSERT INTO progress_logs (user_id, record_date, weight, notes) VALUES (?, CURDATE(), ?, 'Starting weight')")
            ->execute([$newId, $d['weight_kg']]);
        $pdo->commit();

        session_regenerate_id(true);
        $_SESSION['user'] = ['user_id' => $newId, 'name' => $d['name'], 'email' => $d['email'], 'role' => 'member'];
        flash('success', 'Account created! Your personal targets are ready. Pick a workout plan to get started.');
        redirect('dashboard.php');
    }
}

$pageTitle = 'Join Now';
require_once 'includes/header.php';
?>
<section class="auth-section">
    <div class="auth-card card wide">
        <h2>Create Your Account</h2>
        <p class="muted small">Your details are used to calculate BMI, calories and macros.</p>
        <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>

        <div class="stepper"><span class="active" data-step="1">1. Account</span><span data-step="2">2. Body</span><span data-step="3">3. Goal</span></div>

        <form method="post" class="validate-form" id="regForm" novalidate>
            <?= csrf_field() ?>
            <div class="reg-step" data-step="1">
                <div class="form-row">
                    <div class="form-group"><label>Full Name</label><input type="text" name="name" value="<?= e($d['name']) ?>" required minlength="3" placeholder="Ahmed Raza"></div>
                    <div class="form-group"><label>Phone (optional)</label><input type="tel" name="phone" value="<?= e($d['phone']) ?>" pattern="[0-9+\-\s]{10,15}" placeholder="0300-1234567"></div>
                </div>
                <div class="form-group"><label>Email Address</label><input type="email" name="email" value="<?= e($d['email']) ?>" required placeholder="you@example.com"></div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Password</label>
                        <div class="pass-wrap"><input type="password" name="password" id="regPass" required minlength="6" placeholder="Min 6 characters"><button type="button" class="pass-toggle">👁️</button></div>
                        <div class="strength"><span id="strengthBar"></span></div>
                    </div>
                    <div class="form-group"><label>Confirm Password</label><input type="password" name="confirm" required minlength="6" data-match="regPass" placeholder="Repeat password"></div>
                </div>
            </div>

            <div class="reg-step" data-step="2">
                <div class="form-row">
                    <div class="form-group"><label>Gender</label>
                        <div class="radio-cards">
                            <label><input type="radio" name="gender" value="male" <?= $d['gender'] === 'male' ? 'checked' : '' ?>><span>👨 Male</span></label>
                            <label><input type="radio" name="gender" value="female" <?= $d['gender'] === 'female' ? 'checked' : '' ?>><span>👩 Female</span></label>
                        </div>
                    </div>
                    <div class="form-group"><label>Date of Birth</label><input type="date" name="dob" value="<?= e($d['dob']) ?>" required max="<?= date('Y-m-d', strtotime('-12 years')) ?>"></div>
                </div>
                <div class="form-row three">
                    <div class="form-group"><label>Height (cm)</label><input type="number" name="height_cm" id="regHeight" value="<?= e($d['height_cm']) ?>" required min="100" max="250" step="0.1"></div>
                    <div class="form-group"><label>Current Weight (kg)</label><input type="number" name="weight_kg" id="regWeight" value="<?= e($d['weight_kg']) ?>" required min="25" max="300" step="0.1"></div>
                    <div class="form-group"><label>Target Weight (kg)</label><input type="number" name="target_weight" value="<?= e($d['target_weight']) ?>" min="25" max="300" step="0.1"></div>
                </div>
                <p class="live-bmi" id="regBmi">Your BMI will appear here.</p>
            </div>

            <div class="reg-step" data-step="3">
                <div class="form-group"><label>Fitness Goal</label>
                    <div class="radio-cards three">
                        <label><input type="radio" name="goal" value="muscle_gain" <?= $d['goal'] === 'muscle_gain' ? 'checked' : '' ?>><span>💪 Muscle Gain</span></label>
                        <label><input type="radio" name="goal" value="fat_loss" <?= $d['goal'] === 'fat_loss' ? 'checked' : '' ?>><span>🔥 Fat Loss</span></label>
                        <label><input type="radio" name="goal" value="general_fitness" <?= $d['goal'] === 'general_fitness' ? 'checked' : '' ?>><span>🏃 General Fitness</span></label>
                    </div>
                </div>
                <div class="form-group"><label>Activity Level</label>
                    <select name="activity_level">
                        <?php foreach (activity_levels() as $k => $a): ?>
                            <option value="<?= $k ?>" <?= $d['activity_level'] === $k ? 'selected' : '' ?>><?= e($a[0]) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="step-btns">
                <button type="button" class="btn btn-ghost" id="prevStep">← Back</button>
                <button type="button" class="btn" id="nextStep">Next →</button>
                <button class="btn" id="submitReg">Create Account</button>
            </div>
        </form>
        <p class="center small mt">Already a member? <a href="login.php" class="link">Login</a></p>
    </div>
</section>
<?php require_once 'includes/footer.php'; ?>
