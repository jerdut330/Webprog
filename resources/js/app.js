import 'bootstrap';

// Night mat theme switch. The choice is saved in this browser; until someone
// picks, the site follows the device's light or dark setting.
const themeButton = document.querySelector('[data-theme-toggle]');
const root = document.documentElement;
const media = window.matchMedia('(prefers-color-scheme: dark)');

function applyTheme(theme) {
    root.setAttribute('data-bs-theme', theme);
    themeButton?.setAttribute('aria-pressed', String(theme === 'dark'));
}

function savedTheme() {
    try { return localStorage.getItem('offcut-theme'); } catch { return null; }
}

applyTheme(root.getAttribute('data-bs-theme') || 'light');

themeButton?.addEventListener('click', () => {
    const next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
    try { localStorage.setItem('offcut-theme', next); } catch { /* private mode: still switch for this page */ }
    applyTheme(next);
});

media.addEventListener('change', (event) => {
    if (!savedTheme()) applyTheme(event.matches ? 'dark' : 'light');
});
