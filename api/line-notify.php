<?php
/**
 * LINE Messaging API helper
 * - line_notify_send($message, $userId = null)
 *   ส่งข้อความผ่าน LINE Messaging API (push message)
 *   - ถ้า $userId = null  → ส่งให้ตัว approver/admin หรือใช้ broadcast (ตัวอย่าง: ส่งให้ admin แรก)
 *   - ถ้า $userId ระบุ    → ส่งเฉพาะ user นั้น
 */

require_once __DIR__ . '/../config/config.php';

function line_notify_send(string $message, ?string $userId = null): array {
    if (setting('line_notify_enabled') !== '1') {
        return ['ok' => false, 'reason' => 'disabled'];
    }
    $token = setting('line_channel_token');
    if (empty($token) || $token === 'YOUR_LINE_CHANNEL_ACCESS_TOKEN') {
        return ['ok' => false, 'reason' => 'no_token'];
    }

    // หาก userId ไม่ระบุ → ใช้ broadcast
    $endpoint = $userId ? 'https://api.line.me/v2/bot/message/push'
                        : 'https://api.line.me/v2/bot/message/broadcast';

    $payload = ['messages' => [['type' => 'text', 'text' => mb_substr($message, 0, 4900)]]];
    if ($userId) $payload['to'] = $userId;

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token,
        ],
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
    ]);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    // curl_close() auto-handled in PHP 8+

    $ok = ($code >= 200 && $code < 300);
    if (!$ok) {
        error_log("line_notify_send fail: HTTP $code · $err · $res");
    }
    return ['ok' => $ok, 'code' => $code, 'response' => $res, 'error' => $err];
}

// ถ้าเรียกตรงๆ (manual test) - admin only
if (basename($_SERVER['SCRIPT_FILENAME']) === 'line-notify.php') {
    require_role('admin');
    require_csrf();
    header('Content-Type: application/json; charset=utf-8');
    $msg = $_POST['message'] ?? 'Test from Lonline';
    $uid = $_POST['user_id'] ?? null;
    echo json_encode(line_notify_send($msg, $uid), JSON_UNESCAPED_UNICODE);
}
