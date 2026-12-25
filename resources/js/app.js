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

    // A page left open overnight still shows yesterday. When it is looked at again
    // on a new day, load the morning's gifts, but keep a line that is being written.
    window.Alpine.data('freshDay', (day) => ({
        check() {
            const now = new Date();
            const today = [now.getFullYear(), now.getMonth() + 1, now.getDate()].map((n) => String(n).padStart(2, '0')).join('-');

            if (document.hidden || today <= day) return;

            day = today;
            this.$wire.note ? this.$wire.$refresh() : window.location.reload();
        },
    }));

    window.Alpine.data('shareCard', (card) => ({
        async share() {
            const { shareCard } = await import('./share-card.js');
            await shareCard(window.Alpine.raw(card));
        },
    }));
});

document.addEventListener('livewire:init', () => {
    window.Livewire.interceptRequest(({ onError, onFailure }) => {
        // Signed out, or the item was removed in another tab: a fresh page explains it best.
        onError(({ response, preventDefault }) => {
            if ([401, 404, 419].includes(response.status)) {
                preventDefault();
                window.location.reload();
            }
        });

        // The server is off or the connection dropped. Without this a tap looks ignored.
        onFailure(() => window.Flux.toast({ variant: 'danger', text: document.body.dataset.offline }));
    });
});

if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js').catch(() => {}); // The app works without it.
}
