<?php
/**
 * AJAX endpoint - leave actions
 * POST: { id, action: 'approve'|'reject', note }
 * Header: X-CSRF-Token
 */
require_once __DIR__ . '/../config/config.php';
require_role('manager','admin');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'method_not_allowed']);
    exit;
}

$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
if (!csrf_verify($token)) {
    http_response_code(419);
    echo json_encode(['ok' => false, 'error' => 'csrf']);
    exit;
}

$id     = (int)($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';
$note   = trim($_POST['note'] ?? '');

if (!in_array($action, ['approve','reject'], true) || $id <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'bad_request']);
    exit;
}

$db = db();
$st = $db->prepare('SELECT lr.*, u.full_name, u.line_user_id FROM leave_requests lr
                    JOIN users u ON u.id = lr.user_id
                    WHERE lr.id = :id AND lr.status="pending" LIMIT 1');
$st->execute([':id' => $id]);
$lr = $st->fetch();

if (!$lr) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'not_found_or_processed']);
    exit;
}

$newStatus = $action === 'approve' ? 'approved' : 'rejected';
$db->prepare('UPDATE leave_requests SET status=:s, approver_id=:a, approver_note=:n, approved_at=NOW() WHERE id=:id')
    ->execute([':s' => $newStatus, ':a' => current_user()['id'], ':n' => $note, ':id' => $id]);

audit_log(strtoupper($action) . '_LEAVE', 'leave_requests', $id, "no={$lr['request_no']}");

require_once __DIR__ . '/line-notify.php';
$msg = "📋 ใบลา {$lr['request_no']} ของ {$lr['full_name']}\n"
     . "สถานะ: " . ($newStatus === 'approved' ? '✅ อนุมัติ' : '❌ ปฏิเสธ')
     . ($note ? "\nหมายเหตุ: {$note}" : '');
$notif = line_notify_send($msg, $lr['line_user_id'] ?: null);

echo json_encode([
    'ok'           => true,
    'status'       => $newStatus,
    'notification' => $notif,
], JSON_UNESCAPED_UNICODE);
