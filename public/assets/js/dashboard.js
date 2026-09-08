(function () {
    'use strict';

    var THEME = {};
    var charts = {};

    function brandColors() {
        var s = getComputedStyle(document.documentElement);
        return {
            primary: (s.getPropertyValue('--brand-primary') || '#6366f1').trim(),
            accent: (s.getPropertyValue('--brand-accent') || '#8b5cf6').trim(),
            green: '#22c55e',
            yellow: '#f59e0b',
            red: '#ef4444',
            blue: '#3b82f6',
            purple: '#a855f7',
            grid: (s.getPropertyValue('--border-color') || 'rgba(148,163,184,.15)').trim(),
            label: (s.getPropertyValue('--text-muted') || '#94a3b8').trim(),
        };
    }

    function animateValue(el) {
        var target = Number(el.getAttribute('data-count') || 0);
        var money = el.hasAttribute('data-money');
        var duration = 900;
        var startT = null;

        function step(t) {
            if (!startT) startT = t;
            var p = Math.min((t - startT) / duration, 1);
            var eased = 1 - Math.pow(1 - p, 3);
            var val = Math.round(target * eased);
            el.textContent = money ? shortMoney(val) : val.toLocaleString();
            if (p < 1) requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
    }

    function shortMoney(v) {
        if (v >= 1000000000) return (v / 1000000000).toFixed(1) + 'B';
        if (v >= 1000000) return (v / 1000000).toFixed(1) + 'M';
        if (v >= 10000) return (v / 1000).toFixed(1) + 'K';
        return v.toLocaleString();
    }

    function shrink(values, max) {
        if (values.length <= max) return values;
        var bucket = Math.ceil(values.length / max);
        var out = [];
        for (var i = 0; i < values.length; i += bucket) {
            var slice = values.slice(i, i + bucket);
            out.push(slice.reduce(function (a, b) { return a + b; }, 0) / slice.length);
        }
        return out;
    }

    function renderCharts(data) {
        var c = brandColors();
        var chartOpts = {
            chart: { type: 'area', toolbar: { show: false }, animations: { enabled: true, easing: 'easeinout', speed: 700, animateGradually: { enabled: true, delay: 80 } }, sparkline: { enabled: false }, foreColor: c.label },
            dataLabels: { enabled: false },
            stroke: { curve: 'smooth', width: 2.5 },
            grid: { borderColor: c.grid },
            xaxis: { categories: data.revenue.labels, labels: { rotate: -45 } },
            yaxis: { labels: { formatter: function (v) { return v >= 1000 ? (v / 1000).toFixed(1) + 'k' : v; } } },
            tooltip: { y: { formatter: function (v) { return shortMoney(Math.round(v)); } } },
            noData: { text: 'No revenue yet' },
        };

        charts.revenue = new ApexCharts(document.querySelector('#revenueChart'), Object.assign({}, chartOpts, {
            series: [
                { name: 'This period', data: data.revenue.current, color: c.primary },
                { name: 'Previous', data: data.revenue.previous, color: c.accent },
            ],
            fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.45, opacityTo: 0.04, stops: [0, 90, 100] } },
            legend: { show: false },
        }));
        charts.revenue.render();

        charts.signups = new ApexCharts(document.querySelector('#signupsChart'), Object.assign({}, chartOpts, {
            chart: { type: 'bar', height: '100%', animations: { enabled: true, speed: 700, animateGradually: { enabled: true } } },
            series: [{ name: 'Signups', data: data.signups.values, color: c.green }],
            plotOptions: { bar: { columnWidth: '55%', borderRadius: 3 } },
            xaxis: { categories: data.signups.labels.length > 30 ? [] : data.signups.labels, labels: { show: data.signups.labels.length <= 30 } },
            tooltip: { y: { formatter: function (v) { return v + ' signups'; } } },
        }));
        charts.signups.render();

        charts.methods = new ApexCharts(document.querySelector('#methodsChart'), Object.assign({}, chartOpts, {
            chart: { type: 'donut', animations: { enabled: true, speed: 600 } },
            series: data.methods.map(function (m) { return m.amount; }),
            labels: data.methods.map(function (m) { return m.name; }),
            legend: { position: 'bottom' },
            plotOptions: { pie: { donut: { size: '70%' } } },
            stroke: { width: 2 },
            dataLabels: { enabled: false },
            tooltip: { y: { formatter: function (v) { return shortMoney(Math.round(v)); } } },
            noData: { text: 'No method data' },
        }));
        charts.methods.render();

        charts.packages = new ApexCharts(document.querySelector('#packagesChart'), Object.assign({}, chartOpts, {
            chart: { type: 'bar', height: '100%' },
            series: [{ name: 'Active', data: data.packages.map(function (p) { return p.active; }), color: c.primary }],
            plotOptions: { bar: { horizontal: true, columnWidth: '55%', borderRadius: 3 } },
            xaxis: { categories: data.packages.length ? data.packages.map(function (p) { return p.name; }) : [] },
            tooltip: { y: { formatter: function (v) { return v + ' active'; } } },
            noData: { text: 'No packages' },
        }));
        charts.packages.render();

        if (data.network && data.network.throughput.present) {
            var chartEl = document.querySelector('#networkChart');
            if (chartEl) {
                chartEl.innerHTML = '';
                charts.network = new ApexCharts(chartEl, Object.assign({}, chartOpts, {
                    series: [
                        { name: 'Up (Mbps)', data: data.network.throughput.up, color: c.green },
                        { name: 'Down (Mbps)', data: data.network.throughput.down, color: c.blue },
                    ],
                    xaxis: { categories: data.network.throughput.labels },
                    yaxis: { labels: { formatter: function (v) { return v + 'M'; } } },
                }));
                charts.network.render();
            }
        }
    }

    function loadRange(range) {
        var url = '/dashboard/analytics/' + range;
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.ok) return;
                charts.revenue.updateSeries([
                    { data: data.revenue.current },
                    { data: data.revenue.previous },
                ]);
                charts.revenue.updateOptions({ xaxis: { categories: data.revenue.labels } });
                charts.signups.updateSeries([{ data: data.signups.values }]);
                charts.signups.updateOptions({ xaxis: { categories: data.signups.labels.length > 30 ? [] : data.signups.labels }, labels: { show: data.signups.labels.length <= 30 } });
                document.querySelector('#revenueSubtitle').textContent = data.revenue.total.toLocaleString() + ' over ' + range + ' days.';
                document.querySelector('#signupsTotal').textContent = data.signups.total + ' signups in period.';
            })
            .catch(function () { /* keep last range on transient errors */ });
    }

    function pollLive() {
        fetch('/dashboard/live', { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.ok) return;
                document.querySelector('#liveRevenue').textContent = shortMoney(Math.round(data.today_revenue));
                document.querySelector('#liveLatest').textContent = (data.recent && data.recent[0]) ? data.recent[0].subscriber + ' - ' + shortMoney(Math.round(data.recent[0].amount)) : 'No payments yet';
            })
            .catch(function () {});
    }

    function initRangeSwitch() {
        document.querySelectorAll('.range-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.querySelectorAll('.range-btn').forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');
                loadRange(btn.getAttribute('data-range'));
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.stat-value[data-count]').forEach(animateValue);
        window.dashboardData = window.dashboardData || { aggregate: {} };
        renderCharts(window.dashboardData.aggregate);
        initRangeSwitch();
        pollLive();
        setInterval(pollLive, 20000);
    });
}());