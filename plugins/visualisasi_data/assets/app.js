(function () {
    'use strict';
    if (window.self !== window.top) document.querySelector('.vis-back').hidden = true;

    var cfg = JSON.parse(document.body.dataset.config);
    var SERIES = ['#257de0', '#f47230', '#00b894', '#f2a600', '#ee7fac', '#008a17', '#6a4ce2', '#ec4647'];
    var STATUS = { good: '#0aac23', warning: '#fbb315', serious: '#f18a59', critical: '#dc3c3d' };
    var MUTED = '#b9bec7', INK = '#191919', INK2 = '#666666', GRID = '#e7e7e7', AXIS = '#c2c2c2';
    var RAMP = ['#cce3fd', '#84b9f3', '#519ced', '#257de0', '#1757ac', '#0e3d7e'];
    var FONT = "system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif";

    var $ = function (id) { return document.getElementById(id); };
    var charts = [], observers = [], current = null, request = 0;
    var state = { section: cfg.sections.length ? cfg.sections[0].key : '' };
    var nf = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });
    var compact = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });

    function el(tag, attrs, text) {
        var node = document.createElement(tag);
        Object.keys(attrs || {}).forEach(function (k) { node.setAttribute(k, attrs[k]); });
        if (text !== undefined) node.textContent = text;
        return node;
    }
    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
    }
    function fmt(v, unit) {
        if (v === null || v === undefined || v === '') return '-';
        if (unit === 'rp') return 'Rp' + nf.format(v);
        return nf.format(v) + (unit === '%' ? '%' : '');
    }
    function axisFmt(unit) {
        return function (v) { return unit === 'rp' ? 'Rp' + compact.format(v) : (unit === '%' ? v + '%' : nf.format(v)); };
    }
    function isoDate(d) {
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }

    /* ---------- opsi grafik ---------- */

    function seriesColor(s, i) {
        if (s.status) return STATUS[s.status];
        if (s.muted) return MUTED;
        return SERIES[i % SERIES.length];
    }
    function valueAxis(data, extra) {
        return Object.assign({
            type: 'value', max: data.max, minInterval: data.unit ? undefined : 1,
            axisLabel: { color: INK2, formatter: axisFmt(data.unit), hideOverlap: true },
            splitLine: { lineStyle: { color: GRID } }
        }, extra || {});
    }
    function categoryAxis(labels, extra) {
        return Object.assign({
            type: 'category', data: labels, axisTick: { show: false },
            axisLine: { lineStyle: { color: AXIS } }, axisLabel: { color: INK2, hideOverlap: true }
        }, extra || {});
    }

    /**
     * @param spec   satu grafik dari server
     * @param width  lebar area gambar (px)
     * @param top    ruang di atas untuk judul (dipakai saat diunduh)
     * @return {option, height, note}
     */
    function buildChart(spec, width, top) {
        var d = spec.data, narrow = width < 560;
        var option = {
            animation: false, color: SERIES, textStyle: { fontFamily: FONT, color: INK },
            tooltip: { confine: true, trigger: 'item' }, aria: { enabled: true }
        };
        var height = 300, note = '';
        var multi = d.series && d.series.length > 1;
        var legendRoom = multi ? (narrow ? 52 : 30) : 8;
        if (multi) option.legend = { top: top, left: 0, type: 'scroll', textStyle: { color: INK }, itemWidth: 12, itemHeight: 12 };

        if (spec.type === 'hbar' || (spec.type === 'stacked' && !d.vertical)) {
            var stacked = spec.type === 'stacked';
            var rows = d.labels.length;
            var per = stacked || !multi ? 30 : d.series.length * 16 + 14;
            // lebar label dihitung sendiri supaya tidak terpotong di tepi kiri
            var cap = narrow ? 120 : Math.min(300, Math.round(width * .34));
            measure.font = '12px ' + FONT;
            var longest = Math.max.apply(null, d.labels.map(function (l) { return measure.measureText(String(l)).width; }).concat(0));
            var labelWidth = Math.min(cap, Math.ceil(longest) + 6);
            height = Math.max(200, rows * per + legendRoom + 40);
            option.grid = { left: labelWidth + 14, right: multi ? 28 : 80, top: top + legendRoom, bottom: 30 };
            option.xAxis = valueAxis(d);
            option.yAxis = categoryAxis(d.labels, { inverse: true, axisLabel: { color: INK, fontFamily: FONT, fontSize: 12, width: labelWidth, overflow: 'truncate', interval: 0 } });
            option.tooltip = { confine: true, trigger: 'axis', axisPointer: { type: 'shadow' }, valueFormatter: function (v) { return fmt(v, d.unit); } };
            option.series = d.series.map(function (s, i) {
                return {
                    name: s.name, type: 'bar', stack: stacked ? 'total' : undefined, barMaxWidth: 22, barGap: '10%',
                    itemStyle: { color: seriesColor(s, i), borderRadius: stacked ? 0 : [0, 4, 4, 0], borderColor: '#fff', borderWidth: stacked ? 1 : 0 },
                    label: { show: !multi, position: 'right', color: INK, formatter: function (p) { return fmt(p.value, d.unit); } },
                    data: spec.statusColors && !multi
                        ? s.values.map(function (v, j) { return { value: v, itemStyle: { color: STATUS[spec.statusColors[j]] } }; })
                        : s.values
                };
            });
        } else if (spec.type === 'bar' || spec.type === 'line' || spec.type === 'stacked') {
            var line = spec.type === 'line';
            height = 320;
            option.grid = { left: 8, right: 20, top: top + legendRoom + 6, bottom: 8, containLabel: true };
            option.xAxis = categoryAxis(d.labels, { boundaryGap: !line });
            // kategori sedikit: tampilkan semua label, bungkus bila sempit
            if (!line && d.labels.length <= 10) {
                option.xAxis.axisLabel = { color: INK2, interval: 0, width: Math.floor((width - 70) / d.labels.length) - 4, overflow: 'break' };
            }
            option.yAxis = valueAxis(d);
            option.tooltip = { confine: true, trigger: 'axis', axisPointer: { type: line ? 'line' : 'shadow' }, valueFormatter: function (v) { return fmt(v, d.unit); } };
            option.series = d.series.map(function (s, i) {
                var color = seriesColor(s, i);
                if (line) {
                    return {
                        name: s.name, type: 'line', data: s.values, symbol: 'circle', symbolSize: 8, showSymbol: d.labels.length <= 31,
                        lineStyle: { width: 2, color: color }, itemStyle: { color: color, borderColor: '#fff', borderWidth: 1 },
                        areaStyle: d.area ? { color: color, opacity: .1 } : undefined
                    };
                }
                return {
                    name: s.name, type: 'bar', data: s.values, barMaxWidth: 24, stack: spec.type === 'stacked' ? 'total' : undefined,
                    itemStyle: { color: color, borderColor: '#fff', borderWidth: spec.type === 'stacked' ? 1 : 0, borderRadius: spec.type === 'stacked' ? 0 : [4, 4, 0, 0] }
                };
            });
        } else if (spec.type === 'parts') {
            var values = d.series[0].values, total = values.reduce(function (a, b) { return a + b; }, 0);
            height = 130;
            option.legend = { top: top, left: 0, textStyle: { color: INK }, itemWidth: 12, itemHeight: 12 };
            option.grid = { left: 4, right: 4, top: top + 40, bottom: 20 };
            option.xAxis = { type: 'value', max: total || 1, show: false };
            option.yAxis = { type: 'category', data: [''], show: false };
            option.tooltip.formatter = function (p) { return escapeHtml(p.seriesName) + ': <b>' + fmt(p.value) + '</b> (' + fmt(p.value / total * 100, '%') + ')'; };
            option.series = d.labels.map(function (label, i) {
                return {
                    name: label, type: 'bar', stack: 'all', barWidth: 34, data: [values[i]],
                    itemStyle: { color: label === 'Tidak diisi' ? MUTED : SERIES[i], borderColor: '#fff', borderWidth: 1 },
                    label: { show: total > 0 && values[i] / total > .1, color: '#fff', fontWeight: 600, formatter: function () { return fmt(values[i] / total * 100, '%'); } }
                };
            });
        } else if (spec.type === 'scatter') {
            // titik yang berimpit digabung, ukurannya menunjukkan jumlahnya
            var groups = {};
            d.points.forEach(function (p) {
                var key = p[0] + '|' + p[1];
                (groups[key] = groups[key] || { x: p[0], y: p[1], names: [] }).names.push(p[2]);
            });
            height = 360;
            note = 'Titik lebih besar berarti lebih banyak data berimpit.';
            option.grid = { left: 26, right: 24, top: top + 16, bottom: 32, containLabel: true };
            option.xAxis = valueAxis({}, {
                name: d.xName, nameLocation: 'middle', nameGap: 28,
                min: d.xYear ? function (v) { return v.min - 1; } : undefined,
                max: d.xYear ? function (v) { return v.max + 1; } : undefined,
                axisLabel: { color: INK2, formatter: function (v) { return d.xYear ? String(v) : nf.format(v); }, hideOverlap: true }
            });
            option.yAxis = valueAxis({}, { name: d.yName, nameLocation: 'middle', nameGap: 34 });
            option.tooltip.formatter = function (p) {
                var g = p.data.group;
                var names = g.names.slice(0, 5).map(escapeHtml).join('<br>');
                if (g.names.length > 5) names += '<br>… dan ' + (g.names.length - 5) + ' lainnya';
                return escapeHtml(d.xName) + ': <b>' + g.x + '</b> · ' + escapeHtml(d.yName) + ': <b>' + g.y + '</b><br>' + names;
            };
            option.series = [{
                type: 'scatter', itemStyle: { color: SERIES[0], opacity: .7, borderColor: '#fff', borderWidth: 1 },
                data: Object.keys(groups).map(function (k) {
                    var g = groups[k];
                    return { value: [g.x, g.y], group: g, symbolSize: Math.min(34, 7 + 3 * Math.sqrt(g.names.length)) };
                })
            }];
        } else if (spec.type === 'heatmap') {
            var max = Math.max.apply(null, d.values.map(function (v) { return v[2]; }).concat(1));
            height = d.y.length * 34 + 90;
            option.grid = { left: 44, right: 12, top: top + 8, bottom: 56 };
            option.xAxis = categoryAxis(d.x.map(function (h) { return narrow ? h : h + '.00'; }));
            option.yAxis = categoryAxis(d.y, { inverse: true });
            option.visualMap = { min: 0, max: max, orient: 'horizontal', left: 'center', bottom: 0, itemWidth: 12, itemHeight: 120, inRange: { color: RAMP }, text: [nf.format(max), '0'] };
            option.tooltip.formatter = function (p) { return d.y[p.value[1]] + ' pukul ' + d.x[p.value[0]] + '.00: <b>' + nf.format(p.value[2]) + '</b> ' + escapeHtml(d.unit); };
            option.series = [{ type: 'heatmap', data: d.values, itemStyle: { borderColor: '#fff', borderWidth: 2 } }];
        } else if (spec.type === 'calendar') {
            var peak = Math.max.apply(null, d.values.map(function (v) { return v[1]; }).concat(1));
            var from = new Date(d.range[0] + 'T00:00:00'), to = new Date(d.range[1] + 'T00:00:00');
            var weeks = Math.ceil(((to - from) / 864e5 + ((from.getDay() + 6) % 7) + 1) / 7);
            var cell = Math.max(5, Math.min(22, Math.floor((width - 60) / weeks)));
            height = cell * 7 + 80;
            option.calendar = {
                range: d.range, cellSize: [cell, cell], left: 40, top: top + 24,
                splitLine: { show: false }, itemStyle: { color: '#f1f3f5', borderColor: '#fff', borderWidth: 2 },
                dayLabel: { firstDay: 1, color: INK2, nameMap: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'] },
                monthLabel: { color: INK2, nameMap: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'] },
                yearLabel: { show: false }
            };
            option.visualMap = { min: 0, max: peak, orient: 'horizontal', left: 'center', bottom: 0, itemWidth: 12, itemHeight: 120, inRange: { color: RAMP }, text: [nf.format(peak), '0'] };
            option.tooltip.formatter = function (p) { return p.value[0] + ': <b>' + nf.format(p.value[1]) + '</b> kunjungan'; };
            option.series = [{ type: 'heatmap', coordinateSystem: 'calendar', data: d.values }];
        } else if (spec.type === 'treemap') {
            var biggest = Math.max.apply(null, d.items.map(function (i) { return i.value; }).concat(1));
            height = 340;
            option.tooltip.formatter = function (p) { return escapeHtml(p.name) + ': <b>' + nf.format(p.value) + '</b> judul'; };
            option.series = [{
                type: 'treemap', animation: false, animationDuration: 0, animationDurationUpdate: 0, left: 0, right: 0, top: top + 4, bottom: 0, roam: false, nodeClick: false, breadcrumb: { show: false },
                itemStyle: { borderColor: '#fff', borderWidth: 1, gapWidth: 2 },
                label: { formatter: '{b}\n{c}', overflow: 'truncate' },
                data: d.items.map(function (item) {
                    var t = item.value / biggest;
                    var color = t > .75 ? RAMP[4] : t > .5 ? RAMP[3] : t > .25 ? RAMP[1] : RAMP[0];
                    return { name: item.name, value: item.value, itemStyle: { color: color }, label: { color: t > .5 ? '#fff' : INK } };
                })
            }];
        } else if (spec.type === 'boxplot') {
            height = 340;
            option.grid = { left: 26, right: 16, top: top + 16, bottom: 8, containLabel: true };
            option.xAxis = categoryAxis(d.labels);
            option.yAxis = valueAxis({}, { name: d.yName, nameLocation: 'middle', nameGap: 34 });
            option.tooltip.formatter = function (p) {
                if (p.seriesType === 'scatter') return escapeHtml(d.labels[p.value[0]]) + ': ' + p.value[1] + ' hari';
                var v = p.value.slice(-5);
                return escapeHtml(p.name) + '<br>Bawah ' + v[0] + ' · Q1 ' + v[1] + ' · Median <b>' + v[2] + '</b> · Q3 ' + v[3] + ' · Atas ' + v[4];
            };
            option.series = [
                { type: 'boxplot', data: d.boxes, boxWidth: [18, 48], itemStyle: { color: RAMP[0], borderColor: RAMP[4], borderWidth: 2 } },
                { type: 'scatter', data: d.outliers, symbolSize: 8, itemStyle: { color: SERIES[0], opacity: .6 } }
            ];
        }
        return { option: option, height: top + height, note: note };
    }

    /* ---------- tampilan ---------- */

    function dispose() {
        charts.forEach(function (c) { c.dispose(); });
        observers.forEach(function (o) { o.disconnect(); });
        charts = []; observers = [];
    }

    function scopeText(spec, data) {
        return spec.scope === 'terkini' ? 'Posisi saat ini' : 'Periode ' + data.period.label;
    }

    function renderTable(spec) {
        var wrap = el('div', { 'class': 'tablewrap' }), table = el('table'), head = el('tr'), body = el('tbody');
        spec.table.columns.forEach(function (c) { head.appendChild(el('th', { scope: 'col' }, c)); });
        var thead = el('thead'); thead.appendChild(head); table.appendChild(thead);
        spec.table.rows.forEach(function (row) {
            var tr = el('tr');
            row.forEach(function (v) {
                tr.appendChild(el('td', typeof v === 'number' ? { 'class': 'num' } : {}, typeof v === 'number' ? (v >= 1900 && v <= 2100 && Number.isInteger(v) ? String(v) : nf.format(v)) : (v === null ? '-' : v)));
            });
            body.appendChild(tr);
        });
        table.appendChild(body); wrap.appendChild(table);
        return wrap;
    }

    function renderCard(spec, data) {
        var card = el('article', { 'class': 'card' + (spec.wide ? ' wide' : ''), id: 'card-' + spec.id });
        card.appendChild(el('h2', {}, spec.title));
        card.appendChild(el('div', { 'class': 'scope' }, scopeText(spec, data)));
        card.appendChild(el('p', { 'class': 'insight' }, spec.insight));
        $('charts').appendChild(card);
        if (spec.empty) {
            card.appendChild(el('div', { 'class': 'empty' }, 'Belum ada data untuk grafik ini.'));
            return;
        }
        var box = el('div', { 'class': 'chart', role: 'img', 'aria-label': spec.title + '. ' + spec.insight });
        var note = el('div', { 'class': 'scope' });
        card.appendChild(box);
        card.appendChild(note);
        var chart, lastWidth = 0;
        function draw() {
            var width = box.clientWidth;
            if (!width || width === lastWidth) return;
            lastWidth = width;
            var built = buildChart(spec, width, 0);
            box.style.height = built.height + 'px';
            note.textContent = built.note;
            if (!chart) { chart = echarts.init(box); charts.push(chart); }
            chart.resize({ width: width, height: built.height });
            // ECharts mengganti aria-label saat gambar diperbarui.
            built.option.aria = { enabled: true, label: { description: [spec.title, spec.insight].filter(Boolean).join('. ') } };
            chart.setOption(built.option, true);
        }
        draw();
        var observer = new ResizeObserver(function () { window.requestAnimationFrame(draw); });
        observer.observe(box);
        observers.push(observer);

        var actions = el('div', { 'class': 'actions' });
        [['PNG', 'png'], ['SVG', 'svg'], ['CSV', 'csv']].forEach(function (a) {
            var b = el('button', { type: 'button', 'data-format': a[1], 'aria-label': 'Unduh ' + a[0] + ': ' + spec.title }, 'Unduh ' + a[0]);
            b.addEventListener('click', function () { download(spec, data, a[1]); });
            actions.appendChild(b);
        });
        var toggle = el('button', { type: 'button', 'aria-expanded': 'false' }, 'Lihat tabel'), table = null;
        toggle.addEventListener('click', function () {
            if (table) { table.remove(); table = null; } else { table = renderTable(spec); card.appendChild(table); }
            toggle.setAttribute('aria-expanded', table ? 'true' : 'false');
            toggle.textContent = table ? 'Tutup tabel' : 'Lihat tabel';
        });
        actions.appendChild(toggle);
        card.appendChild(actions);
    }

    function render(data) {
        dispose();
        $('kpis').textContent = ''; $('charts').textContent = ''; $('notes').textContent = '';
        data.kpis.forEach(function (k) {
            var tile = el('div', { 'class': 'kpi' });
            tile.appendChild(el('span', {}, k.label));
            tile.appendChild(el('strong', {}, k.value));
            tile.appendChild(el('small', {}, k.note));
            if (k.delta) tile.appendChild(el('small', { 'class': 'delta' }, (k.delta.up ? '▲ ' : '▼ ') + k.delta.text));
            $('kpis').appendChild(tile);
        });
        $('notes').hidden = !data.notes.length;
        if (data.notes.length) {
            var list = el('ul');
            data.notes.forEach(function (n) { list.appendChild(el('li', {}, n)); });
            $('notes').appendChild(el('h2', {}, 'Perlu perhatian'));
            $('notes').appendChild(list);
        }
        data.charts.forEach(function (spec) { renderCard(spec, data); });
    }

    /* ---------- ambil data ---------- */

    function query() {
        var preset = $('preset').value, to = cfg.today, from = '';
        var today = new Date(cfg.today + 'T00:00:00');
        if (preset === 'custom') { from = $('from').value; to = $('to').value; }
        else if (preset === 'semua') { from = 'semua'; }
        else if (preset === 'ajaran') { from = (today.getMonth() >= 6 ? today.getFullYear() : today.getFullYear() - 1) + '-07-01'; }
        else { today.setDate(today.getDate() - (Number(preset) - 1)); from = isoDate(today); }
        return { from: from, to: to, anon: $('anon').checked ? '1' : '0' };
    }

    function fetchSection(section, q) {
        var url = cfg.endpoint + '&' + new URLSearchParams(Object.assign({ section: section }, q)).toString();
        return fetch(url, { credentials: 'same-origin', cache: 'no-store' }).then(function (response) {
            return response.text().then(function (text) {
                var json;
                try { json = JSON.parse(text); } catch (e) { throw new Error('Sesi mungkin sudah berakhir. Muat ulang halaman lalu login lagi.'); }
                if (!response.ok || json.error) throw new Error(json.error || 'Gagal memuat data.');
                return json;
            });
        });
    }

    function setStatus(text, error) {
        $('status').textContent = text;
        $('status').className = error ? 'error' : '';
    }

    function setBusy(busy) {
        $('charts').classList.toggle('loading', busy);
        $('pdfTab').disabled = $('pdfAll').disabled = busy;
    }

    function load() {
        var id = ++request, section = state.section;
        var q = query();
        Array.prototype.forEach.call($('tabs').children, function (b) {
            if (b.dataset.key === section) b.setAttribute('aria-current', 'page'); else b.removeAttribute('aria-current');
        });
        setBusy(true);
        setStatus('Memuat data…');
        fetchSection(section, q).then(function (data) {
            if (id !== request) return;
            current = data;
            render(data);
            setStatus('');
            setBusy(false);
        }).catch(function (error) {
            if (id !== request) return;
            current = null;
            dispose();
            $('kpis').textContent = ''; $('charts').textContent = ''; $('notes').hidden = true;
            setStatus(error.message, true);
            setBusy(false);
            $('pdfTab').disabled = true;
        });
    }

    /* ---------- unduhan ---------- */

    function safeName(s) { return s.replace(/[^A-Za-z0-9_-]+/g, '-'); }

    function fileName(spec, data, ext) {
        return safeName(spec.id + '_' + (spec.scope === 'terkini' ? cfg.today : data.period.from + '_' + data.period.to)) + '.' + ext;
    }

    function saveBlob(blob, name) {
        var url = URL.createObjectURL(blob), a = el('a', { href: url, download: name });
        document.body.appendChild(a); a.click(); a.remove();
        setTimeout(function () { URL.revokeObjectURL(url); }, 2000);
    }

    function dataUrlBlob(url) {
        var parts = url.split(','), bytes = atob(parts[1]), array = new Uint8Array(bytes.length);
        for (var i = 0; i < bytes.length; i++) array[i] = bytes.charCodeAt(i);
        return new Blob([array], { type: parts[0].slice(5, parts[0].indexOf(';')) });
    }

    var measure = document.createElement('canvas').getContext('2d');
    function wrap(text, width, font) {
        measure.font = font;
        var lines = [], line = '';
        String(text).split(/\s+/).forEach(function (word) {
            var next = line ? line + ' ' + word : word;
            if (line && measure.measureText(next).width > width) { lines.push(line); line = word; } else { line = next; }
        });
        if (line) lines.push(line);
        return lines;
    }

    /** Gambar mandiri: judul, periode, insight, dan grafik */
    function renderImage(spec, data, format) {
        var width = 1000;
        var meta = cfg.library + ' · ' + scopeText(spec, data) + ' · dibuat ' + cfg.today;
        var lines = [meta].concat(wrap(spec.insight, width - 60, '14px ' + FONT));
        if (spec.type === 'scatter') lines.push('Titik lebih besar berarti lebih banyak data berimpit.');
        var top = 62 + lines.length * 20;
        var built = buildChart(spec, width - 40, top);
        var option = built.option;
        option.backgroundColor = '#fff';
        option.tooltip = { show: false };
        option.aria = { enabled: false };
        option.title = {
            text: spec.title, subtext: lines.join('\n'), left: 20, top: 16, itemGap: 10,
            textStyle: { fontSize: 20, color: INK, fontFamily: FONT }, subtextStyle: { fontSize: 14, lineHeight: 20, color: INK2, fontFamily: FONT }
        };
        if (option.legend) option.legend.left = 20;
        if (option.grid) { option.grid.left += 16; option.grid.right += 16; option.grid.bottom += 16; }
        var height = built.height + 30;
        if (option.visualMap) option.visualMap.bottom = 14;
        if (spec.type === 'treemap') { option.series[0].left = 20; option.series[0].right = 20; option.series[0].bottom = 20; }
        if (spec.type === 'calendar') option.calendar.left = 60;

        var box = el('div', { 'class': 'offscreen' });
        document.body.appendChild(box);
        var chart = echarts.init(box, null, { renderer: format === 'svg' ? 'svg' : 'canvas', width: width, height: height, ssr: false });
        try {
            chart.setOption(option);
            var result = format === 'svg'
                ? chart.renderToSVGString()
                : chart.getDataURL({ type: format === 'jpeg' ? 'jpeg' : 'png', pixelRatio: format === 'jpeg' ? 1.6 : 2, backgroundColor: '#fff' });
            return { data: result, width: width, height: height };
        } finally {
            chart.dispose();
            box.remove();
        }
    }

    function csvCell(v) {
        if (v === null || v === undefined) return '';
        if (typeof v === 'number') return String(v).replace('.', ',');
        var s = String(v);
        // cegah isi sel dijalankan sebagai rumus oleh Excel
        if (/^[=+\-@\t\r]/.test(s)) s = "'" + s;
        return /[";\r\n]/.test(s) ? '"' + s.replace(/"/g, '""') + '"' : s;
    }

    function download(spec, data, format) {
        try {
            if (format === 'csv') {
                var rows = [spec.table.columns].concat(spec.table.rows).map(function (r) { return r.map(csvCell).join(';'); });
                saveBlob(new Blob(['\ufeff' + rows.join('\r\n')], { type: 'text/csv;charset=utf-8' }), fileName(spec, data, 'csv'));
            } else if (format === 'svg') {
                saveBlob(new Blob([renderImage(spec, data, 'svg').data], { type: 'image/svg+xml' }), fileName(spec, data, 'svg'));
            } else {
                saveBlob(dataUrlBlob(renderImage(spec, data, 'png').data), fileName(spec, data, 'png'));
            }
        } catch (error) {
            setStatus('Unduhan gagal: ' + error.message, true);
        }
    }

    /** Kotak angka dan catatan digambar ke canvas agar huruf apa pun tetap tampil di PDF */
    function summaryImage(data) {
        var width = 1000, cols = 4, gap = 12, tileW = (width - gap * (cols - 1)) / cols, tileH = 96;
        var rows = Math.ceil(data.kpis.length / cols);
        var notes = [];
        data.notes.forEach(function (n) { notes = notes.concat(wrap('• ' + n, width - 20, '16px ' + FONT)); });
        var height = rows * (tileH + gap) + (notes.length ? notes.length * 24 + 40 : 0);
        if (!height) return null;
        var canvas = el('canvas', { width: width * 2, height: height * 2 }), c = canvas.getContext('2d');
        c.scale(2, 2);
        c.fillStyle = '#fff'; c.fillRect(0, 0, width, height);
        function text(s, x, y, font, color, max) { c.font = font; c.fillStyle = color; c.fillText(s, x, y, max); }
        data.kpis.forEach(function (k, i) {
            var x = (i % cols) * (tileW + gap), y = Math.floor(i / cols) * (tileH + gap);
            c.strokeStyle = '#d5d8de'; c.strokeRect(x + .5, y + .5, tileW - 1, tileH - 1);
            text(k.label, x + 12, y + 22, '14px ' + FONT, INK2, tileW - 24);
            text(k.value, x + 12, y + 54, '600 26px ' + FONT, INK, tileW - 24);
            text(k.note, x + 12, y + 72, '12px ' + FONT, INK2, tileW - 24);
            if (k.delta) text((k.delta.up ? '▲ ' : '▼ ') + k.delta.text, x + 12, y + 88, '12px ' + FONT, INK, tileW - 24);
        });
        if (notes.length) {
            var y = rows * (tileH + gap) + 20;
            text('Perlu perhatian', 0, y, '600 17px ' + FONT, INK);
            notes.forEach(function (line) { y += 24; text(line, 8, y, '16px ' + FONT, INK); });
        }
        return { data: canvas.toDataURL('image/jpeg', .93), width: width, height: height };
    }

    function nextFrame() { return new Promise(function (r) { setTimeout(r, 0); }); }

    async function makePdf(sections, fileLabel) {
        var q = query();
        setBusy(true);
        try {
            var pdf = new window.jspdf.jsPDF({ unit: 'mm', format: 'a4', compress: true });
            var margin = 14, usable = 210 - margin * 2, bottom = 297 - 16, y = margin;
            var place = function (image) {
                var w = usable, h = image.height * usable / image.width;
                if (h > bottom - margin - 10) { h = bottom - margin - 10; w = image.width * h / image.height; }
                if (y + h > bottom) { pdf.addPage(); y = margin; }
                pdf.addImage(image.data, 'JPEG', margin + (usable - w) / 2, y, w, h, undefined, 'FAST');
                y += h + 6;
            };
            var banner = function (title, sub) {
                var canvas = el('canvas', { width: 2000, height: sub ? 180 : 100 }), c = canvas.getContext('2d');
                c.scale(2, 2);
                c.fillStyle = '#fff'; c.fillRect(0, 0, 1000, 90);
                c.fillStyle = '#1b64be'; c.fillRect(0, sub ? 82 : 42, 1000, 3);
                c.fillStyle = INK; c.font = '600 28px ' + FONT; c.fillText(title, 0, 32, 1000);
                if (sub) { c.fillStyle = INK2; c.font = '16px ' + FONT; c.fillText(sub, 0, 64, 1000); }
                place({ data: canvas.toDataURL('image/jpeg', .93), width: 1000, height: sub ? 90 : 50 });
            };
            var coverDone = false;
            for (var i = 0; i < sections.length; i++) {
                setStatus('Menyusun PDF: ' + sections[i].title + ' (' + (i + 1) + ' dari ' + sections.length + ')…');
                var data = await fetchSection(sections[i].key, q);
                if (!coverDone) {
                    banner('Laporan Visualisasi Data · ' + cfg.library,
                        'Periode ' + data.period.label + ' · dibuat ' + cfg.today + (q.anon === '1' ? ' · nama anggota disamarkan' : ''));
                    coverDone = true;
                } else {
                    pdf.addPage(); y = margin;
                }
                banner(sections[i].title);
                var summary = summaryImage(data);
                if (summary) place(summary);
                for (var j = 0; j < data.charts.length; j++) {
                    if (data.charts[j].empty) continue;
                    place(renderImage(data.charts[j], data, 'jpeg'));
                    await nextFrame();
                }
            }
            var pages = pdf.getNumberOfPages();
            for (var p = 1; p <= pages; p++) {
                pdf.setPage(p); pdf.setFontSize(8); pdf.setTextColor(120);
                pdf.text('Halaman ' + p + ' dari ' + pages, 210 - margin, 290, { align: 'right' });
            }
            saveBlob(pdf.output('blob'), safeName(fileLabel + '_' + cfg.today) + '.pdf');
            setStatus('PDF selesai dibuat.');
        } catch (error) {
            setStatus('PDF gagal dibuat: ' + error.message, true);
        }
        setBusy(false);
    }

    /* ---------- mulai ---------- */

    if (!cfg.sections.length) {
        setStatus('Akun ini belum punya hak baca pada modul apa pun.', true);
        return;
    }
    cfg.sections.forEach(function (s) {
        var b = el('button', { type: 'button', 'data-key': s.key }, s.title);
        b.addEventListener('click', function () { state.section = s.key; history.replaceState(null, '', '#' + s.key); load(); });
        $('tabs').appendChild(b);
    });
    var wanted = location.hash.slice(1);
    if (cfg.sections.some(function (s) { return s.key === wanted; })) state.section = wanted;

    $('to').value = $('to').max = $('from').max = cfg.today;
    var start = new Date(cfg.today + 'T00:00:00'); start.setDate(start.getDate() - 29);
    $('from').value = isoDate(start);
    $('preset').addEventListener('change', function () {
        var custom = this.value === 'custom';
        Array.prototype.forEach.call(document.querySelectorAll('.custom'), function (n) { n.hidden = !custom; });
        if (!custom) load();
    });
    $('filters').addEventListener('submit', function (e) { e.preventDefault(); load(); });
    $('anon').addEventListener('change', load);
    $('pdfTab').addEventListener('click', function () {
        var s = cfg.sections.filter(function (x) { return x.key === state.section; });
        makePdf(s, 'laporan-' + state.section);
    });
    $('pdfAll').addEventListener('click', function () { makePdf(cfg.sections, 'laporan-lengkap'); });
    load();
})();
