<?php
/* Small JSON API used by JavaScript (AJAX) */
require_once 'includes/functions.php';
header('Content-Type: application/json');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Please login.']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'POST only.']);
    exit;
}
check_csrf();

$action = $_POST['action'] ?? '';

if ($action === 'water') {
    $delta = (int)($_POST['delta'] ?? 0);
    $delta = max(-1, min(1, $delta));
    $pdo->prepare("INSERT INTO water_logs (user_id, log_date, glasses) VALUES (?, CURDATE(), GREATEST(0, ?))
                   ON DUPLICATE KEY UPDATE glasses = LEAST(30, GREATEST(0, glasses + ?))")
        ->execute([uid(), $delta, $delta]);
    $st = $pdo->prepare("SELECT glasses FROM water_logs WHERE user_id = ? AND log_date = CURDATE()");
    $st->execute([uid()]);
    echo json_encode(['ok' => true, 'glasses' => (int)$st->fetchColumn()]);
    exit;
}

echo json_encode(['ok' => false, 'message' => 'Unknown action.']);
