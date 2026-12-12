<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/services.php';
require_login();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
try {
    $data = transaction_detail($id);
} catch (Exception $e) {
    http_response_code(404);
    echo '<p style="font-family:sans-serif;padding:30px">Transaksi tidak ditemukan.</p>';
    exit;
}
$tx = $data['transaction'];
$store = $data['store'];
?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk <?= e($tx['invoice']) ?></title>
    <link rel="stylesheet" href="assets/fonts/fonts.css">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 18px;
            background: #f1e7d6;
            font-family: 'Poppins', Arial, sans-serif;
            color: #3d2b24;
        }
        .toolbar {
            max-width: 720px;
            margin: 0 auto 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .toolbar span { font-size: 12px; color: #7d6655; }
        .toolbar-actions { display: flex; gap: 8px; }
        .btn {
            border: 0;
            border-radius: 8px;
            padding: 9px 16px;
            font-family: inherit;
            font-size: 12px;
            cursor: pointer;
        }
        .btn-primary { background: #7c2429; color: #fff7e8; }
        .btn-outline { background: #fffdf7; border: 1px solid #e3cda9; color: #6f5542; }
        .receipt-shell {
            max-width: 720px;
            margin: 0 auto;
            display: flex;
            justify-content: center;
        }
        .receipt {
            width: 300px;
            background: #fffdf8;
            padding: 18px 17px 16px;
            border: 1px solid #e7d6b9;
            border-radius: 10px;
            font-size: 10.5px;
            line-height: 1.5;
            box-shadow: 0 10px 30px rgba(100, 60, 30, 0.1);
        }
        .brand { text-align: center; padding-bottom: 10px; border-bottom: 1px dashed #cfb48c; }
        .brand img { width: 46px; height: 46px; object-fit: contain; margin: 0 auto 5px; display: block; }
        .store-name { font-family: 'Playfair Display', Georgia, serif; font-size: 17px; font-weight: 600; color: #4a2822; letter-spacing: 0.3px; }
        .store-meta { font-size: 9px; color: #998270; margin-top: 2px; }
        .meta { padding: 9px 0; border-bottom: 1px dashed #cfb48c; }
        .meta-row { display: flex; justify-content: space-between; gap: 10px; font-size: 9.5px; color: #7c6553; }
        .meta-row strong { font-weight: 500; color: #4d372b; }
        .items { padding: 8px 0; border-bottom: 1px dashed #cfb48c; }
        .item { display: flex; justify-content: space-between; gap: 8px; font-size: 9.8px; padding: 2px 0; }
        .item-name { flex: 1; }
        .item-qty { color: #9a8370; }
        .item-note { display: block; margin-top: 1px; font-size: 8.5px; font-style: italic; color: #8a6345; }
        .totals { padding: 7px 0 2px; }
        .row { display: flex; justify-content: space-between; font-size: 10px; padding: 2px 0; color: #7d6655; }
        .row.grand { margin-top: 4px; padding-top: 6px; border-top: 1px solid #d8bf98; font-size: 13px; color: #6c1c21; font-weight: 600; }
        .footer { text-align: center; font-size: 9px; color: #9e8875; margin-top: 9px; line-height: 1.5; }
        .thanks { font-family: 'Playfair Display', Georgia, serif; font-style: italic; font-size: 11px; color: #8b6b4b; }
        @media print {
            @page { size: 80mm auto; margin: 3mm; }
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .receipt-shell { display: block; }
            .receipt { width: 74mm; border: 0; box-shadow: none; padding: 0; }
            .brand img { width: 13mm; height: 13mm; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <span>Pratinjau struk pembayaran</span>
        <div class="toolbar-actions">
            <button type="button" class="btn btn-outline" onclick="window.close()">Tutup</button>
            <button type="button" class="btn btn-primary" onclick="window.print()">Cetak Struk</button>
        </div>
    </div>
    <div class="receipt-shell">
        <div class="receipt">
            <div class="brand">
                <img src="<?= e($store['logo']) ?>" alt="Logo">
                <div class="store-name"><?= e($store['name']) ?></div>
            </div>
            <div class="meta">
                <div class="meta-row"><span>No. Transaksi</span><strong><?= e($tx['invoice']) ?></strong></div>
                <div class="meta-row"><span>Tanggal</span><strong><?= date('d/m/Y H:i', strtotime($tx['created_at'])) ?></strong></div>
                <div class="meta-row"><span>Kasir</span><strong><?= e($data['cashier']) ?></strong></div>
                <div class="meta-row"><span>Metode</span><strong><?= e($tx['method']) ?></strong></div>
            </div>
            <div class="items">
                <?php foreach ($data['items'] as $item): ?>
                    <div class="item">
                        <span class="item-name"><?= e($item['product_name']) ?> <span class="item-qty">× <?= (int) $item['qty'] ?></span>
                            <?php if (!empty($item['note'])): ?><span class="item-note">Catatan: <?= e($item['note']) ?></span><?php endif; ?>
                        </span>
                        <span>Rp<?= number_format($item['subtotal'], 0, ',', '.') ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="totals">
                <div class="row"><span>Subtotal</span><span>Rp<?= number_format($tx['subtotal'], 0, ',', '.') ?></span></div>
                <div class="row"><span>Pajak (<?= rtrim(rtrim(number_format($data['tax_percent'], 2, ',', '.'), '0'), ',') ?>%)</span><span>Rp<?= number_format($tx['tax'], 0, ',', '.') ?></span></div>
                <div class="row grand"><span>Total</span><span>Rp<?= number_format($tx['total'], 0, ',', '.') ?></span></div>
                <div class="row"><span>Dibayar</span><span>Rp<?= number_format($tx['paid'], 0, ',', '.') ?></span></div>
                <div class="row"><span>Kembalian</span><span>Rp<?= number_format($tx['change_amount'], 0, ',', '.') ?></span></div>
            </div>
            <div class="footer">
                <div class="thanks">Terima kasih</div>
                <?= e($store['receipt_footer']) ?>
            </div>
        </div>
    </div>
    <script>
        if (new URLSearchParams(window.location.search).get('print') === '1') {
            window.addEventListener('load', function () {
                setTimeout(function () {
                    try { window.print(); } catch (e) {}
                }, 450);
            });
        }
    </script>
</body>
</html>
