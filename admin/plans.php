<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    check_csrf();
    $pdo->prepare("DELETE FROM workout_plans WHERE plan_id = ?")->execute([(int)$_POST['plan_id']]);
    flash('success', 'Workout plan deleted.');
    redirect('plans.php');
}
$plans = $pdo->query("SELECT p.*, (SELECT COUNT(*) FROM plan_exercises pe WHERE pe.plan_id = p.plan_id) ex,
                      (SELECT COUNT(*) FROM user_plans up WHERE up.plan_id = p.plan_id AND up.status = 'active') active
                      FROM workout_plans p ORDER BY p.plan_id DESC")->fetchAll();
$pageTitle = 'Workout Plans';
require_once 'header.php';
?>
<div class="card">
    <div class="card-head"><h3><?= count($plans) ?> plans</h3><a href="plan_form.php" class="btn btn-sm">+ New Plan</a></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th></th><th>Title</th><th>Goal</th><th>Level</th><th>Schedule</th><th>Exercises</th><th>Active Members</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($plans as $p): ?>
                <tr>
                    <td><span class="emoji-dot" style="background: <?= e($p['color']) ?>"><?= e($p['emoji']) ?></span></td>
                    <td data-label="Title"><b><?= e($p['title']) ?></b></td>
                    <td data-label="Goal"><?= goal_badge($p['goal']) ?></td>
                    <td data-label="Level"><?= level_badge($p['level']) ?></td>
                    <td data-label="Schedule"><?= (int)$p['duration_weeks'] ?> wks · <?= (int)$p['days_per_week'] ?> d/wk</td>
                    <td data-label="Exercises"><?= (int)$p['ex'] ?></td>
                    <td data-label="Active"><?= (int)$p['active'] ?></td>
                    <td class="actions">
                        <a href="../workout_plan.php?id=<?= (int)$p['plan_id'] ?>" target="_blank" class="btn btn-sm btn-ghost">View</a>
                        <a href="plan_form.php?id=<?= (int)$p['plan_id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                        <form method="post" class="inline-form" onsubmit="return confirm('Delete this plan? Members using it will lose it.')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="plan_id" value="<?= (int)$p['plan_id'] ?>"><button class="btn btn-sm btn-danger">Delete</button></form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once 'footer.php'; ?>
