<?php require_once __DIR__ . '/../includes/icons.php'; ?>
<div class="page-head">
    <div>
        <h1>Pengaturan</h1>
        <p class="page-sub">Sesuaikan identitas warung, pajak, dan akun pengguna.</p>
    </div>
    <div class="page-actions">
        <span class="chip chip-outline"><?= icon_svg('info', '', 14) ?> Perubahan langsung tersimpan setelah menekan tombol simpan</span>
    </div>
</div>

<div class="settings-grid">
    <section class="card settings-card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Informasi Warung</h2>
                <p class="card-sub">Identitas ini tampil di sidebar, struk, dan laporan.</p>
            </div>
        </div>
        <form id="storeForm" class="settings-form" enctype="multipart/form-data">
            <div class="logo-uploader">
                <div class="logo-preview" id="logoPreview">
                    <img src="<?= e(settings_logo_url()) ?>" alt="Logo warung" id="logoPreviewImg">
                </div>
                <div class="logo-upload-actions">
                    <label class="btn btn-outline btn-sm file-btn">
                        <?= icon_svg('upload', '', 16) ?>
                        Unggah Logo
                        <input type="file" id="logoInput" name="logo" accept="image/png,image/jpeg,image/webp,image/gif" hidden>
                    </label>
                    <button type="button" class="btn btn-ghost btn-sm" id="removeLogoBtn">Hapus logo</button>
                    <small>PNG, JPG, WEBP, atau GIF. Maksimal 5 MB.</small>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-field">
                    <label for="storeName">Nama Warung</label>
                    <input type="text" id="storeName" name="store_name" value="<?= e($settings['store_name']) ?>" required>
                </div>
                <div class="form-field">
                    <label for="storeTagline">Tagline</label>
                    <input type="text" id="storeTagline" name="tagline" value="<?= e($settings['tagline']) ?>" placeholder="Masakan rumahan, rasa istimewa">
                </div>
                <div class="form-field form-field-full">
                    <label for="storeAddress">Alamat Warung</label>
                    <textarea id="storeAddress" name="address" rows="2" placeholder="Alamat lengkap warung"><?= e($settings['address']) ?></textarea>
                </div>
                <div class="form-field">
                    <label for="storePhone">Nomor Telepon</label>
                    <input type="text" id="storePhone" name="phone" value="<?= e($settings['phone']) ?>" placeholder="08xx-xxxx-xxxx">
                </div>
                <div class="form-field">
                    <label for="receiptFooter">Catatan Struk</label>
                    <input type="text" id="receiptFooter" name="receipt_footer" value="<?= e($settings['receipt_footer']) ?>" placeholder="Terima kasih telah berkunjung">
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan Informasi</button>
            </div>
        </form>
    </section>

    <section class="card settings-card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Pajak &amp; Stok</h2>
                <p class="card-sub">Atur perhitungan pajak dan pengurangan stok.</p>
            </div>
        </div>
        <form id="taxForm" class="settings-form">
            <div class="form-field">
                <label for="taxPercent">Persentase Pajak</label>
                <div class="input-suffix">
                    <input type="number" id="taxPercent" name="tax_percent" min="0" max="100" step="0.1" value="<?= e($settings['tax_percent']) ?>">
                    <span>%</span>
                </div>
                <small class="field-hint">Isi 0 jika tidak menggunakan pajak.</small>
            </div>
            <label class="switch-row" for="trackStock">
                <span>
                    <strong>Kurangi stok otomatis</strong>
                    <small>Stok berkurang setiap transaksi berhasil dan dicek saat pembayaran.</small>
                </span>
                <span class="switch">
                    <input type="checkbox" id="trackStock" name="track_stock" value="1" <?= $settings['track_stock'] === '1' ? 'checked' : '' ?>>
                    <span class="switch-track"></span>
                </span>
            </label>
            <div class="tax-preview">
                <span class="tax-preview-label">Contoh perhitungan</span>
                <div class="tax-preview-row"><span>Belanja</span><strong>Rp100.000</strong></div>
                <div class="tax-preview-row"><span>Pajak</span><strong id="taxPreviewValue">Rp<?= number_format(round(100000 * (float) $settings['tax_percent'] / 100), 0, ',', '.') ?></strong></div>
                <div class="tax-preview-row tax-preview-total"><span>Total dibayar</span><strong id="taxPreviewTotal">Rp<?= number_format(100000 + round(100000 * (float) $settings['tax_percent'] / 100), 0, ',', '.') ?></strong></div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
            </div>
        </form>
    </section>

    <section class="card settings-card settings-card-wide">
        <div class="card-head">
            <div>
                <h2 class="card-title">Informasi Akun</h2>
                <p class="card-sub">Perbarui data login dan password administrator.</p>
            </div>
            <span class="badge badge-maroon"><?= e($user['role'] === 'admin' ? 'Administrator' : $user['role']) ?></span>
        </div>
        <form id="accountForm" class="settings-form">
            <div class="form-grid">
                <div class="form-field">
                    <label for="accountName">Nama Lengkap</label>
                    <input type="text" id="accountName" name="name" value="<?= e($user['name']) ?>" required>
                </div>
                <div class="form-field">
                    <label for="accountUsername">Username</label>
                    <input type="text" id="accountUsername" name="username" value="<?= e($user['username']) ?>" required autocomplete="username">
                </div>
            </div>
            <div class="form-note form-note-spaced"><?= icon_svg('info', '', 16) ?> Biarkan kolom password kosong jika tidak ingin mengubah password.</div>
            <div class="form-grid form-grid-3">
                <div class="form-field">
                    <label for="currentPassword">Password Saat Ini</label>
                    <input type="password" id="currentPassword" name="current_password" autocomplete="current-password" placeholder="Password saat ini">
                </div>
                <div class="form-field">
                    <label for="newPassword">Password Baru</label>
                    <input type="password" id="newPassword" name="new_password" autocomplete="new-password" placeholder="Minimal 6 karakter">
                </div>
                <div class="form-field">
                    <label for="confirmPassword">Konfirmasi Password Baru</label>
                    <input type="password" id="confirmPassword" name="confirm_password" autocomplete="new-password" placeholder="Ulangi password baru">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Perbarui Akun</button>
            </div>
        </form>
    </section>
</div>
