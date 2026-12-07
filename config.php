<?php
/**
 * Konfigurasi utama Warung Taman Joni
 */
date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'Warung Taman Joni');
define('BASE_PATH', __DIR__);
define('DATA_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'data');
define('DB_PATH', DATA_PATH . DIRECTORY_SEPARATOR . 'warung_taman_joni.sqlite');
define('UPLOAD_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'uploads');

if (!is_dir(DATA_PATH)) {
    @mkdir(DATA_PATH, 0775, true);
}
if (!is_dir(UPLOAD_PATH . DIRECTORY_SEPARATOR . 'products')) {
    @mkdir(UPLOAD_PATH . DIRECTORY_SEPARATOR . 'products', 0775, true);
}
if (!is_dir(UPLOAD_PATH . DIRECTORY_SEPARATOR . 'logo')) {
    @mkdir(UPLOAD_PATH . DIRECTORY_SEPARATOR . 'logo', 0775, true);
}

if (session_status() === PHP_SESSION_NONE) {
    session_name('warung_taman_joni_session');
    session_start();
}
