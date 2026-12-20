<?php
$pageTitle = 'Exercise Library';
require_once 'includes/header.php';
$exercises = $pdo->query("SELECT * FROM exercises ORDER BY muscle_group, name")->fetchAll();
?>
<section class="page-head">
    <div class="container">
        <span class="eyebrow">Library</span>
        <h1>EXERCISE <span>LIBRARY</span></h1>
        <p>Step-by-step instructions for <?= count($exercises) ?> exercises, grouped by muscle.</p>
    </div>
</section>
<section class="section">
    <div class="container">
        <div class="filter-bar">
            <input type="search" id="exSearch" class="search-input" placeholder="🔍 Search exercise or equipment...">
            <div class="chips" id="muscleChips">
                <button class="chip active" data-val="all">All</button>
                <?php foreach (muscle_groups() as $m): ?><button class="chip" data-val="<?= e($m) ?>"><?= muscle_emoji($m) ?> <?= e($m) ?></button><?php endforeach; ?>
            </div>
        </div>
        <div class="ex-grid" id="exGrid">
            <?php foreach ($exercises as $ex): ?>
                <div class="ex-card" data-muscle="<?= e($ex['muscle_group']) ?>" data-search="<?= e(strtolower($ex['name'] . ' ' . $ex['equipment'] . ' ' . $ex['muscle_group'])) ?>">
                    <div class="ex-top"><span class="ex-ico"><?= muscle_emoji($ex['muscle_group']) ?></span><?= level_badge($ex['difficulty']) ?></div>
                    <h3><?= e($ex['name']) ?></h3>
                    <p class="muted small"><?= e($ex['muscle_group']) ?> · <?= e($ex['equipment']) ?></p>
                    <p class="ex-desc"><?= e(mb_strimwidth(str_replace('|', '. ', $ex['instructions']), 0, 95, '…')) ?></p>
                    <div class="ex-foot">
                        <small>🔥 ~<?= e($ex['calories_per_min']) ?> kcal/min</small>
                        <button type="button" class="btn btn-sm how-btn" data-title="<?= e($ex['name']) ?>" data-text="<?= e($ex['instructions']) ?>">View Steps</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="empty hidden" id="noEx"><div class="empty-ico">🔍</div><h3>No exercises found</h3></div>
    </div>
</section>
<?php require_once 'includes/modal.php'; ?>
<?php require_once 'includes/footer.php'; ?>
