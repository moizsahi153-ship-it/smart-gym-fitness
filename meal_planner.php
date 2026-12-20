<?php
require_once 'includes/functions.php';
require_login();
$id = uid();
$u  = current_user($pdo);
$fp = fitness_profile($pdo, $u);

$date = $_GET['date'] ?? $_POST['date'] ?? date('Y-m-d');
if (!valid_date($date)) $date = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $food = (int)($_POST['food_id'] ?? 0);
        $type = $_POST['meal_type'] ?? '';
        $serv = (float)($_POST['servings'] ?? 1);
        $ok = $pdo->prepare("SELECT 1 FROM foods WHERE food_id = ?");
        $ok->execute([$food]);
        if ($ok->fetchColumn() && isset(meal_types()[$type]) && $serv > 0 && $serv <= 10) {
            $pdo->prepare("INSERT INTO meal_logs (user_id, log_date, meal_type, food_id, servings) VALUES (?,?,?,?,?)")->execute([$id, $date, $type, $food, $serv]);
            flash('success', 'Food added to ' . $type . '.');
        } else {
            flash('error', 'Please choose a food, meal and servings (0.25 – 10).');
        }
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM meal_logs WHERE id = ? AND user_id = ?")->execute([(int)$_POST['id'], $id]);
        flash('success', 'Item removed.');
    } elseif ($action === 'clear') {
        $pdo->prepare("DELETE FROM meal_logs WHERE user_id = ? AND log_date = ?")->execute([$id, $date]);
        flash('success', 'All meals for this day were cleared.');
    }
    redirect('meal_planner.php?date=' . $date);
}

$st = $pdo->prepare("SELECT m.*, f.name, f.serving, f.calories, f.protein, f.carbs, f.fat FROM meal_logs m JOIN foods f ON f.food_id = m.food_id
                     WHERE m.user_id = ? AND m.log_date = ? ORDER BY m.id");
$st->execute([$id, $date]);
$byMeal = [];
$tot = ['cal' => 0, 'p' => 0, 'c' => 0, 'f' => 0];
foreach ($st->fetchAll() as $m) {
    $byMeal[$m['meal_type']][] = $m;
    $tot['cal'] += $m['calories'] * $m['servings'];
    $tot['p']   += $m['protein'] * $m['servings'];
    $tot['c']   += $m['carbs'] * $m['servings'];
    $tot['f']   += $m['fat'] * $m['servings'];
}
$foods = $pdo->query("SELECT * FROM foods ORDER BY category, name")->fetchAll();
$remaining = $fp['calories'] - round($tot['cal']);
$prev = date('Y-m-d', strtotime($date . ' -1 day'));
$next = date('Y-m-d', strtotime($date . ' +1 day'));

$pageTitle = 'Meal Planner';
$useCharts = true;
require_once 'includes/header.php';
?>
<section class="page-head small">
    <div class="container">
        <h1>MEAL <span>PLANNER</span></h1>
        <div class="date-nav">
            <a href="?date=<?= $prev ?>" class="btn btn-sm btn-ghost-light">←</a>
            <form method="get"><input type="date" name="date" value="<?= e($date) ?>" class="auto-submit"></form>
            <a href="?date=<?= $next ?>" class="btn btn-sm btn-ghost-light">→</a>
            <?php if ($date !== date('Y-m-d')): ?><a href="meal_planner.php" class="btn btn-sm">Today</a><?php endif; ?>
        </div>
    </div>
</section>
<section class="section">
    <div class="container">
        <div class="cal-summary card">
            <div class="cs-item"><small>Target</small><b><?= $fp['calories'] ?></b></div>
            <div class="cs-op">−</div>
            <div class="cs-item"><small>Food</small><b><?= round($tot['cal']) ?></b></div>
            <div class="cs-op">=</div>
            <div class="cs-item <?= $remaining < 0 ? 'over' : 'ok' ?>"><small><?= $remaining < 0 ? 'Over' : 'Remaining' ?></small><b><?= abs($remaining) ?></b></div>
            <div class="cs-macros">
                <?php foreach ([['Protein', 'p', 'protein'], ['Carbs', 'c', 'carbs'], ['Fat', 'f', 'fat']] as $m):
                    $pct = $fp['macros'][$m[2]] ? min(100, round($tot[$m[1]] / $fp['macros'][$m[2]] * 100)) : 0; ?>
                    <div class="macro-row">
                        <div class="macro-label"><span><?= $m[0] ?></span><b><?= round($tot[$m[1]]) ?> / <?= $fp['macros'][$m[2]] ?> g</b></div>
                        <div class="progress <?= $m[1] ?>"><i style="width: <?= $pct ?>%"></i></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="dash-grid">
            <div class="dash-col">
                <?php foreach (meal_types() as $mt => $ico):
                    $list = $byMeal[$mt] ?? [];
                    $mtCal = array_sum(array_map(fn($m) => $m['calories'] * $m['servings'], $list)); ?>
                    <div class="card meal-card">
                        <div class="card-head"><h3><?= $ico ?> <?= $mt ?></h3><b class="muted"><?= round($mtCal) ?> kcal</b></div>
                        <?php if (!$list): ?><p class="muted small">Nothing logged yet.</p><?php endif; ?>
                        <?php foreach ($list as $m): ?>
                            <div class="food-row">
                                <div class="grow"><b><?= e($m['name']) ?></b><div class="muted small"><?= e($m['servings'] + 0) ?> × <?= e($m['serving']) ?> · P <?= round($m['protein'] * $m['servings']) ?>g · C <?= round($m['carbs'] * $m['servings']) ?>g · F <?= round($m['fat'] * $m['servings']) ?>g</div></div>
                                <b><?= round($m['calories'] * $m['servings']) ?></b>
                                <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><input type="hidden" name="date" value="<?= e($date) ?>"><button class="row-del" title="Remove">✕</button></form>
                            </div>
                        <?php endforeach; ?>
                        <button type="button" class="link small add-to-meal" data-meal="<?= $mt ?>">+ Add food to <?= $mt ?></button>
                    </div>
                <?php endforeach; ?>
                <?php if ($tot['cal'] > 0): ?>
                    <form method="post" onsubmit="return confirm('Clear all meals for this day?')"><?= csrf_field() ?><input type="hidden" name="action" value="clear"><input type="hidden" name="date" value="<?= e($date) ?>"><button class="btn btn-ghost btn-sm">Clear this day</button></form>
                <?php endif; ?>
            </div>

            <div class="dash-col">
                <form method="post" class="card validate-form sticky" id="addFoodForm" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="date" value="<?= e($date) ?>">
                    <h3>➕ Add Food</h3>
                    <div class="form-group"><label>Meal</label>
                        <select name="meal_type" id="mealType"><?php foreach (meal_types() as $mt => $ico): ?><option><?= $mt ?></option><?php endforeach; ?></select>
                    </div>
                    <div class="form-group"><label>Search Food</label><input type="search" id="foodSearch" placeholder="e.g. chicken, roti, apple"></div>
                    <div class="food-pick" id="foodPick">
                        <?php foreach ($foods as $f): ?>
                            <label class="fp-item" data-search="<?= e(strtolower($f['name'] . ' ' . $f['category'])) ?>">
                                <input type="radio" name="food_id" value="<?= (int)$f['food_id'] ?>" data-cal="<?= e($f['calories']) ?>" data-p="<?= e($f['protein']) ?>" data-c="<?= e($f['carbs']) ?>" data-f="<?= e($f['fat']) ?>">
                                <span><b><?= e($f['name']) ?></b><small><?= e($f['serving']) ?> · <?= e($f['category']) ?></small></span>
                                <em><?= round($f['calories']) ?></em>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <div class="form-group"><label>Servings</label><input type="number" name="servings" id="servings" value="1" min="0.25" max="10" step="0.25" required></div>
                    <p class="food-preview" id="foodPreview">Select a food to see its nutrition.</p>
                    <button class="btn btn-block">Add to Meal</button>
                </form>
                <div class="card">
                    <h3>🥧 Macro Split</h3>
                    <?php if ($tot['cal'] > 0): ?>
                        <div class="chart-box small-chart"><canvas id="macroChart"></canvas></div>
                    <?php else: ?><p class="muted small">Log some food to see your macro split.</p><?php endif; ?>
                    <a href="diet.php" class="btn btn-outline btn-block btn-sm mt">Use a ready-made diet plan</a>
                </div>
            </div>
        </div>
    </div>
</section>
<?php
$pageScript = '<script>initMacroChart(' . json_encode([round($tot['p'] * 4), round($tot['c'] * 4), round($tot['f'] * 9)]) . ');</script>';
require_once 'includes/footer.php';
?>
