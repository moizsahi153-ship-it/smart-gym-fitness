<?php
require_once 'includes/functions.php';
$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT * FROM workout_plans WHERE plan_id = ?");
$st->execute([$id]);
$plan = $st->fetch();
if (!$plan) {
    flash('error', 'Workout plan not found.');
    redirect('workouts.php');
}

// join / leave plan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();
    check_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'join') {
        $pdo->prepare("UPDATE user_plans SET status = 'dropped' WHERE user_id = ? AND status = 'active'")->execute([uid()]);
        $pdo->prepare("INSERT INTO user_plans (user_id, plan_id, start_date, status) VALUES (?, ?, CURDATE(), 'active')")->execute([uid(), $id]);
        flash('success', 'You joined "' . $plan['title'] . '". Day 1 is ready on your dashboard!');
    } elseif ($action === 'complete' || $action === 'leave') {
        $pdo->prepare("UPDATE user_plans SET status = ? WHERE user_id = ? AND plan_id = ? AND status = 'active'")
            ->execute([$action === 'complete' ? 'completed' : 'dropped', uid(), $id]);
        flash('success', $action === 'complete' ? 'Congratulations on completing the plan! 🏆' : 'You left this plan.');
    }
    redirect('workout_plan.php?id=' . $id);
}

$st = $pdo->prepare("SELECT pe.*, e.name, e.muscle_group, e.equipment, e.instructions FROM plan_exercises pe
                     JOIN exercises e ON e.exercise_id = pe.exercise_id WHERE pe.plan_id = ? ORDER BY pe.day_number, pe.sort_order");
$st->execute([$id]);
$days = [];
foreach ($st->fetchAll() as $row) {
    $days[$row['day_number']]['title'] = $row['day_title'];
    $days[$row['day_number']]['items'][] = $row;
}

$isActive = false;
if (is_logged_in()) {
    $st = $pdo->prepare("SELECT 1 FROM user_plans WHERE user_id = ? AND plan_id = ? AND status = 'active'");
    $st->execute([uid(), $id]);
    $isActive = (bool)$st->fetchColumn();
}

$pageTitle = $plan['title'];
require_once 'includes/header.php';
?>
<section class="plan-hero" style="--pc: <?= e($plan['color']) ?>">
    <div class="container plan-hero-inner">
        <div class="ph-emoji"><?= e($plan['emoji']) ?></div>
        <div class="grow">
            <div class="badges"><?= goal_badge($plan['goal']) ?> <?= level_badge($plan['level']) ?></div>
            <h1><?= e($plan['title']) ?></h1>
            <p><?= e($plan['description']) ?></p>
            <div class="plan-meta light">
                <span>📅 <?= (int)$plan['duration_weeks'] ?> weeks</span>
                <span>🔁 <?= (int)$plan['days_per_week'] ?> days / week</span>
                <span>🏋️ <?= array_sum(array_map(fn($d) => count($d['items']), $days)) ?> exercises</span>
            </div>
        </div>
        <div class="ph-action">
            <?php if (!is_logged_in()): ?>
                <a href="login.php" class="btn btn-lg btn-white">Login to Join</a>
            <?php elseif ($isActive): ?>
                <span class="badge badge-success big">✔ Your active plan</span>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="complete"><button class="btn btn-white btn-sm btn-block">🏆 Mark Completed</button></form>
                <form method="post" onsubmit="return confirm('Leave this plan?')"><?= csrf_field() ?><input type="hidden" name="action" value="leave"><button class="btn btn-ghost-light btn-sm btn-block">Leave Plan</button></form>
            <?php else: ?>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="join"><button class="btn btn-lg btn-white">+ Join This Plan</button></form>
                <small class="muted-light">Joining replaces your current active plan.</small>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="day-tabs" id="dayTabs">
            <?php foreach ($days as $n => $d): ?>
                <button class="day-tab <?= $n === array_key_first($days) ? 'active' : '' ?>" data-day="<?= $n ?>"><b>Day <?= $n ?></b><small><?= e($d['title']) ?></small></button>
            <?php endforeach; ?>
        </div>
        <?php foreach ($days as $n => $d): ?>
            <div class="day-panel <?= $n === array_key_first($days) ? 'active' : '' ?>" data-day="<?= $n ?>">
                <div class="card">
                    <div class="card-head">
                        <h3>Day <?= $n ?> — <?= e($d['title']) ?></h3>
                        <?php if ($isActive): ?><a href="log_workout.php?plan=<?= $id ?>&day=<?= $n ?>" class="btn btn-sm">▶ Log this workout</a><?php endif; ?>
                    </div>
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>#</th><th>Exercise</th><th>Muscle</th><th>Sets</th><th>Reps</th><th>Rest</th><th></th></tr></thead>
                            <tbody>
                            <?php foreach ($d['items'] as $i => $ex): ?>
                                <tr>
                                    <td data-label="#"><?= $i + 1 ?></td>
                                    <td data-label="Exercise"><b><?= muscle_emoji($ex['muscle_group']) ?> <?= e($ex['name']) ?></b><br><small class="muted"><?= e($ex['equipment']) ?></small></td>
                                    <td data-label="Muscle"><?= e($ex['muscle_group']) ?></td>
                                    <td data-label="Sets"><b><?= (int)$ex['sets'] ?></b></td>
                                    <td data-label="Reps"><?= e($ex['reps']) ?></td>
                                    <td data-label="Rest"><?= (int)$ex['rest_sec'] ?>s</td>
                                    <td><button type="button" class="btn btn-sm btn-ghost how-btn" data-title="<?= e($ex['name']) ?>" data-text="<?= e($ex['instructions']) ?>">How?</button></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        <div class="card tips">
            <h3>💡 Training Tips</h3>
            <ul>
                <li>Warm up for 5–10 minutes before every session and stretch after.</li>
                <li>Use the rest timer on the Log page to keep rest periods consistent.</li>
                <li>Increase weight or reps a little each week (progressive overload).</li>
                <li>Sleep 7–8 hours and hit your protein target for the best results.</li>
            </ul>
        </div>
    </div>
</section>
<?php require_once 'includes/modal.php'; ?>
<?php require_once 'includes/footer.php'; ?>
