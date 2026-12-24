import Alpine from '@alpinejs/csp';
import { palette } from './palette';
import { chart } from './chart';

/* Theme ------------------------------------------------------------------ */

const themes = ['system', 'light', 'dark'];

function currentTheme() {
    return document.documentElement.dataset.theme ?? 'system';
}

function applyTheme(theme) {
    try {
        if (theme === 'system') {
            delete document.documentElement.dataset.theme;
            localStorage.removeItem('theme');
        } else {
            document.documentElement.dataset.theme = theme;
            localStorage.setItem('theme', theme);
        }
    } catch {
        // Private mode without storage: the choice lasts for this page only.
    }
}

Alpine.data('themeSwitch', () => ({
    theme: currentTheme(),
    get label() {
        return `Theme: ${this.theme}`;
    },
    next() {
        this.theme = themes[(themes.indexOf(currentTheme()) + 1) % themes.length];
        applyTheme(this.theme);
    },
}));

/* Small behaviours --------------------------------------------------------- */

Alpine.data('toast', () => ({
    open: true,
    init() {
        setTimeout(() => this.close(), 5000);
    },
    close() {
        this.open = false;
    },
}));

Alpine.data('copy', () => ({
    copied: false,
    async copy() {
        await navigator.clipboard.writeText(this.$refs.source.textContent.trim());
        this.copied = true;
        setTimeout(() => (this.copied = false), 2000);
    },
}));

/** Keeps the slug in step with the name until the slug is edited by hand. */
Alpine.data('slugSync', () => ({
    init() {
        const { name, slug } = this.$refs;
        const slugify = (text) =>
            text
                .normalize('NFKD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-+|-+$/g, '');
        let linked = slug.value === '' || slug.value === slugify(name.value);

        if (slug.dataset.locked !== undefined) {
            linked = false;
        }

        name.addEventListener('input', () => {
            if (linked) slug.value = slugify(name.value);
        });
        slug.addEventListener('input', () => (linked = slug.value === ''));
    },
}));

Alpine.data('palette', palette);
Alpine.data('chart', chart);

/* Dialogs, confirmations and auto-submitting filters ------------------------ */

document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-dialog-open]');
    if (opener) {
        document.getElementById(opener.dataset.dialogOpen)?.showModal();
        return;
    }

    const closer = event.target.closest('[data-dialog-close]');
    if (closer) {
        closer.closest('dialog')?.close();
        return;
    }

    // A click on the backdrop lands on the dialog element itself.
    if (event.target instanceof HTMLDialogElement && event.detail > 0) {
        event.target.close();
    }
});

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
        return;
    }

    if (form.method === 'get') {
        // Keep empty filters out of the address bar.
        form.querySelectorAll('input, select').forEach((field) => {
            if (field.value === '') field.disabled = true;
        });
        return;
    }

    // Guards against double submits; restored if the page comes back from bfcache.
    setTimeout(() => {
        form.querySelectorAll('button[type=submit], button:not([type])').forEach((button) => (button.disabled = true));
    });
});

window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        document.querySelectorAll('form :disabled').forEach((field) => (field.disabled = false));
    }
});

document.addEventListener('change', (event) => {
    if (event.target.matches('[data-autosubmit]')) {
        event.target.form.requestSubmit();
    }
});

/* Keyboard shortcuts ------------------------------------------------------- */

let pendingGo = 0;

document.addEventListener('keydown', (event) => {
    const typing = event.target.closest?.('input, textarea, select, [contenteditable]');
    if (typing || event.ctrlKey || event.metaKey || event.altKey || document.querySelector('dialog[open]')) return;

    const key = event.key.toLowerCase();

    if (Date.now() - pendingGo < 1000) {
        pendingGo = 0;
        const target = document.querySelector(`[data-go="${CSS.escape(key)}"]`);
        if (target) {
            event.preventDefault();
            window.location.href = target.href;
        }
        return;
    }

    if (key === 'g') {
        pendingGo = Date.now();
    } else if (key === '?') {
        document.getElementById('shortcuts')?.showModal();
    } else if (key === 'n') {
        const target = document.querySelector('[data-shortcut-new]');
        if (target) window.location.href = target.href;
    }
});

/* Reopen the dialog whose form came back with errors. */
document.querySelector('dialog[data-open]')?.showModal();

Alpine.start();
