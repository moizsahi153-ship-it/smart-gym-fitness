<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$id = (int)($_GET['id'] ?? 0);
$diet = ['title' => '', 'goal' => 'general_fitness', 'description' => ''];
$rows = [];
if ($id) {
    $st = $pdo->prepare("SELECT * FROM diet_plans WHERE diet_id = ?");
    $st->execute([$id]);
    $diet = $st->fetch();
    if (!$diet) { flash('error', 'Diet plan not found.'); redirect('diet_plans.php'); }
    $st = $pdo->prepare("SELECT * FROM diet_plan_meals WHERE diet_id = ? ORDER BY FIELD(meal_type,'Breakfast','Lunch','Snack','Dinner'), id");
    $st->execute([$id]);
    $rows = $st->fetchAll();
}
$foods = $pdo->query("SELECT food_id, name, category, serving, calories FROM foods ORDER BY category, name")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $diet['title'] = trim($_POST['title'] ?? '');
    $diet['goal'] = $_POST['goal'] ?? '';
    $diet['description'] = trim($_POST['description'] ?? '');
    $rows = [];
    foreach ((array)($_POST['food_id'] ?? []) as $i => $fid) {
        if (!(int)$fid) continue;
        $mt = $_POST['meal_type'][$i] ?? 'Breakfast';
        $rows[] = ['food_id' => (int)$fid, 'meal_type' => isset(meal_types()[$mt]) ? $mt : 'Breakfast', 'servings' => max(0.25, min(10, (float)($_POST['servings'][$i] ?? 1)))];
    }
    if (strlen($diet['title']) < 3) $errors[] = 'Title is required.';
    if (!isset(goals()[$diet['goal']])) $errors[] = 'Invalid goal.';
    if (!$rows) $errors[] = 'Add at least one food item.';
    if (!$errors) {
        $pdo->beginTransaction();
        if ($id) {
            $pdo->prepare("UPDATE diet_plans SET title=?, goal=?, description=? WHERE diet_id=?")->execute([$diet['title'], $diet['goal'], $diet['description'], $id]);
            $pdo->prepare("DELETE FROM diet_plan_meals WHERE diet_id = ?")->execute([$id]);
        } else {
            $pdo->prepare("INSERT INTO diet_plans (title, goal, description) VALUES (?,?,?)")->execute([$diet['title'], $diet['goal'], $diet['description']]);
            $id = (int)$pdo->lastInsertId();
        }
        $ins = $pdo->prepare("INSERT INTO diet_plan_meals (diet_id, meal_type, food_id, servings) VALUES (?,?,?,?)");
        foreach ($rows as $r) $ins->execute([$id, $r['meal_type'], $r['food_id'], $r['servings']]);
        $pdo->commit();
        flash('success', 'Diet plan saved.');
        redirect('diet_plans.php');
    }
}
if (!$rows) $rows[] = ['food_id' => 0, 'meal_type' => 'Breakfast', 'servings' => 1];

$pageTitle = $id ? 'Edit Diet Plan' : 'New Diet Plan';
require_once 'header.php';
?>
<a href="diet_plans.php" class="link">← Back to diet plans</a>
<form method="post" class="card mt validate-form" novalidate>
    <?= csrf_field() ?>
    <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <div class="form-row">
        <div class="form-group"><label>Title</label><input type="text" name="title" value="<?= e($diet['title']) ?>" required minlength="3"></div>
        <div class="form-group"><label>Goal</label><select name="goal"><?php foreach (goals() as $k => $g): ?><option value="<?= $k ?>" <?= $diet['goal'] === $k ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="form-group"><label>Description</label><textarea name="description" rows="2"><?= e($diet['description']) ?></textarea></div>
    <h3>Meals <small class="muted" id="dietTotal"></small></h3>
    <div class="plan-rows diet-rows" id="dietRows">
        <div class="pr-head"><span>Meal</span><span>Food</span><span>Servings</span><span></span></div>
        <?php foreach ($rows as $r): ?>
            <div class="pr-row">
                <select name="meal_type[]"><?php foreach (meal_types() as $mt => $ico): ?><option <?= $r['meal_type'] === $mt ? 'selected' : '' ?>><?= $mt ?></option><?php endforeach; ?></select>
                <select name="food_id[]" class="diet-food">
                    <option value="">-- food --</option>
                    <?php foreach ($foods as $f): ?><option value="<?= (int)$f['food_id'] ?>" data-cal="<?= e($f['calories']) ?>" <?= $r['food_id'] == $f['food_id'] ? 'selected' : '' ?>><?= e($f['name']) ?> (<?= e($f['serving']) ?>, <?= round($f['calories']) ?> kcal)</option><?php endforeach; ?>
                </select>
                <input type="number" name="servings[]" value="<?= e($r['servings'] + 0) ?>" min="0.25" max="10" step="0.25" class="diet-serv">
                <button type="button" class="row-del">✕</button>
            </div>
        <?php endforeach; ?>
    </div>
    <button type="button" class="btn btn-outline btn-sm" id="addDietRow">+ Add Food</button>
    <div class="mt"><button class="btn btn-lg">Save Diet Plan</button></div>
</form>
<?php require_once 'footer.php'; ?>
