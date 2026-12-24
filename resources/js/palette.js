/**
 * Command palette: static pages from the markup plus live search results.
 */
export function palette() {
    return {
        query: '',
        pages: [],
        results: [],
        active: 0,
        failed: false,
        request: null,
        timer: null,

        init() {
            this.pages = JSON.parse(this.$root.dataset.pages);
            this.$watch('query', () => this.search());

            document.addEventListener('keydown', (event) => {
                const typing = event.target.closest?.('input, textarea, select');
                const shortcut = (event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k';

                if (shortcut || (event.key === '/' && !typing && !document.querySelector('dialog[open]'))) {
                    event.preventDefault();
                    this.open();
                }
            });
        },

        get items() {
            const term = this.query.trim().toLowerCase();
            const pages = this.pages.filter((page) => page.label.toLowerCase().includes(term));

            return [...this.results, ...pages].map((item, index) => ({ ...item, index, id: `palette-${index}` }));
        },

        get isEmpty() {
            return this.items.length === 0 && !this.failed;
        },

        get activeId() {
            return this.items.length ? `palette-${this.active}` : null;
        },

        isActive(item) {
            return item.index === this.active;
        },

        open() {
            if (this.$root.open) return;
            this.query = '';
            this.results = [];
            this.active = 0;
            this.$root.showModal();
        },

        search() {
            clearTimeout(this.timer);
            this.request?.abort();
            this.active = 0;
            this.failed = false;

            const term = this.query.trim();
            if (term.length < 2) {
                this.results = [];
                return;
            }

            this.timer = setTimeout(async () => {
                this.request = new AbortController();
                try {
                    const response = await fetch(`${this.$root.dataset.url}?q=${encodeURIComponent(term)}`, {
                        headers: { Accept: 'application/json' },
                        signal: this.request.signal,
                    });
                    if (!response.ok) throw new Error(`HTTP ${response.status}`);
                    this.results = (await response.json()).results;
                } catch (error) {
                    if (error.name === 'AbortError') return;
                    this.results = [];
                    this.failed = true;
                }
            }, 150);
        },

        move(step) {
            const count = this.items.length;
            if (!count) return;
            this.active = (this.active + step + count) % count;
            this.$nextTick(() => document.getElementById(this.activeId)?.scrollIntoView({ block: 'nearest' }));
        },

        go() {
            const item = this.items[this.active];
            if (item) {
                this.$root.close();
                window.location.href = item.url;
            }
        },
    };
}
