/* ============================================================
   Lonline - App JS
   Theme, Sidebar, Fullscreen, Modal helpers
   ============================================================ */

// ----- Theme Toggle -----
function toggleTheme() {
  const root = document.documentElement;
  const isDark = root.classList.toggle('dark');
  localStorage.setItem('theme', isDark ? 'dark' : 'light');
}

// ----- Sidebar -----
function toggleSidebar() {
  const side = document.getElementById('sidebar');
  const ov   = document.getElementById('sidebar-overlay');
  if (!side) return;
  if (window.innerWidth < 1024) {
    side.classList.toggle('-translate-x-full');
    if (ov) ov.classList.toggle('hidden');
  } else {
    side.classList.toggle('collapsed');
    localStorage.setItem('sidebar-collapsed', side.classList.contains('collapsed') ? '1' : '0');
  }
}
// restore collapsed state
if (localStorage.getItem('sidebar-collapsed') === '1') {
  document.addEventListener('DOMContentLoaded', () => {
    const s = document.getElementById('sidebar');
    if (s && window.innerWidth >= 1024) s.classList.add('collapsed');
  });
}

// ----- Fullscreen -----
function toggleFullscreen() {
  if (!document.fullscreenElement) {
    document.documentElement.requestFullscreen?.();
  } else {
    document.exitFullscreen?.();
  }
}

// ----- Modal helpers -----
function openModal(id)  { document.getElementById(id)?.classList.remove('hidden'); }
function closeModal(id) { document.getElementById(id)?.classList.add('hidden'); }

// Close modal on backdrop click
document.addEventListener('click', (e) => {
  if (e.target.classList?.contains('modal-backdrop')) e.target.classList.add('hidden');
});
// Close modal on ESC
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') document.querySelectorAll('.modal-backdrop:not(.hidden)').forEach(m => m.classList.add('hidden'));
});

// ----- Close user menu on outside click -----
document.addEventListener('click', (e) => {
  const menu = document.getElementById('user-menu');
  if (!menu || menu.classList.contains('hidden')) return;
  if (!e.target.closest('#user-menu') && !e.target.closest('[onclick*="user-menu"]')) {
    menu.classList.add('hidden');
  }
});

// ----- Confirm dialog -----
function confirmAction(msg, cb) {
  if (window.confirm(msg)) cb();
}

// ----- Auto-dismiss flash -----
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('main > .border-l-4').forEach(el => {
    setTimeout(() => { el.style.transition = 'opacity .4s'; el.style.opacity = '0'; setTimeout(() => el.remove(), 400); }, 4000);
  });
});
