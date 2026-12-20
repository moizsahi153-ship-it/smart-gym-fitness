<?php
require_once 'includes/functions.php';
require_login();
$id = uid();
$u  = current_user($pdo);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (($_POST['action'] ?? '') === 'delete') {
        $pdo->prepare("DELETE FROM progress_logs WHERE id = ? AND user_id = ?")->execute([(int)$_POST['id'], $id]);
        flash('success', 'Entry deleted.');
        redirect('progress.php');
    }
    $date = $_POST['record_date'] ?? '';
    $num = function ($k, $min, $max) use (&$errors) {
        $v = trim($_POST[$k] ?? '');
        if ($v === '') return null;
        if (!is_numeric($v) || $v < $min || $v > $max) { $errors[] = ucfirst(str_replace('_', ' ', $k)) . " must be between $min and $max."; return null; }
        return (float)$v;
    };
    $weight = $num('weight', 25, 300);
    $fat    = $num('body_fat', 3, 60);
    $chest  = $num('chest', 40, 200);
    $waist  = $num('waist', 40, 200);
    $hips   = $num('hips', 40, 200);
    $arms   = $num('arms', 10, 80);
    $notes  = trim($_POST['notes'] ?? '');
    if (!valid_date($date) || $date > date('Y-m-d')) $errors[] = 'Please choose a valid date (not in the future).';
    if ($weight === null && !$errors) $errors[] = 'Weight is required.';
    if (!$errors) {
        // one entry per day: update if it already exists
        $pdo->prepare("INSERT INTO progress_logs (user_id, record_date, weight, body_fat, chest, waist, hips, arms, notes) VALUES (?,?,?,?,?,?,?,?,?)
                       ON DUPLICATE KEY UPDATE weight=VALUES(weight), body_fat=VALUES(body_fat), chest=VALUES(chest), waist=VALUES(waist), hips=VALUES(hips), arms=VALUES(arms), notes=VALUES(notes)")
            ->execute([$id, $date, $weight, $fat, $chest, $waist, $hips, $arms, $notes]);
        flash('success', 'Progress saved for ' . nice_date($date) . '.');
        redirect('progress.php');
    }
}

$st = $pdo->prepare("SELECT * FROM progress_logs WHERE user_id = ? ORDER BY record_date ASC");
$st->execute([$id]);
$logs = $st->fetchAll();
$first = $logs[0] ?? null;
$last  = $logs ? end($logs) : null;
$fp = fitness_profile($pdo, $u);

$goalPct = null;
if ($first && $last && $u['target_weight'] && $first['weight'] != $u['target_weight']) {
    $goalPct = max(0, min(100, round(($first['weight'] - $last['weight']) / ($first['weight'] - $u['target_weight']) * 100)));
}

$pageTitle = 'Progress Tracker';
$useCharts = true;
require_once 'includes/header.php';
?>
<section class="page-head small"><div class="container"><h1>PROGRESS <span>TRACKER</span></h1><p>Track your weight, body fat and measurements over time.</p></div></section>
<section class="section">
    <div class="container">
        <div class="stat-grid">
            <div class="stat"><div class="stat-ico blue">🏁</div><div><small>Starting Weight</small><b><?= $first ? e($first['weight']) . ' kg' : '—' ?></b><span class="muted"><?= $first ? nice_date($first['record_date']) : '' ?></span></div></div>
            <div class="stat"><div class="stat-ico red">⚖️</div><div><small>Current Weight</small><b><?= $last ? e($last['weight']) . ' kg' : '—' ?></b><span class="muted"><?= $last ? nice_date($last['record_date']) : '' ?></span></div></div>
            <div class="stat"><div class="stat-ico green">📉</div><div><small>Total Change</small><b><?= $first && $last ? (($d = round($last['weight'] - $first['weight'], 1)) > 0 ? '+' : '') . $d . ' kg' : '—' ?></b></div></div>
            <div class="stat"><div class="stat-ico purple">🎯</div><div><small>Goal Progress</small><b><?= $goalPct !== null ? $goalPct . '%' : '—' ?></b><span class="muted"><?= $u['target_weight'] ? 'Target ' . e($u['target_weight']) . ' kg' : 'Set target in profile' ?></span></div></div>
            <div class="stat"><div class="stat-ico orange">📊</div><div><small>BMI</small><b><?= e($fp['bmi']) ?></b><span class="badge badge-<?= $fp['bmi_cat'][1] ?>"><?= e($fp['bmi_cat'][0]) ?></span></div></div>
        </div>

        <div class="dash-grid">
            <div class="dash-col">
                <div class="card">
                    <div class="card-head">
                        <h3>📈 Charts</h3>
                        <div class="chips" id="chartSwitch">
                            <button class="chip active" data-series="weight">Weight</button>
                            <button class="chip" data-series="body_fat">Body Fat</button>
                            <button class="chip" data-series="waist">Waist</button>
                            <button class="chip" data-series="bmi">BMI</button>
                        </div>
                    </div>
                    <?php if (count($logs) < 2): ?>
                        <p class="muted">Add at least two entries to see your chart.</p>
                    <?php else: ?>
                        <div class="chart-box"><canvas id="progressChart"></canvas></div>
                    <?php endif; ?>
                </div>
                <div class="card">
                    <h3>📋 All Entries</h3>
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Date</th><th>Weight</th><th>Change</th><th>Body Fat</th><th>Chest</th><th>Waist</th><th>Hips</th><th>Arms</th><th></th></tr></thead>
                            <tbody>
                            <?php if (!$logs): ?><tr><td colspan="9" class="center muted">No entries yet.</td></tr><?php endif; ?>
                            <?php $prev = null; foreach (array_reverse($logs, true) as $i => $l):
                                $before = $logs[$i - 1] ?? null; $chg = $before ? round($l['weight'] - $before['weight'], 1) : null; ?>
                                <tr>
                                    <td data-label="Date"><?= nice_date($l['record_date']) ?><?= $l['notes'] ? '<br><small class="muted">' . e($l['notes']) . '</small>' : '' ?></td>
                                    <td data-label="Weight"><b><?= e($l['weight']) ?> kg</b></td>
                                    <td data-label="Change"><?= $chg === null ? '—' : '<span class="' . ($chg <= 0 ? 'up' : 'down') . '">' . ($chg > 0 ? '+' : '') . $chg . '</span>' ?></td>
                                    <td data-label="Body Fat"><?= $l['body_fat'] !== null ? e($l['body_fat']) . '%' : '—' ?></td>
                                    <td data-label="Chest"><?= $l['chest'] !== null ? e($l['chest']) : '—' ?></td>
                                    <td data-label="Waist"><?= $l['waist'] !== null ? e($l['waist']) : '—' ?></td>
                                    <td data-label="Hips"><?= $l['hips'] !== null ? e($l['hips']) : '—' ?></td>
                                    <td data-label="Arms"><?= $l['arms'] !== null ? e($l['arms']) : '—' ?></td>
                                    <td><form method="post" onsubmit="return confirm('Delete this entry?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><button class="row-del">✕</button></form></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="muted small">Measurements in cm.</p>
                </div>
            </div>
            <div class="dash-col">
                <form method="post" class="card validate-form sticky" novalidate>
                    <?= csrf_field() ?>
                    <h3>➕ Add Entry</h3>
                    <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
                    <div class="form-row">
                        <div class="form-group"><label>Date</label><input type="date" name="record_date" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required></div>
                        <div class="form-group"><label>Weight (kg) *</label><input type="number" name="weight" step="0.1" min="25" max="300" required placeholder="<?= $last ? e($last['weight']) : '70' ?>"></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group"><label>Body Fat (%)</label><input type="number" name="body_fat" step="0.1" min="3" max="60"></div>
                        <div class="form-group"><label>Chest (cm)</label><input type="number" name="chest" step="0.1" min="40" max="200"></div>
                    </div>
                    <div class="form-row three">
                        <div class="form-group"><label>Waist</label><input type="number" name="waist" step="0.1" min="40" max="200"></div>
                        <div class="form-group"><label>Hips</label><input type="number" name="hips" step="0.1" min="40" max="200"></div>
                        <div class="form-group"><label>Arms</label><input type="number" name="arms" step="0.1" min="10" max="80"></div>
                    </div>
                    <div class="form-group"><label>Notes</label><input type="text" name="notes" maxlength="200" placeholder="e.g. After cardio week"></div>
                    <button class="btn btn-block">Save Progress</button>
                    <p class="muted small mt">Adding an entry for the same date updates it.</p>
                </form>
            </div>
        </div>
    </div>
</section>
<?php
$h = (float)$u['height_cm'];
$series = [
    'labels'   => array_map(fn($l) => date('d M', strtotime($l['record_date'])), $logs),
    'weight'   => array_map(fn($l) => (float)$l['weight'], $logs),
    'body_fat' => array_map(fn($l) => $l['body_fat'] !== null ? (float)$l['body_fat'] : null, $logs),
    'waist'    => array_map(fn($l) => $l['waist'] !== null ? (float)$l['waist'] : null, $logs),
    'bmi'      => array_map(fn($l) => bmi((float)$l['weight'], $h), $logs),
    'target'   => $u['target_weight'] ? (float)$u['target_weight'] : null,
];
$pageScript = '<script>initProgressChart(' . json_encode($series) . ');</script>';
require_once 'includes/footer.php';
?>
