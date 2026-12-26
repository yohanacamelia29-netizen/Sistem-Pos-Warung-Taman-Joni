<?php
define('WTJ_API_REQUEST', true);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/services.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$action = isset($_GET['action']) ? $_GET['action'] : '';
$method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';
$body = request_body();

try {
    switch ($action) {
        case 'login':
            if ($method !== 'POST') {
                json_error('Metode tidak diizinkan.', 405);
            }
            $result = attempt_login(isset($body['username']) ? $body['username'] : '', isset($body['password']) ? $body['password'] : '');
            if (!$result['ok']) {
                json_error($result['message'], 401);
            }
            json_response(array('ok' => true, 'data' => $result['user'], 'csrf' => csrf_token()));

        case 'logout':
            logout_user();
            json_response(array('ok' => true));

        case 'me':
            if (!current_user()) {
                json_error('Belum login.', 401);
            }
            json_response(array('ok' => true, 'data' => current_user(), 'csrf' => csrf_token()));

        case 'products':
            require_login();
            json_response(array('ok' => true, 'data' => products_payload()));

        case 'product_save':
            require_login();
            verify_csrf();
            if ($method !== 'POST') {
                json_error('Metode tidak diizinkan.', 405);
            }
            json_response(array('ok' => true, 'data' => save_product($body), 'message' => 'Menu berhasil disimpan.'));

        case 'product_delete':
            require_login();
            verify_csrf();
            delete_product((int) (isset($body['id']) ? $body['id'] : 0));
            json_response(array('ok' => true, 'message' => 'Menu berhasil dihapus.'));

        case 'product_toggle':
            require_login();
            verify_csrf();
            $id = (int) (isset($body['id']) ? $body['id'] : 0);
            $stmt = db()->prepare('SELECT status FROM products WHERE id = ?');
            $stmt->execute(array($id));
            $status = $stmt->fetchColumn();
            if ($status === false) {
                json_error('Menu tidak ditemukan.', 404);
            }
            $newStatus = $status === 'active' ? 'inactive' : 'active';
            $up = db()->prepare('UPDATE products SET status = ? WHERE id = ?');
            $up->execute(array($newStatus, $id));
            json_response(array('ok' => true, 'status' => $newStatus, 'message' => 'Status menu diperbarui.'));

        case 'categories':
            require_login();
            $rows = db()->query('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count FROM categories c ORDER BY c.sort_order, c.id')->fetchAll();
            json_response(array('ok' => true, 'data' => $rows));

        case 'category_save':
            require_login();
            verify_csrf();
            $name = trim(isset($body['name']) ? $body['name'] : '');
            $id = (int) (isset($body['id']) ? $body['id'] : 0);
            $menuTypeProvided = isset($body['menu_type']);
            $menuType = (isset($body['menu_type']) && $body['menu_type'] === 'minuman') ? 'minuman' : 'makanan';
            if ($name === '') {
                json_error('Nama kategori wajib diisi.');
            }
            if ($id) {
                if ($menuTypeProvided) {
                    $stmt = db()->prepare('UPDATE categories SET name = ?, menu_type = ? WHERE id = ?');
                    $stmt->execute(array($name, $menuType, $id));
                } else {
                    $stmt = db()->prepare('UPDATE categories SET name = ? WHERE id = ?');
                    $stmt->execute(array($name, $id));
                }
            } else {
                $stmt = db()->prepare('INSERT INTO categories (name, menu_type, sort_order) VALUES (?, ?, (SELECT COALESCE(MAX(sort_order),0)+1 FROM categories))');
                $stmt->execute(array($name, $menuType));
                $id = (int) db()->lastInsertId();
            }
            json_response(array('ok' => true, 'data' => array('id' => $id, 'name' => $name, 'menu_type' => $menuType), 'message' => 'Kategori berhasil disimpan.'));

        case 'category_delete':
            require_login();
            verify_csrf();
            $id = (int) (isset($body['id']) ? $body['id'] : 0);
            $stmt = db()->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
            $stmt->execute(array($id));
            if ((int) $stmt->fetchColumn() > 0) {
                json_error('Kategori masih digunakan oleh menu. Pindahkan menu terlebih dahulu.');
            }
            $stmt = db()->prepare('DELETE FROM categories WHERE id = ?');
            $stmt->execute(array($id));
            json_response(array('ok' => true, 'message' => 'Kategori berhasil dihapus.'));

        case 'transaction_create':
            require_login();
            verify_csrf();
            if ($method !== 'POST') {
                json_error('Metode tidak diizinkan.', 405);
            }
            json_response(array('ok' => true, 'data' => create_transaction($body), 'message' => 'Transaksi berhasil diproses.'));

        case 'transactions':
            require_login();
            json_response(array('ok' => true, 'data' => transactions_payload()));

        case 'transaction_detail':
            require_login();
            $id = (int) (isset($_GET['id']) ? $_GET['id'] : 0);
            json_response(array('ok' => true, 'data' => transaction_detail($id)));

        case 'reports':
            require_login();
            json_response(array('ok' => true, 'data' => reports_payload()));

        case 'report_export':
            require_login();
            export_report();
            break;

        case 'settings':
            require_login();
            $s = get_settings();
            unset($s['logo']);
            json_response(array('ok' => true, 'data' => $s, 'logo_url' => settings_logo_url()));

        case 'settings_save':
            require_login();
            verify_csrf();
            json_response(array('ok' => true, 'data' => save_settings($body), 'message' => 'Pengaturan berhasil disimpan.'));

        case 'account_save':
            require_login();
            verify_csrf();
            json_response(array('ok' => true, 'data' => save_account($body), 'message' => 'Akun berhasil diperbarui.'));

        default:
            json_error('Aksi tidak dikenal.', 404);
    }
} catch (Exception $e) {
    json_response(array('ok' => false, 'message' => $e->getMessage()), 500);
}
