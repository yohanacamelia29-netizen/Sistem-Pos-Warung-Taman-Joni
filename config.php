<?php
/**
 * Konfigurasi utama Warung Taman Joni
 */
date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'Warung Taman Joni');
define('BASE_PATH', __DIR__);

// Di Vercel, folder proyek bersifat read-only. Database dan upload disalin ke /tmp
// agar aplikasi tetap bisa dibaca dan ditulis tanpa mengubah kode database.
$isVercelRuntime = getenv('VERCEL') === '1' || getenv('NOW_ENTRYPOINT') !== false;

if ($isVercelRuntime) {
    $runtimeRoot = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'warung-taman-joni';
    define('DATA_PATH', $runtimeRoot . DIRECTORY_SEPARATOR . 'data');
    define('UPLOAD_PATH', $runtimeRoot . DIRECTORY_SEPARATOR . 'uploads');
} else {
    define('DATA_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'data');
    define('UPLOAD_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'uploads');
}
define('DB_PATH', DATA_PATH . DIRECTORY_SEPARATOR . 'warung_taman_joni.sqlite');

if (!is_dir(DATA_PATH)) {
    @mkdir(DATA_PATH, 0775, true);
}
if (!is_dir(UPLOAD_PATH . DIRECTORY_SEPARATOR . 'products')) {
    @mkdir(UPLOAD_PATH . DIRECTORY_SEPARATOR . 'products', 0775, true);
}
if (!is_dir(UPLOAD_PATH . DIRECTORY_SEPARATOR . 'logo')) {
    @mkdir(UPLOAD_PATH . DIRECTORY_SEPARATOR . 'logo', 0775, true);
}

if ($isVercelRuntime) {
    // Salin database bawaan repo ke penyimpanan sementara yang bisa ditulis.
    $seedDb = BASE_PATH . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'warung_taman_joni.sqlite';
    if (!is_file(DB_PATH) && is_file($seedDb)) {
        @copy($seedDb, DB_PATH);
    }

    // Salin berkas upload bawaan (jika ada) agar logo/gambar tetap tersedia.
    $seedUploads = BASE_PATH . DIRECTORY_SEPARATOR . 'uploads';
    if (is_dir($seedUploads)) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($seedUploads, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($iterator as $item) {
            $target = UPLOAD_PATH . DIRECTORY_SEPARATOR . $iterator->getSubPathName();
            if ($item->isDir()) {
                if (!is_dir($target)) {
                    @mkdir($target, 0775, true);
                }
            } elseif (!is_file($target)) {
                @copy($item->getPathname(), $target);
            }
        }
    }
}

if ($isVercelRuntime) {
    // Vercel menjalankan banyak instance function; sesi PHP berbasis file di
    // /tmp tidak terbaca lintas instance. Gunakan sesi cookie bertanda tangan.
    require_once __DIR__ . '/includes/stateless_session.php';
    define('WTJ_STATELESS_SESSION', true);
    wtj_stateless_session_boot();
} elseif (session_status() === PHP_SESSION_NONE) {
    session_name('warung_taman_joni_session');
    session_start();
}
