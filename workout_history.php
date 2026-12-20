<?php
require_once 'includes/functions.php';
require_login();
$id = uid();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    check_csrf();
    $pdo->prepare("DELETE FROM workout_logs WHERE log_id = ? AND user_id = ?")->execute([(int)$_POST['log_id'], $id]);
    flash('success', 'Workout deleted.');
    redirect('workout_history.php');
}

$month = $_GET['month'] ?? '';
$sql = "SELECT w.*, p.title FROM workout_logs w LEFT JOIN workout_plans p ON p.plan_id = w.plan_id WHERE w.user_id = ?";
$params = [$id];
if (preg_match('/^\d{4}-\d{2}$/', $month)) {
    $sql .= " AND DATE_FORMAT(w.log_date, '%Y-%m') = ?";
    $params[] = $month;
}
$sql .= " ORDER BY w.log_date DESC, w.log_id DESC";
$st = $pdo->prepare($sql);
$st->execute($params);
$logs = $st->fetchAll();

$items = [];
if ($logs) {
    $ids = array_column($logs, 'log_id');
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("SELECT i.*, e.name, e.muscle_group FROM workout_log_items i JOIN exercises e ON e.exercise_id = i.exercise_id WHERE i.log_id IN ($in) ORDER BY i.item_id");
    $st->execute($ids);
    foreach ($st->fetchAll() as $it) $items[$it['log_id']][] = $it;
}

$st = $pdo->prepare("SELECT COUNT(*) n, COALESCE(SUM(duration_min),0) mins, COALESCE(SUM(calories_burned),0) kcal FROM workout_logs WHERE user_id = ?");
$st->execute([$id]);
$tot = $st->fetch();

// personal records: heaviest weight per exercise
$st = $pdo->prepare("SELECT e.name, MAX(i.weight_kg) best FROM workout_log_items i JOIN workout_logs w ON w.log_id = i.log_id
                     JOIN exercises e ON e.exercise_id = i.exercise_id WHERE w.user_id = ? AND i.weight_kg > 0
                     GROUP BY e.exercise_id, e.name ORDER BY best DESC LIMIT 5");
$st->execute([$id]);
$prs = $st->fetchAll();

$months = $pdo->prepare("SELECT DISTINCT DATE_FORMAT(log_date, '%Y-%m') m FROM workout_logs WHERE user_id = ? ORDER BY m DESC");
$months->execute([$id]);
$months = $months->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Workout History';
require_once 'includes/header.php';
?>
<section class="page-head small"><div class="container"><h1>WORKOUT <span>HISTORY</span></h1></div></section>
<section class="section">
    <div class="container">
        <div class="stat-grid three">
            <div class="stat"><div class="stat-ico red">🏋️</div><div><small>Total Workouts</small><b><?= (int)$tot['n'] ?></b></div></div>
            <div class="stat"><div class="stat-ico blue">⏱️</div><div><small>Total Time</small><b><?= round($tot['mins'] / 60, 1) ?> hrs</b></div></div>
            <div class="stat"><div class="stat-ico orange">🔥</div><div><small>Calories Burned</small><b><?= number_format($tot['kcal']) ?></b></div></div>
        </div>
        <div class="dash-grid">
            <div class="dash-col">
                <div class="card">
                    <div class="card-head">
                        <h3>Sessions</h3>
                        <form method="get" class="inline-form">
                            <select name="month" class="auto-submit">
                                <option value="">All months</option>
                                <?php foreach ($months as $m): ?><option value="<?= e($m) ?>" <?= $m === $month ? 'selected' : '' ?>><?= date('F Y', strtotime($m . '-01')) ?></option><?php endforeach; ?>
                            </select>
                        </form>
                    </div>
                    <?php if (!$logs): ?>
                        <div class="empty small-empty"><div class="empty-ico">📜</div><p>No workouts logged yet.</p><a href="log_workout.php" class="btn btn-sm">Log your first workout</a></div>
                    <?php endif; ?>
                    <?php foreach ($logs as $l): ?>
                        <details class="history-item">
                            <summary>
                                <div class="lr-date"><b><?= date('d', strtotime($l['log_date'])) ?></b><small><?= date('M', strtotime($l['log_date'])) ?></small></div>
                                <div class="grow"><b><?= e($l['title'] ?: 'Custom Workout') ?><?= $l['day_number'] ? ' · Day ' . (int)$l['day_number'] : '' ?></b>
                                    <div class="muted small"><?= count($items[$l['log_id']] ?? []) ?> exercises · <?= (int)$l['duration_min'] ?> min · <?= (int)$l['calories_burned'] ?> kcal</div></div>
                                <span class="chev">▾</span>
                            </summary>
                            <div class="hi-body">
                                <table class="table compact">
                                    <thead><tr><th>Exercise</th><th>Sets</th><th>Reps</th><th>Weight</th></tr></thead>
                                    <tbody>
                                    <?php foreach ($items[$l['log_id']] ?? [] as $it): ?>
                                        <tr><td data-label="Exercise"><?= muscle_emoji($it['muscle_group']) ?> <?= e($it['name']) ?></td><td data-label="Sets"><?= (int)$it['sets'] ?></td><td data-label="Reps"><?= (int)$it['reps'] ?></td><td data-label="Weight"><?= $it['weight_kg'] !== null ? e($it['weight_kg']) . ' kg' : '—' ?></td></tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                                <?php if ($l['notes']): ?><p class="small">📝 <?= e($l['notes']) ?></p><?php endif; ?>
                                <form method="post" onsubmit="return confirm('Delete this workout?')">
                                    <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="log_id" value="<?= (int)$l['log_id'] ?>">
                                    <button class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </div>
                        </details>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="dash-col">
                <div class="card">
                    <h3>🏅 Personal Records</h3>
                    <?php if (!$prs): ?><p class="muted small">Log exercises with weight to see your records.</p><?php endif; ?>
                    <?php foreach ($prs as $i => $pr): ?>
                        <div class="list-row"><span class="rank"><?= $i + 1 ?></span><div class="grow"><?= e($pr['name']) ?></div><b><?= e($pr['best']) ?> kg</b></div>
                    <?php endforeach; ?>
                </div>
                <a href="log_workout.php" class="btn btn-block btn-lg">+ Log New Workout</a>
            </div>
        </div>
    </div>
</section>
<?php require_once 'includes/footer.php'; ?>
