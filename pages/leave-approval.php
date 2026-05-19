<?php
require_once __DIR__ . '/../config/config.php';
require_role('manager', 'admin');
$page  = 'approval';
$title = 'อนุมัติใบลา';
$me    = current_user();
$db    = db();

// ============ APPROVE/REJECT ============
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $id     = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $note   = trim($_POST['note'] ?? '');

    if (!in_array($action, ['approve','reject'], true) || $id <= 0) {
        flash_set('error','คำสั่งไม่ถูกต้อง');
        redirect('pages/leave-approval.php');
    }

    $st = $db->prepare('SELECT lr.*, u.full_name FROM leave_requests lr JOIN users u ON u.id=lr.user_id WHERE lr.id=:id AND lr.status="pending" LIMIT 1');
    $st->execute([':id' => $id]);
    $lr = $st->fetch();

    if (!$lr) {
        flash_set('error','ไม่พบใบลาหรือสถานะไม่ใช่รออนุมัติ');
    } else {
        $newStatus = $action === 'approve' ? 'approved' : 'rejected';
        $upd = $db->prepare('UPDATE leave_requests SET status=:s, approver_id=:a, approver_note=:n, approved_at=NOW() WHERE id=:id');
        $upd->execute([':s' => $newStatus, ':a' => $me['id'], ':n' => $note, ':id' => $id]);
        audit_log(strtoupper($action) . '_LEAVE', 'leave_requests', $id, "no={$lr['request_no']}");

        // Send LINE notify (silent fail)
        @require_once __DIR__ . '/../api/line-notify.php';
        if (function_exists('line_notify_send')) {
            $msg = "📋 ใบลา #{$lr['request_no']} ของ {$lr['full_name']}\nสถานะ: " . ($newStatus==='approved'?'✅ อนุมัติ':'❌ ปฏิเสธ') . ($note ? "\nหมายเหตุ: {$note}" : '');
            line_notify_send($msg);
        }

        flash_set('success', "ดำเนินการ {$newStatus} สำหรับใบลา {$lr['request_no']} เรียบร้อย");
    }
    redirect('pages/leave-approval.php');
}

// ============ LIST (ลูกทีมของฉัน หรือทั้งหมดถ้าเป็น admin) ============
$tab = $_GET['tab'] ?? 'pending';
$tab = in_array($tab, ['pending','approved','rejected','all'], true) ? $tab : 'pending';

$where  = ' WHERE lr.deleted_at IS NULL';
$params = [];
if ($tab !== 'all') {
    $where .= ' AND lr.status = :s';
    $params[':s'] = $tab;
}
// Manager เห็นเฉพาะลูกทีม
if (has_role('manager') && !has_role('admin')) {
    $where .= ' AND u.manager_id = :mid';
    $params[':mid'] = $me['id'];
}

$sql = "SELECT lr.*, u.full_name, u.department, u.position, lt.name AS type_name, lt.color
        FROM leave_requests lr
        JOIN users u        ON u.id  = lr.user_id
        JOIN leave_types lt ON lt.id = lr.leave_type_id
        $where
        ORDER BY lr.status='pending' DESC, lr.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Counts
$cntSql = "SELECT lr.status, COUNT(*) c FROM leave_requests lr JOIN users u ON u.id=lr.user_id WHERE lr.deleted_at IS NULL ";
if (has_role('manager') && !has_role('admin')) $cntSql .= " AND u.manager_id = " . (int)$me['id'];
$cntSql .= " GROUP BY lr.status";
$cnts = [];
foreach ($db->query($cntSql)->fetchAll() as $r) $cnts[$r['status']] = (int)$r['c'];

require __DIR__ . '/../includes/header.php';
?>

<div class="mb-5">
  <h1 class="text-2xl font-semibold text-slate-900 dark:text-white">อนุมัติใบลา</h1>
  <p class="text-sm text-slate-500 dark:text-slate-400">
    <?= has_role('admin') ? 'ดูแลใบลาทุกทีมในระบบ' : 'พิจารณาใบลาจากลูกทีมในความรับผิดชอบ' ?>
  </p>
</div>

<!-- Tabs -->
<div class="glass-card rounded-2xl p-1 inline-flex mb-4 flex-wrap">
<?php
$tabs = [
    'pending'  => ['รออนุมัติ', '⏳', 'from-amber-500 to-orange-500'],
    'approved' => ['อนุมัติแล้ว', '✓', 'from-emerald-500 to-teal-500'],
    'rejected' => ['ปฏิเสธ', '✗', 'from-rose-500 to-red-500'],
    'all'      => ['ทั้งหมด', '◉', 'from-blue-500 to-indigo-500'],
];
foreach ($tabs as $k => [$label, $ic, $grad]):
    $count = $k === 'all' ? array_sum($cnts) : ($cnts[$k] ?? 0);
    $isActive = $tab === $k;
?>
  <a href="?tab=<?= $k ?>" class="px-4 py-2 rounded-xl text-sm font-medium transition flex items-center gap-2
     <?= $isActive ? 'bg-gradient-to-r ' . $grad . ' text-white shadow-lg' : 'text-slate-600 dark:text-slate-300 hover:bg-white/40 dark:hover:bg-white/10' ?>">
    <span><?= $ic ?></span>
    <span><?= e($label) ?></span>
    <span class="text-xs px-1.5 py-0.5 rounded-full <?= $isActive ? 'bg-white/25' : 'bg-slate-200/60 dark:bg-white/10' ?>"><?= $count ?></span>
  </a>
<?php endforeach; ?>
</div>

<!-- Cards Grid -->
<?php if (empty($rows)): ?>
  <div class="glass-card rounded-2xl p-12 text-center text-slate-400">
    <div class="text-6xl mb-3">🎉</div>
    <div class="text-lg">ไม่มีใบลาในหมวด "<?= e($tabs[$tab][0]) ?>"</div>
  </div>
<?php else: ?>
<div class="grid lg:grid-cols-2 gap-4">
<?php foreach ($rows as $r): ?>
  <div class="glass-card rounded-2xl p-5 relative overflow-hidden">
    <!-- color stripe -->
    <div class="absolute top-0 left-0 w-1.5 h-full" style="background:<?= e($r['color']) ?>"></div>

    <div class="flex items-start gap-4">
      <div class="w-12 h-12 shrink-0 rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 text-white grid place-items-center font-semibold">
        <?= e(mb_substr($r['full_name'], 0, 1)) ?>
      </div>

      <div class="flex-1 min-w-0">
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <div class="font-semibold text-slate-900 dark:text-white truncate"><?= e($r['full_name']) ?></div>
            <div class="text-xs text-slate-500">
              <?= e($r['position'] ?? '') ?> · <?= e($r['department'] ?? '') ?>
            </div>
          </div>
          <?= status_badge($r['status']) ?>
        </div>

        <div class="mt-3 grid grid-cols-2 gap-2 text-sm">
          <div>
            <div class="text-xs text-slate-500">ประเภท</div>
            <div class="font-medium"><span class="inline-block w-2 h-2 rounded-full mr-1" style="background:<?= e($r['color']) ?>"></span><?= e($r['type_name']) ?></div>
          </div>
          <div>
            <div class="text-xs text-slate-500">เลขที่ใบลา</div>
            <div class="font-mono text-xs"><?= e($r['request_no']) ?></div>
          </div>
          <div>
            <div class="text-xs text-slate-500">วันที่ลา</div>
            <div class="font-medium text-sm"><?= thai_date_short($r['start_date']) ?> — <?= thai_date_short($r['end_date']) ?></div>
          </div>
          <div>
            <div class="text-xs text-slate-500">จำนวน</div>
            <div class="font-semibold text-blue-600 dark:text-blue-400"><?= (float)$r['total_days'] ?> วัน</div>
          </div>
        </div>

        <div class="mt-3 p-3 rounded-xl bg-white/30 dark:bg-white/5 text-sm">
          <div class="text-xs text-slate-500 mb-1">เหตุผล</div>
          <div class="text-slate-700 dark:text-slate-200"><?= nl2br(e($r['reason'])) ?></div>
        </div>

        <?php if ($r['attachment']): ?>
          <a href="<?= url('uploads/' . $r['attachment']) ?>" target="_blank" class="inline-flex items-center gap-1.5 mt-2 text-sm text-blue-600 dark:text-blue-400 hover:underline">
            📎 ไฟล์แนบ
          </a>
        <?php endif; ?>

        <?php if ($r['status'] === 'pending'): ?>
          <div class="flex gap-2 mt-4">
            <button onclick="openApprove(<?= (int)$r['id'] ?>, 'approve', '<?= e($r['request_no']) ?>', '<?= e($r['full_name']) ?>')"
                    class="flex-1 btn-primary btn-success">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
              อนุมัติ
            </button>
            <button onclick="openApprove(<?= (int)$r['id'] ?>, 'reject', '<?= e($r['request_no']) ?>', '<?= e($r['full_name']) ?>')"
                    class="flex-1 btn-primary btn-danger">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
              ปฏิเสธ
            </button>
          </div>
        <?php else: ?>
          <div class="mt-3 text-xs text-slate-500">
            พิจารณาเมื่อ <?= $r['approved_at'] ? thai_date($r['approved_at'], 'datetime') : '—' ?>
            <?php if ($r['approver_note']): ?>
              <div class="mt-1 italic">"<?= e($r['approver_note']) ?>"</div>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<!-- ===== Confirm Modal ===== -->
<div id="approveModal" class="modal-backdrop hidden">
  <div class="modal-content glass-card rounded-2xl p-6 max-w-md">
    <div class="flex items-center gap-3 mb-4">
      <div id="amIcon" class="w-12 h-12 rounded-2xl grid place-items-center text-white text-2xl shadow-lg">✓</div>
      <div>
        <h2 id="amTitle" class="text-xl font-semibold">ยืนยันการอนุมัติ</h2>
        <p class="text-sm text-slate-500" id="amSub">ใบลา XXX ของ XXX</p>
      </div>
    </div>

    <form method="post" class="space-y-3">
      <?= csrf_field() ?>
      <input type="hidden" name="id"     id="am_id">
      <input type="hidden" name="action" id="am_action">
      <div>
        <label class="text-sm font-medium mb-1 block">หมายเหตุ <span class="text-slate-400 text-xs">(ไม่บังคับ)</span></label>
        <textarea name="note" rows="3" placeholder="ระบุหมายเหตุ..." class="glass-input w-full px-3 py-2.5 rounded-xl resize-none"></textarea>
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" onclick="closeModal('approveModal')" class="btn-ghost">ยกเลิก</button>
        <button type="submit" id="amSubmit" class="btn-primary">ยืนยัน</button>
      </div>
    </form>
  </div>
</div>

<script>
function openApprove(id, action, no, who) {
  document.getElementById('am_id').value = id;
  document.getElementById('am_action').value = action;
  const t = document.getElementById('amTitle');
  const s = document.getElementById('amSub');
  const i = document.getElementById('amIcon');
  const b = document.getElementById('amSubmit');
  s.textContent = `ใบลา ${no} ของ ${who}`;
  if (action === 'approve') {
    t.textContent = 'ยืนยันการอนุมัติ';
    i.textContent = '✓'; i.style.background = 'linear-gradient(135deg,#10b981,#059669)';
    b.className = 'btn-primary btn-success'; b.textContent = 'อนุมัติ';
  } else {
    t.textContent = 'ยืนยันการปฏิเสธ';
    i.textContent = '✗'; i.style.background = 'linear-gradient(135deg,#ef4444,#dc2626)';
    b.className = 'btn-primary btn-danger'; b.textContent = 'ปฏิเสธ';
  }
  openModal('approveModal');
}
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
