<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $a = $_POST['action'] ?? '';
    if ($a === 'read') $pdo->prepare("UPDATE contact_messages SET is_read = 1 - is_read WHERE id = ?")->execute([$id]);
    if ($a === 'delete') { $pdo->prepare("DELETE FROM contact_messages WHERE id = ?")->execute([$id]); flash('success', 'Message deleted.'); }
    redirect('messages.php');
}
$msgs = $pdo->query("SELECT * FROM contact_messages ORDER BY is_read ASC, created_at DESC")->fetchAll();
$pageTitle = 'Messages';
require_once 'header.php';
?>
<div class="card">
    <h3>Inbox (<?= count($msgs) ?>)</h3>
    <?php if (!$msgs): ?><div class="empty small-empty"><div class="empty-ico">📭</div><p>No messages yet.</p></div><?php endif; ?>
    <?php foreach ($msgs as $m): ?>
        <details class="history-item <?= $m['is_read'] ? '' : 'unread' ?>">
            <summary>
                <span class="msg-dot"></span>
                <div class="grow"><b><?= e($m['subject']) ?></b><div class="muted small"><?= e($m['name']) ?> · <?= e($m['email']) ?> · <?= nice_date($m['created_at'], 'd M Y, h:i A') ?></div></div>
                <span class="chev">▾</span>
            </summary>
            <div class="hi-body">
                <p class="msg-text"><?= nl2br(e($m['message'])) ?></p>
                <div class="actions">
                    <a href="mailto:<?= e($m['email']) ?>?subject=<?= rawurlencode('Re: ' . $m['subject']) ?>" class="btn btn-sm">Reply by Email</a>
                    <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><input type="hidden" name="action" value="read"><button class="btn btn-sm btn-ghost">Mark <?= $m['is_read'] ? 'Unread' : 'Read' ?></button></form>
                    <form method="post" class="inline-form" onsubmit="return confirm('Delete this message?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-danger">Delete</button></form>
                </div>
            </div>
        </details>
    <?php endforeach; ?>
</div>
<?php require_once 'footer.php'; ?>
