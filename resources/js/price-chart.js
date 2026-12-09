import {
    CategoryScale,
    Chart,
    Filler,
    LineController,
    LineElement,
    LinearScale,
    PointElement,
    Tooltip,
} from 'chart.js';

Chart.register(
    CategoryScale,
    Filler,
    LineController,
    LineElement,
    LinearScale,
    PointElement,
    Tooltip,
);

const date = new Intl.DateTimeFormat(undefined, { dateStyle: 'medium' });

function colour(name) {
    const probe = document.createElement('span');
    probe.style.color = `var(${name})`;
    document.body.append(probe);
    const value = getComputedStyle(probe).color;
    probe.remove();
    return value;
}

function draw(canvas) {
    Chart.getChart(canvas)?.destroy();
    const points = JSON.parse(canvas.dataset.points);
    const line = colour('--primary');
    const muted = colour('--foreground-muted');

    new Chart(canvas, {
        type: 'line',
        data: {
            labels: points.map(({ t }) => date.format(new Date(t))),
            datasets: [
                {
                    data: points.map(({ price }) => price),
                    borderColor: line,
                    backgroundColor: `color-mix(in oklab, ${line} 15%, transparent)`,
                    fill: true,
                },
            ],
        },
        options: {
            maintainAspectRatio: false,
            plugins: {
                tooltip: {
                    callbacks: {
                        label: ({ parsed }) => `${parsed.y.toFixed(2)} credits`,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: muted, maxTicksLimit: 6 },
                },
                y: {
                    grid: { color: colour('--border') },
                    ticks: { color: muted },
                },
            },
        },
    });
}

export function initializePriceCharts() {
    // Clean up charts whose cards the live feed swapped out.
    Object.values(Chart.instances).forEach((chart) => {
        if (!chart.canvas.isConnected) chart.destroy();
    });
    document.querySelectorAll('[data-price-chart]').forEach(draw);
}

new MutationObserver(initializePriceCharts).observe(document.documentElement, {
    attributes: true,
    attributeFilter: ['data-theme'],
});
