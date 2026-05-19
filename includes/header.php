<?php
require_once __DIR__ . '/../config/config.php';
require_login();
$me   = current_user();
$page = $page ?? '';
$title = $title ?? 'Lonline';
?>
<!doctype html>
<html lang="th" class="scroll-smooth">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title><?= e($title) ?> | <?= e(APP_NAME) ?></title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = {
    darkMode: 'class',
    theme: { extend: { fontFamily: { sans: ['Prompt','system-ui','sans-serif'] } } }
  };
  // Theme bootstrap (before paint to avoid FOUC)
  (function(){
    const saved = localStorage.getItem('theme');
    if (saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
      document.documentElement.classList.add('dark');
    }
  })();
</script>
<link rel="stylesheet" href="<?= url('assets/css/glass.css') ?>">
</head>
<body class="font-sans antialiased text-slate-800 dark:text-slate-100 bg-gradient-to-br from-sky-100 via-blue-50 to-indigo-100 dark:from-slate-900 dark:via-blue-950 dark:to-indigo-950 min-h-screen">

<!-- decorative blobs -->
<div class="fixed inset-0 -z-10 overflow-hidden pointer-events-none">
  <div class="absolute -top-24 -left-24 w-[28rem] h-[28rem] bg-blue-400/30 dark:bg-blue-500/20 rounded-full blur-3xl"></div>
  <div class="absolute top-1/2 -right-24 w-[28rem] h-[28rem] bg-indigo-400/30 dark:bg-indigo-500/20 rounded-full blur-3xl"></div>
  <div class="absolute -bottom-24 left-1/3 w-[28rem] h-[28rem] bg-sky-400/30 dark:bg-cyan-500/20 rounded-full blur-3xl"></div>
</div>

<div class="flex min-h-screen">
<?php require __DIR__ . '/sidebar.php'; ?>

<!-- Main -->
<div class="flex-1 flex flex-col min-w-0">

<!-- Topbar -->
<header class="sticky top-0 z-30 glass-bar border-b border-white/30 dark:border-white/10">
  <div class="flex items-center justify-between gap-3 px-4 sm:px-6 h-16">
    <div class="flex items-center gap-3 min-w-0">
      <button onclick="toggleSidebar()" class="p-2 rounded-xl glass-btn lg:hidden" aria-label="toggle sidebar">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
      </button>
      <button onclick="toggleSidebar()" class="p-2 rounded-xl glass-btn hidden lg:inline-flex" aria-label="collapse sidebar">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h10M4 18h16"/></svg>
      </button>
      <nav aria-label="Breadcrumb" class="hidden sm:flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300 truncate">
        <a href="<?= url('index.php') ?>" class="hover:text-blue-600 dark:hover:text-blue-400">หน้าหลัก</a>
        <span class="text-slate-400">/</span>
        <span class="text-slate-900 dark:text-white font-medium truncate"><?= e($title) ?></span>
      </nav>
    </div>

    <div class="flex items-center gap-2">
      <!-- search -->
      <div class="hidden md:block relative">
        <input type="text" placeholder="ค้นหา..." class="glass-input pl-9 pr-3 py-2 rounded-xl text-sm w-56">
        <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/></svg>
      </div>

      <button onclick="toggleTheme()" class="p-2 rounded-xl glass-btn" aria-label="toggle theme" title="สลับธีม">
        <svg class="w-5 h-5 hidden dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707m12.728 0l-.707-.707M6.343 6.343l-.707-.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
        <svg class="w-5 h-5 dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/></svg>
      </button>

      <button onclick="toggleFullscreen()" class="p-2 rounded-xl glass-btn hidden sm:inline-flex" aria-label="fullscreen" title="เต็มจอ">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4h4M20 8V4h-4M4 16v4h4M20 16v4h-4"/></svg>
      </button>

      <div class="relative" x-data>
        <button onclick="document.getElementById('user-menu').classList.toggle('hidden')" class="flex items-center gap-2 pl-1 pr-3 py-1 rounded-xl glass-btn">
          <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-blue-500 to-indigo-600 text-white grid place-items-center font-semibold text-sm">
            <?= e(mb_substr($me['full_name'], 0, 1)) ?>
          </div>
          <div class="hidden sm:block text-left leading-tight">
            <div class="text-xs font-medium text-slate-900 dark:text-white"><?= e($me['full_name']) ?></div>
            <div class="text-[10px] text-slate-500 dark:text-slate-400"><?= e(role_label($me['role'])) ?></div>
          </div>
        </button>
        <div id="user-menu" class="hidden absolute right-0 mt-2 w-56 glass-card rounded-2xl p-2 shadow-2xl z-50">
          <div class="px-3 py-2 border-b border-white/30 dark:border-white/10">
            <div class="text-sm font-medium"><?= e($me['full_name']) ?></div>
            <div class="text-xs text-slate-500 dark:text-slate-400"><?= e($me['email']) ?></div>
          </div>
          <a href="<?= url('pages/profile.php') ?>" class="block px-3 py-2 text-sm rounded-lg hover:bg-white/40 dark:hover:bg-white/10">โปรไฟล์</a>
          <a href="<?= url('auth/logout.php') ?>" class="block px-3 py-2 text-sm rounded-lg hover:bg-rose-500/20 text-rose-600 dark:text-rose-300">ออกจากระบบ</a>
        </div>
      </div>
    </div>
  </div>
</header>

<main class="flex-1 p-4 sm:p-6">
<?php foreach (flash_get() as $f): ?>
  <div class="mb-4 glass-card rounded-2xl px-4 py-3 border-l-4 <?= $f['type']==='error' ? 'border-rose-500' : ($f['type']==='success' ? 'border-emerald-500' : 'border-blue-500') ?>">
    <?= e($f['msg']) ?>
  </div>
<?php endforeach; ?>
