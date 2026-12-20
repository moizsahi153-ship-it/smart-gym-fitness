<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    check_csrf();
    $pdo->prepare("DELETE FROM diet_plans WHERE diet_id = ?")->execute([(int)$_POST['diet_id']]);
    flash('success', 'Diet plan deleted.');
    redirect('diet_plans.php');
}
$diets = $pdo->query("SELECT d.*, COUNT(m.id) items, COALESCE(SUM(f.calories * m.servings),0) kcal, COALESCE(SUM(f.protein * m.servings),0) protein
                      FROM diet_plans d LEFT JOIN diet_plan_meals m ON m.diet_id = d.diet_id LEFT JOIN foods f ON f.food_id = m.food_id
                      GROUP BY d.diet_id ORDER BY d.diet_id DESC")->fetchAll();
$pageTitle = 'Diet Plans';
require_once 'header.php';
?>
<div class="card">
    <div class="card-head"><h3><?= count($diets) ?> diet plans</h3><a href="diet_form.php" class="btn btn-sm">+ New Diet Plan</a></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Title</th><th>Goal</th><th>Food Items</th><th>Total kcal</th><th>Protein</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($diets as $d): ?>
            <tr>
                <td data-label="Title"><b><?= e($d['title']) ?></b><br><small class="muted"><?= e(mb_strimwidth($d['description'], 0, 60, '…')) ?></small></td>
                <td data-label="Goal"><?= goal_badge($d['goal']) ?></td>
                <td data-label="Items"><?= (int)$d['items'] ?></td>
                <td data-label="kcal"><b><?= round($d['kcal']) ?></b></td>
                <td data-label="Protein"><?= round($d['protein']) ?> g</td>
                <td class="actions">
                    <a href="diet_form.php?id=<?= (int)$d['diet_id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                    <form method="post" class="inline-form" onsubmit="return confirm('Delete this diet plan?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="diet_id" value="<?= (int)$d['diet_id'] ?>"><button class="btn btn-sm btn-danger">Delete</button></form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
<?php require_once 'footer.php'; ?>
