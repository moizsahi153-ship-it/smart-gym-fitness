<?php /* expects $p (workout plan row) */ ?>
<a href="workout_plan.php?id=<?= (int)$p['plan_id'] ?>" class="plan-card reveal" data-goal="<?= e($p['goal']) ?>" data-level="<?= e($p['level']) ?>">
    <div class="plan-top" style="--pc: <?= e($p['color']) ?>">
        <span class="plan-emoji"><?= e($p['emoji']) ?></span>
        <?= level_badge($p['level']) ?>
    </div>
    <div class="plan-body">
        <?= goal_badge($p['goal']) ?>
        <h3><?= e($p['title']) ?></h3>
        <p><?= e(mb_strimwidth($p['description'], 0, 110, '…')) ?></p>
        <div class="plan-meta">
            <span>📅 <?= (int)$p['duration_weeks'] ?> weeks</span>
            <span>🔁 <?= (int)$p['days_per_week'] ?> days/wk</span>
            <?php if (isset($p['ex_count'])): ?><span>🏋️ <?= (int)$p['ex_count'] ?> exercises</span><?php endif; ?>
        </div>
    </div>
</a>
