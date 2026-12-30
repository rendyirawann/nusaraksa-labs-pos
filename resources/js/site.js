// Situs publik: menu HP, saklar tema, muncul-saat-gulir, dan tombol melayang.
// Sengaja tanpa framework agar halaman tetap ringan.

const THEME_KEY = 'nl-theme';
const darkQuery = window.matchMedia('(prefers-color-scheme: dark)');

const readTheme = () => {
    try {
        return localStorage.getItem(THEME_KEY) || 'system';
    } catch {
        return 'system';
    }
};

const applyTheme = (theme) => {
    const root = document.documentElement;
    const dark = theme === 'dark' || (theme === 'system' && darkQuery.matches);

    root.classList.toggle('dark', dark);
    root.dataset.theme = theme;
    document.querySelectorAll('[data-theme-set]').forEach((btn) => {
        btn.setAttribute('aria-pressed', String(btn.dataset.themeSet === theme));
    });
};

const initTheme = () => {
    applyTheme(readTheme());

    document.querySelectorAll('[data-theme-set]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const theme = btn.dataset.themeSet;
            try {
                localStorage.setItem(THEME_KEY, theme);
            } catch {
                // Mode privat: tema tetap berlaku untuk halaman ini saja.
            }
            applyTheme(theme);
        });
    });

    darkQuery.addEventListener('change', () => readTheme() === 'system' && applyTheme('system'));
};

const initNav = () => {
    const toggle = document.querySelector('[data-nav-toggle]');
    const menu = document.querySelector('[data-nav-menu]');

    if (!toggle || !menu) {
        return;
    }

    const setOpen = (open) => {
        menu.classList.toggle('hidden', !open);
        toggle.setAttribute('aria-expanded', String(open));
    };

    toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
    menu.querySelectorAll('a').forEach((a) => a.addEventListener('click', () => setOpen(false)));
    document.addEventListener('keydown', (e) => e.key === 'Escape' && setOpen(false));
};

const initReveal = () => {
    const items = document.querySelectorAll('.reveal');

    if (!('IntersectionObserver' in window)) {
        items.forEach((el) => el.classList.add('is-in'));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-in');
                    observer.unobserve(entry.target);
                }
            });
        },
        { rootMargin: '0px 0px -8% 0px', threshold: 0.12 },
    );

    items.forEach((el) => observer.observe(el));
};

const initFloatDock = () => {
    const shown = document.querySelectorAll('[data-float-show]');
    const top = document.querySelector('[data-back-to-top]');

    if (!shown.length) {
        return;
    }

    let visible = false;
    const update = () => {
        const next = window.scrollY > Math.min(600, window.innerHeight * 0.8);
        if (next === visible) {
            return;
        }
        visible = next;
        shown.forEach((el) => {
            el.classList.toggle('invisible', !next);
            el.classList.toggle('opacity-0', !next);
            el.classList.toggle('translate-y-4', !next);
            el.tabIndex = next ? 0 : -1;
        });
    };

    window.addEventListener('scroll', update, { passive: true });
    update();

    top?.addEventListener('click', () => {
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
        document.querySelector('#konten')?.focus?.({ preventScroll: true });
    });
};

document.addEventListener('DOMContentLoaded', () => {
    initTheme();
    initNav();
    initReveal();
    initFloatDock();
});
