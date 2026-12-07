<?php require_once __DIR__ . '/../includes/icons.php'; ?>
<div class="page-head">
    <div>
        <h1>Transaksi Kasir</h1>
        <p class="page-sub">Pilih menu, atur pesanan, lalu proses pembayaran pelanggan.</p>
    </div>
    <div class="page-actions">
        <span class="status-chip <?= $settings['track_stock'] === '1' ? 'is-on' : 'is-off' ?>">
            <span class="dot"></span>
            Stok <?= $settings['track_stock'] === '1' ? 'otomatis aktif' : 'otomatis nonaktif' ?>
        </span>
        <span class="clock-chip">
            <?= icon_svg('clock', '', 16) ?>
            <span id="posClock"><?= date('H:i') ?> WIB</span>
        </span>
    </div>
</div>

<div class="pos-layout">
    <section class="card pos-products">
        <div class="menu-type-tabs" id="menuTypeTabs" role="tablist" aria-label="Jenis menu">
            <button type="button" class="menu-type-tab is-active" data-menu-type="makanan" role="tab" aria-selected="true">Makanan</button>
            <button type="button" class="menu-type-tab" data-menu-type="minuman" role="tab" aria-selected="false">Minuman</button>
        </div>
        <div class="pos-toolbar">
            <div class="search-input">
                <?= icon_svg('search', '', 18) ?>
                <input type="search" id="productSearch" placeholder="Cari menu..." autocomplete="off" aria-label="Cari menu">
            </div>
        </div>
        <div class="menu-breadcrumb" id="menuBreadcrumb" hidden></div>
        <div class="product-grid" id="productGrid">
            <div class="product-skeleton"></div>
            <div class="product-skeleton"></div>
            <div class="product-skeleton"></div>
            <div class="product-skeleton"></div>
        </div>
    </section>

    <aside class="card cart-panel" id="cartPanel">
        <div class="cart-head">
            <h2 class="card-title">Keranjang Pesanan</h2>
            <button type="button" class="icon-btn icon-btn-danger" id="clearCartBtn" title="Kosongkan keranjang" aria-label="Kosongkan keranjang" disabled>
                <?= icon_svg('trash', '', 18) ?>
            </button>
        </div>

        <div class="cart-body" id="cartBody">
            <div class="cart-empty" id="cartEmpty">
                <span class="cart-empty-icon"><?= icon_svg('cart', '', 30) ?></span>
                <p>Keranjang masih kosong</p>
                <small>Pilih menu di sebelah kiri untuk memulai pesanan.</small>
            </div>
            <div class="cart-items" id="cartItems"></div>
        </div>

        <div class="cart-summary">
            <div class="payment-methods" id="paymentMethods" role="group" aria-label="Metode pembayaran">
                <button type="button" class="method-btn is-active" data-method="Tunai">Tunai</button>
                <button type="button" class="method-btn" data-method="QRIS">QRIS</button>
            </div>

            <div class="payment-breakdown">
                <div class="payment-breakdown-head">
                    <span>Rincian Pembayaran</span>
                    <span class="payment-method-badge" id="paymentMethodBadge">Tunai</span>
                </div>
                <div class="summary-row"><span>Subtotal</span><strong id="cartSubtotal">Rp0</strong></div>
                <div class="summary-row"><span>Pajak (<span id="taxPercentLabel"><?= e(rtrim(rtrim(number_format((float) $settings['tax_percent'], 2, ',', '.'), '0'), ',')) ?>%</span>)</span><strong id="cartTax">Rp0</strong></div>
                <div class="summary-row summary-total"><span>Total</span><strong id="cartTotal">Rp0</strong></div>
            </div>

            <label class="field-label" for="paidInput">Jumlah Pembayaran</label>
            <div class="money-input">
                <span>Rp</span>
                <input type="text" id="paidInput" inputmode="numeric" placeholder="0" autocomplete="off">
            </div>
            <div class="quick-cash" id="quickCash">
                <button type="button" data-cash="exact">Uang Pas</button>
                <button type="button" data-cash="50000">50.000</button>
                <button type="button" data-cash="100000">100.000</button>
            </div>
            <div class="change-row">
                <span>Kembalian</span>
                <strong id="cartChange">Rp0</strong>
            </div>
            <button type="button" class="btn btn-primary btn-block btn-lg" id="processPaymentBtn" disabled>
                <?= icon_svg('check-circle', '', 19) ?>
                <span>Proses Pembayaran</span>
            </button>
        </div>
    </aside>
</div>
