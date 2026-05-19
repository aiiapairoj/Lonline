<?php
/**
 * Lonline - Helper Functions
 * Date (BE), CSRF, escape, auth, audit log, flash, format
 */

// =================== CSRF ===================
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function csrf_verify(?string $token): bool {
    return !empty($_SESSION['csrf_token']) && !empty($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

function require_csrf(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            http_response_code(419);
            die('CSRF token mismatch.');
        }
    }
}

// =================== Escape ===================
function e($v): string {
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// =================== Auth ===================
function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool {
    return !empty($_SESSION['user']);
}

function has_role(string ...$roles): bool {
    $u = current_user();
    return $u && in_array($u['role'], $roles, true);
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: ' . APP_URL . '/auth/login.php');
        exit;
    }
}

function require_role(string ...$roles): void {
    require_login();
    if (!has_role(...$roles)) {
        http_response_code(403);
        die('403 - Forbidden: ไม่มีสิทธิ์เข้าถึงหน้านี้');
    }
}

// =================== Flash Messages ===================
function flash_set(string $type, string $msg): void {
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function flash_get(): array {
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// =================== Buddhist Era Date ===================
$THAI_MONTHS_FULL  = ['','มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน',
                      'กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];
$THAI_MONTHS_SHORT = ['','ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.',
                      'ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];

/**
 * แปลงวันที่เป็นรูปแบบไทย พ.ศ.
 * @param string|null $date Y-m-d หรือ Y-m-d H:i:s
 * @param string $fmt 'short' | 'full' | 'datetime'
 */
function thai_date(?string $date, string $fmt = 'short'): string {
    global $THAI_MONTHS_FULL, $THAI_MONTHS_SHORT;
    if (empty($date) || $date === '0000-00-00') return '-';
    $ts = strtotime($date);
    if ($ts === false) return '-';
    $d  = (int)date('j', $ts);
    $m  = (int)date('n', $ts);
    $y  = (int)date('Y', $ts) + 543;

    if ($fmt === 'full') {
        return sprintf('%d %s %d', $d, $THAI_MONTHS_FULL[$m], $y);
    }
    if ($fmt === 'datetime') {
        return sprintf('%d %s %d %s น.', $d, $THAI_MONTHS_SHORT[$m], $y, date('H:i', $ts));
    }
    return sprintf('%d %s %d', $d, $THAI_MONTHS_SHORT[$m], $y);
}

function thai_date_short(?string $date): string {
    return thai_date($date, 'short');
}

// คำนวณจำนวนวันลา (รวมวันแรกและวันสุดท้าย)
function calc_leave_days(string $start, string $end): int {
    $s = strtotime($start);
    $e = strtotime($end);
    if (!$s || !$e || $e < $s) return 0;
    return (int)round(($e - $s) / 86400) + 1;
}

// =================== Audit Log ===================
function audit_log(string $action, ?string $entity = null, ?int $entityId = null, ?string $details = null): void {
    try {
        $stmt = db()->prepare(
            'INSERT INTO audit_logs (user_id, action, entity, entity_id, ip_address, user_agent, details)
             VALUES (:uid, :ac, :en, :eid, :ip, :ua, :de)'
        );
        $stmt->execute([
            ':uid' => current_user()['id'] ?? null,
            ':ac'  => $action,
            ':en'  => $entity,
            ':eid' => $entityId,
            ':ip'  => $_SERVER['REMOTE_ADDR'] ?? null,
            ':ua'  => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
            ':de'  => $details,
        ]);
    } catch (Throwable $e) {
        // ห้ามรบกวน flow หลัก ถ้า log fail
        error_log('audit_log failed: ' . $e->getMessage());
    }
}

// =================== Settings ===================
function setting(string $key, ?string $default = null): ?string {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            $rows = db()->query('SELECT `key`,`value` FROM settings')->fetchAll();
            foreach ($rows as $r) $cache[$r['key']] = $r['value'];
        } catch (Throwable) { /* table อาจยังไม่มี */ }
    }
    return $cache[$key] ?? $default;
}

// =================== URL / Redirect ===================
function url(string $path = ''): string {
    return APP_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): void {
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)));
    exit;
}

// =================== Status Badge ===================
function status_badge(string $status): string {
    $map = [
        'pending'   => ['bg' => 'bg-amber-500/20 text-amber-300 border-amber-500/30',   'label' => 'รออนุมัติ',    'icon' => '⏳'],
        'approved'  => ['bg' => 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30','label' => 'อนุมัติแล้ว','icon' => '✓'],
        'rejected'  => ['bg' => 'bg-rose-500/20 text-rose-300 border-rose-500/30',     'label' => 'ปฏิเสธ',       'icon' => '✗'],
        'cancelled' => ['bg' => 'bg-slate-500/20 text-slate-300 border-slate-500/30',  'label' => 'ยกเลิก',      'icon' => '⊘'],
        'active'    => ['bg' => 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30','label' => 'ใช้งาน',    'icon' => '●'],
        'inactive'  => ['bg' => 'bg-slate-500/20 text-slate-300 border-slate-500/30',  'label' => 'ปิดใช้',       'icon' => '○'],
    ];
    $s = $map[$status] ?? ['bg' => 'bg-slate-500/20 text-slate-300 border-slate-500/30', 'label' => $status, 'icon' => ''];
    return '<span class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium rounded-lg border ' . $s['bg'] . '">'
         . '<span>' . $s['icon'] . '</span><span>' . e($s['label']) . '</span></span>';
}

function role_label(string $role): string {
    return ['admin' => 'ผู้ดูแลระบบ', 'manager' => 'หัวหน้างาน', 'employee' => 'พนักงาน'][$role] ?? $role;
}

// =================== Generate Request No ===================
function gen_request_no(): string {
    $year = (int)date('Y') + 543;
    $last = db()->query("SELECT request_no FROM leave_requests WHERE request_no LIKE 'LV-{$year}-%' ORDER BY id DESC LIMIT 1")->fetchColumn();
    $n = $last ? ((int)substr($last, -4)) + 1 : 1;
    return sprintf('LV-%d-%04d', $year, $n);
}
