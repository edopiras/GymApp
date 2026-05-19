// =============================================
// GymApp - Main JavaScript
// =============================================

function apiUrl(file) {
    const base = (window.APP_BASE || '').replace(/\/$/, '');
    return `${base}/api/${file}`;
}

// ---- Theme Toggle ----
function toggleTheme() {
    const html = document.documentElement;
    const current = html.getAttribute('data-theme');
    const next = current === 'dark' ? 'light' : 'dark';
    html.setAttribute('data-theme', next);

    // Salva preferenza via API
    fetch(apiUrl('impostazioni.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'tema', tema: next })
    });

    // Aggiorna icona topbar
    setTimeout(() => {
        if (typeof lucide !== 'undefined') lucide.createIcons();
    }, 50);
}

// ---- Sidebar Mobile ----
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    sidebar?.classList.toggle('open');
    overlay?.classList.toggle('visible');
}

// ---- Toast Notifications ----
function showToast(msg, type = 'info', duration = 3500) {
    const container = getOrCreateToastContainer();
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    const icons = { success: '✅', error: '❌', warning: '⚠️', info: 'ℹ️' };
    toast.innerHTML = `<span>${icons[type] || 'ℹ️'}</span><span>${msg}</span>`;
    container.appendChild(toast);
    requestAnimationFrame(() => toast.classList.add('show'));
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, duration);
}

function getOrCreateToastContainer() {
    let c = document.getElementById('toast-container');
    if (!c) {
        c = document.createElement('div');
        c.id = 'toast-container';
        document.body.appendChild(c);
    }
    return c;
}

// ---- Modal ----
function openModal(id) {
    document.getElementById(id)?.classList.add('modal-open');
}

function closeModal(id) {
    document.getElementById(id)?.classList.remove('modal-open');
}

// ---- Conferma cancellazione prenotazione ----
function cancellaPrenotazione(id) {
    if (!confirm('Sei sicuro di voler cancellare questa prenotazione?')) return;
    fetch(apiUrl('prenotazioni.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'cancella', id })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast('Prenotazione cancellata', 'success');
            setTimeout(() => location.reload(), 800);
        } else {
            showToast(data.message || 'Errore', 'error');
        }
    })
    .catch(() => showToast('Errore di rete', 'error'));
}

// ---- Acquisto abbonamento ----
function acquistaAbbonamento(id, nome, prezzo) {
    if (!confirm(`Confermi l'acquisto: ${nome} - €${prezzo}?`)) return;
    fetch(apiUrl('abbonamenti.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'acquista', id })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast(`🎉 ${nome} acquistato! +${data.ingressi} ingressi aggiunti.`, 'success', 5000);
            setTimeout(() => location.reload(), 1500);
        } else {
            showToast(data.message || 'Errore', 'error');
        }
    })
    .catch(() => showToast('Errore di rete', 'error'));
}

// ---- Seleziona Palestra ----
function selezionaPalestra(id) {
    fetch(apiUrl('palestre.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'seleziona', id })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast('Palestra selezionata!', 'success');
            setTimeout(() => location.reload(), 800);
        } else {
            showToast(data.message || 'Errore', 'error');
        }
    })
    .catch(() => showToast('Errore di rete', 'error'));
}

// ---- Counter animato ----
function animateCounter(el, target, duration = 1000) {
    let start = 0;
    const step = target / (duration / 16);
    const timer = setInterval(() => {
        start += step;
        if (start >= target) { el.textContent = target; clearInterval(timer); }
        else el.textContent = Math.floor(start);
    }, 16);
}

// ---- Init ----
document.addEventListener('DOMContentLoaded', () => {
    // Anima contatori dashboard
    document.querySelectorAll('[data-counter]').forEach(el => {
        const val = parseInt(el.dataset.counter);
        if (!isNaN(val)) animateCounter(el, val);
    });
});

// Toast CSS (iniettato via JS)
(function injectToastCSS() {
    const style = document.createElement('style');
    style.textContent = `
        #toast-container {
            position: fixed; bottom: 24px; right: 24px;
            z-index: 9999; display: flex; flex-direction: column; gap: 8px;
        }
        .toast {
            display: flex; align-items: center; gap: 10px;
            padding: 12px 18px; border-radius: 10px;
            background: var(--bg-4); border: 1px solid var(--border);
            color: var(--text); font-size: 14px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.3);
            transform: translateX(110%); transition: transform 0.3s ease;
            max-width: 320px;
        }
        .toast.show { transform: translateX(0); }
        .toast-success { border-color: var(--success); }
        .toast-error   { border-color: var(--danger); }
        .toast-warning { border-color: var(--warning); }
        .toast-info    { border-color: var(--info); }
    `;
    document.head.appendChild(style);
})();
