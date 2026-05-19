<?php
require_once __DIR__ . '/../config/config.php';

if (is_logged_in()) redirect('index.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $u = trim($_POST['username'] ?? '');
    $p = (string)($_POST['password'] ?? '');

    if ($u === '' || $p === '') {
        $error = 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE username = :u AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([':u' => $u]);
        $user = $stmt->fetch();

        if ($user && $user['status'] === 'active' && password_verify($p, $user['password_hash'])) {
            // session fixation protection
            session_regenerate_id(true);
            unset($user['password_hash']);
            $_SESSION['user'] = $user;
            db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id')->execute([':id' => $user['id']]);
            audit_log('LOGIN', 'users', $user['id'], 'login success');
            redirect('index.php');
        } else {
            audit_log('LOGIN_FAILED', 'users', null, 'username=' . $u);
            $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
        }
    }
}
?>
<!doctype html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>เข้าสู่ระบบ | <?= e(APP_NAME) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = { darkMode:'class', theme:{ extend:{ fontFamily:{ sans:['Prompt','sans-serif'] } } } };
  (function(){ const s = localStorage.getItem('theme'); if (s==='dark' || (!s && matchMedia('(prefers-color-scheme: dark)').matches)) document.documentElement.classList.add('dark'); })();
</script>
<link rel="stylesheet" href="<?= url('assets/css/glass.css') ?>">
</head>
<body class="font-sans min-h-screen bg-gradient-to-br from-sky-100 via-blue-100 to-indigo-200 dark:from-slate-900 dark:via-blue-950 dark:to-indigo-950 grid place-items-center p-4">

<div class="fixed inset-0 -z-10 overflow-hidden pointer-events-none">
  <div class="absolute top-1/4 -left-32 w-[30rem] h-[30rem] bg-blue-400/40 dark:bg-blue-500/20 rounded-full blur-3xl animate-float"></div>
  <div class="absolute bottom-1/4 -right-32 w-[30rem] h-[30rem] bg-indigo-400/40 dark:bg-indigo-500/20 rounded-full blur-3xl animate-float" style="animation-delay:1s"></div>
  <div class="absolute top-2/3 left-1/2 w-[24rem] h-[24rem] bg-purple-400/30 dark:bg-purple-500/15 rounded-full blur-3xl"></div>
</div>

<button onclick="(function(){const r=document.documentElement;const d=r.classList.toggle('dark');localStorage.setItem('theme',d?'dark':'light');})()" class="fixed top-4 right-4 p-2.5 rounded-xl glass-btn" title="สลับธีม">
  <svg class="w-5 h-5 hidden dark:block text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707m12.728 0l-.707-.707M6.343 6.343l-.707-.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
  <svg class="w-5 h-5 dark:hidden text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/></svg>
</button>

<div class="w-full max-w-md">
  <div class="glass-card rounded-3xl p-8 shadow-2xl">

    <!-- Logo -->
    <div class="text-center mb-7">
      <div class="inline-flex w-16 h-16 mb-3 rounded-2xl bg-gradient-to-br from-blue-500 via-indigo-500 to-purple-600 grid place-items-center text-white shadow-xl shadow-blue-500/40 animate-float">
        <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
      </div>
      <h1 class="text-2xl font-semibold text-slate-900 dark:text-white">Lonline</h1>
      <p class="text-sm text-slate-500 dark:text-slate-400">ระบบลาออนไลน์ — เข้าสู่ระบบ</p>
    </div>

    <?php if ($error): ?>
      <div class="mb-4 p-3 rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-700 dark:text-rose-300 text-sm flex items-center gap-2">
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span><?= e($error) ?></span>
      </div>
    <?php endif; ?>

    <form method="post" class="space-y-4" autocomplete="on">
      <?= csrf_field() ?>

      <div>
        <label class="text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5 block">ชื่อผู้ใช้</label>
        <div class="relative">
          <svg class="w-5 h-5 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
          <input name="username" required autofocus
                 class="glass-input w-full pl-11 pr-4 py-3 rounded-xl"
                 placeholder="กรอกชื่อผู้ใช้" value="<?= e($_POST['username'] ?? '') ?>">
        </div>
      </div>

      <div>
        <label class="text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5 block">รหัสผ่าน</label>
        <div class="relative">
          <svg class="w-5 h-5 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0-1.105.895-2 2-2s2 .895 2 2-.895 2-2 2-2-.895-2-2zm-7 0a5 5 0 1110 0 5 5 0 01-10 0zm5 5c-2.761 0-5-2.239-5-5"/></svg>
          <input type="password" name="password" required id="pwd"
                 class="glass-input w-full pl-11 pr-11 py-3 rounded-xl"
                 placeholder="••••••••">
          <button type="button" onclick="const p=document.getElementById('pwd');p.type=p.type==='password'?'text':'password';"
                  class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
          </button>
        </div>
      </div>

      <div class="flex items-center justify-between text-sm">
        <label class="inline-flex items-center gap-2 text-slate-600 dark:text-slate-400">
          <input type="checkbox" class="rounded border-white/40 bg-white/50"> จดจำฉัน
        </label>
        <a href="#" class="text-blue-600 dark:text-blue-400 hover:underline">ลืมรหัสผ่าน?</a>
      </div>

      <button type="submit" class="btn-primary w-full justify-center py-3 text-base">
        เข้าสู่ระบบ
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
      </button>
    </form>

    <!-- Demo accounts hint -->
    <div class="mt-6 p-3 rounded-xl bg-blue-500/10 border border-blue-500/20 text-xs text-slate-700 dark:text-slate-300">
      <div class="font-semibold mb-1 text-blue-700 dark:text-blue-300">บัญชีทดลอง (demo)</div>
      <div class="grid grid-cols-3 gap-2 text-center font-mono">
        <div><div class="font-semibold">admin</div><div class="text-[10px] text-slate-500">admin123</div></div>
        <div><div class="font-semibold">manager</div><div class="text-[10px] text-slate-500">manager123</div></div>
        <div><div class="font-semibold">employee</div><div class="text-[10px] text-slate-500">employee123</div></div>
      </div>
    </div>
  </div>

  <p class="text-center text-xs text-slate-500 dark:text-slate-400 mt-4">
    © <?= (int)date('Y') + 543 ?> <?= e(APP_NAME) ?> · v<?= e(APP_VERSION) ?>
  </p>
</div>

</body>
</html>
