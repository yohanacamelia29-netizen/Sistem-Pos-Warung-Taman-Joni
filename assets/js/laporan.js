/* Laporan Penjualan */
(function () {
    'use strict';
    var W = window.WTJ;
    var tbody = document.getElementById('reportBody');
    if (!tbody) return;

    var state = {
        range: 'today',
        start: '',
        end: '',
        page: 1,
        perPage: 8,
        q: '',
        pages: 1,
        total: 0,
        loading: false,
        data: null
    };

    var rangeSelect = document.getElementById('reportRange');
    var customPanel = document.getElementById('customRangePanel');
    var startInput = document.getElementById('reportStart');
    var endInput = document.getElementById('reportEnd');
    var applyBtn = document.getElementById('applyRangeBtn');
    var searchInput = document.getElementById('reportSearch');
    var printBtn = document.getElementById('printReportBtn');
    var downloadBtn = document.getElementById('downloadReportBtn');
    var pagination = document.getElementById('reportPagination');
    var pageNumbers = document.getElementById('reportPageNumbers');

    var today = new Date();
    var firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
    function iso(d) {
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }
    startInput.value = iso(firstDay);
    endInput.value = iso(today);

    var rangeNames = { today: 'Hari Ini', week: 'Minggu Ini', month: 'Bulan Ini', all: 'Semua Riwayat', custom: 'Rentang Tanggal' };

    function filterParams() {
        return {
            range: state.range,
            start: state.range === 'custom' ? state.start : '',
            end: state.range === 'custom' ? state.end : ''
        };
    }

    function loadReport() {
        if (state.loading) return;
        state.loading = true;
        tbody.innerHTML = '<tr><td colspan="7" class="table-empty">Memuat laporan&hellip;</td></tr>';
        var params = filterParams();
        params.page = state.page;
        params.per_page = state.perPage;
        params.q = state.q;

        W.api('reports', { query: params }).then(function (payload) {
            var data = payload.data;
            state.data = data;
            state.pages = data.transactions.pages || 1;
            state.total = data.transactions.total || 0;
            state.page = data.transactions.page || 1;
            renderStats(data);
            renderChart(data);
            renderTopProducts(data.top_products);
            renderTable(data.transactions.items);
            renderPagination();
        }).catch(function (error) {
            tbody.innerHTML = '<tr><td colspan="7" class="table-empty">' + W.escapeHtml(error.message) + '</td></tr>';
            W.toast(error.message, 'error');
        }).finally(function () {
            state.loading = false;
        });
    }

    function renderStats(data) {
        var summary = data.summary;
        document.getElementById('reportRevenue').textContent = W.formatRupiah(summary.total_sales);
        document.getElementById('reportTransactions').textContent = W.formatNumber(summary.transaction_count);
        document.getElementById('reportProducts').textContent = W.formatNumber(summary.products_sold);
        document.getElementById('reportAverage').textContent = W.formatRupiah(summary.average);
    }

    function renderChart(data) {
        var chart = data.chart || { labels: [], values: [], dates: [] };
        var total = chart.values.reduce(function (sum, value) { return sum + Number(value); }, 0);
        document.getElementById('reportChartChip').textContent = W.formatRupiah(total);
        var label = rangeNames[state.range] || 'Periode laporan';
        var sub = document.getElementById('reportChartSub');
        if (state.range === 'custom') {
            sub.textContent = W.dateOnly(data.start) + ' – ' + W.dateOnly(data.end);
        } else if (state.range === 'all') {
            sub.textContent = 'Semua transaksi tersimpan · ' + W.dateOnly(data.start) + ' – ' + W.dateOnly(data.end);
        } else {
            sub.textContent = label + ' · ' + W.dateOnly(data.start) + ' – ' + W.dateOnly(data.end);
        }
        document.getElementById('reportRangeLabel').textContent = state.range === 'all'
            ? 'Semua riwayat transaksi tersimpan'
            : 'Periode ' + W.dateOnly(data.start) + ' – ' + W.dateOnly(data.end);
        W.drawSalesChart(
            document.getElementById('reportChart'),
            document.getElementById('reportChartTooltip'),
            chart.labels,
            chart.values,
            { dates: chart.dates, counts: chart.counts }
        );
    }

    function renderTopProducts(items) {
        var container = document.getElementById('reportTopProducts');
        if (!items || !items.length) {
            container.innerHTML = '<div class="bestseller-empty">' + W.ico('receipt', 28) + '<p>Belum ada produk terjual</p><small>Data akan muncul setelah ada transaksi.</small></div>';
            return;
        }
        container.innerHTML = items.map(function (item, index) {
            return '<div class="bestseller-item">' +
                '<span class="bestseller-rank">' + (index + 1) + '</span>' +
                '<div class="bestseller-info">' +
                    '<div class="bestseller-name">' + W.escapeHtml(item.name) + '</div>' +
                    '<div class="bestseller-price">' + W.formatRupiah(item.revenue) + '</div>' +
                '</div>' +
                '<span class="bestseller-qty">' + W.formatNumber(item.qty) + 'x</span>' +
            '</div>';
        }).join('');
    }

    function renderTable(items) {
        if (!items || !items.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="table-empty">Tidak ada transaksi pada periode ini.</td></tr>';
            document.getElementById('reportInfo').textContent = 'Menampilkan 0 transaksi';
            return;
        }
        tbody.innerHTML = items.map(function (trx) {
            var methodClass = trx.method === 'QRIS' ? ' method-qris' : (trx.method === 'Transfer' ? ' method-transfer' : '');
            return '<tr data-id="' + trx.id + '">' +
                '<td class="cell-strong">#' + W.escapeHtml(trx.invoice) + '</td>' +
                '<td>' + W.formatDateTime(trx.created_at) + '</td>' +
                '<td>' + W.formatNumber(trx.items_count) + ' item</td>' +
                '<td class="cell-strong">' + W.formatRupiah(trx.total) + '</td>' +
                '<td><span class="method-cell' + methodClass + '">' + W.escapeHtml(trx.method) + '</span></td>' +
                '<td class="cell-muted">' + W.escapeHtml(trx.cashier || 'Kasir') + '</td>' +
                '<td class="col-actions"><div class="row-actions"><button type="button" class="row-action" data-detail="' + trx.id + '" title="Lihat detail" aria-label="Lihat detail transaksi">' + W.ico('eye', 16) + '</button></div></td>' +
            '</tr>';
        }).join('');
        var start = (state.page - 1) * state.perPage + 1;
        var end = Math.min(state.page * state.perPage, state.total);
        document.getElementById('reportInfo').textContent = 'Menampilkan ' + start + '–' + end + ' dari ' + state.total + ' transaksi';
    }

    function renderPagination() {
        var current = state.page;
        var totalPages = state.pages;
        var prev = pagination.querySelector('[data-page-action="prev"]');
        var next = pagination.querySelector('[data-page-action="next"]');
        prev.disabled = current <= 1;
        next.disabled = current >= totalPages;

        var html = '';
        var pagesToShow = [];
        if (totalPages <= 6) {
            for (var i = 1; i <= totalPages; i++) pagesToShow.push(i);
        } else {
            pagesToShow = [1];
            if (current > 3) pagesToShow.push('...');
            for (var p = Math.max(2, current - 1); p <= Math.min(totalPages - 1, current + 1); p++) pagesToShow.push(p);
            if (current < totalPages - 2) pagesToShow.push('...');
            pagesToShow.push(totalPages);
        }
        pagesToShow.forEach(function (page) {
            if (page === '...') {
                html += '<span class="page-ellipsis">…</span>';
            } else {
                html += '<button type="button" class="page-btn' + (page === current ? ' is-active' : '') + '" data-go-page="' + page + '">' + page + '</button>';
            }
        });
        pageNumbers.innerHTML = html;
    }

    pagination.addEventListener('click', function (event) {
        var actionBtn = event.target.closest('[data-page-action]');
        if (actionBtn) {
            if (actionBtn.disabled) return;
            state.page = actionBtn.dataset.pageAction === 'prev' ? state.page - 1 : state.page + 1;
            loadReport();
            return;
        }
        var pageBtn = event.target.closest('[data-go-page]');
        if (pageBtn) {
            state.page = Number(pageBtn.dataset.goPage);
            loadReport();
        }
    });

    tbody.addEventListener('click', function (event) {
        var button = event.target.closest('[data-detail]');
        if (!button) return;
        W.api('transaction_detail', { query: { id: button.dataset.detail } }).then(function (payload) {
            W.openReceipt(payload.data, {
                title: 'Detail Transaksi',
                subtitle: 'Transaksi ' + payload.data.transaction.invoice
            });
        }).catch(function (error) {
            W.toast(error.message, 'error');
        });
    });

    rangeSelect.addEventListener('change', function () {
        state.range = rangeSelect.value;
        customPanel.hidden = state.range !== 'custom';
        if (state.range === 'custom') {
            state.start = startInput.value;
            state.end = endInput.value;
        }
        state.page = 1;
        loadReport();
    });

    applyBtn.addEventListener('click', function () {
        if (!startInput.value || !endInput.value) {
            W.toast('Pilih tanggal awal dan tanggal akhir.', 'error');
            return;
        }
        if (startInput.value > endInput.value) {
            W.toast('Tanggal awal tidak boleh melebihi tanggal akhir.', 'error');
            return;
        }
        state.start = startInput.value;
        state.end = endInput.value;
        state.page = 1;
        loadReport();
    });

    searchInput.addEventListener('input', W.debounce(function () {
        state.q = searchInput.value.trim();
        state.page = 1;
        loadReport();
    }, 300));

    printBtn.addEventListener('click', function () {
        var params = filterParams();
        var query = new URLSearchParams();
        query.set('range', params.range);
        if (params.range === 'custom') {
            query.set('start', params.start);
            query.set('end', params.end);
        }
        query.set('print', '1');
        window.open('print_report.php?' + query.toString(), '_blank', 'width=980,height=760');
    });

    downloadBtn.addEventListener('click', function () {
        var params = filterParams();
        var query = new URLSearchParams();
        query.set('action', 'report_export');
        query.set('range', params.range);
        if (params.range === 'custom') {
            query.set('start', params.start);
            query.set('end', params.end);
        }
        W.toast('Laporan sedang diunduh dalam format Excel (CSV).', 'info');
        var link = document.createElement('a');
        link.href = 'api.php?' + query.toString();
        link.download = '';
        document.body.appendChild(link);
        link.click();
        link.remove();
    });

    loadReport();
})();

