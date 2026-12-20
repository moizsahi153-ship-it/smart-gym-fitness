<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$blank = ['food_id' => 0, 'name' => '', 'category' => 'Protein', 'serving' => '100 g', 'calories' => '', 'protein' => '', 'carbs' => '', 'fat' => ''];
$edit = $blank;
$errors = [];
if (isset($_GET['edit'])) {
    $st = $pdo->prepare("SELECT * FROM foods WHERE food_id = ?");
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: $blank;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int)($_POST['food_id'] ?? 0);
    if (($_POST['action'] ?? '') === 'delete') {
        $used = $pdo->prepare("SELECT (SELECT COUNT(*) FROM meal_logs WHERE food_id = ?) + (SELECT COUNT(*) FROM diet_plan_meals WHERE food_id = ?)");
        $used->execute([$id, $id]);
        if ($used->fetchColumn() > 0) flash('error', 'This food is used in meal logs or diet plans and cannot be deleted.');
        else { $pdo->prepare("DELETE FROM foods WHERE food_id = ?")->execute([$id]); flash('success', 'Food deleted.'); }
        redirect('foods.php');
    }
    $edit = ['food_id' => $id, 'name' => trim($_POST['name'] ?? ''), 'category' => $_POST['category'] ?? '', 'serving' => trim($_POST['serving'] ?? ''),
             'calories' => (float)($_POST['calories'] ?? -1), 'protein' => (float)($_POST['protein'] ?? -1), 'carbs' => (float)($_POST['carbs'] ?? -1), 'fat' => (float)($_POST['fat'] ?? -1)];
    if (strlen($edit['name']) < 2) $errors[] = 'Name is required.';
    if (!in_array($edit['category'], food_categories(), true)) $errors[] = 'Invalid category.';
    if ($edit['serving'] === '') $errors[] = 'Serving size is required.';
    foreach (['calories' => 2000, 'protein' => 200, 'carbs' => 300, 'fat' => 200] as $k => $max) if ($edit[$k] < 0 || $edit[$k] > $max) $errors[] = ucfirst($k) . " must be between 0 and $max.";
    if (!$errors) {
        $vals = [$edit['name'], $edit['category'], $edit['serving'], $edit['calories'], $edit['protein'], $edit['carbs'], $edit['fat']];
        if ($id) { $vals[] = $id; $pdo->prepare("UPDATE foods SET name=?, category=?, serving=?, calories=?, protein=?, carbs=?, fat=? WHERE food_id=?")->execute($vals); }
        else $pdo->prepare("INSERT INTO foods (name, category, serving, calories, protein, carbs, fat) VALUES (?,?,?,?,?,?,?)")->execute($vals);
        flash('success', 'Food saved.');
        redirect('foods.php');
    }
}
$cat = $_GET['category'] ?? '';
$q = trim($_GET['q'] ?? '');
$sql = "SELECT * FROM foods WHERE 1";
$params = [];
if (in_array($cat, food_categories(), true)) { $sql .= " AND category = ?"; $params[] = $cat; }
if ($q !== '') { $sql .= " AND name LIKE ?"; $params[] = "%$q%"; }
$st = $pdo->prepare($sql . " ORDER BY category, name");
$st->execute($params);
$list = $st->fetchAll();

$pageTitle = 'Foods Database';
require_once 'header.php';
?>
<div class="dash-grid">
    <div class="card">
        <form class="toolbar" method="get">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search food">
            <select name="category"><option value="">All categories</option><?php foreach (food_categories() as $c): ?><option <?= $cat === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select>
            <button class="btn btn-sm">Filter</button>
            <span class="muted small push-right"><?= count($list) ?> food(s)</span>
        </form>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Food</th><th>Category</th><th>Serving</th><th>kcal</th><th>P</th><th>C</th><th>F</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($list as $f): ?>
                <tr>
                    <td data-label="Food"><b><?= e($f['name']) ?></b></td><td data-label="Category"><?= e($f['category']) ?></td><td data-label="Serving"><?= e($f['serving']) ?></td>
                    <td data-label="kcal"><b><?= round($f['calories']) ?></b></td><td data-label="Protein"><?= e($f['protein'] + 0) ?></td><td data-label="Carbs"><?= e($f['carbs'] + 0) ?></td><td data-label="Fat"><?= e($f['fat'] + 0) ?></td>
                    <td class="actions">
                        <a href="?edit=<?= (int)$f['food_id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                        <form method="post" class="inline-form" onsubmit="return confirm('Delete this food?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="food_id" value="<?= (int)$f['food_id'] ?>"><button class="btn btn-sm btn-danger">Delete</button></form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
    <form method="post" class="card validate-form sticky" novalidate>
        <?= csrf_field() ?><input type="hidden" name="food_id" value="<?= (int)$edit['food_id'] ?>">
        <h3><?= $edit['food_id'] ? 'Edit Food' : 'Add Food' ?></h3>
        <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
        <div class="form-group"><label>Name</label><input type="text" name="name" value="<?= e($edit['name']) ?>" required minlength="2"></div>
        <div class="form-row">
            <div class="form-group"><label>Category</label><select name="category"><?php foreach (food_categories() as $c): ?><option <?= $edit['category'] === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select></div>
            <div class="form-group"><label>Serving</label><input type="text" name="serving" value="<?= e($edit['serving']) ?>" required placeholder="e.g. 1 cup"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Calories</label><input type="number" name="calories" value="<?= e($edit['calories']) ?>" min="0" max="2000" step="0.1" required></div>
            <div class="form-group"><label>Protein (g)</label><input type="number" name="protein" value="<?= e($edit['protein']) ?>" min="0" max="200" step="0.1" required></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Carbs (g)</label><input type="number" name="carbs" value="<?= e($edit['carbs']) ?>" min="0" max="300" step="0.1" required></div>
            <div class="form-group"><label>Fat (g)</label><input type="number" name="fat" value="<?= e($edit['fat']) ?>" min="0" max="200" step="0.1" required></div>
        </div>
        <button class="btn btn-block"><?= $edit['food_id'] ? 'Update' : 'Add Food' ?></button>
        <?php if ($edit['food_id']): ?><a href="foods.php" class="btn btn-ghost btn-block mt-s">Cancel</a><?php endif; ?>
    </form>
</div>
<?php require_once 'footer.php'; ?>
