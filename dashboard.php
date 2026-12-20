<?php
require_once 'includes/functions.php';
require_login();
$u  = current_user($pdo);
$fp = fitness_profile($pdo, $u);
$id = uid();

// starting weight (first progress entry)
$st = $pdo->prepare("SELECT weight FROM progress_logs WHERE user_id = ? ORDER BY record_date ASC LIMIT 1");
$st->execute([$id]);
$startWeight = (float)($st->fetchColumn() ?: $u['weight_kg']);
$change = round($fp['weight'] - $startWeight, 1);

// today's nutrition
$st = $pdo->prepare("SELECT COALESCE(SUM(f.calories*m.servings),0) cal, COALESCE(SUM(f.protein*m.servings),0) p,
                     COALESCE(SUM(f.carbs*m.servings),0) c, COALESCE(SUM(f.fat*m.servings),0) f
                     FROM meal_logs m JOIN foods f ON f.food_id = m.food_id WHERE m.user_id = ? AND m.log_date = CURDATE()");
$st->execute([$id]);
$today = $st->fetch();

// water
$st = $pdo->prepare("SELECT glasses FROM water_logs WHERE user_id = ? AND log_date = CURDATE()");
$st->execute([$id]);
$water = (int)$st->fetchColumn();

// workouts this week (Mon–Sun) + streak
$st = $pdo->prepare("SELECT COUNT(*) n, COALESCE(SUM(duration_min),0) mins, COALESCE(SUM(calories_burned),0) kcal
                     FROM workout_logs WHERE user_id = ? AND YEARWEEK(log_date, 1) = YEARWEEK(CURDATE(), 1)");
$st->execute([$id]);
$week = $st->fetch();
$streak = workout_streak($pdo, $id);

// active plan + next day
$st = $pdo->prepare("SELECT up.*, p.title, p.days_per_week, p.emoji, p.color, p.duration_weeks FROM user_plans up
                     JOIN workout_plans p ON p.plan_id = up.plan_id WHERE up.user_id = ? AND up.status = 'active' LIMIT 1");
$st->execute([$id]);
$active = $st->fetch();
$nextDay = null;
$nextExercises = [];
if ($active) {
    $st = $pdo->prepare("SELECT COUNT(*) FROM workout_logs WHERE user_id = ? AND plan_id = ? AND log_date >= ?");
    $st->execute([$id, $active['plan_id'], $active['start_date']]);
    $done = (int)$st->fetchColumn();
    $totalSessions = $active['days_per_week'] * $active['duration_weeks'];
    $active['done'] = $done;
    $active['pct'] = $totalSessions ? min(100, round($done / $totalSessions * 100)) : 0;
    $nextDay = ($done % max(1, $active['days_per_week'])) + 1;
    $st = $pdo->prepare("SELECT pe.*, e.name, e.muscle_group FROM plan_exercises pe JOIN exercises e ON e.exercise_id = pe.exercise_id
                         WHERE pe.plan_id = ? AND pe.day_number = ? ORDER BY pe.sort_order");
    $st->execute([$active['plan_id'], $nextDay]);
    $nextExercises = $st->fetchAll();
}

// charts data
$st = $pdo->prepare("SELECT record_date, weight FROM (SELECT record_date, weight FROM progress_logs WHERE user_id = ? ORDER BY record_date DESC LIMIT 12) t ORDER BY record_date");
$st->execute([$id]);
$weights = $st->fetchAll();

$st = $pdo->prepare("SELECT log_date, SUM(duration_min) mins FROM workout_logs WHERE user_id = ? AND log_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY log_date");
$st->execute([$id]);
$byDay = $st->fetchAll(PDO::FETCH_KEY_PAIR);
$weekLabels = $weekMins = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i day"));
    $weekLabels[] = date('D', strtotime($d));
    $weekMins[] = (int)($byDay[$d] ?? 0);
}

$st = $pdo->prepare("SELECT w.*, p.title FROM workout_logs w LEFT JOIN workout_plans p ON p.plan_id = w.plan_id WHERE w.user_id = ? ORDER BY w.log_date DESC, w.log_id DESC LIMIT 5");
$st->execute([$id]);
$recent = $st->fetchAll();

$calPct = $fp['calories'] ? min(100, round($today['cal'] / $fp['calories'] * 100)) : 0;
$hour = (int)date('G');
$greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

$pageTitle = 'Dashboard';
$useCharts = true;
require_once 'includes/header.php';
?>
<section class="dash-head">
    <div class="container dash-head-inner">
        <div>
            <p class="muted-light"><?= $greet ?>,</p>
            <h1><?= e($u['name']) ?> 👋</h1>
            <p class="muted-light">Goal: <b><?= e(goal_label($u['goal'])) ?></b> · <?= date('l, d M Y') ?></p>
        </div>
        <div class="dash-actions">
            <a href="log_workout.php" class="btn">+ Log Workout</a>
            <a href="meal_planner.php" class="btn btn-ghost-light">+ Add Meal</a>
            <a href="progress.php" class="btn btn-ghost-light">+ Weight</a>
        </div>
    </div>
</section>

<section class="section tight">
    <div class="container">
        <div class="stat-grid">
            <div class="stat">
                <div class="stat-ico red">⚖️</div>
                <div><small>Current Weight</small><b><?= e($fp['weight']) ?> kg</b>
                <span class="<?= $change <= 0 ? 'up' : 'down' ?>"><?= $change > 0 ? '+' : '' ?><?= $change ?> kg since start</span></div>
            </div>
            <div class="stat">
                <div class="stat-ico blue">📊</div>
                <div><small>BMI</small><b><?= e($fp['bmi']) ?></b><span class="badge badge-<?= $fp['bmi_cat'][1] ?>"><?= e($fp['bmi_cat'][0]) ?></span></div>
            </div>
            <div class="stat">
                <div class="stat-ico orange">🔥</div>
                <div><small>Calories Today</small><b><?= round($today['cal']) ?> <em>/ <?= $fp['calories'] ?></em></b>
                <div class="mini-bar"><i style="width: <?= $calPct ?>%"></i></div></div>
            </div>
            <div class="stat">
                <div class="stat-ico green">🏆</div>
                <div><small>This Week</small><b><?= (int)$week['n'] ?> workouts</b><span class="muted"><?= (int)$week['mins'] ?> min · <?= (int)$week['kcal'] ?> kcal</span></div>
            </div>
            <div class="stat">
                <div class="stat-ico purple">⚡</div>
                <div><small>Workout Streak</small><b><?= $streak ?> day<?= $streak == 1 ? '' : 's' ?></b><span class="muted"><?= $streak ? 'Keep it going!' : 'Start today!' ?></span></div>
            </div>
        </div>

        <div class="dash-grid">
            <!-- LEFT COLUMN -->
            <div class="dash-col">
                <div class="card">
                    <div class="card-head"><h3>📈 Weight Progress</h3><a href="progress.php" class="link small">Details →</a></div>
                    <?php if (count($weights) < 2): ?>
                        <p class="muted">Add at least two weight entries on the Progress page to see your chart.</p>
                    <?php else: ?>
                        <div class="chart-box"><canvas id="weightChart"></canvas></div>
                    <?php endif; ?>
                    <?php if ($u['target_weight']): ?>
                        <p class="small muted mt">🎯 Target: <b><?= e($u['target_weight']) ?> kg</b> — <?= abs(round($fp['weight'] - $u['target_weight'], 1)) ?> kg to go</p>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <div class="card-head"><h3>🗓️ Active Workout Plan</h3><a href="workouts.php" class="link small">Browse plans →</a></div>
                    <?php if (!$active): ?>
                        <div class="empty small-empty"><div class="empty-ico">🏋️</div><p>You haven't joined a plan yet.</p><a href="workouts.php" class="btn btn-sm">Choose a Plan</a></div>
                    <?php else: ?>
                        <div class="active-plan">
                            <div class="ap-ico" style="background: <?= e($active['color']) ?>"><?= e($active['emoji']) ?></div>
                            <div class="grow">
                                <a href="workout_plan.php?id=<?= (int)$active['plan_id'] ?>"><b><?= e($active['title']) ?></b></a>
                                <div class="muted small">Started <?= nice_date($active['start_date']) ?> · <?= (int)$active['done'] ?> sessions done</div>
                                <div class="progress"><i style="width: <?= $active['pct'] ?>%"></i></div>
                            </div>
                            <b class="pct"><?= $active['pct'] ?>%</b>
                        </div>
                        <h4 class="mt">Next up: Day <?= $nextDay ?><?= $nextExercises ? ' — ' . e($nextExercises[0]['day_title']) : '' ?></h4>
                        <ul class="ex-list">
                            <?php foreach ($nextExercises as $ex): ?>
                                <li><span><?= muscle_emoji($ex['muscle_group']) ?> <?= e($ex['name']) ?></span><b><?= (int)$ex['sets'] ?> × <?= e($ex['reps']) ?></b></li>
                            <?php endforeach; ?>
                        </ul>
                        <a href="log_workout.php?plan=<?= (int)$active['plan_id'] ?>&day=<?= $nextDay ?>" class="btn btn-block">▶ Start Day <?= $nextDay ?> Workout</a>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <div class="card-head"><h3>🕒 Recent Workouts</h3><a href="workout_history.php" class="link small">History →</a></div>
                    <?php if (!$recent): ?><p class="muted">No workouts logged yet.</p><?php endif; ?>
                    <?php foreach ($recent as $r): ?>
                        <div class="list-row">
                            <div class="lr-date"><b><?= date('d', strtotime($r['log_date'])) ?></b><small><?= date('M', strtotime($r['log_date'])) ?></small></div>
                            <div class="grow"><b><?= e($r['title'] ?: 'Custom Workout') ?><?= $r['day_number'] ? ' · Day ' . (int)$r['day_number'] : '' ?></b><div class="muted small"><?= (int)$r['duration_min'] ?> min · <?= (int)$r['calories_burned'] ?> kcal</div></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- RIGHT COLUMN -->
            <div class="dash-col">
                <div class="card">
                    <h3>🎯 Daily Targets</h3>
                    <div class="targets">
                        <div><small>BMR</small><b><?= $fp['bmr'] ?></b><em>kcal</em></div>
                        <div><small>TDEE</small><b><?= $fp['tdee'] ?></b><em>kcal</em></div>
                        <div><small>Target</small><b class="red"><?= $fp['calories'] ?></b><em>kcal</em></div>
                    </div>
                    <?php
                    $macros = [['Protein', $today['p'], $fp['macros']['protein'], 'p'], ['Carbs', $today['c'], $fp['macros']['carbs'], 'c'], ['Fat', $today['f'], $fp['macros']['fat'], 'f']];
                    foreach ($macros as $m): $pct = $m[2] ? min(100, round($m[1] / $m[2] * 100)) : 0; ?>
                        <div class="macro-row">
                            <div class="macro-label"><span><?= $m[0] ?></span><b><?= round($m[1]) ?> / <?= $m[2] ?> g</b></div>
                            <div class="progress <?= $m[3] ?>"><i style="width: <?= $pct ?>%"></i></div>
                        </div>
                    <?php endforeach; ?>
                    <a href="meal_planner.php" class="btn btn-outline btn-block mt">Open Meal Planner</a>
                </div>

                <div class="card water-card">
                    <h3>💧 Water Intake</h3>
                    <p class="muted small">Daily goal: <b><?= $fp['water'] ?> glasses</b> (250 ml each)</p>
                    <div class="water-glasses" id="waterGlasses" data-goal="<?= $fp['water'] ?>" data-glasses="<?= $water ?>"></div>
                    <div class="water-foot">
                        <button class="btn btn-sm btn-ghost" id="waterMinus" type="button">−</button>
                        <b id="waterText"><?= $water ?> / <?= $fp['water'] ?></b>
                        <button class="btn btn-sm" id="waterPlus" type="button">+ Glass</button>
                    </div>
                </div>

                <div class="card">
                    <h3>📅 Last 7 Days (minutes)</h3>
                    <div class="chart-box small-chart"><canvas id="weekChart"></canvas></div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php
$pageScript = '<script>
window.dashData = {
    weightLabels: ' . json_encode(array_map(fn($w) => date('d M', strtotime($w['record_date'])), $weights)) . ',
    weights: ' . json_encode(array_map(fn($w) => (float)$w['weight'], $weights)) . ',
    target: ' . json_encode($u['target_weight'] ? (float)$u['target_weight'] : null) . ',
    weekLabels: ' . json_encode($weekLabels) . ',
    weekMins: ' . json_encode($weekMins) . '
};
initDashboardCharts();
</script>';
require_once 'includes/footer.php';
?>
