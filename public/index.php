<?php
session_start();
require __DIR__ . '/../app.php';

$page = $_GET['page'] ?? 'dashboard';
$act  = $_GET['action'] ?? '';

if ($act === 'logout') {
    session_destroy();
    go('login');
}

if ($act === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    checkcsrf();
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if ($email === '' || $pass === '') {
        msg('Ingresá correo y contraseña.');
        go('login');
    }

    $q = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $q->execute([$email]);
    $u = $q->fetch();

    if ($u && password_verify($pass, $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = $u;
        go();
    }

    msg('Usuario o contraseña incorrectos.');
    go('login');
}

if ($page !== 'login') {
    auth();
}

if ($act === 'product' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    checkcsrf();
    $id       = (int)($_POST['id'] ?? 0);
    $sku      = trim($_POST['sku'] ?? '');
    $name     = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $price    = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
    $stock    = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
    $minimum  = filter_var($_POST['minimum'] ?? null, FILTER_VALIDATE_INT);

    if ($sku === '' || $name === '' || $category === '') {
        msg('Completá SKU, nombre y categoría.');
        go($id > 0 ? 'products&edit=' . $id : 'products');
    }

    if (
        $price === false || $price < 0 ||
        $stock === false || $stock < 0 ||
        $minimum === false || $minimum < 0
    ) {
        msg('Precio, stock y mínimo deben ser valores numéricos mayores o iguales a cero.');
        go($id > 0 ? 'products&edit=' . $id : 'products');
    }

    try {
        if ($id > 0) {
            $stmt = db()->prepare(
                'UPDATE products SET sku = ?, name = ?, category = ?, price = ?, stock = ?, minimum = ? WHERE id = ?'
            );
            $stmt->execute([$sku, $name, $category, $price, $stock, $minimum, $id]);
            msg('Producto actualizado.');
        } else {
            $stmt = db()->prepare(
                'INSERT INTO products(sku, name, category, price, stock, minimum) VALUES(?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$sku, $name, $category, $price, $stock, $minimum]);
            msg('Producto guardado.');
        }
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            msg('Ya existe un producto con ese SKU.');
        } else {
            msg('No se pudo guardar el producto.');
        }
    }

    go('products');
}

if ($act === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    checkcsrf();
    $id = (int)($_POST['id'] ?? 0);

    if ($id <= 0) {
        msg('Producto inválido.');
        go('products');
    }

    try {
        $stmt = db()->prepare('DELETE FROM products WHERE id = ?');
        $stmt->execute([$id]);
        msg('Producto eliminado.');
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            msg('No se puede eliminar el producto porque tiene movimientos registrados.');
        } else {
            msg('No se pudo eliminar el producto.');
        }
    }

    go('products');
}

if ($act === 'movement' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    checkcsrf();
    $id   = (int)($_POST['product_id'] ?? 0);
    $qty  = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
    $type = ($_POST['type'] ?? 'entrada') === 'salida' ? 'salida' : 'entrada';
    $note = trim($_POST['note'] ?? '');

    if ($id <= 0 || $qty === false || $qty < 1) {
        msg('Seleccioná un producto y una cantidad válida mayor a cero.');
        go('movements');
    }

    $p = db();
    $p->beginTransaction();

    try {
        $q = $p->prepare('SELECT stock FROM products WHERE id = ? FOR UPDATE');
        $q->execute([$id]);
        $r = $q->fetch();

        if (!$r) {
            throw new Exception('El producto seleccionado no existe.');
        }

        if ($type === 'salida' && (int)$r['stock'] < $qty) {
            throw new Exception('Stock insuficiente para registrar esa salida.');
        }

        $newStock = $type === 'entrada'
            ? (int)$r['stock'] + $qty
            : (int)$r['stock'] - $qty;

        $p->prepare('UPDATE products SET stock = ? WHERE id = ?')
          ->execute([$newStock, $id]);

        $p->prepare('INSERT INTO movements(product_id, user_id, type, quantity, note) VALUES(?, ?, ?, ?, ?)')
          ->execute([$id, $_SESSION['user']['id'], $type, $qty, $note]);

        $p->commit();
        msg('Movimiento registrado.');
    } catch (Throwable $e) {
        $p->rollBack();
        msg($e->getMessage());
    }

    go('movements');
}

if ($act === 'csv') {
    $search   = trim($_GET['q'] ?? '');
    $category = trim($_GET['category'] ?? '');
    $lowOnly  = !empty($_GET['low_only']);

    $allowedSort = [
        'sku'      => 'sku',
        'name'     => 'name',
        'category' => 'category',
        'price'    => 'price',
        'stock'    => 'stock',
        'minimum'  => 'minimum',
    ];
    $sortKey = $_GET['sort'] ?? 'name';
    $sortCol = $allowedSort[$sortKey] ?? 'name';
    $dir     = strtolower($_GET['dir'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';

    $sql = 'SELECT sku, name, category, price, stock, minimum FROM products WHERE 1=1';
    $params = [];

    if ($search !== '') {
        $sql .= ' AND (sku LIKE ? OR name LIKE ?)';
        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
    }

    if ($category !== '') {
        $sql .= ' AND category = ?';
        $params[] = $category;
    }

    if ($lowOnly) {
        $sql .= ' AND stock <= minimum';
    }

    $sql .= " ORDER BY {$sortCol} {$dir}";

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=stock.csv');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['SKU', 'Producto', 'Categoría', 'Precio', 'Stock', 'Mínimo']);

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    while ($r = $stmt->fetch()) {
        fputcsv($o, $r);
    }

    fclose($o);
    exit;
}

head('Control de stock');

if ($page === 'login') {
    require __DIR__ . '/../views/login.php';
} elseif ($page === 'dashboard') {
    $s = db()->query(
        'SELECT
            COUNT(*) AS n,
            COALESCE(SUM(stock), 0) AS units,
            COALESCE(SUM(stock * price), 0) AS value,
            COALESCE(SUM(stock <= minimum), 0) AS low
         FROM products'
    )->fetch();

    $byCategory = db()->query(
        'SELECT category, COUNT(*) AS items, COALESCE(SUM(stock), 0) AS units, COALESCE(SUM(stock * price), 0) AS value
         FROM products
         GROUP BY category
         ORDER BY value DESC, category ASC'
    )->fetchAll();

    $lowProducts = db()->query(
        'SELECT name, stock, minimum
         FROM products
         WHERE stock <= minimum
         ORDER BY (minimum - stock) DESC, name ASC
         LIMIT 6'
    )->fetchAll();

    require __DIR__ . '/../views/dashboard.php';
} elseif ($page === 'products') {
    $edit = null;
    if (isset($_GET['edit'])) {
        $editId = (int)$_GET['edit'];
        if ($editId > 0) {
            $q = db()->prepare('SELECT * FROM products WHERE id = ?');
            $q->execute([$editId]);
            $edit = $q->fetch() ?: null;
        }
    }

    $search   = trim($_GET['q'] ?? '');
    $category = trim($_GET['category'] ?? '');
    $lowOnly  = !empty($_GET['low_only']);

    $allowedSort = [
        'sku'      => 'sku',
        'name'     => 'name',
        'category' => 'category',
        'price'    => 'price',
        'stock'    => 'stock',
        'minimum'  => 'minimum',
    ];
    $sort = $_GET['sort'] ?? 'name';
    if (!array_key_exists($sort, $allowedSort)) {
        $sort = 'name';
    }
    $dir = strtolower($_GET['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
    $sqlDir = strtoupper($dir);

    $categories = db()->query('SELECT DISTINCT category FROM products ORDER BY category ASC')->fetchAll(PDO::FETCH_COLUMN);

    $sql = 'SELECT * FROM products WHERE 1=1';
    $params = [];

    if ($search !== '') {
        $sql .= ' AND (sku LIKE ? OR name LIKE ?)';
        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
    }

    if ($category !== '') {
        $sql .= ' AND category = ?';
        $params[] = $category;
    }

    if ($lowOnly) {
        $sql .= ' AND stock <= minimum';
    }

    $sql .= " ORDER BY {$allowedSort[$sort]} {$sqlDir}, id ASC";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    require __DIR__ . '/../views/products.php';
} elseif ($page === 'movements') {
    $search = trim($_GET['q'] ?? '');
    $type   = $_GET['type'] ?? '';
    if (!in_array($type, ['entrada', 'salida'], true)) {
        $type = '';
    }

    $allowedSort = [
        'date'     => 'm.id',
        'product'  => 'p.name',
        'type'     => 'm.type',
        'quantity' => 'm.quantity',
        'note'     => 'm.note',
    ];
    $sort = $_GET['sort'] ?? 'date';
    if (!array_key_exists($sort, $allowedSort)) {
        $sort = 'date';
    }
    $dir = strtolower($_GET['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
    $sqlDir = strtoupper($dir);

    $products = db()->query('SELECT * FROM products ORDER BY name ASC')->fetchAll();

    $sql = 'SELECT m.*, p.name AS product
            FROM movements m
            JOIN products p ON p.id = m.product_id
            WHERE 1=1';
    $params = [];

    if ($type !== '') {
        $sql .= ' AND m.type = ?';
        $params[] = $type;
    }

    if ($search !== '') {
        $sql .= ' AND (p.name LIKE ? OR m.note LIKE ?)';
        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
    }

    $sql .= " ORDER BY {$allowedSort[$sort]} {$sqlDir}, m.id DESC LIMIT 100";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $moves = $stmt->fetchAll();

    require __DIR__ . '/../views/movements.php';
} elseif ($page === 'reports') {
    $rows = db()->query(
        'SELECT *, (stock * price) AS total
         FROM products
         ORDER BY total DESC, name ASC'
    )->fetchAll();
    require __DIR__ . '/../views/reports.php';
} else {
    echo '<div class="alert alert-warning">Página no encontrada.</div>';
}

foot();