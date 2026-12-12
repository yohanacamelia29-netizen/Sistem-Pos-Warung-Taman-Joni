<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/icons.php';

$settings = get_settings();
$user = current_user();
$pageTitle = isset($pageTitle) ? $pageTitle : APP_NAME;
$page = isset($page) ? $page : 'kasir';

$navItems = array(
    array('key' => 'kasir', 'label' => 'Transaksi Kasir', 'icon' => 'cart', 'href' => 'index.php?page=kasir'),
    array('key' => 'menu', 'label' => 'Kelola Menu', 'icon' => 'menu', 'href' => 'index.php?page=menu'),
    array('key' => 'laporan', 'label' => 'Laporan Penjualan', 'icon' => 'chart', 'href' => 'index.php?page=laporan'),
    array('key' => 'pengaturan', 'label' => 'Pengaturan', 'icon' => 'settings', 'href' => 'index.php?page=pengaturan'),
);
?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#7B2328">
    <title><?= e($pageTitle) ?> &middot; <?= e($settings['store_name']) ?></title>
    <link rel="icon" type="image/png" href="assets/img/logo-mark-chef-maroon.png">
    <link rel="stylesheet" href="assets/fonts/fonts.css">
    <link rel="stylesheet" href="assets/css/base.css?v=1.0">
    <link rel="stylesheet" href="assets/css/app.css?v=2.3">
</head>
<body data-page="<?= e($page) ?>" class="app-body">
    <div class="app-shell">
        <aside class="sidebar" id="sidebar">
            <a class="brand" href="index.php?page=kasir" aria-label="<?= e($settings['store_name']) ?>">
                <span class="brand-text">
                    <span class="brand-warung">Warung</span>
                    <span class="brand-taman">TAMAN</span>
                    <span class="brand-joni">joni</span>
                </span>
                <?php if (!empty($settings['logo'])): ?>
                    <img class="brand-mark" src="<?= e($settings['logo']) ?>" alt="Logo warung">
                <?php else: ?>
                    <img class="brand-mark" src="assets/img/logo-mark-chef-light.png" alt="Logo Warung Taman Joni">
                <?php endif; ?>
            </a>

            <nav class="sidebar-nav" aria-label="Navigasi utama">
                <?php foreach ($navItems as $item): ?>
                    <a class="nav-link<?= $page === $item['key'] ? ' is-active' : '' ?>" href="<?= e($item['href']) ?>"<?= $page === $item['key'] ? ' aria-current="page"' : '' ?>>
                        <span class="nav-icon"><?= icon_svg($item['icon'], '', 19) ?></span>
                        <span><?= e($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
                <div class="nav-divider"></div>
                <button type="button" class="nav-link nav-logout" data-logout>
                    <span class="nav-icon"><?= icon_svg('logout', '', 19) ?></span>
                    <span>Logout</span>
                </button>
            </nav>

            <div class="sidebar-user">
                <span class="avatar"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></span>
                <div class="sidebar-user-text">
                    <strong><?= e($user['name']) ?></strong>
                    <small><?= $user['role'] === 'admin' ? 'Administrator' : e($user['role']) ?></small>
                </div>
                <span class="online-dot" title="Online"></span>
            </div>
            <div class="sidebar-clouds" aria-hidden="true"></div>
        </aside>
        <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

        <main class="main">
            <header class="mobile-topbar">
                <button type="button" class="icon-btn" id="sidebarToggle" aria-label="Buka navigasi">
                    <?= icon_svg('menu-bars', '', 22) ?>
                </button>
                <span class="mobile-brand">Warung <strong>TAMAN JONI</strong></span>
                <span class="avatar avatar-sm"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></span>
            </header>

            <div class="page-content">
