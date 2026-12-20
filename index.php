<?php
$pageTitle = 'Home';
require_once 'includes/header.php';

$plans = $pdo->query("SELECT p.*, (SELECT COUNT(*) FROM plan_exercises pe WHERE pe.plan_id = p.plan_id) AS ex_count
                      FROM workout_plans p ORDER BY p.plan_id LIMIT 3")->fetchAll();
$counts = [
    'members'   => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'member'")->fetchColumn(),
    'plans'     => $pdo->query("SELECT COUNT(*) FROM workout_plans")->fetchColumn(),
    'exercises' => $pdo->query("SELECT COUNT(*) FROM exercises")->fetchColumn(),
    'foods'     => $pdo->query("SELECT COUNT(*) FROM foods")->fetchColumn(),
];
?>
<section class="hero">
    <div class="hero-overlay"></div>
    <div class="container hero-inner">
        <div class="hero-text reveal">
            <span class="eyebrow">🔥 Your fitness, fully managed</span>
            <h1>BUILD YOUR <span>STRONGEST</span> SELF</h1>
            <p>Personalized workout plans, a smart diet planner, progress charts and calculators — everything you need to reach your goal faster.</p>
            <div class="hero-btns">
                <a href="<?= is_logged_in() ? 'dashboard.php' : 'register.php' ?>" class="btn btn-lg"><?= is_logged_in() ? 'Go to Dashboard' : 'Start Free Today' ?></a>
                <a href="workouts.php" class="btn btn-lg btn-ghost-light">Explore Plans →</a>
            </div>
            <div class="hero-stats">
                <div><b data-count="<?= (int)$counts['plans'] ?>">0</b><span>Workout Plans</span></div>
                <div><b data-count="<?= (int)$counts['exercises'] ?>">0</b><span>Exercises</span></div>
                <div><b data-count="<?= (int)$counts['foods'] ?>">0</b><span>Foods Tracked</span></div>
            </div>
        </div>
        <div class="hero-card reveal">
            <h3>⚡ Quick BMI Check</h3>
            <p class="muted small">Enter your details to calculate instantly.</p>
            <div class="form-row">
                <div class="form-group"><label>Height (cm)</label><input type="number" id="qHeight" placeholder="170" min="100" max="250"></div>
                <div class="form-group"><label>Weight (kg)</label><input type="number" id="qWeight" placeholder="70" min="25" max="300"></div>
            </div>
            <button class="btn btn-block" id="qCalc" type="button">Calculate BMI</button>
            <div class="q-result hidden" id="qResult">
                <div class="q-bmi" id="qBmi">0</div>
                <div id="qCat" class="badge">-</div>
                <div class="bmi-scale"><span></span><span></span><span></span><span></span><i id="qPointer"></i></div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-title reveal">
            <span class="eyebrow dark">What we offer</span>
            <h2>EVERYTHING FOR YOUR <span>FITNESS JOURNEY</span></h2>
        </div>
        <div class="feature-grid">
            <div class="feature reveal"><div class="f-ico">🏋️</div><h3>Personalized Workout Plans</h3><p>Choose muscle gain, fat loss or general fitness and follow day-by-day plans with sets, reps and rest times.</p></div>
            <div class="feature reveal"><div class="f-ico">🥗</div><h3>Diet &amp; Meal Planner</h3><p>Ready-made diet plans and a daily meal logger that tracks calories, protein, carbs and fat against your targets.</p></div>
            <div class="feature reveal"><div class="f-ico">📈</div><h3>Progress Tracker</h3><p>Log weight, body fat and measurements and watch your transformation on interactive charts.</p></div>
            <div class="feature reveal"><div class="f-ico">🧮</div><h3>Smart Calculators</h3><p>Instant BMI, BMR, daily calorie needs (TDEE) and ideal weight — calculated live with JavaScript.</p></div>
            <div class="feature reveal"><div class="f-ico">📝</div><h3>Workout Logging</h3><p>Record every session with exercises, sets, reps and weights. Build streaks and see calories burned.</p></div>
            <div class="feature reveal"><div class="f-ico">💧</div><h3>Water Tracker</h3><p>Stay hydrated with a daily water goal based on your body weight, updated with a single tap.</p></div>
        </div>
    </div>
</section>

<section class="section dark-section">
    <div class="container">
        <div class="section-head">
            <div><span class="eyebrow">Popular programs</span><h2>FEATURED <span>WORKOUT PLANS</span></h2></div>
            <a href="workouts.php" class="btn btn-outline-light">View all plans</a>
        </div>
        <div class="plan-grid">
            <?php foreach ($plans as $p) include 'includes/plan_card.php'; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container steps-wrap">
        <div class="section-title reveal">
            <span class="eyebrow dark">How it works</span>
            <h2>START IN <span>4 EASY STEPS</span></h2>
        </div>
        <div class="steps">
            <div class="step reveal"><span>01</span><h3>Create Account</h3><p>Sign up and enter your height, weight, goal and activity level.</p></div>
            <div class="step reveal"><span>02</span><h3>Get Your Targets</h3><p>We calculate your BMI, daily calories and macros automatically.</p></div>
            <div class="step reveal"><span>03</span><h3>Pick a Plan</h3><p>Join a workout plan and follow a diet plan that matches your goal.</p></div>
            <div class="step reveal"><span>04</span><h3>Track &amp; Improve</h3><p>Log workouts, meals and weight to see real progress over time.</p></div>
        </div>
    </div>
</section>

<section class="cta">
    <div class="container cta-inner">
        <div>
            <h2>READY TO TRANSFORM?</h2>
            <p>Join <?= (int)$counts['members'] ?>+ members already training smarter.</p>
        </div>
        <a href="<?= is_logged_in() ? 'dashboard.php' : 'register.php' ?>" class="btn btn-lg btn-white">Join Smart Gym</a>
    </div>
</section>
<?php require_once 'includes/footer.php'; ?>
