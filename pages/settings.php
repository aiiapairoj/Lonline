<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');
$page  = 'settings';
$title = 'ตั้งค่าระบบ';
$db    = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $stmt = $db->prepare(
        'INSERT INTO settings (`key`,`value`) VALUES (:k,:v)
         ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)'
    );
    foreach (['site_name','company_name','line_channel_token','line_notify_enabled',
              'working_hours_start','working_hours_end','max_pending_days'] as $k) {
        $stmt->execute([':k' => $k, ':v' => trim((string)($_POST[$k] ?? ''))]);
    }
    audit_log('UPDATE_SETTINGS', 'settings');
    flash_set('success', 'บันทึกการตั้งค่าเรียบร้อย');
    redirect('pages/settings.php');
}

require __DIR__ . '/../includes/header.php';
?>

<div class="mb-5">
  <h1 class="text-2xl font-semibold text-slate-900 dark:text-white">ตั้งค่าระบบ</h1>
  <p class="text-sm text-slate-500">ตั้งค่าทั่วไป LINE Notify และเวลาทำงาน</p>
</div>

<form method="post" class="grid lg:grid-cols-2 gap-4">
  <?= csrf_field() ?>

  <!-- General -->
  <div class="glass-card rounded-2xl p-5 space-y-3">
    <h2 class="text-lg font-semibold flex items-center gap-2">⚙️ ทั่วไป</h2>
    <div>
      <label class="text-sm font-medium mb-1 block">ชื่อระบบ</label>
      <input name="site_name" value="<?= e(setting('site_name')) ?>" class="glass-input w-full px-3 py-2 rounded-lg">
    </div>
    <div>
      <label class="text-sm font-medium mb-1 block">ชื่อบริษัท</label>
      <input name="company_name" value="<?= e(setting('company_name')) ?>" class="glass-input w-full px-3 py-2 rounded-lg">
    </div>
    <div class="grid grid-cols-2 gap-3">
      <div>
        <label class="text-sm font-medium mb-1 block">เริ่มงาน</label>
        <input type="time" name="working_hours_start" value="<?= e(setting('working_hours_start', '09:00')) ?>" class="glass-input w-full px-3 py-2 rounded-lg">
      </div>
      <div>
        <label class="text-sm font-medium mb-1 block">เลิกงาน</label>
        <input type="time" name="working_hours_end" value="<?= e(setting('working_hours_end', '18:00')) ?>" class="glass-input w-full px-3 py-2 rounded-lg">
      </div>
    </div>
    <div>
      <label class="text-sm font-medium mb-1 block">วันรออนุมัติสูงสุด (เตือน)</label>
      <input type="number" name="max_pending_days" value="<?= e(setting('max_pending_days', '7')) ?>" class="glass-input w-full px-3 py-2 rounded-lg">
    </div>
  </div>

  <!-- LINE -->
  <div class="glass-card rounded-2xl p-5 space-y-3">
    <h2 class="text-lg font-semibold flex items-center gap-2">💬 LINE Messaging API</h2>
    <p class="text-xs text-slate-500">รับโทเค็นได้จาก <a href="https://developers.line.biz/" target="_blank" class="text-blue-500 hover:underline">LINE Developers Console</a></p>
    <div>
      <label class="text-sm font-medium mb-1 block">Channel Access Token</label>
      <input type="password" name="line_channel_token" value="<?= e(setting('line_channel_token')) ?>"
             placeholder="YOUR_LINE_CHANNEL_ACCESS_TOKEN"
             class="glass-input w-full px-3 py-2 rounded-lg font-mono text-sm">
    </div>
    <label class="flex items-center gap-2 cursor-pointer">
      <input type="hidden" name="line_notify_enabled" value="0">
      <input type="checkbox" name="line_notify_enabled" value="1" <?= setting('line_notify_enabled')==='1'?'checked':'' ?> class="rounded">
      <span class="text-sm">เปิดใช้งานการแจ้งเตือนผ่าน LINE</span>
    </label>
    <div class="p-3 rounded-xl bg-blue-500/10 border border-blue-500/20 text-xs">
      <div class="font-semibold mb-1">📌 วิธีรับข้อความ</div>
      ผู้ใช้แต่ละคนต้องระบุ <code class="px-1 rounded bg-white/40 dark:bg-white/10">line_user_id</code> ในโปรไฟล์
      และเป็นเพื่อนกับ Official Account ของระบบ
    </div>
  </div>

  <div class="lg:col-span-2 flex justify-end">
    <button class="btn-primary">บันทึกการตั้งค่า</button>
  </div>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>
