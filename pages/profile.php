<?php
require_once __DIR__ . '/../config/config.php';
require_login();
$page  = '';
$title = 'โปรไฟล์';
$me    = current_user();
$db    = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $line  = trim($_POST['line_user_id'] ?? '');
    $pwd   = (string)($_POST['password'] ?? '');
    $cur   = (string)($_POST['current_password'] ?? '');
    $errors = [];

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'อีเมลไม่ถูกต้อง';
    if ($pwd !== '') {
        if (strlen($pwd) < 6) $errors[] = 'รหัสผ่านใหม่อย่างน้อย 6 ตัว';
        $row = $db->prepare('SELECT password_hash FROM users WHERE id=:id');
        $row->execute([':id' => $me['id']]);
        $h = $row->fetchColumn();
        if (!password_verify($cur, (string)$h)) $errors[] = 'รหัสผ่านปัจจุบันไม่ถูกต้อง';
    }

    if (!$errors) {
        $sql = 'UPDATE users SET email=:em, phone=:ph, line_user_id=:l';
        $p = [':em'=>$email ?: null, ':ph'=>$phone ?: null, ':l'=>$line ?: null, ':id'=>$me['id']];
        if ($pwd !== '') { $sql .= ', password_hash=:pw'; $p[':pw'] = password_hash($pwd, PASSWORD_DEFAULT); }
        $sql .= ' WHERE id=:id';
        $db->prepare($sql)->execute($p);
        audit_log('UPDATE_PROFILE','users',$me['id']);

        // refresh session
        $st = $db->prepare('SELECT * FROM users WHERE id=:id');
        $st->execute([':id' => $me['id']]);
        $u = $st->fetch();
        unset($u['password_hash']);
        $_SESSION['user'] = $u;

        flash_set('success', 'อัปเดตโปรไฟล์เรียบร้อย');
        redirect('pages/profile.php');
    } else {
        foreach ($errors as $err) flash_set('error', $err);
    }
}

require __DIR__ . '/../includes/header.php';
?>

<div class="mb-5">
  <h1 class="text-2xl font-semibold text-slate-900 dark:text-white">โปรไฟล์ของฉัน</h1>
  <p class="text-sm text-slate-500">จัดการข้อมูลส่วนตัวและรหัสผ่าน</p>
</div>

<div class="grid lg:grid-cols-3 gap-4">

  <!-- Card -->
  <div class="glass-card rounded-2xl p-6 text-center">
    <div class="w-24 h-24 mx-auto rounded-2xl bg-gradient-to-br from-blue-500 via-indigo-500 to-purple-600 text-white grid place-items-center text-4xl font-semibold shadow-xl shadow-blue-500/30 mb-3">
      <?= e(mb_substr($me['full_name'], 0, 1)) ?>
    </div>
    <h2 class="text-lg font-semibold"><?= e($me['full_name']) ?></h2>
    <p class="text-sm text-slate-500">@<?= e($me['username']) ?></p>
    <div class="mt-3"><?= status_badge($me['status']) ?></div>
    <div class="mt-4 pt-4 border-t border-white/30 dark:border-white/10 space-y-1 text-sm text-left">
      <div class="flex justify-between"><span class="text-slate-500">บทบาท:</span><span><?= e(role_label($me['role'])) ?></span></div>
      <div class="flex justify-between"><span class="text-slate-500">แผนก:</span><span><?= e($me['department'] ?? '—') ?></span></div>
      <div class="flex justify-between"><span class="text-slate-500">ตำแหน่ง:</span><span><?= e($me['position'] ?? '—') ?></span></div>
      <div class="flex justify-between"><span class="text-slate-500">วันลาคงเหลือ:</span><span class="font-semibold text-blue-600"><?= (int)$me['leave_balance'] ?> วัน</span></div>
    </div>
  </div>

  <!-- Form -->
  <form method="post" class="lg:col-span-2 glass-card rounded-2xl p-6 space-y-4">
    <?= csrf_field() ?>
    <h2 class="text-lg font-semibold">ข้อมูลติดต่อ</h2>

    <div class="grid sm:grid-cols-2 gap-3">
      <div>
        <label class="text-sm font-medium mb-1 block">อีเมล</label>
        <input type="email" name="email" value="<?= e($me['email']) ?>" class="glass-input w-full px-3 py-2 rounded-lg">
      </div>
      <div>
        <label class="text-sm font-medium mb-1 block">เบอร์โทร</label>
        <input name="phone" value="<?= e($me['phone'] ?? '') ?>" class="glass-input w-full px-3 py-2 rounded-lg">
      </div>
      <div class="sm:col-span-2">
        <label class="text-sm font-medium mb-1 block">LINE User ID <span class="text-xs text-slate-400">(สำหรับรับแจ้งเตือน)</span></label>
        <input name="line_user_id" value="<?= e($me['line_user_id'] ?? '') ?>" placeholder="Uxxxxxxxxxx..." class="glass-input w-full px-3 py-2 rounded-lg font-mono text-sm">
      </div>
    </div>

    <hr class="border-white/30 dark:border-white/10">
    <h2 class="text-lg font-semibold">เปลี่ยนรหัสผ่าน</h2>
    <p class="text-xs text-slate-500">ปล่อยว่างถ้าไม่ต้องการเปลี่ยน</p>

    <div class="grid sm:grid-cols-2 gap-3">
      <div>
        <label class="text-sm font-medium mb-1 block">รหัสผ่านปัจจุบัน</label>
        <input type="password" name="current_password" class="glass-input w-full px-3 py-2 rounded-lg">
      </div>
      <div>
        <label class="text-sm font-medium mb-1 block">รหัสผ่านใหม่</label>
        <input type="password" name="password" class="glass-input w-full px-3 py-2 rounded-lg">
      </div>
    </div>

    <div class="flex justify-end pt-3 border-t border-white/30 dark:border-white/10">
      <button class="btn-primary">บันทึก</button>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
