/* Pengaturan */
(function () {
    'use strict';
    var W = window.WTJ;
    var storeForm = document.getElementById('storeForm');
    if (!storeForm) return;

    var logoInput = document.getElementById('logoInput');
    var logoPreviewImg = document.getElementById('logoPreviewImg');
    var removeLogoBtn = document.getElementById('removeLogoBtn');
    var removeLogo = false;
    var objectUrl = null;

    logoInput.addEventListener('change', function () {
        var file = logoInput.files && logoInput.files[0];
        if (!file) return;
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = URL.createObjectURL(file);
        logoPreviewImg.src = objectUrl;
        removeLogo = false;
        removeLogoBtn.textContent = 'Hapus logo';
    });

    removeLogoBtn.addEventListener('click', function () {
        removeLogo = true;
        logoInput.value = '';
        logoPreviewImg.src = 'assets/img/logo-mark-chef-maroon.png';
        removeLogoBtn.textContent = 'Logo akan dihapus saat disimpan';
        W.toast('Logo akan dihapus setelah pengaturan disimpan.', 'info');
    });

    storeForm.addEventListener('submit', function (event) {
        event.preventDefault();
        var submitBtn = storeForm.querySelector('button[type="submit"]');
        var formData = new FormData(storeForm);
        if (removeLogo) {
            formData.append('remove_logo', '1');
        }
        if (!logoInput.files || !logoInput.files[0]) {
            formData.delete('logo');
        }

        W.setButtonLoading(submitBtn, true, 'Menyimpan...');
        W.api('settings_save', { method: 'POST', body: formData }).then(function (payload) {
            W.toast(payload.message, 'success');
            window.APP.settings.store_name = payload.data.settings.store_name;
            setTimeout(function () { window.location.reload(); }, 750);
        }).catch(function (error) {
            W.toast(error.message, 'error');
            W.setButtonLoading(submitBtn, false);
        });
    });

    var taxForm = document.getElementById('taxForm');
    var taxPercentInput = document.getElementById('taxPercent');
    var taxPreviewValue = document.getElementById('taxPreviewValue');
    var taxPreviewTotal = document.getElementById('taxPreviewTotal');

    function updateTaxPreview() {
        if (!taxPercentInput || !taxPreviewValue || !taxPreviewTotal) return;
        var percent = parseFloat(taxPercentInput.value);
        if (isNaN(percent) || percent < 0) percent = 0;
        if (percent > 100) percent = 100;
        var tax = Math.round(100000 * percent / 100);
        taxPreviewValue.textContent = W.formatRupiah(tax);
        taxPreviewTotal.textContent = W.formatRupiah(100000 + tax);
    }

    if (taxPercentInput) {
        taxPercentInput.addEventListener('input', updateTaxPreview);
    }

    taxForm.addEventListener('submit', function (event) {
        event.preventDefault();
        var submitBtn = taxForm.querySelector('button[type="submit"]');
        var tax = document.getElementById('taxPercent').value;
        var track = document.getElementById('trackStock').checked ? '1' : '0';
        W.setButtonLoading(submitBtn, true, 'Menyimpan...');
        W.api('settings_save', {
            method: 'POST',
            body: { tax_percent: tax, track_stock: track }
        }).then(function (payload) {
            W.toast('Pengaturan pajak dan stok disimpan.', 'success');
            window.APP.settings.tax_percent = Number(payload.data.settings.tax_percent);
            window.APP.settings.track_stock = payload.data.settings.track_stock === '1';
            W.setButtonLoading(submitBtn, false);
        }).catch(function (error) {
            W.toast(error.message, 'error');
            W.setButtonLoading(submitBtn, false);
        });
    });

    var accountForm = document.getElementById('accountForm');
    accountForm.addEventListener('submit', function (event) {
        event.preventDefault();
        var submitBtn = accountForm.querySelector('button[type="submit"]');
        var payload = {
            name: document.getElementById('accountName').value.trim(),
            username: document.getElementById('accountUsername').value.trim(),
            current_password: document.getElementById('currentPassword').value,
            new_password: document.getElementById('newPassword').value,
            confirm_password: document.getElementById('confirmPassword').value
        };

        if (payload.new_password && payload.new_password.length < 6) {
            W.toast('Password baru minimal 6 karakter.', 'error');
            return;
        }
        if (payload.new_password !== payload.confirm_password) {
            W.toast('Konfirmasi password baru tidak cocok.', 'error');
            return;
        }

        W.setButtonLoading(submitBtn, true, 'Menyimpan...');
        W.api('account_save', { method: 'POST', body: payload }).then(function (response) {
            W.toast('Akun berhasil diperbarui.', 'success');
            document.getElementById('currentPassword').value = '';
            document.getElementById('newPassword').value = '';
            document.getElementById('confirmPassword').value = '';
            window.APP.user = response.data;
            setTimeout(function () { window.location.reload(); }, 800);
        }).catch(function (error) {
            W.toast(error.message, 'error');
            W.setButtonLoading(submitBtn, false);
        });
    });
})();
