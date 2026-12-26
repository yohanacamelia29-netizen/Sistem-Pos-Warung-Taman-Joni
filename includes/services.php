<?php
require_once __DIR__ . '/helpers.php';

function range_summary($start, $end)
{
    $stmt = db()->prepare("
        SELECT COUNT(*) AS transaction_count,
               COALESCE(SUM(subtotal), 0) AS income,
               COALESCE(SUM(tax), 0) AS tax,
               COALESCE(SUM(total), 0) AS total_sales
        FROM transactions
        WHERE created_at BETWEEN ? AND ?
    ");
    $stmt->execute(array($start, $end));
    $row = $stmt->fetch();

    $stmt = db()->prepare("
        SELECT COALESCE(SUM(ti.qty), 0)
        FROM transaction_items ti
        JOIN transactions t ON t.id = ti.transaction_id
        WHERE t.created_at BETWEEN ? AND ?
    ");
    $stmt->execute(array($start, $end));
    $productsSold = (int) $stmt->fetchColumn();

    $count = (int) $row['transaction_count'];
    return array(
        'transaction_count' => $count,
        'income' => (int) $row['income'],
        'tax' => (int) $row['tax'],
        'total_sales' => (int) $row['total_sales'],
        'products_sold' => $productsSold,
        'average' => $count > 0 ? (int) round($row['total_sales'] / $count) : 0,
    );
}

/**
 * Membuat cadangan database secara otomatis.
 * - latest.sqlite selalu diperbarui setelah transaksi berhasil.
 * - Satu snapshot harian disimpan per tanggal.
 * - Snapshot lebih lama dari 365 hari dibersihkan.
 */
function backup_database_snapshot()
{
    try {
        $dir = DATA_PATH . DIRECTORY_SEPARATOR . 'backups';
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return;
        }

        $latest = $dir . DIRECTORY_SEPARATOR . 'latest.sqlite';
        if (file_exists($latest) && !@unlink($latest)) {
            return;
        }

        db()->exec('VACUUM INTO ' . db()->quote($latest));

        $daily = $dir . DIRECTORY_SEPARATOR . 'warung_taman_joni-' . date('Y-m-d') . '.sqlite';
        if (!file_exists($daily)) {
            @copy($latest, $daily);
        }

        $cutoff = strtotime('-365 days');
        foreach (glob($dir . DIRECTORY_SEPARATOR . 'warung_taman_joni-*.sqlite') as $file) {
            if (filemtime($file) < $cutoff) {
                @unlink($file);
            }
        }
    } catch (Exception $e) {
        error_log('Backup database gagal: ' . $e->getMessage());
    }
}

function product_image_by_id($id)
{
    if (!$id) {
        return 'assets/img/products/menu-placeholder.svg';
    }
    $stmt = db()->prepare('SELECT image FROM products WHERE id = ?');
    $stmt->execute(array($id));
    $img = $stmt->fetchColumn();
    return $img ? $img : 'assets/img/products/menu-placeholder.svg';
}

/**
 * Grafik penjualan: jika rentang <= 7 hari tampilkan rentang tersebut,
 * jika lebih panjang tampilkan 7 hari terakhir.
 */
function sales_chart($startDate, $endDate, $limitDays = 7)
{
    $today = date('Y-m-d');
    if ($endDate === $today) {
        $chartStart = date('Y-m-d', strtotime('-' . ($limitDays - 1) . ' days'));
        $chartEnd = $today;
    } else {
        $chartStart = $startDate;
        $chartEnd = $endDate;
    }

    $stmt = db()->prepare("
        SELECT DATE(created_at) AS d, COALESCE(SUM(total), 0) AS amount, COUNT(*) AS trx
        FROM transactions
        WHERE DATE(created_at) BETWEEN ? AND ?
        GROUP BY DATE(created_at)
    ");
    $stmt->execute(array($chartStart, $chartEnd));
    $rows = array();
    foreach ($stmt->fetchAll() as $r) {
        $rows[$r['d']] = $r;
    }

    $dayNames = array('Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab');
    $monthNames = array(1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des');

    $labels = array();
    $values = array();
    $counts = array();
    $fullDates = array();

    $cursor = strtotime($chartStart);
    $endTs = strtotime($chartEnd);
    $guard = 0;
    while ($cursor <= $endTs && $guard < 120) {
        $key = date('Y-m-d', $cursor);
        $labels[] = $dayNames[(int) date('w', $cursor)];
        $fullDates[] = $key;
        $values[] = isset($rows[$key]) ? (int) $rows[$key]['amount'] : 0;
        $counts[] = isset($rows[$key]) ? (int) $rows[$key]['trx'] : 0;
        $cursor = strtotime('+1 day', $cursor);
        $guard++;
    }

    return array(
        'labels' => $labels,
        'dates' => $fullDates,
        'values' => $values,
        'counts' => $counts,
        'start' => $chartStart,
        'end' => $chartEnd,
    );
}

/* ------------------------------------------------------------------ */
/*  Produk & kategori                                                  */
/* ------------------------------------------------------------------ */

function products_payload()
{
    $q = trim(isset($_GET['q']) ? $_GET['q'] : '');
    $category = isset($_GET['category']) ? $_GET['category'] : '';
    $activeOnly = isset($_GET['active']) && $_GET['active'] === '1';
    $all = isset($_GET['all']) && $_GET['all'] === '1';
    $page = max(1, (int) (isset($_GET['page']) ? $_GET['page'] : 1));
    $perPage = (int) (isset($_GET['per_page']) ? $_GET['per_page'] : 5);
    if ($perPage < 1) {
        $perPage = 5;
    }
    if ($perPage > 100) {
        $perPage = 100;
    }

    $where = array();
    $params = array();
    if ($q !== '') {
        $where[] = '(p.name LIKE ? OR c.name LIKE ? OR p.subcategory LIKE ? OR p.description LIKE ?)';
        $params[] = '%' . $q . '%';
        $params[] = '%' . $q . '%';
        $params[] = '%' . $q . '%';
        $params[] = '%' . $q . '%';
    }
    if ($category !== '' && $category !== 'all') {
        $where[] = 'p.category_id = ?';
        $params[] = (int) $category;
    }
    if ($activeOnly) {
        $where[] = 'p.status = "active"';
    }
    $status = isset($_GET['status']) ? $_GET['status'] : '';
    if ($status === 'active' || $status === 'inactive') {
        $where[] = 'p.status = ?';
        $params[] = $status;
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $countStmt = db()->prepare("SELECT COUNT(*) FROM products p LEFT JOIN categories c ON c.id = p.category_id $whereSql");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $sql = "SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id $whereSql ORDER BY p.id ASC";
    if (!$all) {
        $offset = ($page - 1) * $perPage;
        $sql .= " LIMIT $perPage OFFSET $offset";
    }
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$row) {
        $row['price'] = (int) $row['price'];
        $row['stock'] = (int) $row['stock'];
        $row['image_url'] = product_image_url($row['image']);
        $row['created_at'] = $row['created_at'];
    }
    unset($row);

    $stats = db()->query("
        SELECT COUNT(*) AS total_products,
               SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_products,
               SUM(CASE WHEN stock <= 10 THEN 1 ELSE 0 END) AS low_stock
        FROM products
    ")->fetch();

    $categories = db()->query('SELECT id, name, menu_type FROM categories ORDER BY sort_order, id')->fetchAll();

    $subRows = db()->query("
        SELECT p.category_id,
               COALESCE(NULLIF(TRIM(p.subcategory), ''), c.name) AS subcategory,
               COUNT(*) AS product_count
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.status = 'active'
        GROUP BY p.category_id, COALESCE(NULLIF(TRIM(p.subcategory), ''), c.name)
    ")->fetchAll();
    $subcategoriesByCategory = array();
    foreach ($subRows as $row) {
        $categoryId = (int) $row['category_id'];
        if (!isset($subcategoriesByCategory[$categoryId])) {
            $subcategoriesByCategory[$categoryId] = array();
        }
        $subcategoriesByCategory[$categoryId][] = array(
            'name' => $row['subcategory'],
            'product_count' => (int) $row['product_count'],
        );
    }

    // Urutan subkategori mengikuti katalog menu agar navigasi konsisten.
    $subcategoryOrder = array();
    foreach (menu_catalog() as $menuType => $catalogCategories) {
        foreach ($catalogCategories as $categoryName => $subcategories) {
            $subcategoryOrder[$categoryName] = array_flip(array_keys($subcategories));
        }
    }

    foreach ($categories as &$c) {
        $c['id'] = (int) $c['id'];
        $c['menu_type'] = $c['menu_type'] === 'minuman' ? 'minuman' : 'makanan';
        $subs = isset($subcategoriesByCategory[$c['id']]) ? $subcategoriesByCategory[$c['id']] : array();
        $order = isset($subcategoryOrder[$c['name']]) ? $subcategoryOrder[$c['name']] : array();
        usort($subs, function ($a, $b) use ($order) {
            $aOrder = isset($order[$a['name']]) ? $order[$a['name']] : PHP_INT_MAX;
            $bOrder = isset($order[$b['name']]) ? $order[$b['name']] : PHP_INT_MAX;
            if ($aOrder === $bOrder) {
                return strcmp($a['name'], $b['name']);
            }
            return $aOrder < $bOrder ? -1 : 1;
        });
        $c['subcategories'] = $subs;
    }
    unset($c);

    $pages = max(1, (int) ceil($total / $perPage));
    return array(
        'items' => $rows,
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'pages' => $pages,
        'categories' => $categories,
        'stats' => array(
            'total_products' => (int) $stats['total_products'],
            'active_products' => (int) $stats['active_products'],
            'low_stock' => (int) $stats['low_stock'],
        ),
    );
}

function save_product($body)
{
    $id = (int) (isset($body['id']) ? $body['id'] : 0);
    $name = trim(isset($body['name']) ? $body['name'] : '');
    $categoryId = (int) (isset($body['category_id']) ? $body['category_id'] : 0);
    $subcategoryProvided = array_key_exists('subcategory', $body);
    $subcategory = $subcategoryProvided ? trim((string) $body['subcategory']) : '';
    $price = (int) preg_replace('/[^0-9]/', '', (string) (isset($body['price']) ? $body['price'] : '0'));
    $stock = (int) (isset($body['stock']) ? $body['stock'] : 0);
    $status = (isset($body['status']) && $body['status'] === 'inactive') ? 'inactive' : 'active';
    $description = trim(isset($body['description']) ? $body['description'] : '');

    if ($name === '') {
        throw new Exception('Nama menu wajib diisi.');
    }
    $check = db()->prepare('SELECT name FROM categories WHERE id = ?');
    $check->execute(array($categoryId));
    $categoryName = $check->fetchColumn();
    if ($categoryName === false) {
        throw new Exception('Kategori yang dipilih tidak valid.');
    }
    if ($price <= 0) {
        throw new Exception('Harga menu harus lebih dari 0.');
    }
    if ($stock < 0) {
        throw new Exception('Stok tidak boleh negatif.');
    }

    $image = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $image = save_uploaded_image('image', 'products');
    }

    if ($id > 0) {
        $oldStmt = db()->prepare('SELECT image, subcategory FROM products WHERE id = ?');
        $oldStmt->execute(array($id));
        $oldProduct = $oldStmt->fetch();
        if ($oldProduct === false) {
            throw new Exception('Menu tidak ditemukan.');
        }
        if (!$subcategoryProvided) {
            $subcategory = trim((string) $oldProduct['subcategory']);
        }
        if ($subcategory === '') {
            $subcategory = $categoryName;
        }
        $oldImage = $oldProduct['image'];
        if (!$image) {
            $image = $oldImage;
        } else {
            remove_uploaded_file($oldImage);
        }
        $stmt = db()->prepare('UPDATE products SET name = ?, category_id = ?, subcategory = ?, price = ?, stock = ?, status = ?, image = ?, description = ? WHERE id = ?');
        $stmt->execute(array($name, $categoryId, $subcategory, $price, $stock, $status, $image, $description, $id));
    } else {
        if (!$image) {
            $image = 'assets/img/products/menu-placeholder.svg';
        }
        if ($subcategory === '') {
            $subcategory = $categoryName;
        }
        $stmt = db()->prepare('INSERT INTO products (name, category_id, subcategory, price, stock, status, image, description, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute(array($name, $categoryId, $subcategory, $price, $stock, $status, $image, $description, date('Y-m-d H:i:s')));
        $id = (int) db()->lastInsertId();
    }

    $stmt = db()->prepare('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.id = ?');
    $stmt->execute(array($id));
    $row = $stmt->fetch();
    $row['price'] = (int) $row['price'];
    $row['stock'] = (int) $row['stock'];
    $row['image_url'] = product_image_url($row['image']);
    return $row;
}

function delete_product($id)
{
    $stmt = db()->prepare('SELECT image FROM products WHERE id = ?');
    $stmt->execute(array($id));
    $image = $stmt->fetchColumn();
    if ($image === false) {
        throw new Exception('Menu tidak ditemukan.');
    }
    $del = db()->prepare('DELETE FROM products WHERE id = ?');
    $del->execute(array($id));
    remove_uploaded_file($image);
}

/* ------------------------------------------------------------------ */
/*  Transaksi                                                          */
/* ------------------------------------------------------------------ */

function normalize_item_note($value)
{
    $note = trim((string) $value);
    if ($note === '') {
        return '';
    }
    $note = preg_replace('/\s+/', ' ', $note);
    if (function_exists('mb_substr')) {
        return mb_substr($note, 0, 120, 'UTF-8');
    }
    return substr($note, 0, 120);
}

function create_transaction($body)
{
    $items = isset($body['items']) ? $body['items'] : array();
    if (!is_array($items) || count($items) === 0) {
        throw new Exception('Keranjang masih kosong.');
    }

    $settings = get_settings();
    $trackStock = isset($settings['track_stock']) && $settings['track_stock'] === '1';
    $taxPercent = (float) $settings['tax_percent'];
    $method = isset($body['method']) ? (string) $body['method'] : 'Tunai';
    $allowedMethods = array('Tunai', 'QRIS');
    if (!in_array($method, $allowedMethods, true)) {
        $method = 'Tunai';
    }

    $normalized = array();
    foreach ($items as $item) {
        $pid = (int) (isset($item['id']) ? $item['id'] : 0);
        $qty = (int) (isset($item['qty']) ? $item['qty'] : 0);
        if ($pid <= 0 || $qty <= 0) {
            continue;
        }
        if (!isset($normalized[$pid])) {
            $normalized[$pid] = array('qty' => 0, 'note' => '');
        }
        $normalized[$pid]['qty'] += $qty;
        $itemNote = normalize_item_note(isset($item['note']) ? $item['note'] : '');
        if ($itemNote !== '') {
            $normalized[$pid]['note'] = $itemNote;
        }
    }
    if (!$normalized) {
        throw new Exception('Item pesanan tidak valid.');
    }

    $subtotal = 0;
    $lines = array();
    foreach ($normalized as $pid => $entry) {
        $qty = (int) $entry['qty'];
        $stmt = db()->prepare('SELECT * FROM products WHERE id = ?');
        $stmt->execute(array($pid));
        $product = $stmt->fetch();
        if (!$product) {
            throw new Exception('Salah satu menu tidak ditemukan.');
        }
        if ($product['status'] !== 'active') {
            throw new Exception('Menu "' . $product['name'] . '" sedang tidak tersedia.');
        }
        if ($trackStock && (int) $product['stock'] < $qty) {
            throw new Exception('Stok "' . $product['name'] . '" tidak mencukupi (tersisa ' . (int) $product['stock'] . ').');
        }
        $lineTotal = (int) $product['price'] * $qty;
        $subtotal += $lineTotal;
        $lines[] = array('product' => $product, 'qty' => $qty, 'subtotal' => $lineTotal, 'note' => $entry['note']);
    }

    $tax = (int) round($subtotal * $taxPercent / 100);
    $total = $subtotal + $tax;

    $paid = isset($body['paid']) ? (int) preg_replace('/[^0-9]/', '', (string) $body['paid']) : 0;
    if ($paid <= 0) {
        throw new Exception('Jumlah pembayaran wajib diisi.');
    }
    if ($paid < $total) {
        throw new Exception('Pembayaran kurang ' . rupiah($total - $paid) . '.');
    }
    $change = $paid - $total;
    $note = isset($body['note']) ? trim((string) $body['note']) : '';

    $userId = !empty($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    $createdAt = date('Y-m-d H:i:s');

    db()->beginTransaction();
    try {
        $invoice = next_invoice_number();
        $stmt = db()->prepare('INSERT INTO transactions (invoice, user_id, subtotal, tax, total, paid, change_amount, method, note, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute(array($invoice, $userId, $subtotal, $tax, $total, $paid, $change, $method, $note, $createdAt));
        $txId = (int) db()->lastInsertId();

        $itemStmt = db()->prepare('INSERT INTO transaction_items (transaction_id, product_id, product_name, price, qty, subtotal, note) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stockStmt = db()->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
        foreach ($lines as $line) {
            $itemStmt->execute(array($txId, $line['product']['id'], $line['product']['name'], $line['product']['price'], $line['qty'], $line['subtotal'], $line['note']));
            if ($trackStock) {
                $stockStmt->execute(array($line['qty'], $line['product']['id']));
            }
        }

        $payStmt = db()->prepare('INSERT INTO payments (transaction_id, method, amount, change_amount, created_at) VALUES (?, ?, ?, ?, ?)');
        $payStmt->execute(array($txId, $method, $paid, $change, $createdAt));

        db()->commit();
    } catch (Exception $e) {
        db()->rollBack();
        throw $e;
    }

    backup_database_snapshot();
    return transaction_detail($txId);
}

function next_invoice_number()
{
    $last = db()->query("SELECT invoice FROM transactions ORDER BY id DESC LIMIT 1")->fetchColumn();
    $number = 0;
    if ($last && preg_match('/^TRX(\d+)$/', $last, $m)) {
        $number = (int) $m[1];
    }
    $number++;
    $invoice = 'TRX' . str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    $check = db()->prepare('SELECT COUNT(*) FROM transactions WHERE invoice = ?');
    while (true) {
        $check->execute(array($invoice));
        if ((int) $check->fetchColumn() === 0) {
            break;
        }
        $number++;
        $invoice = 'TRX' . str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }
    return $invoice;
}

function transaction_detail($id)
{
    $stmt = db()->prepare('SELECT t.*, u.name AS cashier, u.username FROM transactions t LEFT JOIN users u ON u.id = t.user_id WHERE t.id = ?');
    $stmt->execute(array($id));
    $tx = $stmt->fetch();
    if (!$tx) {
        throw new Exception('Transaksi tidak ditemukan.');
    }

    $stmt = db()->prepare('SELECT * FROM transaction_items WHERE transaction_id = ? ORDER BY id ASC');
    $stmt->execute(array($id));
    $items = $stmt->fetchAll();
    foreach ($items as &$it) {
        $it['price'] = (int) $it['price'];
        $it['qty'] = (int) $it['qty'];
        $it['subtotal'] = (int) $it['subtotal'];
    }
    unset($it);

    $stmt = db()->prepare('SELECT * FROM payments WHERE transaction_id = ? ORDER BY id ASC');
    $stmt->execute(array($id));
    $payments = $stmt->fetchAll();

    $tx['id'] = (int) $tx['id'];
    $tx['subtotal'] = (int) $tx['subtotal'];
    $tx['tax'] = (int) $tx['tax'];
    $tx['total'] = (int) $tx['total'];
    $tx['paid'] = (int) $tx['paid'];
    $tx['change_amount'] = (int) $tx['change_amount'];

    $settings = get_settings();
    $taxPercent = (float) $settings['tax_percent'];
    $store = array(
        'name' => $settings['store_name'],
        'tagline' => $settings['tagline'],
        'address' => $settings['address'],
        'phone' => $settings['phone'],
        'logo' => settings_logo_url(),
        'receipt_footer' => $settings['receipt_footer'],
    );

    return array(
        'transaction' => $tx,
        'items' => $items,
        'payments' => $payments,
        'store' => $store,
        'cashier' => $tx['cashier'] ? $tx['cashier'] : 'Kasir',
        'tax_percent' => $taxPercent,
    );
}

function transactions_payload()
{
    return report_payload();
}

/* ------------------------------------------------------------------ */
/*  Laporan                                                            */
/* ------------------------------------------------------------------ */

function reports_payload()
{
    return report_payload();
}

function report_payload()
{
    $range = isset($_GET['range']) ? $_GET['range'] : 'today';
    $startParam = isset($_GET['start']) ? $_GET['start'] : '';
    $endParam = isset($_GET['end']) ? $_GET['end'] : '';
    list($startDate, $endDate) = normalize_date_range($range, $startParam, $endParam);
    $start = $startDate . ' 00:00:00';
    $end = $endDate . ' 23:59:59';

    $q = trim(isset($_GET['q']) ? $_GET['q'] : '');
    $page = max(1, (int) (isset($_GET['page']) ? $_GET['page'] : 1));
    $perPage = (int) (isset($_GET['per_page']) ? $_GET['per_page'] : 8);
    if ($perPage < 1) {
        $perPage = 8;
    }
    if ($perPage > 100) {
        $perPage = 100;
    }

    $summary = range_summary($start, $end);

    $where = array('t.created_at BETWEEN ? AND ?');
    $params = array($start, $end);
    if ($q !== '') {
        $where[] = 't.invoice LIKE ?';
        $params[] = '%' . $q . '%';
    }
    $whereSql = 'WHERE ' . implode(' AND ', $where);

    $countStmt = db()->prepare("SELECT COUNT(*) FROM transactions t $whereSql");
    $countStmt->execute($params);
    $filtered = (int) $countStmt->fetchColumn();

    $offset = ($page - 1) * $perPage;
    $stmt = db()->prepare("
        SELECT t.id, t.invoice, t.created_at, t.subtotal, t.tax, t.total, t.method, u.name AS cashier,
               (SELECT COALESCE(SUM(qty),0) FROM transaction_items ti WHERE ti.transaction_id = t.id) AS items_count
        FROM transactions t
        LEFT JOIN users u ON u.id = t.user_id
        $whereSql
        ORDER BY t.created_at DESC, t.id DESC
        LIMIT $perPage OFFSET $offset
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$row) {
        $row['total'] = (int) $row['total'];
        $row['subtotal'] = (int) $row['subtotal'];
        $row['tax'] = (int) $row['tax'];
        $row['items_count'] = (int) $row['items_count'];
    }
    unset($row);

    $pages = max(1, (int) ceil($filtered / $perPage));

    $stmt = db()->prepare("
        SELECT ti.product_id, ti.product_name AS name, SUM(ti.qty) AS qty, SUM(ti.subtotal) AS revenue, MAX(ti.price) AS price
        FROM transaction_items ti
        JOIN transactions t ON t.id = ti.transaction_id
        WHERE t.created_at BETWEEN ? AND ?
        GROUP BY ti.product_id, ti.product_name
        ORDER BY qty DESC, revenue DESC
        LIMIT 5
    ");
    $stmt->execute(array($start, $end));
    $topProducts = $stmt->fetchAll();
    foreach ($topProducts as &$tp) {
        $tp['qty'] = (int) $tp['qty'];
        $tp['revenue'] = (int) $tp['revenue'];
        $tp['image'] = product_image_by_id($tp['product_id']);
        unset($tp['product_id']);
    }
    unset($tp);

    $chart = report_chart($startDate, $endDate);

    return array(
        'range' => $range,
        'start' => $startDate,
        'end' => $endDate,
        'summary' => $summary,
        'chart' => $chart,
        'top_products' => $topProducts,
        'transactions' => array(
            'items' => $rows,
            'total' => $filtered,
            'page' => $page,
            'per_page' => $perPage,
            'pages' => $pages,
        ),
    );
}

function report_chart($startDate, $endDate)
{
    $startTs = strtotime($startDate);
    $endTs = strtotime($endDate);
    if ($startTs === false || $endTs === false) {
        return array('labels' => array(), 'values' => array(), 'dates' => array());
    }
    $days = (int) floor(($endTs - $startTs) / 86400) + 1;
    if ($days < 1) {
        $days = 1;
    }

    $stmt = db()->prepare("
        SELECT DATE(created_at) AS d, COALESCE(SUM(total), 0) AS amount, COUNT(*) AS trx
        FROM transactions
        WHERE DATE(created_at) BETWEEN ? AND ?
        GROUP BY DATE(created_at)
    ");
    $stmt->execute(array($startDate, $endDate));
    $rows = array();
    foreach ($stmt->fetchAll() as $r) {
        $rows[$r['d']] = $r;
    }

    $labels = array();
    $values = array();
    $dates = array();
    $counts = array();

    if ($days === 1) {
        $stmt = db()->prepare("
            SELECT CAST(strftime('%H', created_at) AS INTEGER) AS h,
                   COALESCE(SUM(total), 0) AS amount,
                   COUNT(*) AS trx
            FROM transactions
            WHERE DATE(created_at) = ?
            GROUP BY strftime('%H', created_at)
            ORDER BY h
        ");
        $stmt->execute(array($startDate));
        $byHour = array();
        $minHour = 8;
        $maxHour = 22;
        foreach ($stmt->fetchAll() as $r) {
            $h = (int) $r['h'];
            $byHour[$h] = $r;
            if ($h < $minHour) {
                $minHour = $h;
            }
            if ($h > $maxHour) {
                $maxHour = $h;
            }
        }
        for ($h = $minHour; $h <= $maxHour; $h++) {
            $labels[] = str_pad((string) $h, 2, '0', STR_PAD_LEFT) . ':00';
            $dates[] = $startDate;
            $values[] = isset($byHour[$h]) ? (int) $byHour[$h]['amount'] : 0;
            $counts[] = isset($byHour[$h]) ? (int) $byHour[$h]['trx'] : 0;
        }
        return array('labels' => $labels, 'values' => $values, 'counts' => $counts, 'dates' => $dates, 'hourly' => true);
    }

    if ($days <= 45) {
        $cursor = $startTs;
        while ($cursor <= $endTs) {
            $key = date('Y-m-d', $cursor);
            $labels[] = date('d/m', $cursor);
            $dates[] = $key;
            $values[] = isset($rows[$key]) ? (int) $rows[$key]['amount'] : 0;
            $counts[] = isset($rows[$key]) ? (int) $rows[$key]['trx'] : 0;
            $cursor = strtotime('+1 day', $cursor);
        }
    } elseif ($days <= 180) {
        $cursor = $startTs;
        while ($cursor <= $endTs) {
            $bucketStart = $cursor;
            $bucketEnd = strtotime('+6 days', $cursor);
            if ($bucketEnd > $endTs) {
                $bucketEnd = $endTs;
            }
            $sum = 0;
            $count = 0;
            $scan = $bucketStart;
            while ($scan <= $bucketEnd) {
                $key = date('Y-m-d', $scan);
                if (isset($rows[$key])) {
                    $sum += (int) $rows[$key]['amount'];
                    $count += (int) $rows[$key]['trx'];
                }
                $scan = strtotime('+1 day', $scan);
            }
            $labels[] = date('d/m', $bucketStart);
            $dates[] = date('Y-m-d', $bucketStart);
            $values[] = $sum;
            $counts[] = $count;
            $cursor = strtotime('+7 days', $bucketStart);
        }
    } else {
        // Rentang panjang (misalnya "Semua Riwayat"): tampilkan per bulan.
        $cursor = strtotime(date('Y-m-01', $startTs));
        while ($cursor <= $endTs) {
            $monthStart = $cursor;
            $monthEnd = strtotime('last day of this month', $monthStart);
            if ($monthEnd > $endTs) {
                $monthEnd = $endTs;
            }
            $sum = 0;
            $count = 0;
            $scan = $monthStart;
            while ($scan <= $monthEnd) {
                $key = date('Y-m-d', $scan);
                if (isset($rows[$key])) {
                    $sum += (int) $rows[$key]['amount'];
                    $count += (int) $rows[$key]['trx'];
                }
                $scan = strtotime('+1 day', $scan);
            }
            $labels[] = date('m/Y', $monthStart);
            $dates[] = date('Y-m-d', $monthStart);
            $values[] = $sum;
            $counts[] = $count;
            $cursor = strtotime('first day of next month', $monthStart);
        }
    }

    return array('labels' => $labels, 'values' => $values, 'counts' => $counts, 'dates' => $dates);
}

function export_report()
{
    $range = isset($_GET['range']) ? $_GET['range'] : 'today';
    $startParam = isset($_GET['start']) ? $_GET['start'] : '';
    $endParam = isset($_GET['end']) ? $_GET['end'] : '';
    list($startDate, $endDate) = normalize_date_range($range, $startParam, $endParam);
    $start = $startDate . ' 00:00:00';
    $end = $endDate . ' 23:59:59';

    $stmt = db()->prepare("
        SELECT t.invoice, t.created_at, t.subtotal, t.tax, t.total, t.method, t.paid, t.change_amount, u.name AS cashier,
               (SELECT GROUP_CONCAT(ti.product_name || ' x' || ti.qty, ', ') FROM transaction_items ti WHERE ti.transaction_id = t.id) AS items
        FROM transactions t
        LEFT JOIN users u ON u.id = t.user_id
        WHERE t.created_at BETWEEN ? AND ?
        ORDER BY t.created_at DESC, t.id DESC
    ");
    $stmt->execute(array($start, $end));
    $rows = $stmt->fetchAll();

    $summary = range_summary($start, $end);

    $filename = 'laporan-penjualan-' . $startDate . '_' . $endDate . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, array('LAPORAN PENJUALAN ' . strtoupper(get_settings()['store_name'])));
    fputcsv($out, array('Periode', $startDate, 's/d', $endDate));
    fputcsv($out, array('Total Pendapatan', $summary['total_sales'], 'Total Transaksi', $summary['transaction_count'], 'Produk Terjual', $summary['products_sold']));
    fputcsv($out, array());
    fputcsv($out, array('No', 'No. Transaksi', 'Tanggal & Waktu', 'Item', 'Subtotal', 'Pajak', 'Total', 'Metode Pembayaran', 'Dibayar', 'Kembalian', 'Kasir'));
    $no = 1;
    foreach ($rows as $row) {
        fputcsv($out, array(
            $no++,
            $row['invoice'],
            $row['created_at'],
            $row['items'],
            $row['subtotal'],
            $row['tax'],
            $row['total'],
            $row['method'],
            $row['paid'],
            $row['change_amount'],
            $row['cashier'] ? $row['cashier'] : 'Kasir',
        ));
    }
    fclose($out);
    exit;
}

/* ------------------------------------------------------------------ */
/*  Pengaturan & akun                                                  */
/* ------------------------------------------------------------------ */

function save_settings($body)
{
    $fields = array('store_name', 'tagline', 'address', 'phone', 'tax_percent', 'receipt_footer');
    foreach ($fields as $field) {
        if (isset($body[$field])) {
            $value = trim((string) $body[$field]);
            if ($field === 'tax_percent') {
                $value = (string) max(0, min(100, (float) str_replace(',', '.', $value)));
                if ($value === '0') {
                    $value = '0';
                }
            }
            if ($field === 'store_name' && $value === '') {
                throw new Exception('Nama warung wajib diisi.');
            }
            set_setting($field, $value);
        }
    }

    $trackStock = (isset($body['track_stock']) && ($body['track_stock'] === '1' || $body['track_stock'] === 1 || $body['track_stock'] === true)) ? '1' : '0';
    set_setting('track_stock', $trackStock);

    if (isset($body['remove_logo']) && $body['remove_logo'] === '1') {
        $old = get_settings();
        remove_uploaded_file($old['logo']);
        set_setting('logo', '');
    }

    if (isset($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $logo = save_uploaded_image('logo', 'logo');
        $old = get_settings();
        if ($old['logo']) {
            remove_uploaded_file($old['logo']);
        }
        set_setting('logo', $logo);
    }

    $s = get_settings();
    unset($s['logo']);
    return array('settings' => $s, 'logo_url' => settings_logo_url(), 'account' => current_user());
}

function save_account($body)
{
    $user = current_user();
    if (!$user) {
        throw new Exception('Sesi login berakhir. Silakan login kembali.');
    }

    $name = trim(isset($body['name']) ? $body['name'] : '');
    $username = trim(isset($body['username']) ? $body['username'] : '');
    if ($name === '' || $username === '') {
        throw new Exception('Nama dan username wajib diisi.');
    }

    $stmt = db()->prepare('SELECT COUNT(*) FROM users WHERE LOWER(username) = LOWER(?) AND id <> ?');
    $stmt->execute(array($username, $user['id']));
    if ((int) $stmt->fetchColumn() > 0) {
        throw new Exception('Username sudah digunakan.');
    }

    $currentPassword = isset($body['current_password']) ? (string) $body['current_password'] : '';
    $newPassword = isset($body['new_password']) ? (string) $body['new_password'] : '';
    $confirmPassword = isset($body['confirm_password']) ? (string) $body['confirm_password'] : '';

    if ($newPassword !== '' || $confirmPassword !== '') {
        if ($currentPassword === '') {
            throw new Exception('Masukkan password saat ini untuk mengubah password.');
        }
        $stmt = db()->prepare('SELECT password FROM users WHERE id = ?');
        $stmt->execute(array($user['id']));
        $hash = $stmt->fetchColumn();
        if (!password_verify($currentPassword, $hash)) {
            throw new Exception('Password saat ini tidak sesuai.');
        }
        if (strlen($newPassword) < 6) {
            throw new Exception('Password baru minimal 6 karakter.');
        }
        if ($newPassword !== $confirmPassword) {
            throw new Exception('Konfirmasi password baru tidak cocok.');
        }
        $stmt = db()->prepare('UPDATE users SET name = ?, username = ?, password = ? WHERE id = ?');
        $stmt->execute(array($name, $username, password_hash($newPassword, PASSWORD_DEFAULT), $user['id']));
    } else {
        $stmt = db()->prepare('UPDATE users SET name = ?, username = ? WHERE id = ?');
        $stmt->execute(array($name, $username, $user['id']));
    }

    return current_user();
}

/* ------------------------------------------------------------------ */
/*  Upload helper                                                      */
/* ------------------------------------------------------------------ */

function save_uploaded_image($field, $folder)
{
    if (!isset($_FILES[$field])) {
        return null;
    }
    $file = $_FILES[$field];
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Gagal mengunggah gambar (kode ' . $file['error'] . ').');
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new Exception('Ukuran gambar maksimal 5 MB.');
    }
    $info = @getimagesize($file['tmp_name']);
    if (!$info || empty($info['mime'])) {
        throw new Exception('File yang diunggah bukan gambar yang valid.');
    }
    $map = array('image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif');
    if (!isset($map[$info['mime']])) {
        throw new Exception('Format gambar harus JPG, PNG, WEBP, atau GIF.');
    }
    $folder = preg_replace('/[^a-z0-9_-]/i', '', $folder);
    $name = $folder . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $map[$info['mime']];
    $dir = UPLOAD_PATH . DIRECTORY_SEPARATOR . $folder;
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $destination = $dir . DIRECTORY_SEPARATOR . $name;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new Exception('Gambar gagal disimpan. Periksa izin folder uploads.');
    }
    return 'uploads/' . $folder . '/' . $name;
}

function remove_uploaded_file($path)
{
    if (!$path) {
        return;
    }
    if (strpos($path, 'uploads/') !== 0) {
        return;
    }
    $relative = substr($path, strlen('uploads/'));
    $full = UPLOAD_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    if (is_file($full)) {
        @unlink($full);
    }
}
