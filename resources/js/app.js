import './bootstrap';

// Enable smooth theme transitions only after initial paint
requestAnimationFrame(() => {
    document.documentElement.classList.add('theme-ready');
});

// Delegated Password Visibility Toggle
document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-password-toggle]');
    if (!toggle) return;

    const wrapper = toggle.closest('[data-password-wrapper]');
    const input = wrapper?.querySelector('input');
    const icon = toggle.querySelector('.material-symbols-outlined');
    if (!input) return;

    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
    toggle.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    if (icon) {
        icon.textContent = show ? 'visibility_off' : 'visibility';
    }
});

// Delegated Dark / Light Theme Toggle
function syncThemeButtons() {
    const isDark = document.documentElement.classList.contains('dark');

    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');

        const icon = btn.querySelector('[data-theme-icon]');

        if (icon) {
            icon.textContent = isDark ? 'light_mode' : 'dark_mode';
        }
    });
}

syncThemeButtons();

document.addEventListener('click', (event) => {
    const btn = event.target.closest('[data-theme-toggle]');
    if (!btn) return;

    const nextDark = !document.documentElement.classList.contains('dark');
    document.documentElement.classList.toggle('dark', nextDark);
    try {
        localStorage.setItem('absensi-theme', nextDark ? 'dark' : 'light');
    } catch (_) {
        // Ignore storage errors in restricted environments
    }
    syncThemeButtons();
});

// Lightweight page transition on internal navigation
document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href]');
    if (!link) return;
    if (link.target === '_blank' || link.hasAttribute('download')) return;

    const href = link.getAttribute('href');
    if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

    document.documentElement.classList.add('page-leaving');
});

window.addEventListener('pageshow', () => {
    document.documentElement.classList.remove('page-leaving');
});

// Show skeleton loading container when filter forms submit
document.addEventListener('submit', (event) => {
    const form = event.target.closest('[data-skeleton-form]');
    if (!form) return;

    const targetSelector = form.getAttribute('data-skeleton-target');
    const skeleton = targetSelector ? document.querySelector(targetSelector) : null;
    const content = form.getAttribute('data-skeleton-hide')
        ? document.querySelector(form.getAttribute('data-skeleton-hide'))
        : null;

    if (skeleton) {
        skeleton.classList.remove('hidden');
        content?.classList.add('hidden');
    }
});
