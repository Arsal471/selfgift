document.addEventListener('alpine:init', () => {
    window.Alpine.data('reportChart', (config) => ({
        chart: null,
        observer: null,
        gone: false,

        async init() {
            const { drawReport } = await import('./report-chart.js');

            if (this.gone) return;

            // Kept out of Alpine's reactivity: Chart.js breaks when it is proxied.
            const draw = () => {
                window.Alpine.raw(this.chart)?.destroy();
                this.chart = window.Alpine.raw(drawReport(this.$refs.canvas, window.Alpine.raw(config)));
            };

            draw();
            this.observer = new MutationObserver(draw);
            this.observer.observe(document.documentElement, { attributeFilter: ['class'] });
        },

        destroy() {
            this.gone = true;
            this.observer?.disconnect();
            window.Alpine.raw(this.chart)?.destroy();
        },
    }));

    window.Alpine.data('shareCard', (card) => ({
        async share() {
            const { shareCard } = await import('./share-card.js');
            await shareCard(window.Alpine.raw(card));
        },
    }));
});

if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js').catch(() => {}); // The app works without it.
}
