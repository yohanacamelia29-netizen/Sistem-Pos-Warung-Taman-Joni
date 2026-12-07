<?php
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    header('Location: index.php?page=kasir');
    exit;
}

require_once __DIR__ . '/includes/icons.php';
$settings = get_settings();
$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? (string) $_POST['password'] : '';
    $result = attempt_login($username, $password);
    if ($result['ok']) {
        header('Location: index.php?page=kasir');
        exit;
    }
    $error = $result['message'];
}
?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#7B2328">
    <title>Login &middot; <?= e($settings['store_name']) ?></title>
    <link rel="icon" type="image/png" href="assets/img/logo-mark-chef-maroon.png">
    <link rel="stylesheet" href="assets/fonts/fonts.css">
    <link rel="stylesheet" href="assets/css/base.css?v=1.0">
    <link rel="stylesheet" href="assets/css/login.css?v=1.2">
</head>
<body class="login-body">
    <div class="login-cloud login-cloud-left" aria-hidden="true"></div>
    <div class="login-cloud login-cloud-right" aria-hidden="true"></div>

    <main class="login-wrap">
        <section class="login-card">
            <div class="login-visual">
                <img src="assets/img/products/login-hero.jpg" alt="Nasi goreng spesial Warung Taman Joni">
                <div class="login-visual-shade"></div>
                <div class="login-visual-brand">
                    <h2>Rasa rumahan<br>yang selalu dirindukan.</h2>
                    <p>Bahan segar, bumbu pilihan, dimasak dengan sepenuh hati.</p>
                </div>
                <div class="login-visual-badge">
                    <?= icon_svg('star', '', 14) ?>
                    <span>Favorit pelanggan</span>
                </div>
            </div>

            <div class="login-panel">
                <div class="login-brand">
                    <span class="login-brand-text">
                        <span class="login-brand-warung">Warung</span>
                        <span class="login-brand-taman">TAMAN</span>
                        <span class="login-brand-joni">joni</span>
                    </span>
                    <?php if (!empty($settings['logo'])): ?>
                        <img src="<?= e($settings['logo']) ?>" alt="Logo warung" class="login-brand-mark">
                    <?php else: ?>
                        <img src="assets/img/logo-mark-chef-maroon.png" alt="Logo Warung Taman Joni" class="login-brand-mark">
                    <?php endif; ?>
                </div>

                <div class="login-heading">
                    <h1>Selamat Datang!</h1>
                    <p>Silakan login untuk melanjutkan</p>
                </div>

                <?php if ($error): ?>
                    <div class="login-alert" role="alert">
                        <?= icon_svg('alert', '', 16) ?>
                        <span><?= e($error) ?></span>
                    </div>
                <?php endif; ?>

                <form method="post" action="login.php" class="login-form" id="loginForm" autocomplete="on">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <label class="field-label" for="username">Username</label>
                    <div class="input-wrap">
                        <span class="input-icon"><?= icon_svg('user', '', 18) ?></span>
                        <input type="text" id="username" name="username" placeholder="Username" value="<?= e($username) ?>" required autofocus autocomplete="username">
                    </div>

                    <label class="field-label" for="password">Password</label>
                    <div class="input-wrap">
                        <span class="input-icon"><?= icon_svg('lock', '', 18) ?></span>
                        <input type="password" id="password" name="password" placeholder="Password" required autocomplete="current-password">
                        <button type="button" class="password-toggle" id="passwordToggle" aria-label="Tampilkan password">
                            <?= icon_svg('eye', '', 18) ?>
                        </button>
                    </div>

                    <button type="submit" class="login-button" id="loginButton">
                        <span class="button-label">Login</span>
                        <span class="button-spinner" aria-hidden="true"></span>
                    </button>
                </form>

                <div class="login-footnote">
                    <span class="note-line"></span>
                    <p>Akun demo&nbsp;: <strong>admin</strong> &nbsp;/&nbsp; <strong>admin123</strong></p>
                    <span class="note-line"></span>
                </div>
                <p class="login-copyright">&copy; <?= date('Y') ?> <?= e($settings['store_name']) ?>. Semua hak dilindungi.</p>
            </div>
        </section>
    </main>

    <script>
        (function () {
            var toggle = document.getElementById('passwordToggle');
            var password = document.getElementById('password');
            var form = document.getElementById('loginForm');
            var button = document.getElementById('loginButton');
            if (toggle && password) {
                toggle.addEventListener('click', function () {
                    var isPassword = password.type === 'password';
                    password.type = isPassword ? 'text' : 'password';
                    toggle.innerHTML = isPassword
                        ? '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3l18 18"/><path d="M10.6 6.1A10.9 10.9 0 0 1 12 5.5c6.5 0 10 6.5 10 6.5a18 18 0 0 1-3.2 4"/><path d="M6.6 6.6C3.6 8.4 2 12 2 12s3.5 6.5 10 6.5a10.6 10.6 0 0 0 4.2-.9"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>'
                        : '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-6.5 10-6.5S22 12 22 12s-3.5 6.5-10 6.5S2 12 2 12z"/><circle cx="12" cy="12" r="2.7"/></svg>';
                    toggle.setAttribute('aria-label', isPassword ? 'Sembunyikan password' : 'Tampilkan password');
                });
            }
            if (form && button) {
                form.addEventListener('submit', function () {
                    if (form.checkValidity()) {
                        button.classList.add('is-loading');
                        button.disabled = true;
                    }
                });
            }
        })();
    </script>
</body>
</html>
