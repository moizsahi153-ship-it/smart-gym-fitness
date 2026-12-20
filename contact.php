<?php
require_once 'includes/functions.php';
$d = ['name' => $_SESSION['user']['name'] ?? '', 'email' => $_SESSION['user']['email'] ?? '', 'subject' => '', 'message' => ''];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach ($d as $k => $v) $d[$k] = trim($_POST[$k] ?? '');
    if (strlen($d['name']) < 3) $errors[] = 'Please enter your name.';
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email.';
    if (strlen($d['subject']) < 3) $errors[] = 'Please enter a subject.';
    if (strlen($d['message']) < 10) $errors[] = 'Message must be at least 10 characters.';
    if (!empty($_POST['website'])) $errors[] = 'Spam detected.'; // honeypot
    if (!$errors) {
        $pdo->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?,?,?,?)")
            ->execute([$d['name'], $d['email'], $d['subject'], $d['message']]);
        flash('success', 'Thank you! Your message has been sent. We will reply soon.');
        redirect('contact.php');
    }
}
$pageTitle = 'Contact Us';
require_once 'includes/header.php';
?>
<section class="page-head"><div class="container"><span class="eyebrow">Get in touch</span><h1>CONTACT <span>US</span></h1><p>Questions about plans, memberships or training? Send us a message.</p></div></section>
<section class="section">
    <div class="container contact-grid">
        <div class="contact-info">
            <div class="ci"><span>📍</span><div><b>Address</b><p>Main Boulevard, Gulberg, Lahore</p></div></div>
            <div class="ci"><span>📞</span><div><b>Phone</b><p>0300-1234567</p></div></div>
            <div class="ci"><span>✉️</span><div><b>Email</b><p>info@smartgym.pk</p></div></div>
            <div class="ci"><span>🕒</span><div><b>Timings</b><p>Mon – Sat: 5:00 AM – 11:00 PM<br>Sunday: 8:00 AM – 2:00 PM</p></div></div>
        </div>
        <form method="post" class="card validate-form" novalidate>
            <?= csrf_field() ?>
            <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
            <div class="form-row">
                <div class="form-group"><label>Name</label><input type="text" name="name" value="<?= e($d['name']) ?>" required minlength="3"></div>
                <div class="form-group"><label>Email</label><input type="email" name="email" value="<?= e($d['email']) ?>" required></div>
            </div>
            <div class="form-group"><label>Subject</label><input type="text" name="subject" value="<?= e($d['subject']) ?>" required minlength="3"></div>
            <div class="form-group"><label>Message</label><textarea name="message" rows="5" required minlength="10"><?= e($d['message']) ?></textarea></div>
            <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off">
            <button class="btn btn-lg">Send Message</button>
        </form>
    </div>
</section>
<?php require_once 'includes/footer.php'; ?>
