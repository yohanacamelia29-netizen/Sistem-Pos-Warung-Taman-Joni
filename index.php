<?php
/**
 * Entry point aplikasi Warung Taman Joni.
 *
 * Di Vercel seluruh request diarahkan ke file ini oleh vercel.json.
 * Saat berjalan sebagai router PHP built-in server, file ini melayani aset
 * statis dan meneruskan endpoint PHP lain (login, api, cetak) ke file aslinya.
 */
if (PHP_SAPI === 'cli-server' && !empty($_SERVER['REQUEST_URI'])) {
    $requestPath = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

    // Aset statis (CSS, JS, font, gambar) dilayani langsung oleh PHP built-in server.
    if (strpos($requestPath, '/assets/') === 0) {
        $assetsRoot = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'assets');
        $file = realpath(__DIR__ . $requestPath);
        if ($assetsRoot !== false && $file !== false
            && strpos($file, $assetsRoot . DIRECTORY_SEPARATOR) === 0
            && is_file($file)) {
            return false;
        }
    }

    // Upload pengguna bisa berada di folder sementara (/tmp) saat di Vercel.
    if (strpos($requestPath, '/uploads/') === 0) {
        require_once __DIR__ . '/config.php';
        $relative = ltrim(substr($requestPath, strlen('/uploads/')), '/');
        $relative = str_replace('/', DIRECTORY_SEPARATOR, $relative);

        $uploadRoot = realpath(UPLOAD_PATH);
        $runtimeFile = realpath(UPLOAD_PATH . DIRECTORY_SEPARATOR . $relative);
        if ($uploadRoot !== false && $runtimeFile !== false
            && strpos($runtimeFile, $uploadRoot . DIRECTORY_SEPARATOR) === 0
            && is_file($runtimeFile)) {
            $mimes = array(
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'webp' => 'image/webp',
                'gif' => 'image/gif',
                'svg' => 'image/svg+xml',
            );
            $ext = strtolower(pathinfo($runtimeFile, PATHINFO_EXTENSION));
            if (isset($mimes[$ext])) {
                header('Content-Type: ' . $mimes[$ext]);
                header('Content-Length: ' . filesize($runtimeFile));
                header('Cache-Control: public, max-age=86400');
                readfile($runtimeFile);
                return;
            }
        }

        $bundledRoot = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'uploads');
        $bundledFile = realpath(__DIR__ . $requestPath);
        if ($bundledRoot !== false && $bundledFile !== false
            && strpos($bundledFile, $bundledRoot . DIRECTORY_SEPARATOR) === 0
            && is_file($bundledFile)) {
            return false;
        }
    }

    // Teruskan endpoint PHP di root ke file aslinya.
    $endpoint = basename($requestPath);
    $endpoints = array('login.php', 'api.php', 'print_report.php', 'print_order.php', 'print_receipt.php');
    if (in_array($endpoint, $endpoints, true)
        && ($requestPath === '/' . $endpoint || $requestPath === '/index.php/' . $endpoint)) {
        require __DIR__ . '/' . $endpoint;
        return;
    }

    // Hanya halaman utama yang boleh dirender; path lain (termasuk file internal) ditolak.
    if ($requestPath !== '/' && $requestPath !== '/index.php') {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Halaman tidak ditemukan.';
        return;
    }
}

require_once __DIR__ . '/includes/auth.php';

$page = isset($_GET['page']) ? preg_replace('/[^a-z]/', '', $_GET['page']) : 'kasir';
$routes = array(
    'kasir' => array('file' => 'kasir.php', 'title' => 'Transaksi Kasir'),
    'menu' => array('file' => 'menu.php', 'title' => 'Kelola Menu'),
    'laporan' => array('file' => 'laporan.php', 'title' => 'Laporan Penjualan'),
    'pengaturan' => array('file' => 'pengaturan.php', 'title' => 'Pengaturan'),
);

if (!isset($routes[$page])) {
    $page = 'kasir';
}

require_login();
$route = $routes[$page];
$pageTitle = $route['title'];

require __DIR__ . '/includes/header.php';
require __DIR__ . '/pages/' . $route['file'];
require __DIR__ . '/includes/footer.php';
