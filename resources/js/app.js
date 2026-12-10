import './bootstrap';
import './invoice';
import './ui';

// Responsive sidebar
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('sidebar-overlay');

function setSidebar(open) {
    if (!sidebar || !overlay) return;
    sidebar.classList.toggle('-translate-x-full', !open);
    overlay.classList.toggle('hidden', !open);
}

document.querySelectorAll('[data-sidebar-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => setSidebar(sidebar.classList.contains('-translate-x-full')));
});
overlay?.addEventListener('click', () => setSidebar(false));
document.addEventListener('keydown', (e) => e.key === 'Escape' && setSidebar(false));

// Fade out success messages
document.querySelectorAll('[data-autodismiss]').forEach((el) => {
    setTimeout(() => el.remove(), 5000);
});

// Confirm destructive actions: <form data-confirm="Delete this?">
document.addEventListener('submit', (e) => {
    const message = e.target.dataset?.confirm;
    if (message && !window.confirm(message)) e.preventDefault();
});

// Stop double-clicks from posting an invoice or payment twice.
document.addEventListener('submit', (e) => {
    if (e.defaultPrevented || e.target.method.toLowerCase() !== 'post') return;
    setTimeout(() => {
        e.target.querySelectorAll('button[type="submit"]').forEach((b) => {
            b.disabled = true;
            b.dataset.label = b.textContent;
            b.textContent = 'Please wait…';
        });
    }, 0);
});
window.addEventListener('pageshow', (e) => {
    if (!e.persisted) return;
    document.querySelectorAll('button[type="submit"][data-label]').forEach((b) => {
        b.disabled = false;
        b.textContent = b.dataset.label;
    });
});

// Product picker on the "Add stock" form: fills cost and expiry requirement
const picker = document.getElementById('product_id');
if (picker && picker.dataset.fill) {
    const apply = () => {
        const opt = picker.options[picker.selectedIndex];
        const cost = document.getElementById('purchase_price');
        const expiry = document.getElementById('expiry_date');
        const note = document.getElementById('expiry_note');
        if (!opt || !opt.value) return;
        if (cost && !cost.dataset.touched) cost.value = opt.dataset.cost || '';
        if (expiry) expiry.required = opt.dataset.expiry === '1';
        if (note) note.textContent = opt.dataset.expiry === '1' ? 'Required for this product.' : 'Optional for this product.';
    };
    document.getElementById('purchase_price')?.addEventListener('input', (e) => (e.target.dataset.touched = '1'));
    picker.addEventListener('change', apply);
    apply();
}
