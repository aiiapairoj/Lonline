<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');
$page  = 'import';
$title = 'นำเข้าข้อมูล';
$db    = db();

$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    require_csrf();
    $f = $_FILES['file'];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        flash_set('error','อัปโหลดผิดพลาด');
    } else {
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if ($ext !== 'csv') {
            flash_set('error','กรุณาเลือกไฟล์ .csv (UTF-8)');
        } else {
            $fp = fopen($f['tmp_name'], 'r');
            // skip BOM
            $bom = fread($fp, 3);
            if ($bom !== "\xEF\xBB\xBF") rewind($fp);

            $headers = fgetcsv($fp);
            $imported = 0; $skipped = 0; $errors = [];

            // expected: username, full_name, email, phone, role, department, position, leave_balance
            $headerMap = array_flip(array_map('strtolower', $headers ?: []));

            $db->beginTransaction();
            try {
                $row = 1;
                while (($r = fgetcsv($fp)) !== false) {
                    $row++;
                    $u = trim($r[$headerMap['username'] ?? 0] ?? '');
                    if ($u === '') { $skipped++; continue; }
                    $exists = $db->prepare('SELECT id FROM users WHERE username=:u');
                    $exists->execute([':u' => $u]);
                    if ($exists->fetch()) { $skipped++; continue; }

                    $stmt = $db->prepare(
                        'INSERT INTO users (username,password_hash,full_name,email,phone,role,department,position,leave_balance)
                         VALUES (:u,:pw,:fn,:em,:ph,:r,:d,:p,:b)'
                    );
                    $stmt->execute([
                        ':u'  => $u,
                        ':pw' => password_hash('Lonline@'.$u, PASSWORD_DEFAULT),
                        ':fn' => trim($r[$headerMap['full_name'] ?? 1] ?? $u),
                        ':em' => trim($r[$headerMap['email'] ?? 2] ?? '') ?: null,
                        ':ph' => trim($r[$headerMap['phone'] ?? 3] ?? '') ?: null,
                        ':r'  => in_array($r[$headerMap['role'] ?? 4] ?? 'employee', ['admin','manager','employee']) ? $r[$headerMap['role'] ?? 4] : 'employee',
                        ':d'  => trim($r[$headerMap['department'] ?? 5] ?? '') ?: null,
                        ':p'  => trim($r[$headerMap['position']   ?? 6] ?? '') ?: null,
                        ':b'  => (int)($r[$headerMap['leave_balance'] ?? 7] ?? 10),
                    ]);
                    $imported++;
                }
                $db->commit();
                audit_log('IMPORT_USERS','users',null,"imported={$imported} skipped={$skipped}");
                flash_set('success', "นำเข้าสำเร็จ {$imported} รายการ · ข้าม {$skipped} รายการ (ซ้ำ)");
            } catch (Throwable $e) {
                $db->rollBack();
                flash_set('error', 'นำเข้าผิดพลาด: ' . $e->getMessage());
            }
            fclose($fp);
        }
    }
}

require __DIR__ . '/../includes/header.php';
?>

<div class="mb-5">
  <h1 class="text-2xl font-semibold text-slate-900 dark:text-white">นำเข้าข้อมูลพนักงาน</h1>
  <p class="text-sm text-slate-500">รองรับไฟล์ CSV (UTF-8 with BOM)</p>
</div>

<div class="grid lg:grid-cols-2 gap-4">
  <form method="post" enctype="multipart/form-data" class="glass-card rounded-2xl p-6">
    <?= csrf_field() ?>
    <h2 class="text-lg font-semibold mb-4">เลือกไฟล์ CSV</h2>

    <label class="block">
      <div class="border-2 border-dashed border-white/50 dark:border-white/15 rounded-2xl p-8 text-center cursor-pointer hover:bg-white/30 dark:hover:bg-white/5 transition">
        <div class="text-5xl mb-2">📁</div>
        <div class="text-sm font-medium">คลิกเพื่อเลือกไฟล์</div>
        <div class="text-xs text-slate-500 mt-1">CSV เท่านั้น</div>
        <input type="file" name="file" accept=".csv" required class="hidden" onchange="this.parentElement.querySelector('.text-sm').textContent = this.files[0].name">
      </div>
    </label>

    <button class="btn-primary w-full mt-4 justify-center">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
      เริ่มนำเข้า
    </button>
  </form>

  <div class="glass-card rounded-2xl p-6">
    <h2 class="text-lg font-semibold mb-3">รูปแบบไฟล์ CSV</h2>
    <p class="text-sm text-slate-500 mb-3">คอลัมน์ที่รองรับ (ลำดับใดก็ได้):</p>
    <div class="overflow-x-auto">
      <table class="text-xs w-full">
        <thead>
          <tr class="border-b border-white/30 dark:border-white/10">
            <th class="text-left py-2">คอลัมน์</th>
            <th class="text-left py-2">บังคับ</th>
            <th class="text-left py-2">ตัวอย่าง</th>
          </tr>
        </thead>
        <tbody class="text-xs">
          <tr class="border-b border-white/20 dark:border-white/5"><td class="py-1.5 font-mono">username</td><td>✓</td><td>somchai</td></tr>
          <tr class="border-b border-white/20 dark:border-white/5"><td class="py-1.5 font-mono">full_name</td><td>✓</td><td>สมชาย ใจดี</td></tr>
          <tr class="border-b border-white/20 dark:border-white/5"><td class="py-1.5 font-mono">email</td><td>—</td><td>somchai@co.com</td></tr>
          <tr class="border-b border-white/20 dark:border-white/5"><td class="py-1.5 font-mono">phone</td><td>—</td><td>0812345678</td></tr>
          <tr class="border-b border-white/20 dark:border-white/5"><td class="py-1.5 font-mono">role</td><td>—</td><td>employee/manager/admin</td></tr>
          <tr class="border-b border-white/20 dark:border-white/5"><td class="py-1.5 font-mono">department</td><td>—</td><td>Sales</td></tr>
          <tr class="border-b border-white/20 dark:border-white/5"><td class="py-1.5 font-mono">position</td><td>—</td><td>Sales Rep</td></tr>
          <tr><td class="py-1.5 font-mono">leave_balance</td><td>—</td><td>10</td></tr>
        </tbody>
      </table>
    </div>
    <div class="mt-4 p-3 rounded-xl bg-amber-500/10 border border-amber-500/20 text-xs text-amber-800 dark:text-amber-200">
      🔐 รหัสผ่านเริ่มต้นจะถูกตั้งเป็น <code class="bg-white/40 dark:bg-white/10 px-1 rounded">Lonline@&lt;username&gt;</code>
      ผู้ใช้ต้องเปลี่ยนรหัสผ่านในครั้งแรกที่เข้าระบบ
    </div>

    <a href="data:text/csv;charset=utf-8,%EF%BB%BFusername,full_name,email,phone,role,department,position,leave_balance%0Asomchai,สมชาย ใจดี,somchai@co.com,0812345678,employee,Sales,Sales Rep,10"
       download="lonline-template.csv"
       class="btn-ghost w-full mt-3 justify-center inline-flex">📥 ดาวน์โหลด Template</a>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
