<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');
$page  = 'audit';
$title = 'Audit Log';
$db    = db();

$q     = trim($_GET['q'] ?? '');
$act   = $_GET['action'] ?? '';
$page_no = max(1, (int)($_GET['p'] ?? 1));
$per   = 50;
$off   = ($page_no - 1) * $per;

$where  = ' WHERE 1=1';
$params = [];
if ($q !== '')   { $where .= ' AND (u.full_name LIKE :q OR a.details LIKE :q OR a.entity LIKE :q)'; $params[':q'] = "%{$q}%"; }
if ($act !== '') { $where .= ' AND a.action = :ac'; $params[':ac'] = $act; }

$total = (int)$db->prepare("SELECT COUNT(*) FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id $where")->fetchColumn(); // hmm need to bind
$stmt = $db->prepare("SELECT COUNT(*) FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id $where");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $per));

$sql = "SELECT a.*, u.full_name, u.username FROM audit_logs a
        LEFT JOIN users u ON u.id = a.user_id
        $where ORDER BY a.created_at DESC LIMIT $per OFFSET $off";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$actions = $db->query("SELECT DISTINCT action FROM audit_logs ORDER BY action")->fetchAll(PDO::FETCH_COLUMN);

require __DIR__ . '/../includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-semibold text-slate-900 dark:text-white">Audit Log</h1>
    <p class="text-sm text-slate-500">บันทึกกิจกรรมทั้งหมด <?= number_format($total) ?> รายการ</p>
  </div>
  <form class="flex gap-2">
    <select name="action" class="glass-input px-3 py-2 rounded-xl text-sm">
      <option value="">— ทุก action —</option>
      <?php foreach ($actions as $a): ?>
        <option value="<?= e($a) ?>" <?= $act===$a?'selected':'' ?>><?= e($a) ?></option>
      <?php endforeach; ?>
    </select>
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="ค้นหา..." class="glass-input px-3 py-2 rounded-xl text-sm">
    <button class="btn-primary">🔍</button>
  </form>
</div>

<div class="glass-card rounded-2xl overflow-hidden">
  <div class="overflow-x-auto">
    <table class="glass-table min-w-full">
      <thead>
        <tr>
          <th>เวลา</th>
          <th>ผู้ใช้</th>
          <th>Action</th>
          <th>Entity</th>
          <th>รายละเอียด</th>
          <th>IP</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($logs as $l): ?>
        <tr>
          <td class="text-xs whitespace-nowrap"><?= thai_date($l['created_at'], 'datetime') ?></td>
          <td>
            <div class="font-medium"><?= e($l['full_name'] ?? 'ระบบ') ?></div>
            <div class="text-xs text-slate-500">@<?= e($l['username'] ?? '—') ?></div>
          </td>
          <td><span class="font-mono text-xs px-2 py-0.5 rounded bg-blue-500/15 text-blue-700 dark:text-blue-300"><?= e($l['action']) ?></span></td>
          <td class="text-xs"><?= e($l['entity'] ?? '—') ?><?= $l['entity_id'] ? '#'.(int)$l['entity_id'] : '' ?></td>
          <td class="text-xs max-w-md truncate" title="<?= e($l['details']) ?>"><?= e($l['details']) ?></td>
          <td class="text-xs font-mono"><?= e($l['ip_address'] ?? '—') ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($logs)): ?>
        <tr><td colspan="6" class="text-center py-10 text-slate-400">ไม่พบบันทึก</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($totalPages > 1): ?>
<div class="mt-4 flex justify-center gap-1">
  <?php for ($i = max(1, $page_no - 2); $i <= min($totalPages, $page_no + 2); $i++): ?>
    <a href="?<?= http_build_query(array_merge($_GET, ['p' => $i])) ?>"
       class="px-3 py-1.5 rounded-lg text-sm <?= $i===$page_no ? 'bg-blue-500 text-white' : 'glass-btn' ?>"><?= $i ?></a>
  <?php endfor; ?>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
