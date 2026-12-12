            </div>
        </main>
    </div>

    <div class="toast-stack" id="toastStack" aria-live="polite"></div>
    <div class="modal-root" id="modalRoot"></div>

    <script>
        window.APP = {
            page: <?= json_encode($page) ?>,
            csrf: <?= json_encode(csrf_token()) ?>,
            user: <?= json_encode($user, JSON_UNESCAPED_UNICODE) ?>,
            settings: <?= json_encode(array(
                'store_name' => $settings['store_name'],
                'tagline' => $settings['tagline'],
                'address' => $settings['address'],
                'phone' => $settings['phone'],
                'tax_percent' => (float) $settings['tax_percent'],
                'track_stock' => $settings['track_stock'] === '1',
                'logo' => settings_logo_url(),
                'receipt_footer' => $settings['receipt_footer'],
            ), JSON_UNESCAPED_UNICODE) ?>
        };
    </script>
    <script src="assets/js/core.js?v=1.2"></script>
    <?php if ($page === 'kasir'): ?>
        <script src="assets/js/kasir.js?v=1.10"></script>
    <?php elseif ($page === 'menu'): ?>
        <script src="assets/js/menu.js?v=1.5"></script>
    <?php elseif ($page === 'laporan'): ?>
        <script src="assets/js/laporan.js?v=1.2"></script>
    <?php elseif ($page === 'pengaturan'): ?>
        <script src="assets/js/pengaturan.js?v=1.0"></script>
    <?php endif; ?>
</body>
</html>
