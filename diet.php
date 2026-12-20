<?php
require_once 'includes/functions.php';

// apply a diet plan to a day's meal log
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();
    check_csrf();
    $dietId = (int)($_POST['diet_id'] ?? 0);
    $date = $_POST['date'] ?? date('Y-m-d');
    if (!valid_date($date)) $date = date('Y-m-d');
    $st = $pdo->prepare("SELECT meal_type, food_id, servings FROM diet_plan_meals WHERE diet_id = ?");
    $st->execute([$dietId]);
    $meals = $st->fetchAll();
    if ($meals) {
        if (!empty($_POST['replace'])) {
            $pdo->prepare("DELETE FROM meal_logs WHERE user_id = ? AND log_date = ?")->execute([uid(), $date]);
        }
        $ins = $pdo->prepare("INSERT INTO meal_logs (user_id, log_date, meal_type, food_id, servings) VALUES (?,?,?,?,?)");
        foreach ($meals as $m) $ins->execute([uid(), $date, $m['meal_type'], $m['food_id'], $m['servings']]);
        flash('success', 'Diet plan added to your meal planner for ' . nice_date($date) . '.');
    }
    redirect('meal_planner.php?date=' . $date);
}

$diets = $pdo->query("SELECT * FROM diet_plans ORDER BY FIELD(goal,'fat_loss','muscle_gain','general_fitness'), diet_id")->fetchAll();
$st = $pdo->query("SELECT dm.*, f.name, f.serving, f.calories, f.protein, f.carbs, f.fat FROM diet_plan_meals dm JOIN foods f ON f.food_id = dm.food_id
                   ORDER BY FIELD(dm.meal_type,'Breakfast','Lunch','Snack','Dinner'), dm.id");
$meals = [];
foreach ($st->fetchAll() as $m) $meals[$m['diet_id']][$m['meal_type']][] = $m;

$myGoal = is_logged_in() ? (current_user($pdo)['goal'] ?? '') : '';
$pageTitle = 'Diet Plans';
require_once 'includes/header.php';
?>
<section class="page-head">
    <div class="container">
        <span class="eyebrow">Nutrition</span>
        <h1>DIET <span>PLANS</span></h1>
        <p>Balanced one-day meal plans for every goal — with full calorie and macro details.</p>
    </div>
</section>
<section class="section">
    <div class="container">
        <div class="chips center-chips" data-filter="diet">
            <button class="chip <?= $myGoal ? '' : 'active' ?>" data-val="all">All</button>
            <?php foreach (goals() as $k => $g): ?><button class="chip <?= $myGoal === $k ? 'active' : '' ?>" data-val="<?= $k ?>"><?= e($g) ?></button><?php endforeach; ?>
        </div>
        <div class="diet-grid" id="dietGrid">
            <?php foreach ($diets as $d):
                $tot = ['cal' => 0, 'p' => 0, 'c' => 0, 'f' => 0];
                foreach ($meals[$d['diet_id']] ?? [] as $list) foreach ($list as $m) {
                    $tot['cal'] += $m['calories'] * $m['servings']; $tot['p'] += $m['protein'] * $m['servings'];
                    $tot['c'] += $m['carbs'] * $m['servings'];       $tot['f'] += $m['fat'] * $m['servings'];
                } ?>
                <div class="diet-card" data-goal="<?= e($d['goal']) ?>">
                    <div class="diet-head">
                        <div><?= goal_badge($d['goal']) ?><h3><?= e($d['title']) ?></h3><p class="muted small"><?= e($d['description']) ?></p></div>
                        <div class="kcal-circle"><b><?= round($tot['cal']) ?></b><small>kcal</small></div>
                    </div>
                    <div class="macro-chips">
                        <span class="m-p">Protein <?= round($tot['p']) ?>g</span>
                        <span class="m-c">Carbs <?= round($tot['c']) ?>g</span>
                        <span class="m-f">Fat <?= round($tot['f']) ?>g</span>
                    </div>
                    <?php foreach (meal_types() as $mt => $ico): if (empty($meals[$d['diet_id']][$mt])) continue; ?>
                        <div class="meal-block">
                            <h4><?= $ico ?> <?= $mt ?></h4>
                            <?php foreach ($meals[$d['diet_id']][$mt] as $m): ?>
                                <div class="meal-line"><span><?= e($m['name']) ?> <small class="muted">(<?= e($m['servings'] + 0) ?> × <?= e($m['serving']) ?>)</small></span><b><?= round($m['calories'] * $m['servings']) ?> kcal</b></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                    <?php if (is_logged_in()): ?>
                        <form method="post" class="apply-form">
                            <?= csrf_field() ?><input type="hidden" name="diet_id" value="<?= (int)$d['diet_id'] ?>">
                            <input type="date" name="date" value="<?= date('Y-m-d') ?>">
                            <label class="check small"><input type="checkbox" name="replace" value="1"> Replace existing meals</label>
                            <button class="btn btn-sm btn-block">+ Add to My Meal Planner</button>
                        </form>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-outline btn-sm btn-block">Login to use this plan</a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="disclaimer">ℹ️ These plans are general guidance for healthy adults. If you have a medical condition, please consult a doctor or dietitian.</p>
    </div>
</section>
<?php require_once 'includes/footer.php'; ?>
