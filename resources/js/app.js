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

    // Phone photos are large, so only a small square leaves the device. This also drops the photo's location.
    window.Alpine.data('photoPicker', (messages) => ({
        busy: false,

        async pick(input) {
            const file = input.files[0];
            input.value = '';

            if (!file || this.busy) return;

            this.busy = true;

            try {
                const image = await createImageBitmap(file);
                const side = Math.min(image.width, image.height);
                const canvas = Object.assign(document.createElement('canvas'), { width: 512, height: 512 });
                const pen = canvas.getContext('2d');

                pen.fillStyle = '#fff';
                pen.fillRect(0, 0, 512, 512);
                pen.drawImage(image, (image.width - side) / 2, (image.height - side) / 2, side, side, 0, 0, 512, 512);

                const small = await new Promise((done) => canvas.toBlob(done, 'image/jpeg', 0.9));

                await new Promise((done, fail) => this.$wire.upload('photo', new File([small], 'photo.jpg', { type: 'image/jpeg' }), done, fail));
            } catch {
                window.Flux.toast({ variant: 'danger', text: messages.failed });
            } finally {
                this.busy = false;
            }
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
                return;
            }

            // Keep the page and the text on it instead of covering both with an error page.
            if (response.status === 429 || response.status >= 500) {
                preventDefault();
                window.Flux.toast({ variant: 'danger', text: document.body.dataset.broken });
            }
        });

        // The server is off or the connection dropped. Without this a tap looks ignored.
        onFailure(() => window.Flux.toast({ variant: 'danger', text: document.body.dataset.offline }));
    });
});

if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js').catch(() => {}); // The app works without it.
}
