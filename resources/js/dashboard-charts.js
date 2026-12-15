import * as echarts from 'echarts/core';
import { BarChart, LineChart, PictorialBarChart, PieChart } from 'echarts/charts';
import { GridComponent, LegendComponent, TooltipComponent } from 'echarts/components';
import { CanvasRenderer } from 'echarts/renderers';

echarts.use([BarChart, LineChart, PictorialBarChart, PieChart, GridComponent, LegendComponent, TooltipComponent, CanvasRenderer]);

const BRASS = '#d4b06a';
const GREEN = '#34d399';
const MUTED = '#9c968b';
const PARCHMENT = '#f4f0e6';
const money = new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 });

const axis = () => ({
    axisLine: { show: false },
    axisTick: { show: false },
    axisLabel: { color: MUTED, fontSize: 11, fontFamily: 'Barlow, sans-serif' },
    splitLine: { lineStyle: { color: 'rgba(156,150,139,0.16)' } },
});

const standingCylinders = (values) => {
    const width = 22;
    const cap = 9;
    const tone = (value, alpha) => ({
        value: value > 0 ? value : null,
        itemStyle: { color: BRASS, opacity: alpha },
    });

    return [
        {
            type: 'pictorialBar',
            symbol: 'circle',
            symbolSize: [width, cap],
            symbolPosition: 'start',
            symbolOffset: [0, cap / 2],
            z: 1,
            silent: true,
            data: values.map((value) => tone(value, 0.55)),
        },
        {
            name: 'Facturación',
            type: 'bar',
            barWidth: width,
            barGap: '-100%',
            z: 2,
            data: values.map((value) => ({
                value,
                itemStyle: { color: BRASS, borderRadius: 0 },
            })),
        },
        {
            type: 'pictorialBar',
            symbol: 'circle',
            symbolSize: [width, cap],
            symbolPosition: 'end',
            symbolOffset: [0, -cap / 2],
            z: 3,
            silent: true,
            data: values.map((value) => tone(value, 1)),
        },
    ];
};

const charts = [];

const dispose = () => {
    charts.splice(0).forEach((chart) => {
        try {
            chart.dispose();
        } catch (error) {
            // El nodo ya no está en el DOM.
        }
    });
};

const mount = (el) => {
    const chart = echarts.init(el, null, { renderer: 'canvas' });
    charts.push(chart);
    return chart;
};

const empty = (el, text) => {
    el.replaceChildren();
    const note = document.createElement('p');
    note.className = 'flex h-full items-center text-sm text-mute';
    note.textContent = text;
    el.append(note);
};

const renderFlow = (el, payload) => {
    const chart = mount(el);
    chart.setOption({
        tooltip: { trigger: 'axis' },
        legend: {
            top: 0,
            itemWidth: 10,
            itemHeight: 8,
            textStyle: { color: MUTED, fontSize: 11, fontFamily: 'Barlow, sans-serif' },
            data: ['Recibidas', 'Entregadas'],
        },
        grid: { left: 8, right: 12, top: 36, bottom: 4, containLabel: true },
        xAxis: { type: 'category', data: payload.months, ...axis(), splitLine: { show: false } },
        yAxis: { type: 'value', minInterval: 1, ...axis() },
        series: [
            {
                name: 'Recibidas',
                type: 'line',
                smooth: true,
                showSymbol: true,
                symbolSize: 7,
                data: payload.received,
                itemStyle: { color: BRASS },
                lineStyle: { width: 2.5, color: BRASS },
                areaStyle: { color: BRASS, opacity: 0.08 },
            },
            {
                name: 'Entregadas',
                type: 'line',
                smooth: true,
                showSymbol: true,
                symbolSize: 7,
                data: payload.delivered,
                itemStyle: { color: GREEN },
                lineStyle: { width: 2.5, color: GREEN },
                areaStyle: { color: GREEN, opacity: 0.06 },
            },
        ],
    });
};

const renderRevenue = (el, payload) => {
    const chart = mount(el);
    chart.setOption({
        tooltip: {
            trigger: 'axis',
            valueFormatter: (value) => money.format(Number(value) || 0),
        },
        grid: { left: 8, right: 12, top: 28, bottom: 4, containLabel: true },
        xAxis: { type: 'category', data: payload.months, ...axis(), splitLine: { show: false } },
        yAxis: {
            type: 'value',
            ...axis(),
            axisLabel: {
                color: MUTED,
                fontSize: 11,
                formatter: (value) => (value >= 1000000 ? `${value / 1000000} M` : value >= 1000 ? `${value / 1000} mil` : value),
            },
        },
        series: standingCylinders(payload.revenue.map((value) => Number(value) || 0)),
    });
};

const renderProcedures = (el, payload) => {
    const items = Array.isArray(payload.procedures) ? payload.procedures : [];
    if (items.length === 0) {
        empty(el, 'Sin servicios registrados.');
        return;
    }

    const total = items.reduce((sum, item) => sum + Number(item.total || 0), 0);
    const chart = mount(el);
    chart.setOption({
        tooltip: {
            trigger: 'item',
            formatter: (item) => `${item.name}<br>${item.value} · ${item.percent}%`,
        },
        title: {
            text: String(total),
            subtext: 'servicios',
            left: 'center',
            top: '38%',
            textStyle: { color: PARCHMENT, fontSize: 26, fontWeight: 600, fontFamily: 'Oswald, sans-serif' },
            subtextStyle: { color: MUTED, fontSize: 11, fontFamily: 'Barlow, sans-serif' },
        },
        series: [
            {
                type: 'pie',
                radius: ['58%', '80%'],
                padAngle: items.length > 1 ? 2 : 0,
                avoidLabelOverlap: true,
                label: { show: false },
                itemStyle: { borderRadius: 5, borderColor: '#1a1d25', borderWidth: 2 },
                data: items.map((item) => ({
                    name: item.label,
                    value: Number(item.total || 0),
                    itemStyle: { color: item.color || BRASS },
                })),
            },
        ],
    });
};

export function bootDashboard() {
    const root = document.getElementById('ft-dashboard');
    dispose();
    if (!root?.dataset.payload) {
        return;
    }

    let payload;
    try {
        payload = JSON.parse(root.dataset.payload);
    } catch (error) {
        return;
    }

    const flow = document.getElementById('db-flow');
    const revenue = document.getElementById('db-revenue');
    const procedures = document.getElementById('db-procedures');

    [flow, revenue, procedures].forEach((el) => {
        if (el) {
            el.dataset.ftChart = '1';
            el.replaceChildren();
        }
    });

    if (flow) {
        renderFlow(flow, payload);
    }
    if (revenue) {
        renderRevenue(revenue, payload);
    }
    if (procedures) {
        renderProcedures(procedures, payload);
    }

    requestAnimationFrame(() => {
        charts.forEach((chart) => chart.resize());
    });
}

let hooked = false;

const listen = () => {
    bootDashboard();
    if (hooked || !window.Livewire) {
        return;
    }
    hooked = true;
    window.Livewire.hook('commit', ({ succeed }) => {
        succeed(() => bootDashboard());
    });
    window.addEventListener('resize', () => {
        charts.forEach((chart) => chart.resize());
    });
};

document.addEventListener('livewire:initialized', listen);
if (window.Livewire) {
    listen();
}
