import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.data('navigation', () => ({
    open: false,
    dark: document.documentElement.classList.contains('dark'),
    toggleTheme() {
        this.dark = document.documentElement.classList.toggle('dark');
        try {
            localStorage.theme = this.dark ? 'dark' : 'light';
        } catch {
            // Theme switching still works when browser storage is disabled.
        }
    },
}));

Alpine.start();

document.addEventListener('submit', event => {
    if (event.defaultPrevented) return;
    if (event.target.getAttribute('aria-busy') === 'true') {
        event.preventDefault();
        return;
    }
    event.target.setAttribute('aria-busy', 'true');
});
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[aria-busy]').forEach(form => form.removeAttribute('aria-busy'));
});

function showFallback(image) {
    if (!image.src.endsWith('/cover.svg')) image.src = '/cover.svg';
}
document.querySelectorAll('img').forEach(image => {
    if (image.complete && !image.naturalWidth) showFallback(image);
});
document.addEventListener('error', event => {
    if (event.target instanceof HTMLImageElement) showFallback(event.target);
}, true);
