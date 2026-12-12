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
$totalQty = 0;
foreach ($data['items'] as $item) {
    $totalQty += (int) $item['qty'];
}
?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan <?= e($tx['invoice']) ?></title>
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
        .ticket-shell {
            max-width: 720px;
            margin: 0 auto;
            display: flex;
            justify-content: center;
        }
        .ticket {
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
        .kicker {
            display: inline-block;
            margin-top: 7px;
            padding: 6px 18px;
            border-radius: 999px;
            background: #7c2429;
            color: #fff7e8;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 1.3px;
        }
        .invoice {
            margin-top: 4px;
            font-size: 13px;
            font-weight: 600;
            color: #69201f;
        }
        .meta { padding: 9px 0; border-bottom: 1px dashed #cfb48c; }
        .meta-row { display: flex; justify-content: space-between; gap: 10px; font-size: 9.5px; color: #7c6553; }
        .meta-row strong { font-weight: 500; color: #4d372b; }
        .items { padding: 8px 0; border-bottom: 1px dashed #cfb48c; }
        .item { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 6px 0; }
        .item-info { flex: 1; min-width: 0; }
        .item-name { display: block; font-size: 11px; font-weight: 500; color: #4d372b; }
        .item-note { display: block; margin-top: 2px; font-size: 9px; font-style: italic; color: #8a6345; }
        .item-qty { flex-shrink: 0; font-size: 13px; font-weight: 700; color: #7c2429; }
        .summary { display: flex; justify-content: space-between; gap: 10px; padding-top: 8px; font-size: 10px; color: #7d6655; }
        .summary strong { color: #4d372b; }
        .footer { text-align: center; font-size: 9px; color: #9e8875; margin-top: 10px; line-height: 1.5; }
        .footer .thanks { font-family: 'Playfair Display', Georgia, serif; font-style: italic; font-size: 11px; color: #8b6b4b; }
        @media print {
            @page { size: 80mm auto; margin: 3mm; }
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .ticket-shell { display: block; }
            .ticket { width: 74mm; border: 0; box-shadow: none; padding: 0; }
            .brand img { width: 13mm; height: 13mm; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <span>Pratinjau struk pesanan</span>
        <div class="toolbar-actions">
            <button type="button" class="btn btn-outline" onclick="window.close()">Tutup</button>
            <button type="button" class="btn btn-primary" onclick="window.print()">Cetak Pesanan</button>
        </div>
    </div>
    <div class="ticket-shell">
        <div class="ticket">
            <div class="brand">
                <img src="<?= e($store['logo']) ?>" alt="Logo">
                <div class="store-name"><?= e($store['name']) ?></div>
                <div class="kicker">New Order</div>
                <div class="invoice"><?= e($tx['invoice']) ?></div>
            </div>
            <div class="meta">
                <div class="meta-row"><span>Tanggal</span><strong><?= date('d/m/Y H:i', strtotime($tx['created_at'])) ?></strong></div>
                <div class="meta-row"><span>Kasir</span><strong><?= e($data['cashier']) ?></strong></div>
            </div>
            <div class="items">
                <?php foreach ($data['items'] as $item): ?>
                    <div class="item">
                        <span class="item-info">
                            <span class="item-name"><?= e($item['product_name']) ?></span>
                            <?php if (!empty($item['note'])): ?><span class="item-note">Catatan: <?= e($item['note']) ?></span><?php endif; ?>
                        </span>
                        <span class="item-qty"><?= (int) $item['qty'] ?>×</span>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="summary"><span>Total item</span><strong><?= $totalQty ?> porsi</strong></div>
            <div class="footer">
                <div class="thanks">Pesanan baru</div>
                Harap segera diproses oleh dapur / karyawan.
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
