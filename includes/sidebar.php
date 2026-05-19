<?php
$me   = current_user();
$page = $page ?? '';

function nav_item(string $href, string $label, string $icon, string $current, string $key, array $roles = []): string {
    if ($roles && !has_role(...$roles)) return '';
    $active = $current === $key;
    $cls = $active
        ? 'bg-gradient-to-r from-blue-500/30 to-indigo-500/30 text-white shadow-lg shadow-blue-500/20 border border-white/20'
        : 'text-slate-700 dark:text-slate-300 hover:bg-white/40 dark:hover:bg-white/10';
    return '<a href="' . e($href) . '" class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all ' . $cls . '">'
         . '<span class="w-5 h-5 shrink-0">' . $icon . '</span>'
         . '<span class="nav-label">' . e($label) . '</span></a>';
}

$icons = [
    'dashboard' => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>',
    'leave'     => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>',
    'approval'  => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
    'calendar'  => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>',
    'report'    => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>',
    'users'     => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>',
    'import'    => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>',
    'audit'     => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>',
    'settings'  => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
];
?>

<!-- Sidebar -->
<aside id="sidebar" class="sidebar fixed lg:sticky inset-y-0 left-0 z-40 w-64 -translate-x-full lg:translate-x-0 transition-transform duration-300 flex flex-col">
  <div class="m-3 lg:m-4 mr-0 lg:mr-3 flex-1 flex flex-col glass-card rounded-2xl overflow-hidden">
    <!-- Brand -->
    <div class="px-4 py-4 border-b border-white/30 dark:border-white/10 flex items-center gap-3">
      <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-blue-500 via-indigo-500 to-purple-600 grid place-items-center text-white shadow-lg shadow-blue-500/30">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
      </div>
      <div class="nav-label leading-tight">
        <div class="font-semibold text-slate-900 dark:text-white">Lonline</div>
        <div class="text-[11px] text-slate-500 dark:text-slate-400">ระบบลาออนไลน์</div>
      </div>
    </div>

    <!-- Nav -->
    <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
      <div class="px-2 pb-1 text-[10px] uppercase tracking-wider text-slate-400 nav-label">เมนูหลัก</div>
      <?= nav_item(url('index.php'),                 'แดชบอร์ด',    $icons['dashboard'], $page, 'dashboard') ?>
      <?= nav_item(url('pages/leave-request.php'),   'ใบลาของฉัน',   $icons['leave'],    $page, 'leave') ?>
      <?= nav_item(url('pages/calendar.php'),        'ปฏิทินการลา',   $icons['calendar'], $page, 'calendar') ?>

      <?php if (has_role('manager','admin')): ?>
        <div class="px-2 pt-3 pb-1 text-[10px] uppercase tracking-wider text-slate-400 nav-label">หัวหน้างาน</div>
        <?= nav_item(url('pages/leave-approval.php'),'อนุมัติใบลา',   $icons['approval'], $page, 'approval', ['manager','admin']) ?>
        <?= nav_item(url('pages/leave-report.php'),  'รายงาน / Export',$icons['report'],  $page, 'report',   ['manager','admin']) ?>
      <?php endif; ?>

      <?php if (has_role('admin')): ?>
        <div class="px-2 pt-3 pb-1 text-[10px] uppercase tracking-wider text-slate-400 nav-label">ผู้ดูแลระบบ</div>
        <?= nav_item(url('pages/users.php'),         'จัดการผู้ใช้',    $icons['users'],    $page, 'users',    ['admin']) ?>
        <?= nav_item(url('pages/import.php'),        'นำเข้าข้อมูล',    $icons['import'],   $page, 'import',   ['admin']) ?>
        <?= nav_item(url('pages/audit-log.php'),     'Audit Log',     $icons['audit'],    $page, 'audit',    ['admin']) ?>
        <?= nav_item(url('pages/settings.php'),      'ตั้งค่าระบบ',     $icons['settings'], $page, 'settings', ['admin']) ?>
      <?php endif; ?>
    </nav>

    <!-- Footer -->
    <div class="px-4 py-3 border-t border-white/30 dark:border-white/10 nav-label">
      <div class="text-[11px] text-slate-500 dark:text-slate-400">© <?= (int)date('Y') + 543 ?> <?= e(APP_NAME) ?></div>
      <div class="text-[10px] text-slate-400">v<?= e(APP_VERSION) ?></div>
    </div>
  </div>
</aside>

<!-- mobile overlay -->
<div id="sidebar-overlay" class="fixed inset-0 bg-black/40 backdrop-blur-sm z-30 hidden lg:hidden" onclick="toggleSidebar()"></div>
