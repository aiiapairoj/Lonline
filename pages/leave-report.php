<?php
require_once __DIR__ . '/../config/config.php';
require_role('manager', 'admin');
$page  = 'report';
$title = 'รายงานการลา';
$db    = db();

// Filters
$start = $_GET['start']  ?? date('Y-01-01');
$end   = $_GET['end']    ?? date('Y-12-31');
$dept  = $_GET['dept']   ?? '';
$type  = (int)($_GET['type'] ?? 0);
$stat  = $_GET['stat']   ?? '';

$where  = " WHERE lr.deleted_at IS NULL AND lr.start_date BETWEEN :s AND :e ";
$params = [':s' => $start, ':e' => $end];
if ($dept !== '') { $where .= ' AND u.department = :d'; $params[':d'] = $dept; }
if ($type > 0)    { $where .= ' AND lr.leave_type_id = :t'; $params[':t'] = $type; }
if ($stat !== '') { $where .= ' AND lr.status = :st'; $params[':st'] = $stat; }
if (has_role('manager') && !has_role('admin')) {
    $where .= ' AND u.manager_id = :mid';
    $params[':mid'] = current_user()['id'];
}

$sql = "SELECT lr.request_no, u.full_name, u.department, lt.name AS type_name,
               lr.start_date, lr.end_date, lr.total_days, lr.reason, lr.status,
               u2.full_name AS approver_name, lr.approved_at
        FROM leave_requests lr
        JOIN users u        ON u.id = lr.user_id
        JOIN leave_types lt ON lt.id = lr.leave_type_id
        LEFT JOIN users u2  ON u2.id = lr.approver_id
        $where
        ORDER BY lr.start_date DESC";

// Export CSV
if (($_GET['export'] ?? '') === 'csv') {
    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="leave-report-' . date('Ymd-His') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM (Excel TH)
    fputcsv($out, ['เลขที่ใบลา','ชื่อพนักงาน','แผนก','ประเภท','วันเริ่ม','วันสิ้นสุด','จำนวนวัน','เหตุผล','สถานะ','ผู้อนุมัติ','วันที่อนุมัติ']);
    foreach ($stmt as $r) {
        fputcsv($out, [
            $r['request_no'], $r['full_name'], $r['department'], $r['type_name'],
            thai_date_short($r['start_date']), thai_date_short($r['end_date']),
            $r['total_days'], $r['reason'],
            ['pending'=>'รออนุมัติ','approved'=>'อนุมัติ','rejected'=>'ปฏิเสธ','cancelled'=>'ยกเลิก'][$r['status']] ?? $r['status'],
            $r['approver_name'] ?? '',
            $r['approved_at'] ? thai_date($r['approved_at'], 'datetime') : '',
        ]);
    }
    fclose($out);
    audit_log('EXPORT_REPORT','leave_requests',null, "rows exported");
    exit;
}

$stmt = $db->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$departments = $db->query("SELECT DISTINCT department FROM users WHERE department IS NOT NULL AND department != '' ORDER BY department")->fetchAll(PDO::FETCH_COLUMN);
$leave_types = $db->query("SELECT id, name FROM leave_types ORDER BY name")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-semibold text-slate-900 dark:text-white">รายงานการลา</h1>
    <p class="text-sm text-slate-500 dark:text-slate-400">พบ <?= count($rows) ?> รายการ · รวม <?= (float)array_sum(array_column($rows, 'total_days')) ?> วัน</p>
  </div>
  <div class="flex gap-2">
    <a href="?<?= http_build_query(array_merge($_GET, ['export' => 'csv'])) ?>" class="btn-primary btn-success">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
      Export CSV
    </a>
    <button onclick="window.print()" class="btn-ghost no-print">🖨️ พิมพ์</button>
  </div>
</div>

<!-- Filters -->
<form class="glass-card rounded-2xl p-4 mb-5 grid grid-cols-2 md:grid-cols-5 gap-3 no-print">
  <div>
    <label class="text-xs text-slate-500 mb-1 block">วันที่เริ่ม</label>
    <input type="date" name="start" value="<?= e($start) ?>" class="glass-input w-full px-3 py-2 rounded-lg text-sm">
  </div>
  <div>
    <label class="text-xs text-slate-500 mb-1 block">วันที่สิ้นสุด</label>
    <input type="date" name="end" value="<?= e($end) ?>" class="glass-input w-full px-3 py-2 rounded-lg text-sm">
  </div>
  <div>
    <label class="text-xs text-slate-500 mb-1 block">แผนก</label>
    <select name="dept" class="glass-input w-full px-3 py-2 rounded-lg text-sm">
      <option value="">— ทั้งหมด —</option>
      <?php foreach ($departments as $d): ?>
        <option value="<?= e($d) ?>" <?= $d===$dept?'selected':'' ?>><?= e($d) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div>
    <label class="text-xs text-slate-500 mb-1 block">ประเภท</label>
    <select name="type" class="glass-input w-full px-3 py-2 rounded-lg text-sm">
      <option value="0">— ทั้งหมด —</option>
      <?php foreach ($leave_types as $t): ?>
        <option value="<?= (int)$t['id'] ?>" <?= (int)$t['id']===$type?'selected':'' ?>><?= e($t['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="flex items-end gap-2">
    <select name="stat" class="glass-input w-full px-3 py-2 rounded-lg text-sm">
      <option value="">— ทุกสถานะ —</option>
      <?php foreach (['pending'=>'รออนุมัติ','approved'=>'อนุมัติ','rejected'=>'ปฏิเสธ','cancelled'=>'ยกเลิก'] as $k=>$v): ?>
        <option value="<?= e($k) ?>" <?= $k===$stat?'selected':'' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn-primary py-2 px-3">🔍</button>
  </div>
</form>

<!-- Table -->
<div class="glass-card rounded-2xl overflow-hidden">
  <div class="overflow-x-auto">
    <table class="glass-table min-w-full">
      <thead>
        <tr>
          <th>เลขที่</th>
          <th>พนักงาน</th>
          <th>แผนก</th>
          <th>ประเภท</th>
          <th>วันลา</th>
          <th class="text-center">จำนวน</th>
          <th class="text-center">สถานะ</th>
          <th>ผู้อนุมัติ</th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($rows)): ?>
        <tr><td colspan="8" class="text-center py-10 text-slate-400">ไม่พบข้อมูลตามเงื่อนไข</td></tr>
      <?php else: foreach ($rows as $r): ?>
        <tr>
          <td><span class="font-mono text-xs"><?= e($r['request_no']) ?></span></td>
          <td class="font-medium"><?= e($r['full_name']) ?></td>
          <td><?= e($r['department']) ?></td>
          <td><?= e($r['type_name']) ?></td>
          <td class="text-xs">
            <?= thai_date_short($r['start_date']) ?><br>
            <span class="text-slate-400">— <?= thai_date_short($r['end_date']) ?></span>
          </td>
          <td class="text-center font-semibold"><?= (float)$r['total_days'] ?></td>
          <td class="text-center"><?= status_badge($r['status']) ?></td>
          <td class="text-xs"><?= e($r['approver_name'] ?? '—') ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
