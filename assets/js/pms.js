/**
 * PMS Shared JS Utilities
 */
const PMS = {
  csrf: document.querySelector('meta[name="csrf-token"]')?.content ?? '',

  /** AJAX helper */
  ajax(url, data = {}, method = 'POST') {
    return fetch(url, {
      method,
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': this.csrf,
      },
      body: method !== 'GET' ? JSON.stringify({ ...data, csrf_token: this.csrf }) : undefined,
    }).then(r => r.json());
  },

  /** Toast notification */
  toast(msg, type = 'success') {
    const t = document.createElement('div');
    t.className = `pms-toast pms-toast-${type}`;
    t.innerHTML = msg;
    document.body.appendChild(t);
    setTimeout(() => t.classList.add('show'), 10);
    setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 300); }, 3500);
  },

  /** Confirm dialog */
  confirm(msg) { return window.confirm(msg); },

  /** Format currency */
  currency(n) { return '₹' + parseFloat(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 }); },

  /** Format date */
  date(d) { return new Date(d).toLocaleDateString('en-IN'); },
};

// Toast CSS injected at runtime
(function () {
  const s = document.createElement('style');
  s.textContent = `
    .pms-toast { position:fixed; bottom:24px; right:24px; background:#1e293b; color:#fff; padding:12px 20px;
      border-radius:8px; font-size:.85rem; z-index:9999; transform:translateY(20px); opacity:0;
      transition:all .3s; max-width:360px; box-shadow:0 8px 24px rgba(0,0,0,.25); }
    .pms-toast.show { opacity:1; transform:translateY(0); }
    .pms-toast-success { border-left:4px solid #10b981; }
    .pms-toast-error   { border-left:4px solid #ef4444; }
    .pms-toast-info    { border-left:4px solid #005EB8; }
  `;
  document.head.appendChild(s);

  // Sidebar toggle for mobile devices
  document.addEventListener('DOMContentLoaded', () => {
    const btn = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    if (btn && sidebar) {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        sidebar.classList.toggle('open');
      });
      document.addEventListener('click', (e) => {
        if (!sidebar.contains(e.target) && sidebar.classList.contains('open')) {
          sidebar.classList.remove('open');
        }
      });
    }
  });
})();
