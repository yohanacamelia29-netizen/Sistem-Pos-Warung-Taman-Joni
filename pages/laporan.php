<?php require_once __DIR__ . '/../includes/icons.php'; ?>
<div class="page-head">
    <div>
        <h1>Laporan Penjualan</h1>
        <p class="page-sub">Pantau penjualan harian, mingguan, dan bulanan. Riwayat transaksi tersimpan otomatis.</p>
    </div>
    <div class="page-actions">
        <div class="select-wrap">
            <?= icon_svg('calendar', 'select-leading', 16) ?>
            <select id="reportRange" aria-label="Rentang laporan">
                <option value="today">Hari Ini</option>
                <option value="week">Minggu Ini</option>
                <option value="month">Bulan Ini</option>
                <option value="all">Semua Riwayat</option>
                <option value="custom">Rentang Tanggal</option>
            </select>
            <?= icon_svg('chevron-down', 'select-arrow', 15) ?>
        </div>
        <button type="button" class="btn btn-outline" id="printReportBtn">
            <?= icon_svg('printer', '', 17) ?>
            Cetak
        </button>
        <button type="button" class="btn btn-primary" id="downloadReportBtn">
            <?= icon_svg('download', '', 17) ?>
            Unduh
        </button>
    </div>
</div>

<div class="filter-panel" id="customRangePanel" hidden>
    <label for="reportStart">Dari tanggal</label>
    <input type="date" id="reportStart">
    <label for="reportEnd">Sampai tanggal</label>
    <input type="date" id="reportEnd">
    <button type="button" class="btn btn-primary btn-sm" id="applyRangeBtn">Terapkan</button>
</div>

<div class="stat-grid stat-grid-4">
    <article class="stat-card">
        <div class="stat-icon tonal-gold"><?= icon_svg('wallet', '', 22) ?></div>
        <div class="stat-body">
            <div class="stat-value" id="reportRevenue">Rp0</div>
            <div class="stat-label">Total Pendapatan</div>
        </div>
    </article>
    <article class="stat-card">
        <div class="stat-icon tonal-rose"><?= icon_svg('receipt', '', 22) ?></div>
        <div class="stat-body">
            <div class="stat-value" id="reportTransactions">0</div>
            <div class="stat-label">Total Transaksi</div>
        </div>
    </article>
    <article class="stat-card">
        <div class="stat-icon tonal-green"><?= icon_svg('package', '', 22) ?></div>
        <div class="stat-body">
            <div class="stat-value" id="reportProducts">0</div>
            <div class="stat-label">Total Produk Terjual</div>
        </div>
    </article>
    <article class="stat-card">
        <div class="stat-icon tonal-gold"><?= icon_svg('chart', '', 22) ?></div>
        <div class="stat-body">
            <div class="stat-value" id="reportAverage">Rp0</div>
            <div class="stat-label">Rata-rata Nilai Transaksi</div>
        </div>
    </article>
</div>

<div class="report-main-grid">
    <section class="card chart-card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Grafik Penjualan</h2>
                <p class="card-sub" id="reportChartSub">Periode laporan</p>
            </div>
            <span class="chip chip-gold" id="reportChartChip">Rp0</span>
        </div>
        <div class="chart-box">
            <canvas id="reportChart" height="260"></canvas>
            <div class="chart-tooltip" id="reportChartTooltip"></div>
        </div>
    </section>

    <section class="card bestseller-card">
        <div class="card-head">
            <h2 class="card-title">Menu Terjual</h2>
            <span class="chip chip-outline">Top 5</span>
        </div>
        <div class="bestseller-list" id="reportTopProducts">
            <div class="list-skeleton"><span></span><span></span><span></span></div>
        </div>
    </section>
</div>

<section class="card recent-card">
    <div class="card-head">
        <div>
            <h2 class="card-title">Riwayat Transaksi</h2>
            <p class="card-sub" id="reportRangeLabel">Menampilkan transaksi sesuai filter</p>
        </div>
        <div class="search-input search-sm">
            <?= icon_svg('search', '', 16) ?>
            <input type="search" id="reportSearch" placeholder="Cari no. transaksi..." autocomplete="off" aria-label="Cari transaksi">
        </div>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>No. Transaksi</th>
                    <th>Tanggal &amp; Waktu</th>
                    <th>Item</th>
                    <th>Total</th>
                    <th>Metode Pembayaran</th>
                    <th>Kasir</th>
                    <th class="col-actions">Aksi</th>
                </tr>
            </thead>
            <tbody id="reportBody">
                <tr><td colspan="7" class="table-empty">Memuat laporan&hellip;</td></tr>
            </tbody>
        </table>
    </div>
    <div class="table-footer">
        <span class="table-info" id="reportInfo">Menampilkan 0 transaksi</span>
        <div class="pagination" id="reportPagination">
            <button type="button" class="page-btn" data-page-action="prev" aria-label="Halaman sebelumnya"><?= icon_svg('chevron-left', '', 16) ?></button>
            <span class="page-numbers" id="reportPageNumbers"></span>
            <button type="button" class="page-btn" data-page-action="next" aria-label="Halaman berikutnya"><?= icon_svg('chevron-right', '', 16) ?></button>
        </div>
    </div>
</section>
