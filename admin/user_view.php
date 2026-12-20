<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT * FROM users WHERE user_id = ? AND role = 'member'");
$st->execute([$id]);
$m = $st->fetch();
if (!$m) { flash('error', 'Member not found.'); redirect('users.php'); }
$fp = fitness_profile($pdo, $m);

$st = $pdo->prepare("SELECT p.title, up.start_date, up.status FROM user_plans up JOIN workout_plans p ON p.plan_id = up.plan_id WHERE up.user_id = ? ORDER BY up.id DESC");
$st->execute([$id]);
$plans = $st->fetchAll();
$st = $pdo->prepare("SELECT w.*, p.title FROM workout_logs w LEFT JOIN workout_plans p ON p.plan_id = w.plan_id WHERE w.user_id = ? ORDER BY w.log_date DESC LIMIT 10");
$st->execute([$id]);
$logs = $st->fetchAll();
$st = $pdo->prepare("SELECT record_date, weight FROM progress_logs WHERE user_id = ? ORDER BY record_date");
$st->execute([$id]);
$prog = $st->fetchAll();

$pageTitle = 'Member: ' . $m['name'];
$useCharts = true;
require_once 'header.php';
?>
<a href="users.php" class="link">← Back to members</a>
<div class="profile-top card mt">
    <div class="big-avatar"><?= e(strtoupper(substr($m['name'], 0, 1))) ?></div>
    <div class="grow">
        <h2><?= e($m['name']) ?></h2>
        <p class="muted"><?= e($m['email']) ?> · <?= e($m['phone'] ?: 'No phone') ?> · Joined <?= nice_date($m['created_at']) ?> · Last login <?= nice_date($m['last_login'], 'd M Y, h:i A') ?></p>
        <div class="badges"><?= goal_badge($m['goal']) ?> <span class="badge badge-info"><?= ucfirst($m['gender']) ?>, <?= $fp['age'] ?> yrs</span> <span class="badge badge-<?= $m['status'] === 'active' ? 'success' : 'danger' ?>"><?= ucfirst($m['status']) ?></span></div>
    </div>
</div>
<div class="stat-grid">
    <div class="stat"><div class="stat-ico red">⚖️</div><div><small>Weight</small><b><?= e($fp['weight']) ?> kg</b><span class="muted">Target <?= e($m['target_weight'] ?: '—') ?></span></div></div>
    <div class="stat"><div class="stat-ico blue">📏</div><div><small>Height</small><b><?= e($m['height_cm']) ?> cm</b></div></div>
    <div class="stat"><div class="stat-ico orange">📊</div><div><small>BMI</small><b><?= e($fp['bmi']) ?></b><span class="badge badge-<?= $fp['bmi_cat'][1] ?>"><?= e($fp['bmi_cat'][0]) ?></span></div></div>
    <div class="stat"><div class="stat-ico green">🔥</div><div><small>Calorie Target</small><b><?= $fp['calories'] ?></b><span class="muted">TDEE <?= $fp['tdee'] ?></span></div></div>
</div>
<div class="dash-grid">
    <div class="dash-col">
        <div class="card"><h3>Weight History</h3><?php if (count($prog) > 1): ?><div class="chart-box"><canvas id="uWeight"></canvas></div><?php else: ?><p class="muted">Not enough data.</p><?php endif; ?></div>
        <div class="card"><h3>Recent Workouts</h3>
            <div class="table-wrap"><table class="table"><thead><tr><th>Date</th><th>Workout</th><th>Duration</th><th>Calories</th></tr></thead><tbody>
            <?php if (!$logs): ?><tr><td colspan="4" class="center muted">No workouts.</td></tr><?php endif; ?>
            <?php foreach ($logs as $l): ?><tr><td data-label="Date"><?= nice_date($l['log_date']) ?></td><td data-label="Workout"><?= e($l['title'] ?: 'Custom') ?><?= $l['day_number'] ? ' · Day ' . (int)$l['day_number'] : '' ?></td><td data-label="Duration"><?= (int)$l['duration_min'] ?> min</td><td data-label="Calories"><?= (int)$l['calories_burned'] ?></td></tr><?php endforeach; ?>
            </tbody></table></div>
        </div>
    </div>
    <div class="dash-col">
        <div class="card"><h3>Plan History</h3>
            <?php if (!$plans): ?><p class="muted small">No plans joined.</p><?php endif; ?>
            <?php foreach ($plans as $p): ?><div class="list-row"><div class="grow"><b><?= e($p['title']) ?></b><div class="muted small">Started <?= nice_date($p['start_date']) ?></div></div><span class="badge badge-<?= ['active' => 'success', 'completed' => 'primary', 'dropped' => 'danger'][$p['status']] ?>"><?= ucfirst($p['status']) ?></span></div><?php endforeach; ?>
        </div>
    </div>
</div>
<?php
$pageScript = '<script>initSimpleLine("uWeight", ' . json_encode(array_map(fn($p) => date('d M', strtotime($p['record_date'])), $prog)) . ', ' . json_encode(array_map(fn($p) => (float)$p['weight'], $prog)) . ', "Weight (kg)");</script>';
require_once 'footer.php';
?>
