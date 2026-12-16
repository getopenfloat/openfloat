import {
    ArcElement,
    BarController,
    BarElement,
    DoughnutController,
} from 'chart.js';
import { Chart, colour } from './chart';

const dashboard = document.querySelector('[data-dashboard-charts]');

function drawCharts() {
    const labels = JSON.parse(dashboard.dataset.labels);
    const colours = [colour('--primary'), colour('--info')];
    const muted = colour('--foreground-muted');
    const font = { family: getComputedStyle(dashboard).fontFamily };
    const tooltip = {
        backgroundColor: colour('--foreground'),
        bodyColor: colour('--background'),
        titleColor: colour('--background'),
        titleFont: font,
        bodyFont: font,
    };

    dashboard.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        Chart.getChart(canvas)?.destroy();
        const type = canvas.dataset.chart;
        const series = JSON.parse(canvas.dataset.series);
        const options = {
            maintainAspectRatio: false,
            animation: false,
            plugins: { tooltip },
        };

        if (type === 'doughnut') {
            new Chart(canvas, {
                type,
                data: {
                    labels: Object.keys(series),
                    datasets: [
                        {
                            data: Object.values(series),
                            backgroundColor: colours,
                            borderWidth: 0,
                        },
                    ],
                },
                options: { ...options, cutout: '78%' },
            });
            return;
        }

        const datasets = Object.entries(series).map(([label, data], index) => {
            const color = colours[index];
            if (type === 'bar')
                return {
                    label,
                    data,
                    backgroundColor: color,
                    borderRadius: 2,
                    maxBarThickness: 32,
                };
            return {
                label,
                data,
                borderColor: color,
                borderWidth: 2,
                backgroundColor: `color-mix(in oklab, ${color} 10%, transparent)`,
                fill: index === 0,
                cubicInterpolationMode: 'monotone',
                pointRadius: 0,
            };
        });

        new Chart(canvas, {
            type,
            data: { labels, datasets },
            options: {
                ...options,
                interaction: { intersect: false, mode: 'index' },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: {
                            color: muted,
                            font,
                            maxTicksLimit: 5,
                            maxRotation: 0,
                        },
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: colour('--border') },
                        ticks: {
                            color: muted,
                            font,
                            precision: 0,
                            maxTicksLimit: 5,
                        },
                    },
                },
            },
        });
    });
}

if (dashboard) {
    Chart.register(ArcElement, BarController, BarElement, DoughnutController);
    document
        .querySelector('#dashboard-period')
        .addEventListener('change', ({ target }) =>
            target.form.requestSubmit(),
        );

    drawCharts();
    new MutationObserver(drawCharts).observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['data-theme'],
    });
}
