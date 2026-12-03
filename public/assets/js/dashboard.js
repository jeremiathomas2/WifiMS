(function () {
    'use strict';

    var initial = window.dashboardData || {};
    var state = {
        aggregate: initial.aggregate || {},
        endpoints: initial.endpoints || {},
        charts: {},
        controller: null,
        currency: (initial.aggregate && initial.aggregate.meta && initial.aggregate.meta.currency) || 'TZS',
        chartType: localStorage.getItem('dashboard-chart-type') || 'area',
        compare: true,
        detailDataset: 'packages',
        detailSearch: '',
        detailSort: 'revenue:desc',
        detailPage: 1,
        detailPerPage: 8,
        lastParams: null,
        liveTimer: null,
        themeObserver: null,
        watchThemeTimer: null
    };

    function $(selector) {
        return document.querySelector(selector);
    }

    function $all(selector) {
        return Array.prototype.slice.call(document.querySelectorAll(selector));
    }

    function reducedMotion() {
        return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    function cssVar(name, fallback) {
        var value = getComputedStyle(document.documentElement).getPropertyValue(name);
        return (value || fallback || '').trim();
    }

    function colors() {
        return {
            primary: cssVar('--brand-primary', '#3b82f6'),
            secondary: cssVar('--brand-secondary', '#06b6d4'),
            accent: cssVar('--brand-accent', '#8b5cf6'),
            green: cssVar('--green', '#22c55e'),
            yellow: cssVar('--yellow', '#f59e0b'),
            red: cssVar('--red', '#ef4444'),
            blue: cssVar('--blue', '#3b82f6'),
            text: cssVar('--text-muted', '#94a3b8'),
            textPrimary: cssVar('--text-primary', '#f1f5f9'),
            grid: cssVar('--border-color', 'rgba(148,163,184,.15)'),
            card: cssVar('--card-bg', '#161b27')
        };
    }

    function isDark() {
        return document.documentElement.getAttribute('data-theme') !== 'light';
    }

    function compactNumber(value) {
        value = Number(value || 0);
        if (Math.abs(value) >= 1000000) return (value / 1000000).toFixed(1).replace(/\.0$/, '') + 'M';
        if (Math.abs(value) >= 1000) return (value / 1000).toFixed(0) + 'K';
        return String(Math.round(value));
    }

    function formatCurrency(value, short) {
        value = Number(value || 0);
        var amount = short ? compactNumber(value) : new Intl.NumberFormat(undefined, { maximumFractionDigits: 0 }).format(value);
        return state.currency + ' ' + amount;
    }

    function formatValue(value, format) {
        if (format === 'currency') return formatCurrency(value, true);
        if (format === 'percent') return Number(value || 0).toFixed(1) + '%';
        return new Intl.NumberFormat().format(Math.round(Number(value || 0)));
    }

    function formatChange(kpi) {
        if (kpi.change === null) {
            return Number(kpi.value) > 0 ? 'New in this period' : 'No activity yet';
        }

        return (kpi.change > 0 ? '+' : '') + Number(kpi.change).toFixed(1) + '% vs previous';
    }

    function escapeHtml(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function chartBaseOptions(height) {
        return {
            chart: {
                height: height || 280,
                toolbar: { show: false },
                fontFamily: 'Fredoka, sans-serif',
                foreColor: colors().text,
                animations: {
                    enabled: !reducedMotion(),
                    speed: reducedMotion() ? 0 : 500,
                    dynamicAnimation: { enabled: !reducedMotion(), speed: 350 }
                }
            },
            dataLabels: { enabled: false },
            grid: { borderColor: colors().grid, strokeDashArray: 4, padding: { left: 8, right: 8 } },
            tooltip: { theme: isDark() ? 'dark' : 'light' },
            noData: { text: 'No data for this period', align: 'center', verticalAlign: 'middle', style: { color: colors().text } }
        };
    }

    function destroyChart(key) {
        if (state.charts[key]) {
            try { state.charts[key].instance.destroy(); } catch (error) {}
            delete state.charts[key];
        }
    }

    function renderChart(key, selector, options, type) {
        var element = $(selector);
        if (!element) return null;
        if (!window.ApexCharts) {
            element.innerHTML = '<div class="chart-empty-state"><i class="fas fa-triangle-exclamation"></i><p>Chart library unavailable.</p></div>';
            return null;
        }

        if (state.charts[key] && state.charts[key].type === type) {
            state.charts[key].instance.updateOptions(options, true, true);
            return state.charts[key].instance;
        }

        destroyChart(key);
        element.innerHTML = '';
        var instance = new ApexCharts(element, options);
        instance.render();
        state.charts[key] = { instance: instance, type: type };
        return instance;
    }

    function emptyChart(selector, message) {
        var element = $(selector);
        if (!element) return;
        element.innerHTML = '<div class="chart-empty-state"><i class="fas fa-chart-simple"></i><p>' + escapeHtml(message) + '</p></div>';
    }

    function hasAny(values) {
        return (values || []).some(function (value) { return Number(value) > 0; });
    }

    function animateKpi(element, target, format) {
        if (!element) return;

        var start = Number(element.getAttribute('data-raw') || 0);
        target = Number(target || 0);

        if (reducedMotion() || start === target) {
            element.setAttribute('data-raw', String(target));
            element.textContent = formatValue(target, format);
            return;
        }

        var started = null;
        var duration = 500;

        function tick(timestamp) {
            if (started === null) started = timestamp;
            var progress = Math.min((timestamp - started) / duration, 1);
            var eased = 1 - Math.pow(1 - progress, 3);
            var current = start + ((target - start) * eased);
            element.textContent = formatValue(current, format);
            if (progress < 1) {
                window.requestAnimationFrame(tick);
            } else {
                element.setAttribute('data-raw', String(target));
                element.textContent = formatValue(target, format);
            }
        }

        window.requestAnimationFrame(tick);
    }

    function renderKpis(aggregate) {
        Object.keys(aggregate.kpis || {}).forEach(function (key) {
            var kpi = aggregate.kpis[key];
            var valueEl = $('[data-kpi-value="' + key + '"]');
            var changeEl = $('[data-kpi-change="' + key + '"]');
            var card = $('[data-kpi-card="' + key + '"]');

            if (valueEl) animateKpi(valueEl, kpi.value, kpi.format);
            if (changeEl) {
                changeEl.textContent = formatChange(kpi);
                changeEl.classList.toggle('is-positive', kpi.trend === 'up');
                changeEl.classList.toggle('is-negative', kpi.trend === 'down');
            }
            if (card) {
                card.setAttribute('title', formatValue(kpi.previous, kpi.format) + ' in the previous period');
            }

            renderSparkline(key, kpi.sparkline || [], kpi.format);
        });
    }

    function renderSparkline(key, values, format) {
        var element = $('[data-kpi-spark="' + key + '"]');
        if (!element) return;

        if (!values.some(function (value) { return Number(value) !== 0; })) {
            destroyChart('spark-' + key);
            element.innerHTML = '<span class="kpi-spark-empty">No trend data</span>';
            return;
        }

        var options = {
            chart: {
                type: 'area',
                sparkline: { enabled: true },
                height: 36,
                animations: { enabled: !reducedMotion(), speed: 350 }
            },
            series: [{ name: 'Trend', data: values }],
            colors: [key === 'success_rate' ? colors().yellow : key === 'revenue' ? colors().green : colors().primary],
            stroke: { curve: 'smooth', width: 2 },
            fill: { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0.02 } },
            tooltip: { enabled: true, x: { show: false }, y: { formatter: function (value) { return formatValue(value, format); } } },
            dataLabels: { enabled: false }
        };

        renderChart('spark-' + key, '[data-kpi-spark="' + key + '"]', options, 'sparkline');
    }

    function revenueOptions(aggregate) {
        var c = colors();
        var current = aggregate.revenue.current || [];
        var previous = aggregate.revenue.previous || [];
        var type = state.chartType;
        var series = [{ name: 'This period', data: current }];

        if (state.compare) {
            series.push({ name: 'Previous period', data: previous });
        }

        var options = chartBaseOptions(330);
        options.chart.type = type;
        options.series = series;
        options.labels = aggregate.revenue.labels || [];
        options.colors = [c.primary, c.accent];
        options.stroke = { curve: 'smooth', width: type === 'bar' ? 0 : 3 };
        options.fill = type === 'area'
            ? { type: 'gradient', gradient: { shadeIntensity: 0.25, opacityFrom: 0.35, opacityTo: 0.03 } }
            : { type: 'solid', opacity: type === 'bar' ? 0.85 : 1 };
        options.xaxis = {
            categories: aggregate.revenue.labels || [],
            labels: { rotate: 0, hideOverlappingLabels: true, style: { colors: c.text, fontSize: '11px' } },
            axisBorder: { show: false },
            axisTicks: { show: false }
        };
        options.yaxis = {
            labels: { formatter: function (value) { return formatCurrency(value, true); }, style: { colors: c.text } }
        };
        options.legend = { show: true, position: 'top', horizontalAlign: 'right', labels: { colors: c.text }, markers: { size: 5 } };
        options.tooltip = {
            theme: isDark() ? 'dark' : 'light',
            y: { formatter: function (value) { return formatCurrency(value, false); } }
        };

        return options;
    }

    function signupOptions(aggregate) {
        var c = colors();
        var series = [{ name: 'New subscribers', data: aggregate.signups.values || [] }];

        if (state.compare) {
            series.push({ name: 'Previous period', data: aggregate.signups.previous || [] });
        }

        var options = chartBaseOptions(250);
        options.chart.type = 'area';
        options.series = series;
        options.labels = aggregate.signups.labels || [];
        options.colors = [c.accent, c.secondary];
        options.stroke = { curve: 'smooth', width: 2.5 };
        options.fill = { type: 'gradient', gradient: { opacityFrom: 0.3, opacityTo: 0.02 } };
        options.xaxis = {
            categories: aggregate.signups.labels || [],
            labels: { rotate: 0, style: { colors: c.text, fontSize: '10px' } },
            axisBorder: { show: false },
            axisTicks: { show: false }
        };
        options.yaxis = { labels: { style: { colors: c.text } }, min: 0, forceNiceScale: true };
        options.legend = { show: false };
        options.tooltip = { theme: isDark() ? 'dark' : 'light', y: { formatter: function (value) { return value + ' subscribers'; } } };

        return options;
    }

    function statusOptions(aggregate) {
        var c = colors();
        var status = aggregate.distributions.payment_status;
        var options = chartBaseOptions(250);
        options.chart.type = 'donut';
        options.series = status.values || [];
        options.labels = status.labels || [];
        options.colors = [c.green, c.yellow, c.red, c.accent];
        options.stroke = { width: 2, colors: [c.card] };
        options.plotOptions = { pie: { donut: { size: '68%', labels: { show: true, total: { show: true, label: 'Attempts', formatter: function () { return String(status.total || 0); }, color: c.textPrimary }, value: { color: c.textPrimary, fontFamily: 'Fredoka' } } } } };
        options.legend = { position: 'bottom', labels: { colors: c.text }, markers: { size: 5 } };
        options.tooltip = { theme: isDark() ? 'dark' : 'light', y: { formatter: function (value) { return value + ' payments'; } } };
        options.chart.events = {
            dataPointSelection: function (event, context, config) {
                var label = (status.labels || [])[config.dataPointIndex] || '';
                var select = $('#statusFilter');
                if (select) {
                    select.value = label.toLowerCase();
                    fetchAnalytics();
                }
            }
        };

        return options;
    }

    function methodOptions(aggregate) {
        var c = colors();
        var methods = aggregate.methods || [];
        var options = chartBaseOptions(250);
        options.chart.type = 'donut';
        options.series = methods.map(function (method) { return method.amount; });
        options.labels = methods.map(function (method) { return method.name; });
        options.colors = [c.primary, c.green, c.yellow, c.accent, c.secondary, c.red];
        options.stroke = { width: 2, colors: [c.card] };
        options.plotOptions = { pie: { donut: { size: '68%', labels: { show: true, total: { show: true, label: 'Collected', formatter: function () { return formatCurrency(methods.reduce(function (sum, method) { return sum + Number(method.amount || 0); }, 0), true); }, color: c.textPrimary }, value: { color: c.textPrimary } } } } };
        options.legend = { position: 'bottom', labels: { colors: c.text }, markers: { size: 5 } };
        options.tooltip = { theme: isDark() ? 'dark' : 'light', y: { formatter: function (value) { return formatCurrency(value, false); } } };

        return options;
    }

    function packageOptions(aggregate) {
        var c = colors();
        var packages = aggregate.packages || [];
        var options = chartBaseOptions(250);
        options.chart.type = 'bar';
        options.series = [{ name: 'Active subscriptions', data: packages.map(function (item) { return item.active; }) }];
        options.labels = packages.map(function (item) { return item.name; });
        options.colors = [c.primary];
        options.plotOptions = { bar: { horizontal: true, borderRadius: 5, barHeight: '55%' } };
        options.xaxis = { categories: packages.map(function (item) { return item.name; }), labels: { style: { colors: c.text, fontSize: '10px' } } };
        options.yaxis = { labels: { style: { colors: c.text, fontSize: '10px' } } };
        options.legend = { show: false };
        options.tooltip = { theme: isDark() ? 'dark' : 'light', y: { formatter: function (value) { return value + ' active'; } } };
        options.chart.events = {
            dataPointSelection: function (event, context, config) {
                var item = packages[config.dataPointIndex];
                var select = $('#packageFilter');
                if (item && item.id && select) {
                    select.value = String(item.id);
                    fetchAnalytics();
                }
            }
        };

        return options;
    }

    function heatmapOptions(aggregate) {
        var c = colors();
        var heatmap = aggregate.heatmap;
        var options = chartBaseOptions(300);
        options.chart.type = 'heatmap';
        options.series = heatmap.series || [];
        options.colors = [c.primary];
        options.plotOptions = {
            heatmap: {
                radius: 3,
                enableShades: true,
                shadeIntensity: 0.55,
                colorScale: {
                    ranges: [
                        { from: 0, to: 0, color: 'rgba(148,163,184,0.08)', name: 'No activity' },
                        { from: 1, to: Math.max(1, Math.ceil((heatmap.max || 1) * 0.35)), color: colors().secondary, name: 'Low' },
                        { from: Math.max(2, Math.floor((heatmap.max || 1) * 0.35) + 1), to: Math.max(2, Math.ceil((heatmap.max || 1) * 0.7)), color: colors().primary, name: 'Medium' },
                        { from: Math.max(3, Math.floor((heatmap.max || 1) * 0.7) + 1), to: Math.max(3, heatmap.max || 1), color: colors().accent, name: 'High' }
                    ]
                }
            }
        };
        options.dataLabels = { enabled: false };
        options.xaxis = {
            categories: heatmap.labels || [],
            labels: { style: { colors: c.text, fontSize: '9px' } },
            axisBorder: { show: false },
            axisTicks: { show: false }
        };
        options.yaxis = { labels: { style: { colors: c.text, fontSize: '10px' } } };
        options.legend = { show: false };
        options.tooltip = { theme: isDark() ? 'dark' : 'light', y: { formatter: function (value) { return value + ' payments'; } } };

        return options;
    }

    function renderCharts(aggregate) {
        var revenueHasData = hasAny(aggregate.revenue.current) || (state.compare && hasAny(aggregate.revenue.previous));
        if (revenueHasData) {
            renderChart('revenue', '#revenueChart', revenueOptions(aggregate), state.chartType);
        } else {
            destroyChart('revenue');
            emptyChart('#revenueChart', 'No revenue recorded for this period.');
        }

        if (hasAny(aggregate.signups.values)) {
            renderChart('signups', '#signupsChart', signupOptions(aggregate), 'area');
        } else {
            destroyChart('signups');
            emptyChart('#signupsChart', 'No new subscribers in this period.');
        }

        var status = aggregate.distributions.payment_status;
        if (status.total > 0) {
            renderChart('paymentStatus', '#paymentStatusChart', statusOptions(aggregate), 'donut');
        } else {
            destroyChart('paymentStatus');
            emptyChart('#paymentStatusChart', 'No payment attempts in this period.');
        }

        if ((aggregate.methods || []).length > 0) {
            renderChart('methods', '#methodsChart', methodOptions(aggregate), 'donut');
        } else {
            destroyChart('methods');
            emptyChart('#methodsChart', 'No payment channel data in this period.');
        }

        if ((aggregate.packages || []).length > 0) {
            renderChart('packages', '#packagesChart', packageOptions(aggregate), 'bar');
        } else {
            destroyChart('packages');
            emptyChart('#packagesChart', 'No package subscriptions yet.');
        }

        if (aggregate.heatmap && aggregate.heatmap.max > 0) {
            renderChart('heatmap', '#activityHeatmap', heatmapOptions(aggregate), 'heatmap');
        } else {
            destroyChart('heatmap');
            emptyChart('#activityHeatmap', 'No payment activity to map yet.');
        }
    }

    function renderInsights(aggregate) {
        var list = $('#insightsList');
        if (!list) return;
        list.innerHTML = '';

        (aggregate.insights || []).forEach(function (insight) {
            var row = document.createElement('div');
            row.className = 'insight-row ' + (insight.tone || 'neutral');
            row.innerHTML = '<div class="insight-icon"><i class="fas ' + escapeHtml(insight.icon || 'fa-chart-line') + '"></i></div>' +
                '<div><div class="insight-label">' + escapeHtml(insight.label) + '</div>' +
                '<div class="insight-value">' + escapeHtml(insight.value) + '</div>' +
                '<div class="insight-detail">' + escapeHtml(insight.detail) + '</div></div>';
            list.appendChild(row);
        });
    }

    function renderMeta(aggregate) {
        var label = $('#periodLabel');
        var comparison = $('#comparisonLabel');
        var trendSubtitle = $('#trendSubtitle');
        if (aggregate.meta.currency) state.currency = aggregate.meta.currency;
        if (label) label.textContent = aggregate.meta.label;
        if (comparison) comparison.textContent = 'Compared with ' + aggregate.meta.previous_label;
        if (trendSubtitle) trendSubtitle.textContent = aggregate.meta.label + ' · current vs previous period';
        var preset = $('#presetFilter');
        if (preset) preset.value = aggregate.meta.preset;
        $all('.analytics-custom-dates').forEach(function (element) {
            element.classList.toggle('is-hidden', aggregate.meta.preset !== 'custom');
        });
        $all('[data-expiring]').forEach(function (element) {
            var key = element.getAttribute('data-expiring');
            if (aggregate.expiring && aggregate.expiring[key] !== undefined) {
                element.textContent = aggregate.expiring[key];
            }
        });
    }

    function detailRows() {
        var rows = (state.aggregate.tables && state.aggregate.tables[state.detailDataset]) || [];
        var search = state.detailSearch.trim().toLowerCase();
        if (search) {
            rows = rows.filter(function (row) { return String(row.name || '').toLowerCase().indexOf(search) !== -1; });
        }

        var parts = state.detailSort.split(':');
        var field = parts[0];
        var direction = parts[1] === 'asc' ? 1 : -1;
        rows = rows.slice().sort(function (a, b) {
            var left = a[field];
            var right = b[field];
            if (field === 'name') return String(left).localeCompare(String(right)) * direction;
            if (left === null || left === undefined) left = -1;
            if (right === null || right === undefined) right = -1;
            return (Number(left) - Number(right)) * direction;
        });

        return rows;
    }

    function renderDetail() {
        var body = $('#detailTableBody');
        var heading = $('[data-detail-heading="name"]');
        if (!body) return;

        if (heading) heading.textContent = state.detailDataset === 'branches' ? 'Branch' : 'Package';
        $all('[data-dataset]').forEach(function (button) {
            button.classList.toggle('active', button.getAttribute('data-dataset') === state.detailDataset);
        });

        var rows = detailRows();
        var pages = Math.max(1, Math.ceil(rows.length / state.detailPerPage));
        state.detailPage = Math.min(Math.max(1, state.detailPage), pages);
        var start = (state.detailPage - 1) * state.detailPerPage;
        var visible = rows.slice(start, start + state.detailPerPage);

        body.innerHTML = '';
        if (!visible.length) {
            body.innerHTML = '<tr><td colspan="7" class="table-empty">No matching analytics records.</td></tr>';
        } else {
            visible.forEach(function (row) {
                var growth = row.growth === null || row.growth === undefined
                    ? '<span class="text-muted">New</span>'
                    : '<span class="' + (row.growth < 0 ? 'text-negative' : 'text-positive') + '">' + (row.growth > 0 ? '+' : '') + Number(row.growth).toFixed(1) + '%</span>';
                var tr = document.createElement('tr');
                tr.innerHTML = '<td>' + escapeHtml(row.name) + '</td>' +
                    '<td>' + Number(row.subscribers || 0).toLocaleString() + '</td>' +
                    '<td>' + Number(row.active || 0).toLocaleString() + '</td>' +
                    '<td>' + formatCurrency(row.revenue) + '</td>' +
                    '<td>' + Number(row.transactions || 0).toLocaleString() + '</td>' +
                    '<td>' + Number(row.share || 0).toFixed(1) + '%</td>' +
                    '<td>' + growth + '</td>';
                body.appendChild(tr);
            });
        }

        var summary = $('#detailSummary');
        if (summary) {
            summary.textContent = rows.length + ' ' + (state.detailDataset === 'branches' ? 'branch' : 'package') + (rows.length === 1 ? '' : 's') + ' · page ' + state.detailPage + ' of ' + pages;
        }

        var pagination = $('#detailPagination');
        if (pagination) {
            pagination.innerHTML = '';
            var previous = document.createElement('button');
            previous.type = 'button';
            previous.className = 'btn btn-secondary btn-sm';
            previous.textContent = 'Previous';
            previous.disabled = state.detailPage <= 1;
            previous.addEventListener('click', function () { state.detailPage -= 1; renderDetail(); });
            pagination.appendChild(previous);

            for (var page = 1; page <= pages; page++) {
                (function (pageNumber) {
                    var button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'btn btn-sm ' + (pageNumber === state.detailPage ? 'btn-primary' : 'btn-secondary');
                    button.textContent = String(pageNumber);
                    button.addEventListener('click', function () { state.detailPage = pageNumber; renderDetail(); });
                    pagination.appendChild(button);
                }(page));
            }

            var next = document.createElement('button');
            next.type = 'button';
            next.className = 'btn btn-secondary btn-sm';
            next.textContent = 'Next';
            next.disabled = state.detailPage >= pages;
            next.addEventListener('click', function () { state.detailPage += 1; renderDetail(); });
            pagination.appendChild(next);
        }
    }

    function updateExportLink() {
        var link = $('#exportLink');
        if (!link) return;
        var params = buildParams();
        params.set('dataset', state.detailDataset);
        link.href = state.endpoints.export + '?' + params.toString();
    }

    function renderAll(aggregate) {
        state.aggregate = aggregate;
        renderMeta(aggregate);
        renderKpis(aggregate);
        renderInsights(aggregate);
        renderCharts(aggregate);
        renderDetail();
        updateExportLink();
        if (window.Toast) {
            // Toast is used only for explicit actions; renders remain quiet.
        }
    }

    function buildParams(includeRefresh) {
        var form = $('#analyticsFilters');
        var params = new URLSearchParams();
        if (!form) return params;

        var preset = $('#presetFilter');
        params.set('preset', preset ? preset.value : 'last_30_days');
        if (preset && preset.value === 'custom') {
            var from = $('#fromFilter');
            var to = $('#toFilter');
            if (from && from.value) params.set('from', from.value);
            if (to && to.value) params.set('to', to.value);
        }

        ['branchFilter', 'packageFilter', 'methodFilter', 'statusFilter'].forEach(function (id) {
            var input = document.getElementById(id);
            if (input && input.value) {
                params.set(input.name, input.value);
            }
        });

        if (includeRefresh) params.set('refresh', '1');
        return params;
    }

    function setLoading(loading) {
        $all('.chart-card, .insights-card').forEach(function (card) {
            card.classList.toggle('is-loading', loading);
        });
        var refresh = $('#refreshAnalytics');
        if (refresh) {
            refresh.disabled = loading;
            refresh.classList.toggle('is-loading', loading);
        }
    }

    function showError(message) {
        if (window.Toast) {
            window.Toast.error('Analytics could not be refreshed', message);
        } else {
            $all('.chart-card').forEach(function (card) {
                card.classList.add('has-error');
            });
        }
    }

    function fetchAnalytics(options) {
        options = options || {};
        var params = buildParams(Boolean(options.refresh));
        var preset = params.get('preset');
        if (preset === 'custom' && (!params.get('from') || !params.get('to'))) {
            if (window.Toast) window.Toast.warning('Choose a date range', 'Select both dates for the custom period.');
            return;
        }

        if (state.controller) state.controller.abort();
        state.controller = new AbortController();
        state.lastParams = params;
        setLoading(true);

        fetch(state.endpoints.analytics + '?' + params.toString(), {
            method: 'GET',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            signal: state.controller.signal
        })
            .then(function (response) {
                if (!response.ok) {
                    return response.json().catch(function () { return {}; }).then(function (body) {
                        throw new Error(body.message || ('Request failed with status ' + response.status));
                    });
                }
                return response.json();
            })
            .then(function (payload) {
                if (!payload || payload.ok !== true) {
                    throw new Error('The analytics response was incomplete.');
                }
                renderAll(payload);
                var clean = new URLSearchParams(params);
                clean.delete('refresh');
                history.replaceState({}, '', window.location.pathname + '?' + clean.toString());
            })
            .catch(function (error) {
                if (error.name === 'AbortError') return;
                showError(error.message || 'Check your connection and try again.');
            })
            .finally(function () {
                setLoading(false);
            });
    }

    function bindFilters() {
        var form = $('#analyticsFilters');
        if (!form) return;
        var preset = $('#presetFilter');
        var timer = null;

        function schedule() {
            window.clearTimeout(timer);
            timer = window.setTimeout(function () {
                state.detailPage = 1;
                fetchAnalytics();
            }, 260);
        }

        preset && preset.addEventListener('change', function () {
            $all('.analytics-custom-dates').forEach(function (element) {
                element.classList.toggle('is-hidden', preset.value !== 'custom');
            });
            if (preset.value === 'custom') {
                if (($('#fromFilter') || {}).value && ($('#toFilter') || {}).value) schedule();
            } else {
                schedule();
            }
        });

        ['branchFilter', 'packageFilter', 'methodFilter', 'statusFilter', 'fromFilter', 'toFilter'].forEach(function (id) {
            var element = document.getElementById(id);
            if (element) element.addEventListener('change', schedule);
        });

        var compare = form.querySelector('input[name="compare"]');
        if (compare) {
            state.compare = compare.checked;
            compare.addEventListener('change', function () {
                state.compare = compare.checked;
                renderCharts(state.aggregate);
            });
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            state.detailPage = 1;
            fetchAnalytics();
        });

        var reset = $('#resetFilters');
        if (reset) {
            reset.addEventListener('click', function () {
                if (preset) preset.value = 'last_30_days';
                ['branchFilter', 'packageFilter', 'methodFilter', 'statusFilter'].forEach(function (id) {
                    var input = document.getElementById(id);
                    if (input) input.value = '';
                });
                $all('.analytics-custom-dates').forEach(function (element) { element.classList.add('is-hidden'); });
                if (compare) { compare.checked = true; state.compare = true; }
                state.detailPage = 1;
                fetchAnalytics();
            });
        }

        var refresh = $('#refreshAnalytics');
        if (refresh) {
            refresh.addEventListener('click', function () { fetchAnalytics({ refresh: true }); });
        }
    }

    function bindChartType() {
        $all('[data-chart-type]').forEach(function (button) {
            button.classList.toggle('active', button.getAttribute('data-chart-type') === state.chartType);
            button.addEventListener('click', function () {
                state.chartType = button.getAttribute('data-chart-type');
                localStorage.setItem('dashboard-chart-type', state.chartType);
                $all('[data-chart-type]').forEach(function (item) {
                    item.classList.toggle('active', item === button);
                });
                renderCharts(state.aggregate);
            });
        });
    }

    function bindDetail() {
        $all('[data-dataset]').forEach(function (button) {
            button.addEventListener('click', function () {
                state.detailDataset = button.getAttribute('data-dataset');
                state.detailPage = 1;
                renderDetail();
                updateExportLink();
            });
        });

        var search = $('#detailSearch');
        if (search) {
            search.addEventListener('input', function () {
                state.detailSearch = search.value;
                state.detailPage = 1;
                renderDetail();
            });
        }

        var sort = $('#detailSort');
        if (sort) {
            sort.addEventListener('change', function () {
                state.detailSort = sort.value;
                state.detailPage = 1;
                renderDetail();
            });
        }
    }

    function pollLive() {
        if (!state.endpoints.live || document.hidden) return;
        fetch(state.endpoints.live, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (response) { return response.ok ? response.json() : null; })
            .then(function (payload) {
                if (!payload || payload.ok !== true) return;
                var revenue = $('#liveRevenue');
                if (revenue) revenue.textContent = formatCurrency(payload.today_revenue, true);
                var latest = $('#liveLatest');
                if (latest) latest.textContent = payload.recent && payload.recent[0] ? payload.recent[0].subscriber : 'No payments yet';
            })
            .catch(function () {});
    }

    function watchTheme() {
        var element = document.documentElement;
        if (state.themeObserver) state.themeObserver.disconnect();
        state.themeObserver = new MutationObserver(function () {
            window.clearTimeout(state.watchThemeTimer);
            state.watchThemeTimer = window.setTimeout(function () {
                if (state.aggregate) renderCharts(state.aggregate);
            }, 120);
        });
        state.themeObserver.observe(element, { attributes: true, attributeFilter: ['data-theme'] });
    }

    function cleanup() {
        if (state.liveTimer) {
            window.clearInterval(state.liveTimer);
            state.liveTimer = null;
        }
        if (state.watchThemeTimer) window.clearTimeout(state.watchThemeTimer);
        if (state.themeObserver) {
            state.themeObserver.disconnect();
            state.themeObserver = null;
        }
        if (state.controller) {
            try { state.controller.abort(); } catch (error) {}
            state.controller = null;
        }
        Object.keys(state.charts).forEach(function (key) { destroyChart(key); });
    }

    function init() {
        if (!state.aggregate || !state.aggregate.kpis) return;
        bindFilters();
        bindChartType();
        bindDetail();
        renderAll(state.aggregate);
        watchTheme();
        state.liveTimer = window.setInterval(pollLive, 60000);
        window.__pjaxLeave = cleanup;
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());
