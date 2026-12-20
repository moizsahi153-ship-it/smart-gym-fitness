<?php
require_once 'includes/functions.php';
require_login();
$id = uid();

$allEx = $pdo->query("SELECT exercise_id, name, muscle_group, calories_per_min FROM exercises ORDER BY muscle_group, name")->fetchAll();
$exById = array_column($allEx, null, 'exercise_id');

$planId = (int)($_GET['plan'] ?? $_POST['plan_id'] ?? 0);
$dayNo  = (int)($_GET['day'] ?? $_POST['day_number'] ?? 0);
$plan = null;
$rows = [];
if ($planId) {
    $st = $pdo->prepare("SELECT * FROM workout_plans WHERE plan_id = ?");
    $st->execute([$planId]);
    $plan = $st->fetch();
    if ($plan && $dayNo) {
        $st = $pdo->prepare("SELECT pe.exercise_id, pe.sets, pe.reps, pe.day_title FROM plan_exercises pe WHERE pe.plan_id = ? AND pe.day_number = ? ORDER BY pe.sort_order");
        $st->execute([$planId, $dayNo]);
        foreach ($st->fetchAll() as $r) {
            $rows[] = ['exercise_id' => $r['exercise_id'], 'sets' => $r['sets'], 'reps' => (int)$r['reps'] ?: 10, 'weight' => ''];
            $plan['day_title'] = $r['day_title'];
        }
    }
}
if (!$rows) $rows[] = ['exercise_id' => '', 'sets' => 3, 'reps' => 10, 'weight' => ''];

$data = ['log_date' => date('Y-m-d'), 'duration_min' => 45, 'notes' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $data['log_date']     = $_POST['log_date'] ?? '';
    $data['duration_min'] = (int)($_POST['duration_min'] ?? 0);
    $data['notes']        = trim($_POST['notes'] ?? '');
    $rows = [];
    foreach ((array)($_POST['exercise_id'] ?? []) as $i => $exId) {
        $exId = (int)$exId;
        if (!$exId) continue;
        $rows[] = [
            'exercise_id' => $exId,
            'sets'   => max(1, min(20, (int)($_POST['sets'][$i] ?? 1))),
            'reps'   => max(1, min(200, (int)($_POST['reps'][$i] ?? 1))),
            'weight' => ($_POST['weight'][$i] ?? '') === '' ? null : max(0, min(500, (float)$_POST['weight'][$i])),
        ];
    }
    if (!valid_date($data['log_date']) || $data['log_date'] > date('Y-m-d')) $errors[] = 'Please choose a valid date (not in the future).';
    if ($data['duration_min'] < 5 || $data['duration_min'] > 300) $errors[] = 'Duration must be between 5 and 300 minutes.';
    if (!$rows) $errors[] = 'Add at least one exercise.';
    foreach ($rows as $r) if (!isset($exById[$r['exercise_id']])) $errors[] = 'Invalid exercise selected.';

    if (!$errors) {
        // calories = duration x average kcal/min of the exercises done
        $avg = array_sum(array_map(fn($r) => (float)$exById[$r['exercise_id']]['calories_per_min'], $rows)) / count($rows);
        $kcal = (int)round($data['duration_min'] * $avg);

        $pdo->beginTransaction();
        $pdo->prepare("INSERT INTO workout_logs (user_id, plan_id, day_number, log_date, duration_min, calories_burned, notes) VALUES (?,?,?,?,?,?,?)")
            ->execute([$id, $plan ? $planId : null, $plan && $dayNo ? $dayNo : null, $data['log_date'], $data['duration_min'], $kcal, $data['notes']]);
        $logId = (int)$pdo->lastInsertId();
        $ins = $pdo->prepare("INSERT INTO workout_log_items (log_id, exercise_id, sets, reps, weight_kg) VALUES (?,?,?,?,?)");
        foreach ($rows as $r) $ins->execute([$logId, $r['exercise_id'], $r['sets'], $r['reps'], $r['weight']]);
        $pdo->commit();

        flash('success', "Workout saved! You burned about $kcal kcal. 🔥");
        redirect('workout_history.php');
    }
}

$pageTitle = 'Log Workout';
require_once 'includes/header.php';
?>
<section class="page-head small">
    <div class="container">
        <h1>LOG <span>WORKOUT</span></h1>
        <p><?= $plan ? e($plan['title']) . ($dayNo ? ' — Day ' . $dayNo . (isset($plan['day_title']) ? ': ' . e($plan['day_title']) : '') : '') : 'Record a custom workout session' ?></p>
    </div>
</section>
<section class="section">
    <div class="container log-layout">
        <form method="post" class="card validate-form" id="logForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="plan_id" value="<?= $plan ? $planId : 0 ?>">
            <input type="hidden" name="day_number" value="<?= $dayNo ?>">
            <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
            <div class="form-row three">
                <div class="form-group"><label>Date</label><input type="date" name="log_date" value="<?= e($data['log_date']) ?>" max="<?= date('Y-m-d') ?>" required></div>
                <div class="form-group"><label>Duration (minutes)</label><input type="number" name="duration_min" value="<?= (int)$data['duration_min'] ?>" min="5" max="300" required></div>
                <div class="form-group"><label>Estimated Burn</label><input type="text" id="kcalPreview" value="—" disabled></div>
            </div>

            <h3>Exercises</h3>
            <div class="log-rows" id="logRows">
                <div class="log-head"><span>Exercise</span><span>Sets</span><span>Reps</span><span>Weight (kg)</span><span></span></div>
                <?php foreach ($rows as $r): ?>
                    <div class="log-row">
                        <select name="exercise_id[]" class="ex-select" required>
                            <option value="">-- Select exercise --</option>
                            <?php $g = ''; foreach ($allEx as $ex): if ($g !== $ex['muscle_group']) { if ($g) echo '</optgroup>'; $g = $ex['muscle_group']; echo '<optgroup label="' . e($g) . '">'; } ?>
                                <option value="<?= (int)$ex['exercise_id'] ?>" data-kcal="<?= e($ex['calories_per_min']) ?>" <?= $r['exercise_id'] == $ex['exercise_id'] ? 'selected' : '' ?>><?= e($ex['name']) ?></option>
                            <?php endforeach; echo '</optgroup>'; ?>
                        </select>
                        <input type="number" name="sets[]" value="<?= (int)$r['sets'] ?>" min="1" max="20" required>
                        <input type="number" name="reps[]" value="<?= (int)$r['reps'] ?>" min="1" max="200" required>
                        <input type="number" name="weight[]" value="<?= e($r['weight']) ?>" min="0" max="500" step="0.5" placeholder="—">
                        <button type="button" class="row-del" title="Remove">✕</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-outline btn-sm" id="addRow">+ Add Exercise</button>

            <div class="form-group mt"><label>Notes (optional)</label><textarea name="notes" rows="2" placeholder="How did it feel? Any personal records?"><?= e($data['notes']) ?></textarea></div>
            <div class="vol-box">Total volume: <b id="volume">0</b> kg · Total sets: <b id="totalSets">0</b></div>
            <button class="btn btn-lg btn-block">💾 Save Workout</button>
        </form>

        <aside>
            <div class="card timer-card">
                <h3>⏱️ Rest Timer</h3>
                <div class="timer-ring"><svg viewBox="0 0 120 120"><circle cx="60" cy="60" r="52" class="tr-bg"/><circle cx="60" cy="60" r="52" class="tr-fg" id="timerRing"/></svg><b id="timerText">01:00</b></div>
                <div class="timer-presets">
                    <button type="button" class="chip" data-sec="30">30s</button>
                    <button type="button" class="chip active" data-sec="60">60s</button>
                    <button type="button" class="chip" data-sec="90">90s</button>
                    <button type="button" class="chip" data-sec="120">2m</button>
                </div>
                <div class="timer-btns"><button type="button" class="btn btn-sm" id="timerStart">Start</button><button type="button" class="btn btn-sm btn-ghost" id="timerReset">Reset</button></div>
            </div>
            <div class="card">
                <h3>📋 Quick Start</h3>
                <p class="muted small">Load exercises from a plan day:</p>
                <?php $plans = $pdo->query("SELECT plan_id, title, days_per_week FROM workout_plans ORDER BY title")->fetchAll(); ?>
                <form method="get" class="quick-form">
                    <select name="plan" id="qsPlan">
                        <?php foreach ($plans as $p): ?><option value="<?= (int)$p['plan_id'] ?>" data-days="<?= (int)$p['days_per_week'] ?>" <?= $planId == $p['plan_id'] ? 'selected' : '' ?>><?= e($p['title']) ?></option><?php endforeach; ?>
                    </select>
                    <select name="day" id="qsDay"></select>
                    <button class="btn btn-sm btn-block">Load Exercises</button>
                </form>
                <a href="workout_history.php" class="link small">📜 View workout history →</a>
            </div>
        </aside>
    </div>
</section>
<?php require_once 'includes/footer.php'; ?>
