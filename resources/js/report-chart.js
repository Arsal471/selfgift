import { Chart, BarController, BarElement, CategoryScale, LinearScale, LineController, LineElement, PointElement, Tooltip } from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, LineController, LineElement, PointElement, Tooltip);

export function drawReport(canvas, { bars, givenLabel, targetLabel }) {
    const styles = getComputedStyle(document.documentElement);
    const dark = document.documentElement.classList.contains('dark');
    const color = (name) => styles.getPropertyValue(name).trim();
    const ink = dark ? '#d4d4d4' : '#525252';
    const hasTarget = bars.some((bar) => bar.target !== null);

    const datasets = [{
        type: 'bar',
        label: givenLabel,
        data: bars.map((bar) => bar.value),
        backgroundColor: color('--color-accent-content'),
        borderRadius: 4,
        maxBarThickness: 36,
        order: 2,
    }];

    if (hasTarget) {
        datasets.push({
            type: 'line',
            label: targetLabel,
            data: bars.map((bar) => bar.target),
            borderColor: ink,
            backgroundColor: ink,
            borderWidth: 2,
            borderDash: [6, 4],
            pointRadius: bars.filter((bar) => bar.target !== null).length === 1 ? 5 : 0,
            pointHoverRadius: 5,
            order: 1,
        });
    }

    return new Chart(canvas, {
        data: { labels: bars.map((bar) => bar.label), datasets },
        options: {
            maintainAspectRatio: false,
            animation: matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 300 },
            interaction: { mode: 'index', intersect: false },
            scales: {
                x: { grid: { display: false }, border: { display: false }, ticks: { color: ink } },
                y: {
                    beginAtZero: true,
                    border: { display: false },
                    grid: { color: dark ? '#404040' : '#e5e5e5' },
                    ticks: { color: ink, precision: 0, maxTicksLimit: 5 },
                },
            },
        },
    });
}
