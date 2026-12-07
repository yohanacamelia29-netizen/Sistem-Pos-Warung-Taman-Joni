<?php require_once __DIR__ . '/../includes/icons.php'; ?>
<div class="page-head">
    <div>
        <h1>Kelola Menu</h1>
        <p class="page-sub">Atur menu, harga, stok, dan ketersediaan produk.</p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-outline" id="manageCategoriesBtn">
            <?= icon_svg('tag', '', 17) ?>
            Kelola Kategori
        </button>
        <button type="button" class="btn btn-primary" id="addMenuBtn">
            <?= icon_svg('plus', '', 18) ?>
            Tambah Menu
        </button>
    </div>
</div>

<div class="mini-stat-row">
    <div class="mini-stat"><span>Total Menu</span><strong id="menuStatTotal">0</strong></div>
    <div class="mini-stat"><span>Menu Aktif</span><strong id="menuStatActive">0</strong></div>
    <div class="mini-stat"><span>Stok Menipis (&le;10)</span><strong id="menuStatLow">0</strong></div>
</div>

<section class="card menu-card">
    <div class="table-toolbar">
        <div class="search-input">
            <?= icon_svg('search', '', 18) ?>
            <input type="search" id="menuSearch" placeholder="Cari nama menu..." autocomplete="off" aria-label="Cari menu">
        </div>
        <div class="toolbar-filters">
            <div class="select-wrap select-sm">
                <select id="menuCategoryFilter" aria-label="Filter kategori">
                    <option value="all">Semua Kategori</option>
                </select>
                <?= icon_svg('chevron-down', 'select-arrow', 14) ?>
            </div>
            <div class="select-wrap select-sm">
                <select id="menuStatusFilter" aria-label="Filter status">
                    <option value="all">Semua Status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                </select>
                <?= icon_svg('chevron-down', 'select-arrow', 14) ?>
            </div>
        </div>
    </div>

    <div class="table-wrap">
        <table class="table menu-table">
            <thead>
                <tr>
                    <th class="col-no">No.</th>
                    <th>Nama Menu</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Status</th>
                    <th class="col-actions">Aksi</th>
                </tr>
            </thead>
            <tbody id="menuBody">
                <tr><td colspan="7" class="table-empty">Memuat data menu&hellip;</td></tr>
            </tbody>
        </table>
    </div>

    <div class="table-footer">
        <span class="table-info" id="menuInfo">Menampilkan 0 data</span>
        <div class="pagination" id="menuPagination">
            <button type="button" class="page-btn" data-page-action="prev" aria-label="Halaman sebelumnya"><?= icon_svg('chevron-left', '', 16) ?></button>
            <span class="page-numbers" id="menuPageNumbers"></span>
            <button type="button" class="page-btn" data-page-action="next" aria-label="Halaman berikutnya"><?= icon_svg('chevron-right', '', 16) ?></button>
        </div>
    </div>
</section>
