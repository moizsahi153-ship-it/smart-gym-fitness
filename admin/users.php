<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int)($_POST['user_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($id === uid()) {
        flash('error', 'You cannot change your own admin account here.');
    } elseif ($action === 'toggle') {
        $pdo->prepare("UPDATE users SET status = IF(status = 'active', 'blocked', 'active') WHERE user_id = ? AND role = 'member'")->execute([$id]);
        flash('success', 'Member status updated.');
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM users WHERE user_id = ? AND role = 'member'")->execute([$id]);
        flash('success', 'Member and all their data deleted.');
    }
    redirect('users.php?' . http_build_query(array_intersect_key($_GET, ['q' => 1, 'goal' => 1, 'status' => 1])));
}

$q = trim($_GET['q'] ?? '');
$goal = $_GET['goal'] ?? '';
$status = $_GET['status'] ?? '';
$sql = "SELECT u.*, (SELECT COUNT(*) FROM workout_logs w WHERE w.user_id = u.user_id) workouts,
        (SELECT MAX(log_date) FROM workout_logs w WHERE w.user_id = u.user_id) last_workout
        FROM users u WHERE u.role = 'member'";
$params = [];
if ($q !== '') { $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)"; array_push($params, "%$q%", "%$q%", "%$q%"); }
if (isset(goals()[$goal])) { $sql .= " AND u.goal = ?"; $params[] = $goal; }
if (in_array($status, ['active', 'blocked'], true)) { $sql .= " AND u.status = ?"; $params[] = $status; }
$sql .= " ORDER BY u.created_at DESC";
$st = $pdo->prepare($sql);
$st->execute($params);
$users = $st->fetchAll();

$pageTitle = 'Members';
require_once 'header.php';
?>
<div class="card">
    <form class="toolbar" method="get">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, email, phone">
        <select name="goal"><option value="">All goals</option><?php foreach (goals() as $k => $g): ?><option value="<?= $k ?>" <?= $goal === $k ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?></select>
        <select name="status"><option value="">All status</option><option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option><option value="blocked" <?= $status === 'blocked' ? 'selected' : '' ?>>Blocked</option></select>
        <button class="btn btn-sm">Filter</button>
        <?php if ($q || $goal || $status): ?><a href="users.php" class="btn btn-sm btn-ghost">Reset</a><?php endif; ?>
        <span class="muted small push-right"><?= count($users) ?> member(s)</span>
    </form>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Member</th><th>Phone</th><th>Goal</th><th>Workouts</th><th>Last Workout</th><th>Joined</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (!$users): ?><tr><td colspan="8" class="center muted">No members found.</td></tr><?php endif; ?>
            <?php foreach ($users as $m): ?>
                <tr>
                    <td data-label="Member"><b><?= e($m['name']) ?></b><br><small class="muted"><?= e($m['email']) ?></small></td>
                    <td data-label="Phone"><?= e($m['phone'] ?: '—') ?></td>
                    <td data-label="Goal"><?= goal_badge($m['goal']) ?></td>
                    <td data-label="Workouts"><?= (int)$m['workouts'] ?></td>
                    <td data-label="Last Workout"><?= nice_date($m['last_workout']) ?></td>
                    <td data-label="Joined"><?= nice_date($m['created_at']) ?></td>
                    <td data-label="Status"><span class="badge badge-<?= $m['status'] === 'active' ? 'success' : 'danger' ?>"><?= ucfirst($m['status']) ?></span></td>
                    <td class="actions">
                        <a href="user_view.php?id=<?= (int)$m['user_id'] ?>" class="btn btn-sm btn-outline">View</a>
                        <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$m['user_id'] ?>"><input type="hidden" name="action" value="toggle"><button class="btn btn-sm btn-ghost"><?= $m['status'] === 'active' ? 'Block' : 'Unblock' ?></button></form>
                        <form method="post" class="inline-form" onsubmit="return confirm('Delete this member and ALL their data?')"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$m['user_id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-danger">Delete</button></form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once 'footer.php'; ?>
