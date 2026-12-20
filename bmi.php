<?php
$pageTitle = 'BMI & Calorie Calculator';
require_once 'includes/header.php';
$u = is_logged_in() ? current_user($pdo) : [];
$w = $u ? latest_weight($pdo, $u['user_id'], $u['weight_kg']) : '';
?>
<section class="page-head">
    <div class="container">
        <span class="eyebrow">Tools</span>
        <h1>FITNESS <span>CALCULATORS</span></h1>
        <p>BMI, BMR, daily calories (TDEE), macros and ideal weight — calculated instantly.</p>
    </div>
</section>
<section class="section">
    <div class="container calc-layout">
        <form class="card" id="calcForm" onsubmit="return false">
            <h3>Your Details</h3>
            <div class="form-group"><label>Gender</label>
                <div class="radio-cards">
                    <label><input type="radio" name="cGender" value="male" <?= ($u['gender'] ?? 'male') === 'male' ? 'checked' : '' ?>><span>👨 Male</span></label>
                    <label><input type="radio" name="cGender" value="female" <?= ($u['gender'] ?? '') === 'female' ? 'checked' : '' ?>><span>👩 Female</span></label>
                </div>
            </div>
            <div class="form-row three">
                <div class="form-group"><label>Age</label><input type="number" id="cAge" value="<?= $u ? age_from_dob($u['dob']) : 22 ?>" min="12" max="90"></div>
                <div class="form-group"><label>Height (cm)</label><input type="number" id="cHeight" value="<?= e($u['height_cm'] ?? 170) ?>" min="100" max="250" step="0.1"></div>
                <div class="form-group"><label>Weight (kg)</label><input type="number" id="cWeight" value="<?= e($w ?: 70) ?>" min="25" max="300" step="0.1"></div>
            </div>
            <div class="form-group"><label>Activity Level</label>
                <select id="cActivity">
                    <?php foreach (activity_levels() as $k => $a): ?><option value="<?= $a[1] ?>" <?= ($u['activity_level'] ?? 'moderate') === $k ? 'selected' : '' ?>><?= e($a[0]) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>Goal</label>
                <select id="cGoal">
                    <?php foreach (goals() as $k => $g): ?><option value="<?= $k ?>" <?= ($u['goal'] ?? 'general_fitness') === $k ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?>
                </select>
            </div>
            <p class="muted small">Results update automatically as you type.</p>
            <div class="alert alert-error hidden" id="calcError"></div>
        </form>

        <div class="calc-results">
            <div class="card bmi-result">
                <h3>Body Mass Index</h3>
                <div class="gauge">
                    <svg viewBox="0 0 200 110">
                        <path d="M10 100 A90 90 0 0 1 55 22" class="g-under"/>
                        <path d="M55 22 A90 90 0 0 1 120 11" class="g-normal"/>
                        <path d="M120 11 A90 90 0 0 1 165 35" class="g-over"/>
                        <path d="M165 35 A90 90 0 0 1 190 100" class="g-obese"/>
                        <line x1="100" y1="100" x2="100" y2="22" id="gNeedle" class="g-needle"/>
                        <circle cx="100" cy="100" r="7" class="g-hub"/>
                    </svg>
                </div>
                <div class="bmi-big" id="rBmi">0</div>
                <div class="badge" id="rBmiCat">-</div>
                <p class="muted small" id="rBmiText"></p>
            </div>
            <div class="result-grid">
                <div class="r-card"><small>BMR</small><b id="rBmr">0</b><em>kcal/day at rest</em></div>
                <div class="r-card"><small>TDEE</small><b id="rTdee">0</b><em>kcal/day with activity</em></div>
                <div class="r-card hl"><small>Calorie Target</small><b id="rTarget">0</b><em id="rTargetText">kcal/day</em></div>
                <div class="r-card"><small>Ideal Weight</small><b id="rIdeal">0</b><em>kg (healthy BMI range)</em></div>
                <div class="r-card"><small>Water</small><b id="rWater">0</b><em>litres per day</em></div>
                <div class="r-card"><small>Protein</small><b id="rProtein">0</b><em>grams per day</em></div>
            </div>
            <div class="card">
                <h3>Macro Breakdown</h3>
                <div class="macro-bars" id="rMacros"></div>
            </div>
            <table class="table bmi-table card">
                <thead><tr><th>BMI</th><th>Category</th></tr></thead>
                <tbody>
                    <tr><td>Below 18.5</td><td><span class="badge badge-info">Underweight</span></td></tr>
                    <tr><td>18.5 – 24.9</td><td><span class="badge badge-success">Normal</span></td></tr>
                    <tr><td>25 – 29.9</td><td><span class="badge badge-warning">Overweight</span></td></tr>
                    <tr><td>30 and above</td><td><span class="badge badge-danger">Obese</span></td></tr>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php require_once 'includes/footer.php'; ?>
