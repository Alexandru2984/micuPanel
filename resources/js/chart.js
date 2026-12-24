/**
 * Hover and keyboard readout for the server-rendered SVG charts. Each point is
 * { x, y, value, label }, with x and y in viewBox units.
 */
export function chart() {
    return {
        points: [],
        index: -1,

        init() {
            this.points = JSON.parse(this.$root.dataset.points);
        },

        get point() {
            return this.points[this.index] ?? { x: 0, y: 0, value: '', label: '' };
        },

        get visible() {
            return this.index >= 0;
        },

        get position() {
            const width = Number(this.$root.dataset.width);
            return { left: `${Math.min(88, Math.max(12, (this.point.x / width) * 100))}%` };
        },

        get marker() {
            const { width, height } = this.$root.dataset;
            return { left: `${(this.point.x / width) * 100}%`, top: `${(this.point.y / height) * 100}%` };
        },

        track(event) {
            const box = this.$refs.svg.getBoundingClientRect();
            const x = ((event.clientX - box.left) / box.width) * Number(this.$root.dataset.width);

            this.index = this.points.reduce(
                (best, point, i) => (Math.abs(point.x - x) < Math.abs(this.points[best].x - x) ? i : best),
                0,
            );
        },

        step(amount) {
            const from = this.index < 0 ? this.points.length : this.index;
            this.index = Math.min(this.points.length - 1, Math.max(0, from + amount));
        },

        leave() {
            this.index = -1;
        },
    };
}
