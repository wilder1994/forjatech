import './bootstrap';
import './logo-cropper';
import './order-pdf';
import './order-import';

const shell = document.querySelector('.shell');
const sidebarToggle = document.querySelector('[data-sidebar-toggle]');

if (shell && sidebarToggle) {
    const storageKey = 'ft-sidebar-open';

    const applySidebar = (open) => {
        shell.classList.toggle('is-collapsed', !open);
        sidebarToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        sidebarToggle.setAttribute('aria-label', open ? 'Ocultar menú' : 'Mostrar menú');
        window.dispatchEvent(new Event('resize'));
    };

    applySidebar(localStorage.getItem(storageKey) !== '0');

    sidebarToggle.addEventListener('click', () => {
        const open = shell.classList.contains('is-collapsed');
        applySidebar(open);
        localStorage.setItem(storageKey, open ? '1' : '0');
    });
}

if (document.getElementById('ft-dashboard')) {
    import('./dashboard-charts.js');
}
