<?php
$pageTitle = 'Workout Plans';
require_once 'includes/header.php';

$plans = $pdo->query("SELECT p.*, (SELECT COUNT(*) FROM plan_exercises pe WHERE pe.plan_id = p.plan_id) AS ex_count,
                      (SELECT COUNT(*) FROM user_plans up WHERE up.plan_id = p.plan_id) AS members
                      FROM workout_plans p ORDER BY FIELD(p.level,'Beginner','Intermediate','Advanced'), p.title")->fetchAll();
$recommended = '';
if (is_logged_in()) {
    $u = current_user($pdo);
    $recommended = $u['goal'] ?? '';
}
$goalFilter = $_GET['goal'] ?? ($recommended ?: 'all');
?>
<section class="page-head">
    <div class="container">
        <span class="eyebrow">Programs</span>
        <h1>WORKOUT <span>PLANS</span></h1>
        <p>Structured, day-by-day programs for every goal and fitness level.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if ($recommended): ?>
            <div class="alert alert-info"><span>⭐ Showing plans for your goal: <b><?= e(goal_label($recommended)) ?></b>. Use the filters to see all plans.</span></div>
        <?php endif; ?>
        <div class="filter-bar">
            <div class="chips" data-filter="goal">
                <button class="chip <?= $goalFilter === 'all' ? 'active' : '' ?>" data-val="all">All Goals</button>
                <?php foreach (goals() as $k => $g): ?>
                    <button class="chip <?= $goalFilter === $k ? 'active' : '' ?>" data-val="<?= $k ?>"><?= e($g) ?></button>
                <?php endforeach; ?>
            </div>
            <div class="chips" data-filter="level">
                <button class="chip active" data-val="all">All Levels</button>
                <?php foreach (levels() as $l): ?><button class="chip" data-val="<?= $l ?>"><?= $l ?></button><?php endforeach; ?>
            </div>
        </div>
        <div class="plan-grid" id="planGrid">
            <?php foreach ($plans as $p) include 'includes/plan_card.php'; ?>
        </div>
        <div class="empty hidden" id="noPlans"><div class="empty-ico">🔍</div><h3>No plans match these filters</h3></div>
    </div>
</section>
<?php require_once 'includes/footer.php'; ?>
