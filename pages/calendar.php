<?php
require_once __DIR__ . '/../config/config.php';
require_login();
$page  = 'calendar';
$title = 'ปฏิทินการลา';
$me    = current_user();
$db    = db();

$ym    = $_GET['ym'] ?? date('Y-m');
[$Y, $M] = array_map('intval', explode('-', $ym));
if (!checkdate($M, 1, $Y)) { $Y = (int)date('Y'); $M = (int)date('n'); }

$first = mktime(0, 0, 0, $M, 1, $Y);
$last  = mktime(0, 0, 0, $M, (int)date('t', $first), $Y);
$startDow  = (int)date('w', $first); // 0=Sun
$daysInMth = (int)date('t', $first);

$prev = date('Y-m', mktime(0,0,0,$M-1,1,$Y));
$next = date('Y-m', mktime(0,0,0,$M+1,1,$Y));

$stmt = $db->prepare("
    SELECT lr.*, u.full_name, lt.name AS type_name, lt.color
    FROM leave_requests lr
    JOIN users u        ON u.id = lr.user_id
    JOIN leave_types lt ON lt.id = lr.leave_type_id
    WHERE lr.deleted_at IS NULL
      AND lr.status IN ('approved','pending')
      AND lr.start_date <= :e
      AND lr.end_date   >= :s
    ORDER BY lr.start_date");
$stmt->execute([
    ':s' => date('Y-m-01', $first),
    ':e' => date('Y-m-t',  $last),
]);
$events = $stmt->fetchAll();

// group events per day
$byDay = [];
foreach ($events as $ev) {
    $s = max(strtotime($ev['start_date']), $first);
    $e = min(strtotime($ev['end_date']),   $last);
    for ($t = $s; $t <= $e; $t += 86400) {
        $byDay[date('Y-m-d', $t)][] = $ev;
    }
}

$THAI_FULL = ['','มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน','กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];
$DOW_TH    = ['อา','จ','อ','พ','พฤ','ศ','ส'];

require __DIR__ . '/../includes/header.php';
?>

<div class="flex items-center justify-between mb-5">
  <div>
    <h1 class="text-2xl font-semibold text-slate-900 dark:text-white">ปฏิทินการลา</h1>
    <p class="text-sm text-slate-500 dark:text-slate-400">ภาพรวมการลาของทีม</p>
  </div>
  <div class="flex items-center gap-2">
    <a href="?ym=<?= $prev ?>" class="p-2 rounded-xl glass-btn" title="เดือนก่อน">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
    </a>
    <div class="px-4 py-2 rounded-xl glass-btn min-w-[10rem] text-center font-medium">
      <?= e($THAI_FULL[$M]) ?> <?= $Y + 543 ?>
    </div>
    <a href="?ym=<?= $next ?>" class="p-2 rounded-xl glass-btn" title="เดือนถัดไป">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
    </a>
    <a href="?ym=<?= date('Y-m') ?>" class="btn-ghost text-sm">วันนี้</a>
  </div>
</div>

<div class="glass-card rounded-2xl p-3 sm:p-4">
  <!-- DOW header -->
  <div class="grid grid-cols-7 gap-1 mb-1">
    <?php foreach ($DOW_TH as $i => $d): ?>
      <div class="text-center text-xs font-medium py-2 <?= $i===0?'text-rose-500':($i===6?'text-blue-500':'text-slate-500') ?>"><?= $d ?></div>
    <?php endforeach; ?>
  </div>

  <!-- Days grid -->
  <div class="grid grid-cols-7 gap-1">
    <?php for ($i = 0; $i < $startDow; $i++): ?>
      <div class="aspect-square rounded-xl bg-white/10 dark:bg-white/[0.02]"></div>
    <?php endfor; ?>

    <?php for ($d = 1; $d <= $daysInMth; $d++):
      $ymd = sprintf('%04d-%02d-%02d', $Y, $M, $d);
      $isToday = $ymd === date('Y-m-d');
      $dow = (int)date('w', mktime(0,0,0,$M,$d,$Y));
      $evs = $byDay[$ymd] ?? [];
    ?>
      <div class="aspect-square sm:aspect-[1.2/1] rounded-xl p-1.5 sm:p-2 flex flex-col gap-0.5
                  <?= $isToday ? 'bg-gradient-to-br from-blue-500/30 to-indigo-500/30 border border-blue-500/40 ring-2 ring-blue-500/30' : 'bg-white/30 dark:bg-white/5 hover:bg-white/50 dark:hover:bg-white/10 border border-white/30 dark:border-white/10' ?>
                  transition cursor-pointer relative" onclick="showDay('<?= $ymd ?>')">
        <div class="text-xs sm:text-sm font-semibold <?= $dow===0?'text-rose-500':($dow===6?'text-blue-500':'text-slate-700 dark:text-slate-200') ?>"><?= $d ?></div>
        <div class="flex-1 space-y-0.5 overflow-hidden">
        <?php foreach (array_slice($evs, 0, 2) as $ev): ?>
          <div class="text-[10px] sm:text-[11px] px-1 py-0.5 rounded truncate text-white" style="background:<?= e($ev['color']) ?>" title="<?= e($ev['full_name'].' — '.$ev['type_name']) ?>">
            <?= e($ev['full_name']) ?>
          </div>
        <?php endforeach; ?>
        <?php if (count($evs) > 2): ?>
          <div class="text-[10px] text-slate-500">+<?= count($evs) - 2 ?> เพิ่มเติม</div>
        <?php endif; ?>
        </div>
      </div>
    <?php endfor; ?>
  </div>
</div>

<!-- Legend -->
<div class="mt-4 flex flex-wrap gap-3 text-xs text-slate-600 dark:text-slate-300">
  <?php foreach ($db->query("SELECT name, color FROM leave_types WHERE status='active'") as $t): ?>
    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded" style="background:<?= e($t['color']) ?>"></span><?= e($t['name']) ?></span>
  <?php endforeach; ?>
</div>

<!-- Day detail modal -->
<div id="dayModal" class="modal-backdrop hidden">
  <div class="modal-content glass-card rounded-2xl p-6 max-w-md">
    <div class="flex items-center justify-between mb-3">
      <h3 id="dayTitle" class="text-lg font-semibold">รายละเอียดวัน</h3>
      <button onclick="closeModal('dayModal')" class="p-1.5 rounded-lg hover:bg-white/40 dark:hover:bg-white/10">✕</button>
    </div>
    <div id="dayBody" class="space-y-2 max-h-96 overflow-y-auto"></div>
  </div>
</div>

<script>
const calData = <?= json_encode($byDay, JSON_UNESCAPED_UNICODE) ?>;
const monthsTH = ['','มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน','กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];

function thaiD(s) {
  const [y,m,d] = s.split('-').map(Number);
  return `${d} ${monthsTH[m]} ${y+543}`;
}
function showDay(ymd) {
  const items = calData[ymd] || [];
  document.getElementById('dayTitle').textContent = thaiD(ymd);
  const body = document.getElementById('dayBody');
  if (!items.length) {
    body.innerHTML = '<div class="text-center text-slate-400 py-6">ไม่มีรายการลา</div>';
  } else {
    body.innerHTML = items.map(ev => `
      <div class="p-3 rounded-xl bg-white/40 dark:bg-white/5 border-l-4" style="border-color:${ev.color}">
        <div class="font-medium">${ev.full_name}</div>
        <div class="text-sm text-slate-600 dark:text-slate-300">${ev.type_name} · ${ev.total_days} วัน</div>
        <div class="text-xs text-slate-500 mt-1">${ev.reason}</div>
      </div>
    `).join('');
  }
  openModal('dayModal');
}
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
