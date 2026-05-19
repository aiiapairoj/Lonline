<?php
require_once __DIR__ . '/../config/config.php';
require_login();
$page  = 'dashboard';
$title = 'แดชบอร์ด';
$me    = current_user();

// === Stats ===
$db = db();

if (has_role('admin','manager')) {
    $stats = [
        'pending'   => (int)$db->query("SELECT COUNT(*) FROM leave_requests WHERE status='pending'   AND deleted_at IS NULL")->fetchColumn(),
        'approved'  => (int)$db->query("SELECT COUNT(*) FROM leave_requests WHERE status='approved'  AND YEAR(start_date)=YEAR(NOW())")->fetchColumn(),
        'rejected'  => (int)$db->query("SELECT COUNT(*) FROM leave_requests WHERE status='rejected'  AND YEAR(start_date)=YEAR(NOW())")->fetchColumn(),
        'employees' => (int)$db->query("SELECT COUNT(*) FROM users WHERE status='active' AND deleted_at IS NULL")->fetchColumn(),
    ];
} else {
    $stmt = $db->prepare("SELECT
        SUM(status='pending')                              AS pending,
        SUM(status='approved' AND YEAR(start_date)=YEAR(NOW())) AS approved,
        SUM(status='rejected' AND YEAR(start_date)=YEAR(NOW())) AS rejected,
        COALESCE(SUM(CASE WHEN status='approved' AND YEAR(start_date)=YEAR(NOW()) THEN total_days ELSE 0 END),0) AS used_days
      FROM leave_requests WHERE user_id = :u AND deleted_at IS NULL");
    $stmt->execute([':u' => $me['id']]);
    $r = $stmt->fetch() ?: [];
    $stats = [
        'pending'    => (int)($r['pending']  ?? 0),
        'approved'   => (int)($r['approved'] ?? 0),
        'rejected'   => (int)($r['rejected'] ?? 0),
        'used_days'  => (float)($r['used_days'] ?? 0),
        'balance'    => max(0, (int)$me['leave_balance'] - (float)($r['used_days'] ?? 0)),
    ];
}

// === Recent leaves ===
if (has_role('admin','manager')) {
    $recent = $db->query("
        SELECT lr.*, u.full_name, u.department, lt.name AS type_name, lt.color
        FROM leave_requests lr
        JOIN users u       ON u.id  = lr.user_id
        JOIN leave_types lt ON lt.id = lr.leave_type_id
        WHERE lr.deleted_at IS NULL
        ORDER BY lr.created_at DESC LIMIT 6")->fetchAll();
} else {
    $stmt = $db->prepare("
        SELECT lr.*, lt.name AS type_name, lt.color
        FROM leave_requests lr
        JOIN leave_types lt ON lt.id = lr.leave_type_id
        WHERE lr.user_id = :u AND lr.deleted_at IS NULL
        ORDER BY lr.created_at DESC LIMIT 6");
    $stmt->execute([':u' => $me['id']]);
    $recent = $stmt->fetchAll();
}

// === Chart data: 6 เดือนล่าสุด ===
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $m = date('Y-m', strtotime("-{$i} month"));
    $months[$m] = ['approved' => 0, 'rejected' => 0, 'pending' => 0];
}
$rows = $db->query("
    SELECT DATE_FORMAT(start_date,'%Y-%m') AS ym, status, COUNT(*) AS c
    FROM leave_requests
    WHERE start_date >= DATE_FORMAT(NOW() - INTERVAL 6 MONTH, '%Y-%m-01')
      AND deleted_at IS NULL
    GROUP BY ym, status")->fetchAll();
foreach ($rows as $r) {
    if (isset($months[$r['ym']])) $months[$r['ym']][$r['status']] = (int)$r['c'];
}

// === By type pie ===
$types = $db->query("
    SELECT lt.name, lt.color, COUNT(lr.id) AS c
    FROM leave_types lt
    LEFT JOIN leave_requests lr ON lr.leave_type_id = lt.id AND lr.deleted_at IS NULL AND YEAR(lr.start_date)=YEAR(NOW())
    GROUP BY lt.id, lt.name, lt.color
    ORDER BY c DESC")->fetchAll();

$THAI_M = ['','ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.','ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];

require __DIR__ . '/../includes/header.php';
?>

<!-- Greeting -->
<div class="mb-6">
  <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white">
    สวัสดี, <?= e(explode(' ', $me['full_name'])[0]) ?> 👋
  </h1>
  <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
    วันนี้ <?= thai_date(date('Y-m-d'), 'full') ?> · <?= e($me['department'] ?? 'ระบบลาออนไลน์') ?>
  </p>
</div>

<!-- Stats Grid -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6">
<?php
$cards = has_role('admin','manager') ? [
  ['title'=>'รออนุมัติ','val'=>$stats['pending'],   'sfx'=>'ใบ','grad'=>'from-amber-400 to-orange-500','icon'=>'⏳'],
  ['title'=>'อนุมัติแล้ว','val'=>$stats['approved'],'sfx'=>'ใบ','grad'=>'from-emerald-400 to-teal-500','icon'=>'✓'],
  ['title'=>'ปฏิเสธ','val'=>$stats['rejected'],    'sfx'=>'ใบ','grad'=>'from-rose-400 to-red-500','icon'=>'✗'],
  ['title'=>'พนักงาน','val'=>$stats['employees'],  'sfx'=>'คน','grad'=>'from-blue-400 to-indigo-500','icon'=>'👥'],
] : [
  ['title'=>'วันลาคงเหลือ','val'=>$stats['balance'], 'sfx'=>'วัน','grad'=>'from-blue-400 to-indigo-500','icon'=>'🌴'],
  ['title'=>'รออนุมัติ',    'val'=>$stats['pending'], 'sfx'=>'ใบ','grad'=>'from-amber-400 to-orange-500','icon'=>'⏳'],
  ['title'=>'อนุมัติแล้ว',  'val'=>$stats['approved'],'sfx'=>'ใบ','grad'=>'from-emerald-400 to-teal-500','icon'=>'✓'],
  ['title'=>'ใช้ไปแล้ว',    'val'=>$stats['used_days'],'sfx'=>'วัน','grad'=>'from-purple-400 to-pink-500','icon'=>'📅'],
];
foreach ($cards as $c): ?>
  <div class="glass-card rounded-2xl p-4 sm:p-5 relative overflow-hidden group">
    <div class="absolute -right-6 -top-6 w-24 h-24 rounded-full bg-gradient-to-br <?= $c['grad'] ?> opacity-20 group-hover:opacity-30 transition"></div>
    <div class="flex items-start justify-between relative">
      <div>
        <div class="text-xs text-slate-500 dark:text-slate-400 mb-1"><?= e($c['title']) ?></div>
        <div class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white">
          <?= e($c['val']) ?>
          <span class="text-sm text-slate-400 font-normal"><?= e($c['sfx']) ?></span>
        </div>
      </div>
      <div class="w-10 h-10 rounded-xl bg-gradient-to-br <?= $c['grad'] ?> text-white grid place-items-center text-lg shadow-lg">
        <?= $c['icon'] ?>
      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>

<!-- Charts row -->
<div class="grid lg:grid-cols-3 gap-4 mb-6">

  <!-- Bar Chart -->
  <div class="lg:col-span-2 glass-card rounded-2xl p-5">
    <div class="flex items-center justify-between mb-4">
      <div>
        <h2 class="text-lg font-semibold text-slate-900 dark:text-white">สถิติการลา 6 เดือนล่าสุด</h2>
        <p class="text-xs text-slate-500 dark:text-slate-400">แสดงจำนวนใบลาแยกตามสถานะ</p>
      </div>
      <div class="flex gap-2 text-xs">
        <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>อนุมัติ</span>
        <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>รออนุมัติ</span>
        <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>ปฏิเสธ</span>
      </div>
    </div>
    <canvas id="barChart" height="120"></canvas>
  </div>

  <!-- Pie Chart -->
  <div class="glass-card rounded-2xl p-5">
    <h2 class="text-lg font-semibold text-slate-900 dark:text-white mb-1">แยกตามประเภท</h2>
    <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">ปี <?= (int)date('Y') + 543 ?></p>
    <canvas id="pieChart" height="180"></canvas>
    <div class="mt-4 space-y-1.5">
      <?php foreach ($types as $t): if (!$t['c']) continue; ?>
      <div class="flex items-center justify-between text-xs">
        <div class="flex items-center gap-2">
          <span class="w-2.5 h-2.5 rounded-full" style="background:<?= e($t['color']) ?>"></span>
          <span class="text-slate-700 dark:text-slate-300"><?= e($t['name']) ?></span>
        </div>
        <span class="font-medium text-slate-900 dark:text-white"><?= (int)$t['c'] ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Recent + Quick Actions -->
<div class="grid lg:grid-cols-3 gap-4">

  <!-- Recent Leaves -->
  <div class="lg:col-span-2 glass-card rounded-2xl p-5">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-semibold text-slate-900 dark:text-white">
        <?= has_role('admin','manager') ? 'ใบลาล่าสุดทั้งระบบ' : 'ใบลาล่าสุดของฉัน' ?>
      </h2>
      <a href="<?= url('pages/leave-request.php') ?>" class="text-sm text-blue-600 dark:text-blue-400 hover:underline">ดูทั้งหมด →</a>
    </div>

    <?php if (empty($recent)): ?>
      <div class="text-center py-10 text-slate-400">
        <div class="text-5xl mb-2">📭</div>
        ยังไม่มีรายการ
      </div>
    <?php else: ?>
      <div class="space-y-2">
      <?php foreach ($recent as $r): ?>
        <div class="flex items-center gap-3 p-3 rounded-xl bg-white/30 dark:bg-white/5 hover:bg-white/50 dark:hover:bg-white/10 transition">
          <div class="w-10 h-10 shrink-0 rounded-lg grid place-items-center text-white" style="background:<?= e($r['color']) ?>">
            <span class="text-sm font-semibold"><?= e(mb_substr($r['type_name'], 0, 1)) ?></span>
          </div>
          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
              <span class="font-medium text-slate-900 dark:text-white truncate"><?= e($r['type_name']) ?></span>
              <?php if (has_role('admin','manager') && !empty($r['full_name'])): ?>
                <span class="text-xs text-slate-500">· <?= e($r['full_name']) ?></span>
              <?php endif; ?>
            </div>
            <div class="text-xs text-slate-500 dark:text-slate-400">
              <?= thai_date_short($r['start_date']) ?> — <?= thai_date_short($r['end_date']) ?>
              · <?= (float)$r['total_days'] ?> วัน
            </div>
          </div>
          <?= status_badge($r['status']) ?>
        </div>
      <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- Quick actions -->
  <div class="glass-card rounded-2xl p-5">
    <h2 class="text-lg font-semibold text-slate-900 dark:text-white mb-4">เมนูด่วน</h2>
    <div class="space-y-2">
      <a href="<?= url('pages/leave-request.php?action=new') ?>" class="flex items-center gap-3 p-3 rounded-xl bg-gradient-to-r from-blue-500/15 to-indigo-500/15 hover:from-blue-500/25 hover:to-indigo-500/25 border border-white/30 dark:border-white/10 transition">
        <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-blue-500 to-indigo-600 text-white grid place-items-center">✏️</div>
        <div class="flex-1">
          <div class="font-medium text-sm">ยื่นใบลาใหม่</div>
          <div class="text-xs text-slate-500">กรอกแบบฟอร์มขอลา</div>
        </div>
      </a>
      <a href="<?= url('pages/calendar.php') ?>" class="flex items-center gap-3 p-3 rounded-xl bg-white/30 dark:bg-white/5 hover:bg-white/50 dark:hover:bg-white/10 border border-white/30 dark:border-white/10 transition">
        <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white grid place-items-center">📅</div>
        <div class="flex-1">
          <div class="font-medium text-sm">ปฏิทินทีม</div>
          <div class="text-xs text-slate-500">ตรวจสอบวันลาทีม</div>
        </div>
      </a>
      <?php if (has_role('manager','admin')): ?>
      <a href="<?= url('pages/leave-approval.php') ?>" class="flex items-center gap-3 p-3 rounded-xl bg-white/30 dark:bg-white/5 hover:bg-white/50 dark:hover:bg-white/10 border border-white/30 dark:border-white/10 transition">
        <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 text-white grid place-items-center">⚖️</div>
        <div class="flex-1">
          <div class="font-medium text-sm">รายการรออนุมัติ</div>
          <div class="text-xs text-slate-500"><?= (int)$stats['pending'] ?> รายการรออยู่</div>
        </div>
      </a>
      <?php endif; ?>
      <?php if (has_role('admin')): ?>
      <a href="<?= url('pages/settings.php') ?>" class="flex items-center gap-3 p-3 rounded-xl bg-white/30 dark:bg-white/5 hover:bg-white/50 dark:hover:bg-white/10 border border-white/30 dark:border-white/10 transition">
        <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-slate-500 to-slate-700 text-white grid place-items-center">⚙️</div>
        <div class="flex-1">
          <div class="font-medium text-sm">ตั้งค่าระบบ</div>
          <div class="text-xs text-slate-500">LINE, ค่าเริ่มต้น</div>
        </div>
      </a>
      <?php endif; ?>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const isDark = document.documentElement.classList.contains('dark');
const gridColor = isDark ? 'rgba(255,255,255,0.08)' : 'rgba(15,23,42,0.08)';
const tickColor = isDark ? '#94a3b8' : '#64748b';
Chart.defaults.font.family = "'Prompt', sans-serif";
Chart.defaults.color = tickColor;

// Bar chart
const months = <?= json_encode(array_keys($months)) ?>;
const labels = months.map(m => {
  const [y, mo] = m.split('-');
  return <?= json_encode($THAI_M) ?>[parseInt(mo,10)] + ' ' + (parseInt(y,10)+543).toString().slice(-2);
});
const dataMonths = <?= json_encode(array_values($months)) ?>;

new Chart(document.getElementById('barChart'), {
  type: 'bar',
  data: {
    labels,
    datasets: [
      { label:'อนุมัติ',   data: dataMonths.map(d=>d.approved), backgroundColor:'rgba(16,185,129,.75)', borderRadius:8, maxBarThickness:32 },
      { label:'รออนุมัติ', data: dataMonths.map(d=>d.pending),  backgroundColor:'rgba(245,158,11,.75)', borderRadius:8, maxBarThickness:32 },
      { label:'ปฏิเสธ',    data: dataMonths.map(d=>d.rejected), backgroundColor:'rgba(244,63,94,.75)',  borderRadius:8, maxBarThickness:32 },
    ]
  },
  options: {
    responsive: true,
    plugins: { legend: { display:false } },
    scales: {
      x: { grid: { color: gridColor }, ticks: { color: tickColor } },
      y: { beginAtZero:true, grid: { color: gridColor }, ticks: { color: tickColor, stepSize:1 } }
    }
  }
});

// Pie chart
new Chart(document.getElementById('pieChart'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode(array_map(fn($t)=>$t['name'], $types)) ?>,
    datasets: [{
      data:    <?= json_encode(array_map(fn($t)=>(int)$t['c'], $types)) ?>,
      backgroundColor: <?= json_encode(array_map(fn($t)=>$t['color'], $types)) ?>,
      borderWidth: 0,
    }]
  },
  options: {
    cutout: '65%',
    plugins: { legend: { display:false } },
  }
});
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
