import {
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, LineController, LineElement, PointElement, Tooltip, Legend);

/* Warna dibaca dari token CSS yang sudah di-resolve, jadi ikut mode terang/gelap. */
function token(name) {
    const probe = document.createElement('span');
    probe.style.color = `var(--color-${name})`;
    probe.style.display = 'none';
    document.body.appendChild(probe);
    const value = getComputedStyle(probe).color;
    probe.remove();
    return value;
}

function palette() {
    return {
        pine: token('pine'),
        moss: token('moss'),
        sage: token('sage'),
        blaze: token('blaze-ink'),
        dusk: token('dusk'),
        amber: token('amber'),
        grid: token('line'),
        muted: token('muted'),
        paper: token('paper'),
    };
}

let C = palette();

function applyDefaults() {
    Chart.defaults.font.family = "'Archivo Variable', system-ui, sans-serif";
    Chart.defaults.font.size = 13;
    Chart.defaults.color = C.muted;
    Chart.defaults.borderColor = C.grid;
    Chart.defaults.plugins.legend.labels.boxWidth = 12;
    Chart.defaults.plugins.tooltip.backgroundColor = C.pine;
    Chart.defaults.plugins.tooltip.titleColor = C.paper;
    Chart.defaults.plugins.tooltip.bodyColor = C.paper;
    Chart.defaults.animation = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 400 };
}

const rupiah = (n) => 'Rp' + Math.round(n).toLocaleString('id-ID');
const scale = (extra = {}) => ({
    grid: { color: C.grid },
    border: { display: false },
    ...extra,
});

function rentals(el, d) {
    return new Chart(el, {
        data: {
            labels: d.labels,
            datasets: [
                { type: 'bar', label: 'Penyewaan', data: d.rentals, backgroundColor: C.moss, borderRadius: 6, yAxisID: 'y' },
                { type: 'line', label: 'Pendapatan sewa', data: d.revenue, borderColor: C.dusk, backgroundColor: C.dusk, tension: 0.3, pointRadius: 3, yAxisID: 'y1' },
            ],
        },
        options: {
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            scales: {
                x: scale({ grid: { display: false } }),
                y: scale({ beginAtZero: true, ticks: { precision: 0 }, title: { display: true, text: 'Booking' } }),
                y1: scale({ beginAtZero: true, position: 'right', grid: { display: false }, ticks: { callback: (v) => rupiah(v / 1000) + 'rb' } }),
            },
            plugins: { tooltip: { callbacks: { label: (c) => (c.dataset.yAxisID === 'y1' ? `${c.dataset.label}: ${rupiah(c.raw)}` : `${c.dataset.label}: ${c.raw}`) } } },
        },
    });
}

function cancellations(el, d) {
    return new Chart(el, {
        type: 'bar',
        data: {
            labels: d.labels,
            datasets: [
                { label: 'Disetujui', data: d.approved, backgroundColor: C.blaze, borderRadius: 4 },
                { label: 'Ditolak', data: d.rejected, backgroundColor: C.dusk, borderRadius: 2 },
                { label: 'Menunggu', data: d.pending, backgroundColor: C.amber, borderRadius: 2 },
            ],
        },
        options: {
            maintainAspectRatio: false,
            scales: { x: scale({ stacked: true, grid: { display: false } }), y: scale({ stacked: true, beginAtZero: true, ticks: { precision: 0 } }) },
        },
    });
}

function utilization(el, d) {
    return new Chart(el, {
        type: 'bar',
        data: {
            labels: d.map((r) => r.name),
            datasets: [{ label: 'Pemakaian stok', data: d.map((r) => r.percent), backgroundColor: d.map((r) => (r.percent >= 70 ? C.blaze : C.moss)), borderRadius: 2 }],
        },
        options: {
            indexAxis: 'y',
            maintainAspectRatio: false,
            scales: { x: scale({ beginAtZero: true, max: 100, ticks: { callback: (v) => v + '%' } }), y: scale({ grid: { display: false } }) },
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => `${c.raw}% (${d[c.dataIndex].unit_days} dari ${d[c.dataIndex].capacity} unit-hari)` } } },
        },
    });
}

const data = JSON.parse(document.getElementById('report-data').textContent);
let charts = [];

function render() {
    charts.forEach((chart) => chart.destroy());
    C = palette();
    applyDefaults();
    charts = [
        rentals(document.getElementById('chart-rentals'), data),
        cancellations(document.getElementById('chart-cancellations'), data),
        utilization(document.getElementById('chart-utilization'), data.utilization),
    ];
}

render();
window.addEventListener('bewild:colorscheme', render);
