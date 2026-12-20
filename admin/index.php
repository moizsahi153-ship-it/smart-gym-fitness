<?php
$pageTitle = 'Dashboard';
$useCharts = true;
require_once 'header.php';

$q = fn($sql) => $pdo->query($sql)->fetchColumn();
$stats = [
    'members'  => $q("SELECT COUNT(*) FROM users WHERE role = 'member'"),
    'new'      => $q("SELECT COUNT(*) FROM users WHERE role = 'member' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)"),
    'active'   => $q("SELECT COUNT(DISTINCT user_id) FROM workout_logs WHERE log_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)"),
    'workouts' => $q("SELECT COUNT(*) FROM workout_logs"),
    'plans'    => $q("SELECT COUNT(*) FROM workout_plans"),
    'exercises'=> $q("SELECT COUNT(*) FROM exercises"),
    'foods'    => $q("SELECT COUNT(*) FROM foods"),
    'kcal'     => $q("SELECT COALESCE(SUM(calories_burned),0) FROM workout_logs"),
];

// workouts per day (last 14 days)
$rows = $pdo->query("SELECT log_date, COUNT(*) c FROM workout_logs WHERE log_date >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY log_date")->fetchAll(PDO::FETCH_KEY_PAIR);
$dayLabels = $dayCounts = [];
for ($i = 13; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i day"));
    $dayLabels[] = date('d M', strtotime($d));
    $dayCounts[] = (int)($rows[$d] ?? 0);
}
$goalsDist = $pdo->query("SELECT goal, COUNT(*) c FROM users WHERE role = 'member' GROUP BY goal")->fetchAll(PDO::FETCH_KEY_PAIR);
$popular = $pdo->query("SELECT p.title, p.emoji, COUNT(up.id) members, SUM(up.status = 'active') active FROM workout_plans p
                        LEFT JOIN user_plans up ON up.plan_id = p.plan_id GROUP BY p.plan_id, p.title, p.emoji ORDER BY members DESC LIMIT 5")->fetchAll();
$newest = $pdo->query("SELECT user_id, name, email, goal, created_at FROM users WHERE role = 'member' ORDER BY created_at DESC LIMIT 6")->fetchAll();
$msgs = $pdo->query("SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 4")->fetchAll();
?>
<div class="stat-grid admin-stats">
    <div class="stat"><div class="stat-ico red">👥</div><div><small>Total Members</small><b><?= (int)$stats['members'] ?></b><span class="up">+<?= (int)$stats['new'] ?> this month</span></div></div>
    <div class="stat"><div class="stat-ico green">⚡</div><div><small>Active (7 days)</small><b><?= (int)$stats['active'] ?></b></div></div>
    <div class="stat"><div class="stat-ico blue">🏋️</div><div><small>Workouts Logged</small><b><?= (int)$stats['workouts'] ?></b></div></div>
    <div class="stat"><div class="stat-ico orange">🔥</div><div><small>Calories Burned</small><b><?= number_format($stats['kcal']) ?></b></div></div>
    <div class="stat"><div class="stat-ico purple">📚</div><div><small>Content</small><b><?= (int)$stats['plans'] ?> plans</b><span class="muted"><?= (int)$stats['exercises'] ?> exercises · <?= (int)$stats['foods'] ?> foods</span></div></div>
</div>

<div class="dash-grid">
    <div class="dash-col">
        <div class="card"><h3>📅 Workouts Logged (last 14 days)</h3><div class="chart-box"><canvas id="aWorkouts"></canvas></div></div>
        <div class="card">
            <div class="card-head"><h3>🆕 Newest Members</h3><a href="users.php" class="link small">All members →</a></div>
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Name</th><th>Email</th><th>Goal</th><th>Joined</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($newest as $m): ?>
                    <tr><td data-label="Name"><b><?= e($m['name']) ?></b></td><td data-label="Email"><?= e($m['email']) ?></td><td data-label="Goal"><?= goal_badge($m['goal']) ?></td><td data-label="Joined"><?= nice_date($m['created_at']) ?></td><td><a href="user_view.php?id=<?= (int)$m['user_id'] ?>" class="btn btn-sm btn-ghost">View</a></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </div>
    </div>
    <div class="dash-col">
        <div class="card"><h3>🎯 Member Goals</h3><div class="chart-box small-chart"><canvas id="aGoals"></canvas></div></div>
        <div class="card">
            <h3>🔥 Popular Plans</h3>
            <?php foreach ($popular as $i => $p): ?>
                <div class="list-row"><span class="rank"><?= $i + 1 ?></span><div class="grow"><?= e($p['emoji']) ?> <?= e($p['title']) ?></div><b><?= (int)$p['members'] ?></b><small class="muted">&nbsp;joined</small></div>
            <?php endforeach; ?>
        </div>
        <div class="card">
            <div class="card-head"><h3>✉️ Latest Messages</h3><a href="messages.php" class="link small">Inbox →</a></div>
            <?php if (!$msgs): ?><p class="muted small">No messages.</p><?php endif; ?>
            <?php foreach ($msgs as $m): ?>
                <div class="msg-mini <?= $m['is_read'] ? '' : 'unread' ?>"><b><?= e($m['name']) ?></b> — <?= e($m['subject']) ?><small class="muted"><?= nice_date($m['created_at'], 'd M, h:i A') ?></small></div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php
$gl = [];
$gv = [];
foreach (goals() as $k => $g) { $gl[] = $g; $gv[] = (int)($goalsDist[$k] ?? 0); }
$pageScript = '<script>initAdminCharts(' . json_encode(['days' => $dayLabels, 'counts' => $dayCounts, 'goalLabels' => $gl, 'goalValues' => $gv]) . ');</script>';
require_once 'footer.php';
?>
