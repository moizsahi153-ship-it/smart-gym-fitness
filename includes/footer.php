</main>
<footer class="footer">
    <div class="container footer-grid">
        <div>
            <a href="index.php" class="logo">SMART<span>GYM</span></a>
            <p class="f-text">Train smarter, eat better and track every step of your fitness journey — all in one place.</p>
        </div>
        <div>
            <h4>Explore</h4>
            <a href="workouts.php">Workout Plans</a>
            <a href="exercises.php">Exercise Library</a>
            <a href="diet.php">Diet Plans</a>
            <a href="bmi.php">BMI &amp; Calorie Calculator</a>
        </div>
        <div>
            <h4>Members</h4>
            <a href="dashboard.php">Dashboard</a>
            <a href="log_workout.php">Log Workout</a>
            <a href="meal_planner.php">Meal Planner</a>
            <a href="progress.php">Progress Tracker</a>
        </div>
        <div>
            <h4>Contact</h4>
            <p>📍 Main Boulevard, Lahore</p>
            <p>📞 0300-1234567</p>
            <p>🕒 Mon–Sat: 5 AM – 11 PM</p>
            <a href="contact.php">✉️ Send us a message</a>
        </div>
    </div>
    <div class="footer-bottom">© <?= date('Y') ?> <?= SITE_FULL ?> — Web Technology Project</div>
</footer>
<div class="toast" id="toast"></div>
<script src="assets/js/main.js"></script>
<?php if (!empty($pageScript)) echo $pageScript; ?>
</body>
</html>
