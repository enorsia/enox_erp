import {
    Chart,
    CategoryScale, LinearScale,
    BarElement, LineElement, PointElement, ArcElement,
    Tooltip, Legend, Filler,
    BarController, LineController, DoughnutController,
} from 'chart.js';

Chart.register(
    CategoryScale, LinearScale,
    BarElement, LineElement, PointElement, ArcElement,
    Tooltip, Legend, Filler,
    BarController, LineController, DoughnutController
);

const D = window.accountingDashboardData || {};

Chart.defaults.font.family = "'DM Sans', ui-sans-serif, system-ui, sans-serif";
const isDark = () => document.documentElement.classList.contains('dark');
const gridClr = () => isDark() ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.06)';
const tickClr = () => isDark() ? '#94a3b8' : '#64748b';
const tipStyle = () => ({
    backgroundColor: isDark() ? '#1e293b' : '#fff',
    titleColor: isDark() ? '#f1f5f9' : '#1e293b',
    bodyColor: isDark() ? '#94a3b8' : '#64748b',
    borderColor: isDark() ? '#334155' : '#e2e8f0',
    borderWidth: 1, padding: 10, cornerRadius: 8,
    displayColors: true, boxPadding: 4,
});

const PALETTE = ['#1D9E75', '#3b82f6', '#f59e0b', '#8b5cf6', '#06b6d4', '#f43f5e', '#64748b', '#84cc16'];

const money = (value) => '£' + Number(value || 0).toLocaleString('en-GB', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const compactMoney = (value) => {
    const amount = Number(value || 0);
    const abs = Math.abs(amount);
    if (abs >= 1000000) return '£' + (amount / 1000000).toFixed(1) + 'M';
    if (abs >= 1000) return '£' + Math.round(amount / 1000) + 'k';
    return '£' + amount.toLocaleString('en-GB');
};

function ctx(id) {
    const el = document.getElementById(id);
    return el ? el.getContext('2d') : null;
}

const noDataPlugin = (msg = 'No data for the selected period') => ({
    id: 'noData',
    afterDraw(chart) {
        const hasData = chart.data.datasets.some((dataset) => dataset.data && dataset.data.some((value) => value !== 0 && value !== null));
        if (hasData) return;
        const { ctx: c, chartArea } = chart;
        if (!chartArea) return;
        c.save();
        c.textAlign = 'center';
        c.textBaseline = 'middle';
        c.fillStyle = isDark() ? '#475569' : '#94a3b8';
        c.font = '13px DM Sans, sans-serif';
        c.fillText(msg, (chartArea.left + chartArea.right) / 2, (chartArea.top + chartArea.bottom) / 2);
        c.restore();
    },
});

const trendCtx = ctx('accDashTrendChart');
if (trendCtx) {
    const { labels = [], values = [] } = D.trend || {};
    const xTickLimit = labels.length > 20 ? 6 : labels.length > 12 ? 8 : labels.length > 8 ? 10 : undefined;
    new Chart(trendCtx, {
        type: 'line',
        plugins: [noDataPlugin()],
        data: {
            labels,
            datasets: [{
                label: 'Spend',
                data: values,
                borderColor: '#1D9E75',
                backgroundColor: 'rgba(29,158,117,0.12)',
                pointBackgroundColor: '#1D9E75',
                pointRadius: labels.length > 40 ? 0 : 3,
                tension: 0.35,
                fill: true,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    ...tipStyle(),
                    callbacks: { label: (item) => money(item.parsed.y) },
                },
            },
            scales: {
                x: {
                    grid: { color: gridClr() },
                    ticks: {
                        color: tickClr(),
                        maxRotation: 0,
                        autoSkip: true,
                        ...(xTickLimit ? { maxTicksLimit: xTickLimit } : {}),
                    },
                },
                y: {
                    grid: { color: gridClr() },
                    beginAtZero: true,
                    grace: '5%',
                    ticks: {
                        color: tickClr(),
                        maxTicksLimit: 5,
                        callback: (value) => compactMoney(value),
                    },
                },
            },
        },
    });
}

const mixCtx = ctx('accDashMixChart');
if (mixCtx) {
    const { labels = [], values = [] } = D.mix || {};
    const mixWrap = mixCtx.canvas.closest('.acc-dash-chart');
    if (mixWrap && labels.length > 4) {
        mixWrap.style.height = `${Math.max(mixWrap.clientHeight, 176 + labels.length * 24)}px`;
    }
    new Chart(mixCtx, {
        type: 'doughnut',
        plugins: [noDataPlugin()],
        data: {
            labels,
            datasets: [{
                data: values,
                backgroundColor: labels.map((_, index) => PALETTE[index % PALETTE.length]),
                borderWidth: 0,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '68%',
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 10, padding: 10, color: tickClr() } },
                tooltip: {
                    ...tipStyle(),
                    callbacks: { label: (item) => `${item.label}: ${money(item.parsed)}` },
                },
            },
        },
    });
}
