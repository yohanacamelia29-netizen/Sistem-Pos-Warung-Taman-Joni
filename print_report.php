<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/services.php';
require_login();

$settings = get_settings();
$range = isset($_GET['range']) ? $_GET['range'] : 'today';
$startParam = isset($_GET['start']) ? $_GET['start'] : '';
$endParam = isset($_GET['end']) ? $_GET['end'] : '';
list($startDate, $endDate) = normalize_date_range($range, $startParam, $endParam);
$start = $startDate . ' 00:00:00';
$end = $endDate . ' 23:59:59';

$summary = range_summary($start, $end);
$chart = report_chart($startDate, $endDate);

$stmt = db()->prepare("
    SELECT t.invoice, t.created_at, t.subtotal, t.tax, t.total, t.method, u.name AS cashier,
           (SELECT GROUP_CONCAT(ti.product_name || ' x' || ti.qty, ', ') FROM transaction_items ti WHERE ti.transaction_id = t.id) AS items
    FROM transactions t
    LEFT JOIN users u ON u.id = t.user_id
    WHERE t.created_at BETWEEN ? AND ?
    ORDER BY t.created_at ASC, t.id ASC
");
$stmt->execute(array($start, $end));
$transactions = $stmt->fetchAll();

$rangeLabels = array(
    'today' => 'Hari Ini',
    'week' => 'Minggu Ini',
    'month' => 'Bulan Ini',
    'custom' => 'Rentang Tanggal',
    '7days' => '7 Hari Terakhir',
    'all' => 'Semua Periode',
);
$rangeLabel = isset($rangeLabels[$range]) ? $rangeLabels[$range] : 'Periode Laporan';
$logo = settings_logo_url();
$maxChart = $chart['values'] ? max($chart['values']) : 0;
?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan <?= e($startDate) ?> - <?= e($endDate) ?></title>
    <link rel="stylesheet" href="assets/fonts/fonts.css">
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body {
            font-family: 'Poppins', Arial, sans-serif;
            background: #f2e8d7;
            color: #3d2b24;
            font-size: 10.5px;
            padding: 22px;
        }
        .print-toolbar {
            max-width: 980px;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .print-toolbar span { font-size: 11px; color: #7d6655; }
        .print-toolbar .actions { display: flex; gap: 8px; }
        .btn {
            border: 0; border-radius: 8px; padding: 9px 16px;
            font-family: inherit; font-size: 12px; cursor: pointer;
        }
        .btn-primary { background: #7c2429; color: #fff8e9; }
        .btn-outline { background: #fffdf7; border: 1px solid #e3cda9; color: #6f5542; }
        .report {
            max-width: 980px;
            margin: 0 auto;
            background: #fffdf8;
            border: 1px solid #e7d6b9;
            border-radius: 12px;
            padding: 30px 34px 26px;
            box-shadow: 0 12px 36px rgba(100, 60, 30, 0.1);
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 24px;
            padding-bottom: 16px;
            border-bottom: 2px solid #7c2429;
        }
        .brand { display: flex; align-items: center; gap: 12px; }
        .brand img { width: 58px; height: 58px; object-fit: contain; }
        .brand-name { font-family: 'Playfair Display', Georgia, serif; font-size: 20px; font-weight: 700; color: #702126; letter-spacing: 0.5px; }
        .brand-tag { font-size: 9px; color: #9b8370; margin-top: 2px; }
        .brand-address { font-size: 9px; color: #8e7663; margin-top: 3px; line-height: 1.5; }
        .report-title { text-align: right; }
        .report-title h1 {
            margin: 0;
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 21px;
            color: #762127;
            letter-spacing: 0.4px;
        }
        .report-title .range {
            display: inline-block;
            margin-top: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            background: #f9edd7;
            border: 1px solid #edd6ae;
            color: #8f6930;
            font-size: 9px;
            font-weight: 500;
        }
        .report-title .printed { margin-top: 5px; font-size: 8.5px; color: #a18a76; }
        .summary {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin: 18px 0;
        }
        .summary-card {
            border: 1px solid #ecd9b7;
            border-radius: 9px;
            background: #fffbf3;
            padding: 11px 12px;
        }
        .summary-card span { display: block; font-size: 8.5px; color: #9a8370; }
        .summary-card strong { display: block; margin-top: 3px; font-size: 15px; color: #6c2225; letter-spacing: -0.2px; }
        .section-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 18px 0 9px;
            font-size: 11px;
            font-weight: 600;
            color: #594134;
        }
        .section-title small { font-size: 8.5px; color: #a18a76; font-weight: 400; }
        .chart {
            display: flex;
            align-items: flex-end;
            gap: 4px;
            height: 120px;
            padding: 10px 8px 0;
            border: 1px solid #ecd9b7;
            border-radius: 9px;
            background: repeating-linear-gradient(to top, transparent 0, transparent 29px, #f2e6d3 30px);
            overflow: hidden;
        }
        .chart-col { flex: 1; min-width: 8px; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; height: 100%; gap: 3px; }
        .chart-bar { width: 100%; max-width: 22px; border-radius: 3px 3px 0 0; background: linear-gradient(180deg, #9a363c, #7c2429); min-height: 2px; }
        .chart-label { font-size: 6.5px; color: #a18a76; white-space: nowrap; }
        .chart-caption { margin-top: 5px; font-size: 8px; color: #a18a76; text-align: right; }
        table { width: 100%; border-collapse: collapse; }
        th {
            padding: 7px 7px;
            background: #f8edd9;
            border-bottom: 1px solid #e6d3b1;
            font-size: 8.5px;
            font-weight: 600;
            color: #705947;
            text-align: left;
            white-space: nowrap;
        }
        td {
            padding: 6px 7px;
            border-bottom: 1px solid #f1e5d2;
            font-size: 8.5px;
            color: #604b3e;
            vertical-align: top;
        }
        tr:nth-child(even) td { background: #fffcf6; }
        td.num { font-weight: 500; color: #4b3629; white-space: nowrap; }
        .items-cell { max-width: 250px; color: #8e7864; line-height: 1.45; }
        .method { color: #7c6553; }
        .totals-row td {
            border-top: 1.5px solid #dbc5a1;
            border-bottom: 0;
            font-size: 9px;
            font-weight: 600;
            color: #6c2225;
            background: #fffaf0 !important;
        }
        .footer {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 24px;
            margin-top: 24px;
            padding-top: 12px;
            border-top: 1px dashed #dfcba9;
            font-size: 8.5px;
            color: #9c8573;
        }
        .signature { text-align: center; min-width: 130px; }
        .signature-line { margin-top: 42px; border-top: 1px solid #cbb28c; padding-top: 4px; font-size: 8.5px; color: #7d6655; }
        @media print {
            @page { size: A4 portrait; margin: 12mm; }
            body { background: #fff; padding: 0; font-size: 9.5px; }
            .print-toolbar { display: none; }
            .report { max-width: none; border: 0; border-radius: 0; box-shadow: none; padding: 0; }
            tr { page-break-inside: avoid; }
            thead { display: table-header-group; }
        }
        @media (max-width: 700px) {
            body { padding: 10px; }
            .report { padding: 18px 15px; }
            .head { flex-direction: column; }
            .report-title { text-align: left; }
            .summary { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>
    <div class="print-toolbar">
        <span>Pratinjau laporan penjualan &middot; <?= e($startDate) ?> s/d <?= e($endDate) ?></span>
        <div class="actions">
            <button type="button" class="btn btn-outline" onclick="window.close()">Tutup</button>
            <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="report">
        <div class="head">
            <div class="brand">
                <img src="<?= e($logo) ?>" alt="Logo">
                <div>
                    <div class="brand-name"><?= e($settings['store_name']) ?></div>
                    <?php if ($settings['tagline']): ?><div class="brand-tag"><?= e($settings['tagline']) ?></div><?php endif; ?>
                    <div class="brand-address">
                        <?= e($settings['address']) ?><br>
                        <?php if ($settings['phone']): ?>Telp. <?= e($settings['phone']) ?><?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="report-title">
                <h1>Laporan Penjualan</h1>
                <span class="range"><?= e($rangeLabel) ?> &middot; <?= date('d/m/Y', strtotime($startDate)) ?> – <?= date('d/m/Y', strtotime($endDate)) ?></span>
                <div class="printed">Dicetak <?= date('d/m/Y H:i') ?> WIB</div>
            </div>
        </div>

        <div class="summary">
            <div class="summary-card"><span>Total Pendapatan</span><strong><?= rupiah($summary['total_sales']) ?></strong></div>
            <div class="summary-card"><span>Total Transaksi</span><strong><?= number_format($summary['transaction_count'], 0, ',', '.') ?></strong></div>
            <div class="summary-card"><span>Produk Terjual</span><strong><?= number_format($summary['products_sold'], 0, ',', '.') ?> porsi</strong></div>
            <div class="summary-card"><span>Rata-rata Transaksi</span><strong><?= rupiah($summary['average']) ?></strong></div>
        </div>

        <div class="section-title">Grafik Penjualan <small>Total <?= rupiah(array_sum($chart['values'])) ?></small></div>
        <div class="chart">
            <?php if ($chart['values']): ?>
                <?php foreach ($chart['values'] as $i => $value): ?>
                    <?php
                    $height = $maxChart > 0 ? max(1, round(($value / $maxChart) * 100)) : 2;
                    $barHeight = max(2, round($height * 0.88));
                    $showLabel = count($chart['values']) <= 16 || $i % 3 === 0 || $i === count($chart['values']) - 1;
                    ?>
                    <div class="chart-col" title="<?= e($chart['labels'][$i]) ?>: <?= rupiah($value) ?>">
                        <div class="chart-bar" style="height: <?= $barHeight ?>%"></div>
                        <?php if ($showLabel): ?><span class="chart-label"><?= e($chart['labels'][$i]) ?></span><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div class="chart-caption">Skala maksimum <?= rupiah($maxChart) ?></div>

        <div class="section-title">Riwayat Transaksi <small><?= number_format(count($transactions), 0, ',', '.') ?> transaksi</small></div>
        <table>
            <thead>
                <tr>
                    <th style="width:28px">No</th>
                    <th>No. Transaksi</th>
                    <th>Tanggal &amp; Waktu</th>
                    <th>Item Pesanan</th>
                    <th>Total</th>
                    <th>Metode</th>
                    <th>Kasir</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$transactions): ?>
                    <tr><td colspan="7" style="text-align:center;padding:24px;color:#a18a76">Tidak ada transaksi pada periode ini.</td></tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($transactions as $trx): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td class="num">#<?= e($trx['invoice']) ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($trx['created_at'])) ?></td>
                            <td class="items-cell"><?= e($trx['items']) ?></td>
                            <td class="num"><?= rupiah($trx['total']) ?></td>
                            <td class="method"><?= e($trx['method']) ?></td>
                            <td><?= e($trx['cashier'] ? $trx['cashier'] : 'Kasir') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="totals-row">
                        <td colspan="4">Total Pendapatan</td>
                        <td><?= rupiah($summary['total_sales']) ?></td>
                        <td colspan="2"></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="footer">
            <div>
                Laporan ini dihasilkan secara otomatis oleh sistem kasir <?= e($settings['store_name']) ?>.<br>
                <?= e($settings['address']) ?>
            </div>
            <div class="signature">
                <div class="signature-line">Penanggung Jawab</div>
            </div>
        </div>
    </div>

    <script>
        if (new URLSearchParams(window.location.search).get('print') === '1') {
            window.addEventListener('load', function () {
                setTimeout(function () {
                    try { window.print(); } catch (e) {}
                }, 500);
            });
        }
    </script>
</body>
</html>
