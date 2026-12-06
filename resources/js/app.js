import './bootstrap';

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
