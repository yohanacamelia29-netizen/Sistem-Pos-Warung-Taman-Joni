<?php
require_once __DIR__ . '/db.php';

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiah($number, $withPrefix = true)
{
    $formatted = number_format((float) $number, 0, ',', '.');
    return $withPrefix ? 'Rp' . $formatted : $formatted;
}

function rupiah_short($number)
{
    $number = (float) $number;
    if ($number >= 1000000000) {
        return 'Rp' . rtrim(rtrim(number_format($number / 1000000000, 1, ',', '.'), '0'), ',') . 'M';
    }
    if ($number >= 1000000) {
        return 'Rp' . rtrim(rtrim(number_format($number / 1000000, 1, ',', '.'), '0'), ',') . 'jt';
    }
    if ($number >= 1000) {
        return rtrim(rtrim(number_format($number / 1000, 0, ',', '.'), '0'), ',') . 'K';
    }
    return 'Rp' . number_format($number, 0, ',', '.');
}

function get_settings()
{
    static $settings = null;
    if ($settings !== null) {
        return $settings;
    }
    $settings = array();
    $rows = db()->query('SELECT key, value FROM settings')->fetchAll();
    foreach ($rows as $row) {
        $settings[$row['key']] = $row['value'];
    }
    $settings += array(
        'store_name' => APP_NAME,
        'tagline' => '',
        'address' => '',
        'phone' => '',
        'tax_percent' => '0',
        'logo' => '',
        'receipt_footer' => '',
        'track_stock' => '1',
    );
    return $settings;
}

function set_setting($key, $value)
{
    $stmt = db()->prepare('INSERT INTO settings (key, value) VALUES (?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value');
    $stmt->execute(array($key, $value));
}

function current_user()
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $user = false;
    if ($user === false) {
        $stmt = db()->prepare('SELECT id, username, name, role, created_at FROM users WHERE id = ?');
        $stmt->execute(array($_SESSION['user_id']));
        $user = $stmt->fetch() ?: null;
    }
    return $user ?: null;
}

function require_login()
{
    if (!current_user()) {
        if (defined('WTJ_API_REQUEST') && WTJ_API_REQUEST) {
            json_error('Sesi login berakhir. Silakan login kembali.', 401);
        }
        header('Location: login.php');
        exit;
    }
}

function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf()
{
    $token = isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : '';
    if (!$token && isset($_POST['_csrf'])) {
        $token = $_POST['_csrf'];
    }
    if (!$token || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        json_response(array('ok' => false, 'message' => 'Sesi keamanan tidak valid. Silakan muat ulang halaman.'), 419);
    }
}

function json_response($data, $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_error($message, $status = 400)
{
    json_response(array('ok' => false, 'message' => $message), $status);
}

function request_body()
{
    $raw = file_get_contents('php://input');
    if ($raw === '' || $raw === false) {
        return $_POST;
    }
    $data = json_decode($raw, true);
    if (is_array($data)) {
        return $data;
    }
    return $_POST;
}

function product_image_url($path)
{
    if (!$path) {
        return 'assets/img/products/menu-placeholder.svg';
    }
    return $path;
}

function normalize_date_range($range, $start = '', $end = '')
{
    $today = date('Y-m-d');
    switch ($range) {
        case 'week':
            $startDate = date('Y-m-d', strtotime('monday this week'));
            $endDate = date('Y-m-d', strtotime('sunday this week'));
            break;
        case 'month':
            $startDate = date('Y-m-01');
            $endDate = date('Y-m-t');
            break;
        case 'custom':
            $startDate = $start ? date('Y-m-d', strtotime($start)) : $today;
            $endDate = $end ? date('Y-m-d', strtotime($end)) : $today;
            if ($startDate > $endDate) {
                $tmp = $startDate;
                $startDate = $endDate;
                $endDate = $tmp;
            }
            break;
        case '7days':
            $startDate = date('Y-m-d', strtotime('-6 days'));
            $endDate = $today;
            break;
        case 'all':
            $first = db()->query('SELECT MIN(created_at) FROM transactions')->fetchColumn();
            $startDate = $first ? substr($first, 0, 10) : $today;
            $endDate = $today;
            break;
        case 'today':
        default:
            $startDate = $today;
            $endDate = $today;
            break;
    }
    return array($startDate, $endDate);
}

function settings_logo_url()
{
    $settings = get_settings();
    return $settings['logo'] ? $settings['logo'] : 'assets/img/logo-mark-chef-maroon.png';
}
