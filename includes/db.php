<?php
require_once __DIR__ . '/../config.php';

/**
 * Membuka koneksi SQLite dan menyiapkan skema + data awal.
 */
function db()
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $isNew = !file_exists(DB_PATH);

    $pdo = new PDO('sqlite:' . DB_PATH);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 5000');
    $pdo->exec('PRAGMA journal_mode = WAL');

    create_schema($pdo);
    if ($isNew || (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
        seed_database($pdo);
    }

    return $pdo;
}

function create_schema(PDO $pdo)
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password TEXT NOT NULL,
            name TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'admin',
            created_at TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL UNIQUE,
            menu_type TEXT NOT NULL DEFAULT 'makanan',
            sort_order INTEGER NOT NULL DEFAULT 0
        );

        CREATE TABLE IF NOT EXISTS products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            category_id INTEGER NOT NULL,
            subcategory TEXT NOT NULL DEFAULT '',
            price INTEGER NOT NULL,
            stock INTEGER NOT NULL DEFAULT 0,
            status TEXT NOT NULL DEFAULT 'active',
            image TEXT,
            description TEXT,
            created_at TEXT NOT NULL,
            FOREIGN KEY (category_id) REFERENCES categories(id)
        );

        CREATE TABLE IF NOT EXISTS transactions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            invoice TEXT NOT NULL UNIQUE,
            user_id INTEGER,
            subtotal INTEGER NOT NULL,
            tax INTEGER NOT NULL DEFAULT 0,
            total INTEGER NOT NULL,
            paid INTEGER NOT NULL,
            change_amount INTEGER NOT NULL DEFAULT 0,
            method TEXT NOT NULL DEFAULT 'Tunai',
            note TEXT,
            created_at TEXT NOT NULL,
            FOREIGN KEY (user_id) REFERENCES users(id)
        );

        CREATE TABLE IF NOT EXISTS transaction_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            transaction_id INTEGER NOT NULL,
            product_id INTEGER,
            product_name TEXT NOT NULL,
            price INTEGER NOT NULL,
            qty INTEGER NOT NULL,
            subtotal INTEGER NOT NULL,
            note TEXT,
            FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS payments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            transaction_id INTEGER NOT NULL,
            method TEXT NOT NULL,
            amount INTEGER NOT NULL,
            change_amount INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL,
            FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS settings (
            key TEXT PRIMARY KEY,
            value TEXT
        );

        CREATE INDEX IF NOT EXISTS idx_transactions_created ON transactions(created_at);
        CREATE INDEX IF NOT EXISTS idx_items_transaction ON transaction_items(transaction_id);
        CREATE INDEX IF NOT EXISTS idx_products_category ON products(category_id);
    ");

    // Upgrade database lama tanpa menghapus data yang sudah ada.
    if (!table_has_column($pdo, 'categories', 'menu_type')) {
        $pdo->exec("ALTER TABLE categories ADD COLUMN menu_type TEXT NOT NULL DEFAULT 'makanan'");
    }
    if (!table_has_column($pdo, 'products', 'subcategory')) {
        $pdo->exec("ALTER TABLE products ADD COLUMN subcategory TEXT NOT NULL DEFAULT ''");
    }
    if (!table_has_column($pdo, 'transaction_items', 'note')) {
        $pdo->exec("ALTER TABLE transaction_items ADD COLUMN note TEXT");
    }
}

function table_has_column(PDO $pdo, $table, $column)
{
    $stmt = $pdo->query('PRAGMA table_info(' . $table . ')');
    foreach ($stmt as $info) {
        if (strcasecmp($info['name'], $column) === 0) {
            return true;
        }
    }
    return false;
}

function menu_catalog()
{
    return array(
        'makanan' => array(
            'Aneka Nasi' => array(
                'Nasi Goreng' => array(
                    array('Nasi Goreng', 25000),
                    array('Nasi Goreng Special', 30000),
                    array('Nasi Goreng Terasi', 30000),
                    array('Nasi Goreng Seafood', 35000),
                ),
                'Nasi Putih' => array(
                    array('Nasi Putih', 6000),
                ),
                'Nasi Capcay' => array(
                    array('Nasi Capcay', 40000),
                ),
            ),
            'Mie dan Kwetiau' => array(
                'Mie' => array(
                    array('Mie Goreng', 28000),
                    array('Mie Kuah', 28000),
                    array('Mie Tomat', 28000),
                    array('Mie Pangsit', 30000),
                ),
                'Pangsit' => array(
                    array('Pangsit Kuah', 30000),
                ),
                'Mie Hun' => array(
                    array('Mie Hun Goreng', 28000),
                    array('Mie Hun Kuah', 28000),
                ),
                'Kwetiau' => array(
                    array('Kwe Tiaw Goreng', 28000),
                    array('Kwe Tiaw Siram', 28000),
                    array('Kwe Tiaw Tomat', 28000),
                ),
                'Bakmie' => array(
                    array('Bakmie Ayam', 33000),
                    array('Bakmie Babi', 40000),
                ),
            ),
            'Sayuran dan Capcay' => array(
                'Capcay' => array(
                    array('Capcay', 28000),
                    array('Capcay Kuah', 28000),
                    array('Capcay Seafood', 38000),
                ),
                'Sayuran' => array(
                    array('Sayur Hijau', 25000),
                    array('Cah Kangkung', 25000),
                ),
            ),
            'Aneka Telur dan Tahu' => array(
                'Telur' => array(
                    array('Fu Yung Hai', 25000),
                ),
                'Tahu' => array(
                    array('Sapo Tahu', 35000),
                    array('Sapo Tahu Seafood', 45000),
                    array('Sop Tahu', 35000),
                    array('Tahu Kecap', 32000),
                    array('Mun Tahu', 32000),
                ),
            ),
            'Aneka Ayam' => array(
                'Ayam Goreng' => array(
                    array('Ayam Goreng Mentega', 35000),
                ),
                'Ayam Tumis' => array(
                    array('Ayam Cah Jamur', 32000),
                    array('Ayam Sayur', 35000),
                    array('Ayam Tauco', 35000),
                ),
                'Koloke' => array(
                    array('Koloke', 32000),
                ),
            ),
            'Aneka Babi' => array(
                'Babi Goreng' => array(
                    array('Babi Goreng', 40000),
                ),
                'Babi Tumis' => array(
                    array('Babi Kecap', 40000),
                    array('Babi Tauco', 40000),
                ),
                'Kolobak' => array(
                    array('Kolobak', 35000),
                ),
            ),
            'Aneka Cumi' => array(
                'Cumi Goreng' => array(
                    array('Cumi Goreng Tepung', 55000),
                    array('Cumi Goreng Mentega', 55000),
                ),
                'Cumi Tumis' => array(
                    array('Cumi Saos Tiram', 55000),
                    array('Cumi Pedas', 55000),
                    array('Cumi Cah Sawi', 55000),
                ),
            ),
            'Aneka Udang' => array(
                'Udang Goreng' => array(
                    array('Udang Goreng Tepung', 45000),
                    array('Udang Goreng Mentega', 45000),
                ),
                'Udang Tumis' => array(
                    array('Udang Pedas', 45000),
                    array('Udang Asam Manis', 45000),
                    array('Udang Masak Tauco', 45000),
                ),
                'Lumpia' => array(
                    array('Lumpia Udang', 55000),
                ),
            ),
            'Aneka Ikan' => array(
                'Gurame' => array(
                    array('Ikan Gurame Asam Manis', 55000),
                    array('Ikan Gurame Masak Tauco', 55000),
                    array('Ikan Gurame Pedas', 55000),
                    array('Ikan Gurame Sambal Bawang', 55000),
                ),
                'Sop Ikan' => array(
                    array('Sop Ikan Gurame', 65000),
                ),
            ),
        ),
        'minuman' => array(
            'Teh' => array(
                'Teh Seduh' => array(
                    array('Es Teh/Hangat', 5000),
                ),
                'Teh Botol' => array(
                    array('Teh Botol', 7000),
                ),
            ),
            'Jeruk' => array(
                'Jeruk' => array(
                    array('Es Jeruk/Hangat', 10000),
                ),
            ),
            'Kopi' => array(
                'Kopi Bali' => array(
                    array('Kopi Bali', 10000),
                ),
                'Kopi Susu' => array(
                    array('Kopi Susu', 15000),
                ),
            ),
            'Air Mineral' => array(
                'Air Mineral' => array(
                    array('Mineral Water', 5000),
                ),
            ),
            'Minuman Beralkohol' => array(
                'Beer Bintang' => array(
                    array('Beer Bintang Small', 30000),
                    array('Beer Bintang Large', 45000),
                ),
            ),
        ),
    );
}

function seed_database(PDO $pdo)
{
    $now = date('Y-m-d H:i:s');

    $stmt = $pdo->prepare('INSERT INTO users (username, password, name, role, created_at) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute(array('admin', password_hash('admin123', PASSWORD_DEFAULT), 'Admin', 'admin', $now));

    $catalog = menu_catalog();
    $categoryIds = array();
    $order = 0;
    $stmt = $pdo->prepare('INSERT INTO categories (name, menu_type, sort_order) VALUES (?, ?, ?)');
    foreach ($catalog as $menuType => $categories) {
        foreach ($categories as $categoryName => $subcategories) {
            $order++;
            $stmt->execute(array($categoryName, $menuType, $order));
            $categoryIds[$categoryName] = (int) $pdo->lastInsertId();
        }
    }

    $stmt = $pdo->prepare('INSERT INTO products (name, category_id, subcategory, price, stock, status, image, description, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($catalog as $menuType => $categories) {
        foreach ($categories as $categoryName => $subcategories) {
            foreach ($subcategories as $subcategory => $items) {
                foreach ($items as $item) {
                    $stmt->execute(array($item[0], $categoryIds[$categoryName], $subcategory, $item[1], 100, 'active', null, '', $now));
                }
            }
        }
    }

    $settings = array(
        'store_name' => 'Warung Taman Joni',
        'tagline' => 'Masakan rumahan, rasa istimewa',
        'address' => 'Jl. Taman Joni No. 8, Bandung',
        'phone' => '0812-3456-7890',
        'tax_percent' => '10',
        'logo' => '',
        'receipt_footer' => 'Terima kasih telah berkunjung. Sampai jumpa kembali!',
        'track_stock' => '1',
    );
    $stmt = $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)');
    foreach ($settings as $k => $v) {
        $stmt->execute(array($k, $v));
    }

    seed_transactions($pdo, 0);
}

/**
 * Membuat contoh transaksi nyata (tersimpan di database) untuk 7 hari terakhir.
 */
function seed_transactions(PDO $pdo, $dummy = 0)
{
    $productRows = $pdo->query('SELECT id, name, price FROM products WHERE status = "active"')->fetchAll();
    if (!$productRows) {
        return;
    }

    $methods = array('Tunai', 'Tunai', 'Tunai', 'QRIS', 'QRIS');
    $plans = array(
        6 => 3,
        5 => 4,
        4 => 3,
        3 => 5,
        2 => 4,
        1 => 6,
        0 => 5,
    );

    $user = $pdo->query('SELECT id FROM users LIMIT 1')->fetch();
    $invoiceBase = (int) $pdo->query("SELECT COALESCE(MAX(CAST(SUBSTR(invoice, 5) AS INTEGER)), 0) FROM transactions WHERE invoice LIKE 'TRX%'")->fetchColumn();

    $txStmt = $pdo->prepare('INSERT INTO transactions (invoice, user_id, subtotal, tax, total, paid, change_amount, method, note, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $itemStmt = $pdo->prepare('INSERT INTO transaction_items (transaction_id, product_id, product_name, price, qty, subtotal) VALUES (?, ?, ?, ?, ?, ?)');
    $payStmt = $pdo->prepare('INSERT INTO payments (transaction_id, method, amount, change_amount, created_at) VALUES (?, ?, ?, ?, ?)');

    $taxPercent = (int) $pdo->query("SELECT value FROM settings WHERE key = 'tax_percent'")->fetchColumn();
    $sequence = $invoiceBase;
    $counter = 0;

    foreach ($plans as $daysAgo => $count) {
        for ($i = 0; $i < $count; $i++) {
            $counter++;
            $sequence++;

            $day = new DateTime('today');
            $day->modify('-' . $daysAgo . ' days');
            if ($daysAgo === 0) {
                $latest = new DateTime();
                $start = new DateTime('today 08:00');
                $maxTs = $latest->getTimestamp() - 300;
                $minTs = $start->getTimestamp();
                if ($maxTs <= $minTs) {
                    $ts = $maxTs;
                } else {
                    $ts = mt_rand($minTs, $maxTs);
                }
            } else {
                $base = new DateTime($day->format('Y-m-d') . ' 08:00:00');
                $ts = $base->getTimestamp() + mt_rand(0, 12 * 3600);
            }
            $created = date('Y-m-d H:i:s', $ts);

            $pickCount = mt_rand(2, 4);
            shuffle($productRows);
            $picked = array_slice($productRows, 0, $pickCount);

            $subtotal = 0;
            $lineItems = array();
            foreach ($picked as $prod) {
                $qty = mt_rand(1, 2);
                $lineTotal = $prod['price'] * $qty;
                $subtotal += $lineTotal;
                $lineItems[] = array($prod, $qty, $lineTotal);
            }
            $tax = (int) round($subtotal * $taxPercent / 100);
            $total = $subtotal + $tax;
            $method = $methods[array_rand($methods)];
            if ($method === 'Tunai') {
                $paid = (int) (ceil($total / 5000) * 5000);
                if ($paid === $total) {
                    $paid += 5000;
                }
            } else {
                $paid = $total;
            }
            $change = $paid - $total;
            $invoice = 'TRX' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);

            $pdo->beginTransaction();
            $txStmt->execute(array($invoice, $user ? $user['id'] : null, $subtotal, $tax, $total, $paid, $change, $method, null, $created));
            $txId = (int) $pdo->lastInsertId();
            foreach ($lineItems as $li) {
                $itemStmt->execute(array($txId, $li[0]['id'], $li[0]['name'], $li[0]['price'], $li[1], $li[2]));
            }
            $payStmt->execute(array($txId, $method, $paid, $change, $created));
            $pdo->commit();
        }
    }
}
