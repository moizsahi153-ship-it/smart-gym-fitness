<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$blank = ['exercise_id' => 0, 'name' => '', 'muscle_group' => 'Chest', 'equipment' => 'Bodyweight', 'difficulty' => 'Beginner', 'calories_per_min' => 6, 'instructions' => ''];
$edit = $blank;
$errors = [];
if (isset($_GET['edit'])) {
    $st = $pdo->prepare("SELECT * FROM exercises WHERE exercise_id = ?");
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: $blank;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int)($_POST['exercise_id'] ?? 0);
    if (($_POST['action'] ?? '') === 'delete') {
        $used = $pdo->prepare("SELECT (SELECT COUNT(*) FROM plan_exercises WHERE exercise_id = ?) + (SELECT COUNT(*) FROM workout_log_items WHERE exercise_id = ?)");
        $used->execute([$id, $id]);
        if ($used->fetchColumn() > 0) flash('error', 'This exercise is used in plans or workout logs and cannot be deleted.');
        else { $pdo->prepare("DELETE FROM exercises WHERE exercise_id = ?")->execute([$id]); flash('success', 'Exercise deleted.'); }
        redirect('exercises.php');
    }
    $edit = [
        'exercise_id' => $id,
        'name' => trim($_POST['name'] ?? ''),
        'muscle_group' => $_POST['muscle_group'] ?? '',
        'equipment' => trim($_POST['equipment'] ?? ''),
        'difficulty' => $_POST['difficulty'] ?? '',
        'calories_per_min' => (float)($_POST['calories_per_min'] ?? 0),
        'instructions' => trim(preg_replace("/\r?\n+/", '|', $_POST['instructions'] ?? '')),
    ];
    if (strlen($edit['name']) < 2) $errors[] = 'Name is required.';
    if (!in_array($edit['muscle_group'], muscle_groups(), true)) $errors[] = 'Invalid muscle group.';
    if (!in_array($edit['difficulty'], levels(), true)) $errors[] = 'Invalid difficulty.';
    if ($edit['calories_per_min'] <= 0 || $edit['calories_per_min'] > 25) $errors[] = 'Calories per minute must be between 0.1 and 25.';
    if (!$errors) {
        $vals = [$edit['name'], $edit['muscle_group'], $edit['equipment'], $edit['difficulty'], $edit['calories_per_min'], $edit['instructions']];
        if ($id) { $vals[] = $id; $pdo->prepare("UPDATE exercises SET name=?, muscle_group=?, equipment=?, difficulty=?, calories_per_min=?, instructions=? WHERE exercise_id=?")->execute($vals); }
        else $pdo->prepare("INSERT INTO exercises (name, muscle_group, equipment, difficulty, calories_per_min, instructions) VALUES (?,?,?,?,?,?)")->execute($vals);
        flash('success', 'Exercise saved.');
        redirect('exercises.php');
    }
}
$mg = $_GET['muscle'] ?? '';
$st = $pdo->prepare("SELECT * FROM exercises" . (in_array($mg, muscle_groups(), true) ? " WHERE muscle_group = ?" : "") . " ORDER BY muscle_group, name");
$st->execute(in_array($mg, muscle_groups(), true) ? [$mg] : []);
$list = $st->fetchAll();

$pageTitle = 'Exercises';
require_once 'header.php';
?>
<div class="dash-grid">
    <div class="card">
        <form class="toolbar" method="get">
            <select name="muscle" class="auto-submit"><option value="">All muscle groups</option><?php foreach (muscle_groups() as $m): ?><option <?= $mg === $m ? 'selected' : '' ?>><?= $m ?></option><?php endforeach; ?></select>
            <span class="muted small push-right"><?= count($list) ?> exercise(s)</span>
        </form>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Name</th><th>Muscle</th><th>Equipment</th><th>Level</th><th>kcal/min</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($list as $x): ?>
                <tr>
                    <td data-label="Name"><b><?= muscle_emoji($x['muscle_group']) ?> <?= e($x['name']) ?></b></td>
                    <td data-label="Muscle"><?= e($x['muscle_group']) ?></td>
                    <td data-label="Equipment"><?= e($x['equipment']) ?></td>
                    <td data-label="Level"><?= level_badge($x['difficulty']) ?></td>
                    <td data-label="kcal/min"><?= e($x['calories_per_min']) ?></td>
                    <td class="actions">
                        <a href="?edit=<?= (int)$x['exercise_id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                        <form method="post" class="inline-form" onsubmit="return confirm('Delete this exercise?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="exercise_id" value="<?= (int)$x['exercise_id'] ?>"><button class="btn btn-sm btn-danger">Delete</button></form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
    <form method="post" class="card validate-form sticky" novalidate>
        <?= csrf_field() ?><input type="hidden" name="exercise_id" value="<?= (int)$edit['exercise_id'] ?>">
        <h3><?= $edit['exercise_id'] ? 'Edit Exercise' : 'Add Exercise' ?></h3>
        <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
        <div class="form-group"><label>Name</label><input type="text" name="name" value="<?= e($edit['name']) ?>" required minlength="2"></div>
        <div class="form-row">
            <div class="form-group"><label>Muscle Group</label><select name="muscle_group"><?php foreach (muscle_groups() as $m): ?><option <?= $edit['muscle_group'] === $m ? 'selected' : '' ?>><?= $m ?></option><?php endforeach; ?></select></div>
            <div class="form-group"><label>Difficulty</label><select name="difficulty"><?php foreach (levels() as $l): ?><option <?= $edit['difficulty'] === $l ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Equipment</label><input type="text" name="equipment" value="<?= e($edit['equipment']) ?>"></div>
            <div class="form-group"><label>kcal / min</label><input type="number" name="calories_per_min" value="<?= e($edit['calories_per_min']) ?>" step="0.1" min="0.1" max="25" required></div>
        </div>
        <div class="form-group"><label>Instructions (one step per line)</label><textarea name="instructions" rows="5"><?= e(str_replace('|', "\n", $edit['instructions'])) ?></textarea></div>
        <button class="btn btn-block"><?= $edit['exercise_id'] ? 'Update' : 'Add Exercise' ?></button>
        <?php if ($edit['exercise_id']): ?><a href="exercises.php" class="btn btn-ghost btn-block mt-s">Cancel</a><?php endif; ?>
    </form>
</div>
<?php require_once 'footer.php'; ?>
