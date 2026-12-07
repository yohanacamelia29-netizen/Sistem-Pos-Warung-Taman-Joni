<?php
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
