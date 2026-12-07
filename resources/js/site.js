// Progressive enhancement only: the public site is fully usable without JavaScript.
const toggle = document.querySelector('[data-menu-toggle]');
const menu = document.getElementById('mobile-menu');
if (toggle && menu) {
    toggle.addEventListener('click', () => {
        const open = menu.hidden;
        menu.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
    });
}

const main = document.getElementById('gallery-main');
if (main) {
    document.querySelectorAll('[data-gallery-thumb]').forEach((thumb) => {
        thumb.addEventListener('click', (event) => {
            event.preventDefault();
            const img = thumb.querySelector('img');
            main.removeAttribute('width');
            main.removeAttribute('height');
            main.src = thumb.href;
            if (img) main.alt = img.alt;
        });
    });
}
