<?php
/**
 * Lonline - Installation Helper
 * รัน 1 ครั้งหลังจาก import schema.sql เพื่อ reset password hash
 * และตั้งค่าเริ่มต้น แล้วลบไฟล์นี้ทิ้ง
 */
require_once __DIR__ . '/config/config.php';

$done = false;
$err  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['confirm'] ?? '') === 'YES') {
    try {
        $defaults = [
            'admin'    => 'admin123',
            'manager'  => 'manager123',
            'employee' => 'employee123',
            'somsri'   => 'employee123',
            'preecha'  => 'employee123',
        ];
        $stmt = db()->prepare('UPDATE users SET password_hash = :h WHERE username = :u');
        foreach ($defaults as $u => $p) {
            $stmt->execute([':h' => password_hash($p, PASSWORD_DEFAULT), ':u' => $u]);
        }

        // upload dir
        if (!is_dir(UPLOAD_DIR)) @mkdir(UPLOAD_DIR, 0775, true);
        @file_put_contents(UPLOAD_DIR . '/.htaccess', "Options -Indexes\n");
        @file_put_contents(UPLOAD_DIR . '/index.html', '');

        $done = true;
    } catch (Throwable $e) {
        $err = $e->getMessage();
    }
}
?>
<!doctype html>
<html lang="th">
<head>
<meta charset="UTF-8"><title>Install Lonline</title>
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;600&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<style>body{font-family:'Prompt',sans-serif}</style>
</head>
<body class="min-h-screen bg-gradient-to-br from-sky-100 to-indigo-100 grid place-items-center p-4">
<div class="max-w-lg w-full bg-white/70 backdrop-blur-xl border border-white/50 rounded-3xl p-8 shadow-2xl">
  <h1 class="text-2xl font-semibold mb-1">🛠️ ติดตั้ง Lonline</h1>
  <p class="text-sm text-slate-600 mb-5">รีเซ็ตรหัสผ่านบัญชีตัวอย่างเป็นค่ามาตรฐาน</p>

  <?php if ($done): ?>
    <div class="bg-emerald-100 border border-emerald-300 text-emerald-800 p-4 rounded-xl mb-4">
      <div class="font-semibold mb-2">✅ ติดตั้งสำเร็จ</div>
      <div class="text-sm space-y-1">
        <div>• admin / <b>admin123</b></div>
        <div>• manager / <b>manager123</b></div>
        <div>• employee / <b>employee123</b></div>
        <div>• somsri / <b>employee123</b></div>
        <div>• preecha / <b>employee123</b></div>
      </div>
      <div class="mt-3 text-xs text-rose-700">⚠️ กรุณาลบไฟล์ <code>install.php</code> ออกหลังใช้งาน</div>
    </div>
    <a href="<?= htmlspecialchars(APP_URL) ?>/auth/login.php" class="block text-center bg-blue-600 hover:bg-blue-700 text-white py-2.5 rounded-xl">ไปหน้าเข้าสู่ระบบ →</a>
  <?php elseif ($err): ?>
    <div class="bg-rose-100 border border-rose-300 text-rose-800 p-4 rounded-xl mb-4 text-sm"><?= htmlspecialchars($err) ?></div>
  <?php else: ?>
    <form method="post" class="space-y-4">
      <div class="bg-amber-50 border border-amber-200 text-amber-800 p-3 rounded-xl text-sm">
        ฟอร์มนี้จะรีเซ็ตรหัสผ่านของบัญชี seed ทั้งหมดในฐานข้อมูล <code>lonline</code><br>
        ตรวจสอบให้แน่ใจว่าได้ import <code>database/schema.sql</code> แล้ว
      </div>
      <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="confirm" value="YES" required> ยืนยันการรีเซ็ต
      </label>
      <button class="w-full bg-gradient-to-r from-blue-500 to-indigo-600 text-white py-2.5 rounded-xl font-medium">ติดตั้ง</button>
    </form>
  <?php endif; ?>
</div>
</body>
</html>
