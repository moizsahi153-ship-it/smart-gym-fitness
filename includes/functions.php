<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';

/* =========================================================
   General helpers
   ========================================================= */
function e($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

function flash($type, $msg)
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function show_flash()
{
    if (empty($_SESSION['flash'])) return;
    foreach ($_SESSION['flash'] as $f) {
        echo '<div class="alert alert-' . e($f['type']) . '"><span>' . e($f['msg']) . '</span><button class="alert-close" type="button">&times;</button></div>';
    }
    unset($_SESSION['flash']);
}

function csrf_token()
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function check_csrf()
{
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals(csrf_token(), (string)$t)) {
        http_response_code(400);
        die('Invalid request (security token mismatch). Please go back and refresh the page.');
    }
}

function valid_date($d)
{
    $dt = DateTime::createFromFormat('Y-m-d', (string)$d);
    return $dt && $dt->format('Y-m-d') === $d;
}

function nice_date($d, $fmt = 'd M Y')
{
    return $d ? date($fmt, strtotime($d)) : '-';
}

/* =========================================================
   Authentication
   ========================================================= */
function is_logged_in()
{
    return !empty($_SESSION['user']);
}

function is_admin()
{
    return is_logged_in() && $_SESSION['user']['role'] === 'admin';
}

function uid()
{
    return (int)($_SESSION['user']['user_id'] ?? 0);
}

function require_login()
{
    if (!is_logged_in()) {
        flash('error', 'Please login to continue.');
        redirect('login.php');
    }
}

function require_admin()
{
    if (!is_admin()) {
        flash('error', 'Admin access only.');
        redirect('../login.php');
    }
}

function current_user(PDO $pdo)
{
    static $u = null;
    if ($u === null && uid()) {
        $st = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
        $st->execute([uid()]);
        $u = $st->fetch() ?: [];
    }
    return $u;
}

/* =========================================================
   Fitness calculations
   ========================================================= */
function goals()
{
    return ['muscle_gain' => 'Muscle Gain', 'fat_loss' => 'Fat Loss', 'general_fitness' => 'General Fitness'];
}

function goal_label($g)
{
    return goals()[$g] ?? ucfirst(str_replace('_', ' ', (string)$g));
}

function activity_levels()
{
    return [
        'sedentary'   => ['Sedentary (little or no exercise)', 1.2],
        'light'       => ['Light (1–3 days/week)', 1.375],
        'moderate'    => ['Moderate (3–5 days/week)', 1.55],
        'active'      => ['Active (6–7 days/week)', 1.725],
        'very_active' => ['Very Active (hard training daily)', 1.9],
    ];
}

function levels()
{
    return ['Beginner', 'Intermediate', 'Advanced'];
}

function muscle_groups()
{
    return ['Chest', 'Back', 'Legs', 'Shoulders', 'Arms', 'Core', 'Cardio', 'Full Body'];
}

function muscle_emoji($m)
{
    $map = ['Chest' => '🏋️', 'Back' => '🚣', 'Legs' => '🦵', 'Shoulders' => '🤸', 'Arms' => '💪',
            'Core' => '🧘', 'Cardio' => '🏃', 'Full Body' => '🔥'];
    return $map[$m] ?? '🏋️';
}

function food_categories()
{
    return ['Breakfast', 'Protein', 'Carbs', 'Desi', 'Fruits', 'Vegetables', 'Dairy', 'Snacks', 'Drinks'];
}

function meal_types()
{
    return ['Breakfast' => '🍳', 'Lunch' => '🍛', 'Snack' => '🍎', 'Dinner' => '🍽️'];
}

function age_from_dob($dob)
{
    if (!$dob) return 25;
    return (int)(new DateTime($dob))->diff(new DateTime('today'))->y;
}

function bmi($weightKg, $heightCm)
{
    if ($weightKg <= 0 || $heightCm <= 0) return 0;
    $m = $heightCm / 100;
    return round($weightKg / ($m * $m), 1);
}

function bmi_category($bmi)
{
    if ($bmi <= 0) return ['-', 'muted'];
    if ($bmi < 18.5) return ['Underweight', 'info'];
    if ($bmi < 25) return ['Normal', 'success'];
    if ($bmi < 30) return ['Overweight', 'warning'];
    return ['Obese', 'danger'];
}

/** Mifflin-St Jeor equation */
function bmr($weightKg, $heightCm, $age, $gender)
{
    $base = 10 * $weightKg + 6.25 * $heightCm - 5 * $age;
    return round($gender === 'female' ? $base - 161 : $base + 5);
}

function tdee($bmr, $activity)
{
    $f = activity_levels()[$activity][1] ?? 1.2;
    return round($bmr * $f);
}

/** Daily calorie target with safe lower limits */
function calorie_target($tdee, $goal, $gender)
{
    $min = $gender === 'female' ? 1200 : 1500;
    if ($goal === 'fat_loss')    return max($min, $tdee - 400);
    if ($goal === 'muscle_gain') return $tdee + 300;
    return max($min, $tdee);
}

function macro_targets($calories, $goal)
{
    // protein / carbs / fat percentages
    $split = ['muscle_gain' => [30, 45, 25], 'fat_loss' => [35, 35, 30], 'general_fitness' => [25, 50, 25]][$goal] ?? [25, 50, 25];
    return [
        'protein' => round($calories * $split[0] / 100 / 4),
        'carbs'   => round($calories * $split[1] / 100 / 4),
        'fat'     => round($calories * $split[2] / 100 / 9),
    ];
}

/** Latest weight: from progress log, else from profile */
function latest_weight(PDO $pdo, $userId, $fallback)
{
    $st = $pdo->prepare("SELECT weight FROM progress_logs WHERE user_id = ? ORDER BY record_date DESC LIMIT 1");
    $st->execute([$userId]);
    $w = $st->fetchColumn();
    return $w ? (float)$w : (float)$fallback;
}

/** All fitness numbers for a user in one array */
function fitness_profile(PDO $pdo, array $u)
{
    $weight = latest_weight($pdo, $u['user_id'], $u['weight_kg']);
    $age    = age_from_dob($u['dob']);
    $b      = bmi($weight, $u['height_cm']);
    $bmrV   = bmr($weight, $u['height_cm'], $age, $u['gender']);
    $tdeeV  = tdee($bmrV, $u['activity_level']);
    $cal    = calorie_target($tdeeV, $u['goal'], $u['gender']);
    return [
        'weight'   => $weight,
        'age'      => $age,
        'bmi'      => $b,
        'bmi_cat'  => bmi_category($b),
        'bmr'      => $bmrV,
        'tdee'     => $tdeeV,
        'calories' => $cal,
        'macros'   => macro_targets($cal, $u['goal']),
        'water'    => max(8, (int)round($weight * 35 / 250)), // glasses of 250 ml
    ];
}

/** Consecutive days (ending today or yesterday) with a workout */
function workout_streak(PDO $pdo, $userId)
{
    $st = $pdo->prepare("SELECT DISTINCT log_date FROM workout_logs WHERE user_id = ? ORDER BY log_date DESC LIMIT 60");
    $st->execute([$userId]);
    $dates = $st->fetchAll(PDO::FETCH_COLUMN);
    $streak = 0;
    $day = new DateTime('today');
    if ($dates && $dates[0] !== $day->format('Y-m-d')) $day->modify('-1 day');
    foreach ($dates as $d) {
        if ($d === $day->format('Y-m-d')) {
            $streak++;
            $day->modify('-1 day');
        } elseif ($d < $day->format('Y-m-d')) {
            break;
        }
    }
    return $streak;
}

function level_badge($level)
{
    $c = ['Beginner' => 'success', 'Intermediate' => 'warning', 'Advanced' => 'danger'][$level] ?? 'info';
    return '<span class="badge badge-' . $c . '">' . e($level) . '</span>';
}

function goal_badge($goal)
{
    $c = ['muscle_gain' => 'primary', 'fat_loss' => 'danger', 'general_fitness' => 'info'][$goal] ?? 'info';
    return '<span class="badge badge-' . $c . '">' . e(goal_label($goal)) . '</span>';
}
