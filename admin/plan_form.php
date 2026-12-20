<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$id = (int)($_GET['id'] ?? 0);
$plan = ['title' => '', 'goal' => 'general_fitness', 'level' => 'Beginner', 'duration_weeks' => 4, 'days_per_week' => 3,
         'description' => '', 'emoji' => '🏋️', 'color' => '#e63946'];
$rows = [];
if ($id) {
    $st = $pdo->prepare("SELECT * FROM workout_plans WHERE plan_id = ?");
    $st->execute([$id]);
    $plan = $st->fetch();
    if (!$plan) { flash('error', 'Plan not found.'); redirect('plans.php'); }
    $st = $pdo->prepare("SELECT * FROM plan_exercises WHERE plan_id = ? ORDER BY day_number, sort_order");
    $st->execute([$id]);
    $rows = $st->fetchAll();
}
$errors = [];
$exercises = $pdo->query("SELECT exercise_id, name, muscle_group FROM exercises ORDER BY muscle_group, name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $plan['title']          = trim($_POST['title'] ?? '');
    $plan['goal']           = $_POST['goal'] ?? '';
    $plan['level']          = $_POST['level'] ?? '';
    $plan['duration_weeks'] = (int)($_POST['duration_weeks'] ?? 0);
    $plan['days_per_week']  = (int)($_POST['days_per_week'] ?? 0);
    $plan['description']    = trim($_POST['description'] ?? '');
    $plan['emoji']          = trim($_POST['emoji'] ?? '') ?: '🏋️';
    $plan['color']          = preg_match('/^#[0-9a-fA-F]{6}$/', $_POST['color'] ?? '') ? $_POST['color'] : '#e63946';

    $rows = [];
    foreach ((array)($_POST['ex_id'] ?? []) as $i => $exId) {
        if (!(int)$exId) continue;
        $rows[] = [
            'day_number' => max(1, min(7, (int)($_POST['day'][$i] ?? 1))),
            'day_title'  => trim($_POST['day_title'][$i] ?? '') ?: 'Workout',
            'exercise_id'=> (int)$exId,
            'sets'       => max(1, min(10, (int)($_POST['sets'][$i] ?? 3))),
            'reps'       => trim($_POST['reps'][$i] ?? '10') ?: '10',
            'rest_sec'   => max(0, min(600, (int)($_POST['rest'][$i] ?? 60))),
        ];
    }

    if (strlen($plan['title']) < 3) $errors[] = 'Title is required.';
    if (!isset(goals()[$plan['goal']])) $errors[] = 'Invalid goal.';
    if (!in_array($plan['level'], levels(), true)) $errors[] = 'Invalid level.';
    if ($plan['duration_weeks'] < 1 || $plan['duration_weeks'] > 52) $errors[] = 'Duration must be 1–52 weeks.';
    if ($plan['days_per_week'] < 1 || $plan['days_per_week'] > 7) $errors[] = 'Days per week must be 1–7.';
    if (!$rows) $errors[] = 'Add at least one exercise to the plan.';
    foreach ($rows as $r) if ($r['day_number'] > $plan['days_per_week']) { $errors[] = 'An exercise is assigned to a day greater than "days per week".'; break; }

    if (!$errors) {
        $pdo->beginTransaction();
        $vals = [$plan['title'], $plan['goal'], $plan['level'], $plan['duration_weeks'], $plan['days_per_week'], $plan['description'], $plan['emoji'], $plan['color']];
        if ($id) {
            $vals[] = $id;
            $pdo->prepare("UPDATE workout_plans SET title=?, goal=?, level=?, duration_weeks=?, days_per_week=?, description=?, emoji=?, color=? WHERE plan_id=?")->execute($vals);
            $pdo->prepare("DELETE FROM plan_exercises WHERE plan_id = ?")->execute([$id]);
        } else {
            $pdo->prepare("INSERT INTO workout_plans (title, goal, level, duration_weeks, days_per_week, description, emoji, color) VALUES (?,?,?,?,?,?,?,?)")->execute($vals);
            $id = (int)$pdo->lastInsertId();
        }
        usort($rows, fn($a, $b) => $a['day_number'] <=> $b['day_number']);
        $ins = $pdo->prepare("INSERT INTO plan_exercises (plan_id, day_number, day_title, exercise_id, sets, reps, rest_sec, sort_order) VALUES (?,?,?,?,?,?,?,?)");
        foreach ($rows as $i => $r) $ins->execute([$id, $r['day_number'], $r['day_title'], $r['exercise_id'], $r['sets'], $r['reps'], $r['rest_sec'], $i + 1]);
        $pdo->commit();
        flash('success', 'Workout plan saved.');
        redirect('plans.php');
    }
}
if (!$rows) $rows[] = ['day_number' => 1, 'day_title' => 'Full Body', 'exercise_id' => 0, 'sets' => 3, 'reps' => '10', 'rest_sec' => 60];

$pageTitle = $id ? 'Edit Workout Plan' : 'New Workout Plan';
require_once 'header.php';
?>
<a href="plans.php" class="link">← Back to plans</a>
<form method="post" class="card mt validate-form" novalidate>
    <?= csrf_field() ?>
    <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <div class="form-row">
        <div class="form-group"><label>Title</label><input type="text" name="title" value="<?= e($plan['title']) ?>" required minlength="3"></div>
        <div class="form-row three">
            <div class="form-group"><label>Emoji</label><input type="text" name="emoji" value="<?= e($plan['emoji']) ?>" maxlength="8"></div>
            <div class="form-group"><label>Color</label><input type="color" name="color" value="<?= e($plan['color']) ?>"></div>
            <div class="form-group"><label>Level</label><select name="level"><?php foreach (levels() as $l): ?><option <?= $plan['level'] === $l ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
        </div>
    </div>
    <div class="form-row three">
        <div class="form-group"><label>Goal</label><select name="goal"><?php foreach (goals() as $k => $g): ?><option value="<?= $k ?>" <?= $plan['goal'] === $k ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label>Duration (weeks)</label><input type="number" name="duration_weeks" value="<?= (int)$plan['duration_weeks'] ?>" min="1" max="52" required></div>
        <div class="form-group"><label>Days per Week</label><input type="number" name="days_per_week" value="<?= (int)$plan['days_per_week'] ?>" min="1" max="7" required></div>
    </div>
    <div class="form-group"><label>Description</label><textarea name="description" rows="2"><?= e($plan['description']) ?></textarea></div>

    <h3>Exercises</h3>
    <div class="plan-rows" id="planRows">
        <div class="pr-head"><span>Day</span><span>Day Title</span><span>Exercise</span><span>Sets</span><span>Reps</span><span>Rest (s)</span><span></span></div>
        <?php foreach ($rows as $r): ?>
            <div class="pr-row">
                <input type="number" name="day[]" value="<?= (int)$r['day_number'] ?>" min="1" max="7">
                <input type="text" name="day_title[]" value="<?= e($r['day_title']) ?>" placeholder="e.g. Chest & Triceps">
                <select name="ex_id[]">
                    <option value="">-- exercise --</option>
                    <?php foreach ($exercises as $ex): ?><option value="<?= (int)$ex['exercise_id'] ?>" <?= $r['exercise_id'] == $ex['exercise_id'] ? 'selected' : '' ?>><?= e($ex['muscle_group']) ?> — <?= e($ex['name']) ?></option><?php endforeach; ?>
                </select>
                <input type="number" name="sets[]" value="<?= (int)$r['sets'] ?>" min="1" max="10">
                <input type="text" name="reps[]" value="<?= e($r['reps']) ?>" maxlength="20">
                <input type="number" name="rest[]" value="<?= (int)$r['rest_sec'] ?>" min="0" max="600">
                <button type="button" class="row-del">✕</button>
            </div>
        <?php endforeach; ?>
    </div>
    <button type="button" class="btn btn-outline btn-sm" id="addPlanRow">+ Add Exercise Row</button>
    <div class="mt"><button class="btn btn-lg">Save Plan</button></div>
</form>
<?php require_once 'footer.php'; ?>
