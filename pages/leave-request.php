<?php
require_once __DIR__ . '/../config/config.php';
require_login();
$page  = 'leave';
$title = 'ใบลาของฉัน';
$me    = current_user();
$db    = db();

// ============ CREATE ============
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    require_csrf();
    $errors = [];
    $tid    = (int)($_POST['leave_type_id'] ?? 0);
    $start  = trim($_POST['start_date'] ?? '');
    $end    = trim($_POST['end_date'] ?? '');
    $reason = trim($_POST['reason'] ?? '');

    if ($tid <= 0)                                 $errors[] = 'กรุณาเลือกประเภทการลา';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/',$start))$errors[]= 'รูปแบบวันที่เริ่มไม่ถูกต้อง';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/',$end))  $errors[]= 'รูปแบบวันที่สิ้นสุดไม่ถูกต้อง';
    if (mb_strlen($reason) < 5)                    $errors[] = 'กรุณาระบุเหตุผล (อย่างน้อย 5 ตัวอักษร)';

    $days = ($start && $end) ? calc_leave_days($start, $end) : 0;
    if ($days <= 0) $errors[] = 'วันที่สิ้นสุดต้องไม่น้อยกว่าวันที่เริ่มต้น';

    // upload (optional)
    $attachment = null;
    if (!empty($_FILES['attachment']['name'])) {
        $f = $_FILES['attachment'];
        if ($f['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'อัปโหลดไฟล์ผิดพลาด (code ' . $f['error'] . ')';
        } elseif ($f['size'] > UPLOAD_MAX_SIZE) {
            $errors[] = 'ไฟล์เกิน ' . (UPLOAD_MAX_SIZE / 1024 / 1024) . 'MB';
        } else {
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, UPLOAD_ALLOWED, true)) {
                $errors[] = 'ไฟล์แนบรองรับเฉพาะ: ' . implode(', ', UPLOAD_ALLOWED);
            } else {
                if (!is_dir(UPLOAD_DIR)) @mkdir(UPLOAD_DIR, 0775, true);
                $name = bin2hex(random_bytes(8)) . '.' . $ext;
                if (move_uploaded_file($f['tmp_name'], UPLOAD_DIR . '/' . $name)) {
                    $attachment = $name;
                } else {
                    $errors[] = 'บันทึกไฟล์แนบไม่สำเร็จ';
                }
            }
        }
    }

    if (!$errors) {
        $no = gen_request_no();
        $stmt = $db->prepare(
            'INSERT INTO leave_requests
             (request_no, user_id, leave_type_id, start_date, end_date, total_days, reason, attachment, status)
             VALUES (:no,:uid,:tid,:s,:e,:d,:r,:a,"pending")'
        );
        $stmt->execute([
            ':no' => $no, ':uid' => $me['id'], ':tid' => $tid,
            ':s'  => $start, ':e' => $end, ':d' => $days,
            ':r'  => $reason, ':a' => $attachment,
        ]);
        $lrId = (int)$db->lastInsertId();
        audit_log('CREATE_LEAVE', 'leave_requests', $lrId, "no=$no days=$days");
        flash_set('success', "ส่งใบลา #{$no} เรียบร้อยแล้ว — รอการอนุมัติ");
        redirect('pages/leave-request.php');
    } else {
        foreach ($errors as $err) flash_set('error', $err);
    }
}

// ============ CANCEL ============
if (($_GET['cancel'] ?? '') !== '') {
    $id = (int)$_GET['cancel'];
    $st = $db->prepare("UPDATE leave_requests SET status='cancelled' WHERE id=:id AND user_id=:u AND status='pending'");
    $st->execute([':id' => $id, ':u' => $me['id']]);
    if ($st->rowCount()) {
        audit_log('CANCEL_LEAVE', 'leave_requests', $id);
        flash_set('success', 'ยกเลิกใบลาเรียบร้อย');
    }
    redirect('pages/leave-request.php');
}

// ============ LIST ============
$status_filter = $_GET['status'] ?? '';
$where  = ' WHERE lr.user_id = :u AND lr.deleted_at IS NULL';
$params = [':u' => $me['id']];
if (in_array($status_filter, ['pending','approved','rejected','cancelled'], true)) {
    $where .= ' AND lr.status = :s';
    $params[':s'] = $status_filter;
}
$sql = "SELECT lr.*, lt.name AS type_name, lt.color, u2.full_name AS approver_name
        FROM leave_requests lr
        JOIN leave_types lt ON lt.id = lr.leave_type_id
        LEFT JOIN users u2  ON u2.id = lr.approver_id
        $where
        ORDER BY lr.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$leave_types = $db->query("SELECT * FROM leave_types WHERE status='active' ORDER BY name")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<!-- Header bar -->
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-semibold text-slate-900 dark:text-white">ใบลาของฉัน</h1>
    <p class="text-sm text-slate-500 dark:text-slate-400">วันลาคงเหลือ <span class="font-semibold text-blue-600 dark:text-blue-400"><?= (int)$me['leave_balance'] ?></span> วัน · รวมทั้งหมด <?= count($rows) ?> รายการ</p>
  </div>
  <button onclick="openModal('newLeaveModal')" class="btn-primary">
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
    ยื่นใบลาใหม่
  </button>
</div>

<!-- Filter chips -->
<div class="flex flex-wrap gap-2 mb-4">
  <?php
  $chips = [''=>'ทั้งหมด','pending'=>'รออนุมัติ','approved'=>'อนุมัติ','rejected'=>'ปฏิเสธ','cancelled'=>'ยกเลิก'];
  foreach ($chips as $k=>$v):
    $active = $status_filter === $k;
  ?>
    <a href="?<?= $k ? 'status='.$k : '' ?>"
       class="px-3.5 py-1.5 rounded-full text-sm transition <?= $active ? 'bg-gradient-to-r from-blue-500 to-indigo-600 text-white shadow-lg shadow-blue-500/30' : 'glass-btn' ?>">
      <?= e($v) ?>
    </a>
  <?php endforeach; ?>
</div>

<!-- Table -->
<div class="glass-card rounded-2xl overflow-hidden">
  <div class="overflow-x-auto">
    <table class="glass-table min-w-full">
      <thead>
        <tr>
          <th>เลขที่ใบลา</th>
          <th>ประเภท</th>
          <th>วันที่ลา</th>
          <th class="text-center">จำนวน</th>
          <th>เหตุผล</th>
          <th class="text-center">สถานะ</th>
          <th>ผู้อนุมัติ</th>
          <th class="text-right">จัดการ</th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($rows)): ?>
        <tr><td colspan="8" class="text-center py-12 text-slate-400">
          <div class="text-5xl mb-2">📭</div>
          ยังไม่มีรายการใบลา · <a href="#" onclick="openModal('newLeaveModal');return false" class="text-blue-500">สร้างใบลาแรก</a>
        </td></tr>
      <?php else: foreach ($rows as $r): ?>
        <tr>
          <td><span class="font-mono text-xs"><?= e($r['request_no']) ?></span></td>
          <td>
            <span class="inline-flex items-center gap-2">
              <span class="w-2.5 h-2.5 rounded-full" style="background:<?= e($r['color']) ?>"></span>
              <?= e($r['type_name']) ?>
            </span>
          </td>
          <td>
            <div class="text-sm"><?= thai_date_short($r['start_date']) ?></div>
            <div class="text-xs text-slate-500">— <?= thai_date_short($r['end_date']) ?></div>
          </td>
          <td class="text-center font-semibold"><?= (float)$r['total_days'] ?> วัน</td>
          <td><div class="max-w-xs truncate" title="<?= e($r['reason']) ?>"><?= e($r['reason']) ?></div></td>
          <td class="text-center"><?= status_badge($r['status']) ?></td>
          <td class="text-sm text-slate-600 dark:text-slate-300"><?= e($r['approver_name'] ?? '—') ?></td>
          <td class="text-right">
            <?php if ($r['status'] === 'pending'): ?>
              <a href="?cancel=<?= (int)$r['id'] ?>" onclick="return confirm('ยกเลิกใบลานี้?')" class="text-rose-500 hover:underline text-sm">ยกเลิก</a>
            <?php elseif ($r['attachment']): ?>
              <a href="<?= url('uploads/' . $r['attachment']) ?>" target="_blank" class="text-blue-500 hover:underline text-sm">📎 ไฟล์</a>
            <?php else: ?>
              <span class="text-slate-400 text-sm">—</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ===================== NEW LEAVE MODAL ===================== -->
<div id="newLeaveModal" class="modal-backdrop <?= ($_GET['action'] ?? '') === 'new' ? '' : 'hidden' ?>">
  <div class="modal-content glass-card rounded-2xl p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-xl font-semibold text-slate-900 dark:text-white">ยื่นใบลาใหม่</h2>
      <button onclick="closeModal('newLeaveModal')" class="p-1.5 rounded-lg hover:bg-white/40 dark:hover:bg-white/10">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
      </button>
    </div>

    <form method="post" enctype="multipart/form-data" class="space-y-4" id="leaveForm">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">

      <div>
        <label class="text-sm font-medium mb-1.5 block">ประเภทการลา <span class="text-rose-500">*</span></label>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
          <?php foreach ($leave_types as $t): ?>
            <label class="cursor-pointer">
              <input type="radio" name="leave_type_id" value="<?= (int)$t['id'] ?>" class="peer sr-only" required>
              <div class="p-2.5 rounded-xl glass-input border-2 border-transparent peer-checked:border-blue-500 peer-checked:bg-blue-500/15 transition text-center">
                <div class="w-7 h-7 mx-auto rounded-lg grid place-items-center text-white text-xs font-semibold mb-1" style="background:<?= e($t['color']) ?>">
                  <?= e(mb_substr($t['name'], 0, 1)) ?>
                </div>
                <div class="text-xs font-medium"><?= e($t['name']) ?></div>
              </div>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="grid sm:grid-cols-2 gap-3">
        <div>
          <label class="text-sm font-medium mb-1.5 block">วันที่เริ่มลา <span class="text-rose-500">*</span></label>
          <input type="date" name="start_date" id="sd" required class="glass-input w-full px-3 py-2.5 rounded-xl" min="<?= date('Y-m-d') ?>">
        </div>
        <div>
          <label class="text-sm font-medium mb-1.5 block">วันที่สิ้นสุด <span class="text-rose-500">*</span></label>
          <input type="date" name="end_date" id="ed" required class="glass-input w-full px-3 py-2.5 rounded-xl" min="<?= date('Y-m-d') ?>">
        </div>
      </div>
      <div id="dayCount" class="text-sm text-blue-600 dark:text-blue-400 hidden">รวมทั้งหมด <b id="dayN">0</b> วัน</div>

      <div>
        <label class="text-sm font-medium mb-1.5 block">เหตุผลการลา <span class="text-rose-500">*</span></label>
        <textarea name="reason" rows="3" required minlength="5" placeholder="ระบุเหตุผลของการลา..." class="glass-input w-full px-3 py-2.5 rounded-xl resize-none"></textarea>
      </div>

      <div>
        <label class="text-sm font-medium mb-1.5 block">ไฟล์แนบ <span class="text-slate-400 text-xs">(ใบรับรองแพทย์ ฯลฯ · ไม่บังคับ)</span></label>
        <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf" class="glass-input w-full px-3 py-2 rounded-xl text-sm file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-blue-500/20 file:text-blue-700 dark:file:text-blue-300 file:cursor-pointer">
        <div class="text-xs text-slate-500 mt-1">JPG/PNG/PDF ไม่เกิน 5MB</div>
      </div>

      <div class="flex justify-end gap-2 pt-3 border-t border-white/30 dark:border-white/10">
        <button type="button" onclick="closeModal('newLeaveModal')" class="btn-ghost">ยกเลิก</button>
        <button type="submit" class="btn-primary">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
          ส่งใบลา
        </button>
      </div>
    </form>
  </div>
</div>

<script>
function updateDays() {
  const s = document.getElementById('sd').value;
  const e = document.getElementById('ed').value;
  const box = document.getElementById('dayCount');
  if (!s || !e) { box.classList.add('hidden'); return; }
  const d = Math.round((new Date(e) - new Date(s)) / 86400000) + 1;
  if (d > 0) {
    document.getElementById('dayN').textContent = d;
    box.classList.remove('hidden');
  } else {
    box.classList.add('hidden');
  }
}
document.getElementById('sd').addEventListener('change', updateDays);
document.getElementById('ed').addEventListener('change', updateDays);
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
