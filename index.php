<?php
// STAGE 1: the "messy" version.
// Everything lives in this one file on purpose. It works, but it has many
// problems that we will fix in later stages. See README.md -> "Known smells".
//
// Run:  php -S localhost:8000 index.php

$db = new PDO('sqlite:' . __DIR__ . '/shop.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

// create tables + demo data the first time
$db->exec("CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY, name TEXT)");
$db->exec("CREATE TABLE IF NOT EXISTS products (id INTEGER PRIMARY KEY, name TEXT, price INTEGER)"); // price in cents
$db->exec("CREATE TABLE IF NOT EXISTS inventory (product_id INTEGER PRIMARY KEY, available INTEGER, reserved INTEGER, sold INTEGER)");
$db->exec("CREATE TABLE IF NOT EXISTS carts (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, status TEXT)");
$db->exec("CREATE TABLE IF NOT EXISTS cart_items (id INTEGER PRIMARY KEY AUTOINCREMENT, cart_id INTEGER, product_id INTEGER, quantity INTEGER)");
$db->exec("CREATE TABLE IF NOT EXISTS orders (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, subtotal INTEGER, shipping INTEGER, total INTEGER, status TEXT, created_at TEXT)");
$db->exec("CREATE TABLE IF NOT EXISTS order_items (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER, product_id INTEGER, product_name TEXT, unit_price INTEGER, quantity INTEGER)");
$db->exec("CREATE TABLE IF NOT EXISTS payments (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER, amount INTEGER, status TEXT, created_at TEXT)");

if ($db->query("SELECT COUNT(*) FROM products")->fetchColumn() == 0) {
    $db->exec("INSERT INTO users VALUES (25, 'Anna'), (26, 'Ben')");
    $db->exec("INSERT INTO products VALUES (101, 'Wireless Mouse', 2500), (102, 'Laptop', 99900), (103, 'USB-C Cable', 900)");
    $db->exec("INSERT INTO inventory VALUES (101, 50, 0, 0), (102, 1, 0, 0), (103, 0, 0, 0)");
}

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$body = json_decode(file_get_contents('php://input'), true);

// "auth": just trust whatever user id the client sends
$userId = $_SERVER['HTTP_X_USER_ID'] ?? null;
if ($path != '/products' && !$userId) {
    http_response_code(401);
    echo json_encode(['error' => 'UNAUTHENTICATED', 'message' => 'Send an X-User-Id header']);
    exit;
}

try {

if ($method == 'GET' && $path == '/products') {
    $rows = $db->query("SELECT p.id, p.name, p.price, i.available FROM products p JOIN inventory i ON i.product_id = p.id")->fetchAll();
    foreach ($rows as $k => $r) {
        $rows[$k]['price'] = $r['price'] / 100;
    }
    echo json_encode($rows);

} elseif ($method == 'GET' && $path == '/cart') {
    $cart = $db->query("SELECT * FROM carts WHERE user_id = $userId AND status = 'ACTIVE'")->fetch();
    if (!$cart) {
        $db->exec("INSERT INTO carts (user_id, status) VALUES ($userId, 'ACTIVE')");
        $cart = $db->query("SELECT * FROM carts WHERE user_id = $userId AND status = 'ACTIVE'")->fetch();
    }
    $items = $db->query("SELECT ci.id, ci.product_id, p.name, p.price, ci.quantity FROM cart_items ci JOIN products p ON p.id = ci.product_id WHERE ci.cart_id = " . $cart['id'])->fetchAll();
    $subtotal = 0;
    $out = [];
    foreach ($items as $it) {
        $subtotal += $it['price'] * $it['quantity'];
        $out[] = [
            'id' => $it['id'],
            'productId' => $it['product_id'],
            'productName' => $it['name'],
            'quantity' => $it['quantity'],
            'unitPrice' => $it['price'] / 100,
            'subtotal' => $it['price'] * $it['quantity'] / 100,
        ];
    }
    $shipping = count($items) > 0 ? 500 : 0;
    echo json_encode([
        'cartId' => $cart['id'],
        'items' => $out,
        'subtotal' => $subtotal / 100,
        'shipping' => $shipping / 100,
        'total' => ($subtotal + $shipping) / 100,
        'currency' => 'EUR',
    ]);

} elseif ($method == 'POST' && $path == '/cart/items') {
    if (!isset($body['productId']) || !isset($body['quantity']) || $body['quantity'] <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'INVALID_INPUT', 'message' => 'productId and a positive quantity are required']);
        exit;
    }
    $product = $db->query("SELECT * FROM products WHERE id = " . (int)$body['productId'])->fetch();
    if (!$product) {
        http_response_code(404);
        echo json_encode(['error' => 'PRODUCT_NOT_FOUND', 'message' => 'Product does not exist']);
        exit;
    }
    // same "find or create cart" code as in GET /cart (copy-paste)
    $cart = $db->query("SELECT * FROM carts WHERE user_id = $userId AND status = 'ACTIVE'")->fetch();
    if (!$cart) {
        $db->exec("INSERT INTO carts (user_id, status) VALUES ($userId, 'ACTIVE')");
        $cart = $db->query("SELECT * FROM carts WHERE user_id = $userId AND status = 'ACTIVE'")->fetch();
    }
    $existing = $db->query("SELECT * FROM cart_items WHERE cart_id = {$cart['id']} AND product_id = {$product['id']}")->fetch();
    if ($existing) {
        $newQty = $existing['quantity'] + $body['quantity'];
        $db->exec("UPDATE cart_items SET quantity = $newQty WHERE id = " . $existing['id']);
        $itemId = $existing['id'];
        http_response_code(200);
    } else {
        $newQty = $body['quantity'];
        $db->exec("INSERT INTO cart_items (cart_id, product_id, quantity) VALUES ({$cart['id']}, {$product['id']}, $newQty)");
        $itemId = $db->lastInsertId();
        http_response_code(201);
    }
    echo json_encode([
        'id' => (int)$itemId,
        'productId' => $product['id'],
        'productName' => $product['name'],
        'quantity' => $newQty,
        'unitPrice' => $product['price'] / 100,
        'subtotal' => $product['price'] * $newQty / 100,
        'currency' => 'EUR',
    ]);

} elseif ($method == 'PATCH' && preg_match('#^/cart/items/(\d+)$#', $path, $m)) {
    if (!isset($body['quantity']) || $body['quantity'] <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'INVALID_INPUT', 'message' => 'quantity must be positive']);
        exit;
    }
    // BUG ON PURPOSE: we never check that this item is in *this user's* cart
    $item = $db->query("SELECT ci.*, p.name, p.price FROM cart_items ci JOIN products p ON p.id = ci.product_id WHERE ci.id = " . $m[1])->fetch();
    if (!$item) {
        http_response_code(404);
        echo json_encode(['error' => 'ITEM_NOT_FOUND', 'message' => 'Cart item not found']);
        exit;
    }
    $db->exec("UPDATE cart_items SET quantity = " . (int)$body['quantity'] . " WHERE id = " . $m[1]);
    echo json_encode([
        'id' => (int)$item['id'],
        'productId' => $item['product_id'],
        'productName' => $item['name'],
        'quantity' => (int)$body['quantity'],
        'unitPrice' => $item['price'] / 100,
        'subtotal' => $item['price'] * $body['quantity'] / 100,
        'currency' => 'EUR',
    ]);

} elseif ($method == 'DELETE' && preg_match('#^/cart/items/(\d+)$#', $path, $m)) {
    $db->exec("DELETE FROM cart_items WHERE id = " . $m[1]);
    http_response_code(204);

} elseif ($method == 'DELETE' && $path == '/cart/items') {
    $cart = $db->query("SELECT * FROM carts WHERE user_id = $userId AND status = 'ACTIVE'")->fetch();
    if ($cart) {
        $db->exec("DELETE FROM cart_items WHERE cart_id = " . $cart['id']);
    }
    http_response_code(204);

} elseif ($method == 'POST' && $path == '/checkout') {
    $cart = $db->query("SELECT * FROM carts WHERE user_id = $userId AND status = 'ACTIVE'")->fetch();
    $items = $cart ? $db->query("SELECT ci.*, p.name, p.price FROM cart_items ci JOIN products p ON p.id = ci.product_id WHERE ci.cart_id = " . $cart['id'])->fetchAll() : [];
    if (count($items) == 0) {
        http_response_code(400);
        echo json_encode(['error' => 'EMPTY_CART', 'message' => 'Your cart is empty']);
        exit;
    }

    // check stock first ...
    foreach ($items as $it) {
        $stock = $db->query("SELECT available FROM inventory WHERE product_id = " . $it['product_id'])->fetchColumn();
        if ($stock < $it['quantity']) {
            http_response_code(409);
            echo json_encode([
                'error' => 'INSUFFICIENT_STOCK',
                'message' => "Only $stock units are available.",
                'productId' => $it['product_id'],
                'requestedQuantity' => $it['quantity'],
                'availableQuantity' => (int)$stock,
            ]);
            exit;
        }
    }
    // ... then reserve it (RACE CONDITION: someone else can buy between check and update)
    // and NO TRANSACTION: if something fails half way, the data is half written
    $subtotal = 0;
    foreach ($items as $it) {
        $db->exec("UPDATE inventory SET available = available - {$it['quantity']}, reserved = reserved + {$it['quantity']} WHERE product_id = " . $it['product_id']);
        $subtotal += $it['price'] * $it['quantity'];
    }
    $shipping = 500;
    $total = $subtotal + $shipping;
    $db->exec("INSERT INTO orders (user_id, subtotal, shipping, total, status, created_at) VALUES ($userId, $subtotal, $shipping, $total, 'PENDING_PAYMENT', '" . date('c') . "')");
    $orderId = $db->lastInsertId();
    foreach ($items as $it) {
        // price snapshot: copy name + price into the order
        $name = str_replace("'", "''", $it['name']);
        $db->exec("INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity) VALUES ($orderId, {$it['product_id']}, '$name', {$it['price']}, {$it['quantity']})");
    }
    $db->exec("UPDATE carts SET status = 'CHECKED_OUT' WHERE id = " . $cart['id']);

    http_response_code(201);
    echo json_encode([
        'orderId' => (int)$orderId,
        'status' => 'PENDING_PAYMENT',
        'total' => $total / 100,
        'currency' => 'EUR',
    ]);

} elseif ($method == 'GET' && $path == '/orders') {
    $orders = $db->query("SELECT id, total, status, created_at FROM orders WHERE user_id = $userId ORDER BY id DESC")->fetchAll();
    foreach ($orders as $k => $o) {
        $orders[$k]['total'] = $o['total'] / 100;
    }
    echo json_encode(['data' => $orders]);

} elseif ($method == 'GET' && preg_match('#^/orders/(\d+)$#', $path, $m)) {
    $order = $db->query("SELECT * FROM orders WHERE id = " . $m[1])->fetch();
    if (!$order) {
        http_response_code(404);
        echo json_encode(['error' => 'ORDER_NOT_FOUND', 'message' => 'Order not found']);
        exit;
    }
    if ($order['user_id'] != $userId) {
        http_response_code(403);
        echo json_encode(['error' => 'FORBIDDEN', 'message' => 'This is not your order']);
        exit;
    }
    $items = $db->query("SELECT product_id, product_name, unit_price, quantity FROM order_items WHERE order_id = " . $order['id'])->fetchAll();
    foreach ($items as $k => $it) {
        $items[$k]['unit_price'] = $it['unit_price'] / 100;
    }
    echo json_encode([
        'id' => $order['id'],
        'status' => $order['status'],
        'items' => $items,
        'subtotal' => $order['subtotal'] / 100,
        'shipping' => $order['shipping'] / 100,
        'total' => $order['total'] / 100,
        'currency' => 'EUR',
        'createdAt' => $order['created_at'],
    ]);

} elseif ($method == 'POST' && preg_match('#^/orders/(\d+)/payments$#', $path, $m)) {
    // FAKE payment provider: the client says if the payment worked ("succeed": true/false).
    // In real life you NEVER trust the client for this. We fix it in a later stage.
    $order = $db->query("SELECT * FROM orders WHERE id = " . $m[1])->fetch();
    if (!$order || $order['user_id'] != $userId) {
        http_response_code(404);
        echo json_encode(['error' => 'ORDER_NOT_FOUND', 'message' => 'Order not found']);
        exit;
    }
    if ($order['status'] != 'PENDING_PAYMENT') {
        http_response_code(409);
        echo json_encode(['error' => 'INVALID_ORDER_STATE', 'message' => 'Order is ' . $order['status']]);
        exit;
    }
    $ok = $body['succeed'] ?? true;
    $items = $db->query("SELECT * FROM order_items WHERE order_id = " . $order['id'])->fetchAll();
    if ($ok) {
        $db->exec("INSERT INTO payments (order_id, amount, status, created_at) VALUES ({$order['id']}, {$order['total']}, 'SUCCEEDED', '" . date('c') . "')");
        $db->exec("UPDATE orders SET status = 'CONFIRMED' WHERE id = " . $order['id']);
        foreach ($items as $it) {
            $db->exec("UPDATE inventory SET reserved = reserved - {$it['quantity']}, sold = sold + {$it['quantity']} WHERE product_id = " . $it['product_id']);
        }
    } else {
        $db->exec("INSERT INTO payments (order_id, amount, status, created_at) VALUES ({$order['id']}, {$order['total']}, 'FAILED', '" . date('c') . "')");
        $db->exec("UPDATE orders SET status = 'CANCELLED' WHERE id = " . $order['id']);
        foreach ($items as $it) {
            $db->exec("UPDATE inventory SET reserved = reserved - {$it['quantity']}, available = available + {$it['quantity']} WHERE product_id = " . $it['product_id']);
        }
    }
    http_response_code(201);
    echo json_encode([
        'orderId' => (int)$order['id'],
        'paymentStatus' => $ok ? 'SUCCEEDED' : 'FAILED',
        'orderStatus' => $ok ? 'CONFIRMED' : 'CANCELLED',
    ]);

} else {
    http_response_code(404);
    echo json_encode(['error' => 'NOT_FOUND', 'message' => "No route for $method $path"]);
}

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'SERVER_ERROR', 'message' => $e->getMessage()]); // leaks internals
}
