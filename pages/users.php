<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');
$page  = 'users';
$title = 'จัดการผู้ใช้';
$db    = db();

// === Save (create/update) ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    require_csrf();
    $id        = (int)($_POST['id'] ?? 0);
    $username  = trim($_POST['username'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $role      = $_POST['role'] ?? 'employee';
    $dept      = trim($_POST['department'] ?? '');
    $position  = trim($_POST['position'] ?? '');
    $mid       = (int)($_POST['manager_id'] ?? 0) ?: null;
    $balance   = (int)($_POST['leave_balance'] ?? 10);
    $status    = $_POST['status'] ?? 'active';
    $pwd       = (string)($_POST['password'] ?? '');
    $errors    = [];

    if ($username === '' || !preg_match('/^[a-zA-Z0-9_.]{3,32}$/', $username))
        $errors[] = 'ชื่อผู้ใช้ต้องเป็น a-z A-Z 0-9 . _ ความยาว 3-32';
    if ($full_name === '') $errors[] = 'กรุณากรอกชื่อ-นามสกุล';
    if (!in_array($role, ['admin','manager','employee'], true)) $errors[] = 'บทบาทไม่ถูกต้อง';
    if (!in_array($status, ['active','inactive'], true))         $errors[] = 'สถานะไม่ถูกต้อง';
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'อีเมลไม่ถูกต้อง';
    if ($id === 0 && $pwd === '') $errors[] = 'กรุณากรอกรหัสผ่านสำหรับผู้ใช้ใหม่';
    if ($pwd !== '' && strlen($pwd) < 6) $errors[] = 'รหัสผ่านอย่างน้อย 6 ตัว';

    // unique username
    $check = $db->prepare('SELECT id FROM users WHERE username = :u AND id <> :id');
    $check->execute([':u' => $username, ':id' => $id]);
    if ($check->fetch()) $errors[] = 'ชื่อผู้ใช้นี้ถูกใช้แล้ว';

    if (!$errors) {
        if ($id > 0) {
            $sql = 'UPDATE users SET username=:u, full_name=:fn, email=:em, phone=:ph, role=:r,
                                     department=:d, position=:p, manager_id=:m, leave_balance=:b, status=:st';
            $params = [
                ':u'=>$username, ':fn'=>$full_name, ':em'=>$email ?: null, ':ph'=>$phone ?: null,
                ':r'=>$role, ':d'=>$dept ?: null, ':p'=>$position ?: null, ':m'=>$mid,
                ':b'=>$balance, ':st'=>$status, ':id'=>$id,
            ];
            if ($pwd !== '') { $sql .= ', password_hash=:pw'; $params[':pw'] = password_hash($pwd, PASSWORD_DEFAULT); }
            $sql .= ' WHERE id=:id';
            $db->prepare($sql)->execute($params);
            audit_log('UPDATE_USER','users',$id);
            flash_set('success', "อัปเดตผู้ใช้ {$username} เรียบร้อย");
        } else {
            $db->prepare(
                'INSERT INTO users (username,password_hash,full_name,email,phone,role,department,position,manager_id,leave_balance,status)
                 VALUES (:u,:pw,:fn,:em,:ph,:r,:d,:p,:m,:b,:st)'
            )->execute([
                ':u'=>$username, ':pw'=>password_hash($pwd, PASSWORD_DEFAULT),
                ':fn'=>$full_name, ':em'=>$email ?: null, ':ph'=>$phone ?: null, ':r'=>$role,
                ':d'=>$dept ?: null, ':p'=>$position ?: null, ':m'=>$mid, ':b'=>$balance, ':st'=>$status,
            ]);
            audit_log('CREATE_USER','users',(int)$db->lastInsertId());
            flash_set('success', "สร้างผู้ใช้ {$username} เรียบร้อย");
        }
    } else {
        foreach ($errors as $err) flash_set('error', $err);
    }
    redirect('pages/users.php');
}

// === Delete (soft) ===
if (($_GET['del'] ?? '') !== '') {
    $id = (int)$_GET['del'];
    if ($id === current_user()['id']) {
        flash_set('error', 'ลบบัญชีตัวเองไม่ได้');
    } else {
        $db->prepare('UPDATE users SET deleted_at=NOW(), status="inactive" WHERE id=:id')->execute([':id' => $id]);
        audit_log('DELETE_USER','users',$id);
        flash_set('success','ลบผู้ใช้แล้ว');
    }
    redirect('pages/users.php');
}

// === List ===
$q = trim($_GET['q'] ?? '');
$where = ' WHERE u.deleted_at IS NULL';
$params = [];
if ($q !== '') {
    $where .= ' AND (u.username LIKE :q OR u.full_name LIKE :q OR u.email LIKE :q OR u.department LIKE :q)';
    $params[':q'] = "%{$q}%";
}
$sql = "SELECT u.*, m.full_name AS manager_name
        FROM users u LEFT JOIN users m ON m.id = u.manager_id
        $where ORDER BY u.role='admin' DESC, u.role='manager' DESC, u.full_name";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$managers = $db->query("SELECT id, full_name FROM users WHERE role IN ('manager','admin') AND deleted_at IS NULL ORDER BY full_name")->fetchAll();

// edit target
$editId = (int)($_GET['edit'] ?? 0);
$editUser = null;
if ($editId > 0) {
    $st = $db->prepare('SELECT * FROM users WHERE id=:id AND deleted_at IS NULL');
    $st->execute([':id' => $editId]);
    $editUser = $st->fetch();
}

require __DIR__ . '/../includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-semibold text-slate-900 dark:text-white">จัดการผู้ใช้</h1>
    <p class="text-sm text-slate-500">ทั้งหมด <?= count($users) ?> คน</p>
  </div>
  <div class="flex gap-2">
    <form class="flex">
      <input type="text" name="q" value="<?= e($q) ?>" placeholder="ค้นหา..." class="glass-input pl-3 pr-3 py-2 rounded-xl text-sm">
    </form>
    <a href="?edit=new" class="btn-primary">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
      เพิ่มผู้ใช้
    </a>
  </div>
</div>

<div class="glass-card rounded-2xl overflow-hidden">
  <div class="overflow-x-auto">
    <table class="glass-table min-w-full">
      <thead>
        <tr>
          <th>ผู้ใช้</th>
          <th>บทบาท</th>
          <th>แผนก / ตำแหน่ง</th>
          <th>หัวหน้า</th>
          <th class="text-center">วันลาคงเหลือ</th>
          <th class="text-center">สถานะ</th>
          <th class="text-right">จัดการ</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td>
            <div class="flex items-center gap-3">
              <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-blue-500 to-indigo-600 text-white grid place-items-center font-semibold text-sm">
                <?= e(mb_substr($u['full_name'], 0, 1)) ?>
              </div>
              <div>
                <div class="font-medium text-slate-900 dark:text-white"><?= e($u['full_name']) ?></div>
                <div class="text-xs text-slate-500 font-mono">@<?= e($u['username']) ?> · <?= e($u['email'] ?? '—') ?></div>
              </div>
            </div>
          </td>
          <td>
            <?php $rc = ['admin' => 'bg-purple-500/20 text-purple-700 dark:text-purple-300 border-purple-500/30',
                          'manager' => 'bg-blue-500/20 text-blue-700 dark:text-blue-300 border-blue-500/30',
                          'employee' => 'bg-slate-500/20 text-slate-700 dark:text-slate-300 border-slate-500/30'][$u['role']]; ?>
            <span class="inline-flex px-2 py-0.5 rounded-lg text-xs border <?= $rc ?>"><?= e(role_label($u['role'])) ?></span>
          </td>
          <td class="text-sm">
            <div><?= e($u['department'] ?? '—') ?></div>
            <div class="text-xs text-slate-500"><?= e($u['position'] ?? '') ?></div>
          </td>
          <td class="text-sm"><?= e($u['manager_name'] ?? '—') ?></td>
          <td class="text-center font-semibold"><?= (int)$u['leave_balance'] ?> วัน</td>
          <td class="text-center"><?= status_badge($u['status']) ?></td>
          <td class="text-right">
            <a href="?edit=<?= (int)$u['id'] ?>" class="text-blue-500 hover:underline text-sm">แก้ไข</a>
            <?php if ($u['id'] !== current_user()['id']): ?>
              ·
              <a href="?del=<?= (int)$u['id'] ?>" onclick="return confirm('ลบ <?= e($u['full_name']) ?>?')" class="text-rose-500 hover:underline text-sm">ลบ</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($editId > 0 || ($_GET['edit'] ?? '') === 'new'): ?>
<div class="modal-backdrop">
  <div class="modal-content glass-card rounded-2xl p-6 max-w-2xl">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-xl font-semibold"><?= $editUser ? 'แก้ไขผู้ใช้: ' . e($editUser['username']) : 'เพิ่มผู้ใช้ใหม่' ?></h2>
      <a href="<?= url('pages/users.php') ?>" class="p-1.5 rounded-lg hover:bg-white/40 dark:hover:bg-white/10">✕</a>
    </div>
    <form method="post" class="grid sm:grid-cols-2 gap-3">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= (int)($editUser['id'] ?? 0) ?>">

      <div>
        <label class="text-sm font-medium mb-1 block">ชื่อผู้ใช้ *</label>
        <input name="username" required value="<?= e($editUser['username'] ?? '') ?>" class="glass-input w-full px-3 py-2 rounded-lg">
      </div>
      <div>
        <label class="text-sm font-medium mb-1 block">รหัสผ่าน <?= $editUser ? '<span class="text-xs text-slate-400">(ปล่อยว่างถ้าไม่เปลี่ยน)</span>' : '*' ?></label>
        <input type="password" name="password" <?= !$editUser ? 'required' : '' ?> class="glass-input w-full px-3 py-2 rounded-lg">
      </div>
      <div class="sm:col-span-2">
        <label class="text-sm font-medium mb-1 block">ชื่อ-นามสกุล *</label>
        <input name="full_name" required value="<?= e($editUser['full_name'] ?? '') ?>" class="glass-input w-full px-3 py-2 rounded-lg">
      </div>
      <div>
        <label class="text-sm font-medium mb-1 block">อีเมล</label>
        <input type="email" name="email" value="<?= e($editUser['email'] ?? '') ?>" class="glass-input w-full px-3 py-2 rounded-lg">
      </div>
      <div>
        <label class="text-sm font-medium mb-1 block">เบอร์โทร</label>
        <input name="phone" value="<?= e($editUser['phone'] ?? '') ?>" class="glass-input w-full px-3 py-2 rounded-lg">
      </div>
      <div>
        <label class="text-sm font-medium mb-1 block">บทบาท *</label>
        <select name="role" class="glass-input w-full px-3 py-2 rounded-lg">
          <?php foreach (['employee'=>'พนักงาน','manager'=>'หัวหน้างาน','admin'=>'ผู้ดูแลระบบ'] as $k=>$v): ?>
            <option value="<?= e($k) ?>" <?= ($editUser['role'] ?? '')===$k?'selected':'' ?>><?= e($v) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="text-sm font-medium mb-1 block">หัวหน้า</label>
        <select name="manager_id" class="glass-input w-full px-3 py-2 rounded-lg">
          <option value="0">— ไม่มี —</option>
          <?php foreach ($managers as $m):
            if ($editUser && $m['id'] == $editUser['id']) continue; ?>
            <option value="<?= (int)$m['id'] ?>" <?= ($editUser['manager_id'] ?? 0)==$m['id']?'selected':'' ?>><?= e($m['full_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="text-sm font-medium mb-1 block">แผนก</label>
        <input name="department" value="<?= e($editUser['department'] ?? '') ?>" class="glass-input w-full px-3 py-2 rounded-lg">
      </div>
      <div>
        <label class="text-sm font-medium mb-1 block">ตำแหน่ง</label>
        <input name="position" value="<?= e($editUser['position'] ?? '') ?>" class="glass-input w-full px-3 py-2 rounded-lg">
      </div>
      <div>
        <label class="text-sm font-medium mb-1 block">วันลาคงเหลือ</label>
        <input type="number" name="leave_balance" value="<?= (int)($editUser['leave_balance'] ?? 10) ?>" class="glass-input w-full px-3 py-2 rounded-lg">
      </div>
      <div>
        <label class="text-sm font-medium mb-1 block">สถานะ</label>
        <select name="status" class="glass-input w-full px-3 py-2 rounded-lg">
          <option value="active"   <?= ($editUser['status'] ?? 'active')==='active'?'selected':'' ?>>ใช้งาน</option>
          <option value="inactive" <?= ($editUser['status'] ?? '')==='inactive'?'selected':'' ?>>ปิดใช้</option>
        </select>
      </div>

      <div class="sm:col-span-2 flex justify-end gap-2 pt-3 border-t border-white/30 dark:border-white/10">
        <a href="<?= url('pages/users.php') ?>" class="btn-ghost">ยกเลิก</a>
        <button class="btn-primary">บันทึก</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
