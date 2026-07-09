<?php
/**
 * api/cart.php
 * Minimal JSON endpoint that a real cart would POST to.
 * Uses the PHP session to persist a demo cart across requests.
 */

session_start();
header('Content-Type: application/json');

require __DIR__ . '/../includes/data.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $productId = isset($input['product_id']) ? (int) $input['product_id'] : 0;

    $products = get_products();
    $found = null;
    foreach ($products as $p) {
        if ($p['id'] === $productId) {
            $found = $p;
            break;
        }
    }

    if (!$found) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit;
    }

    if (isset($_SESSION['cart'][$productId])) {
        $_SESSION['cart'][$productId]['qty']++;
    } else {
        $_SESSION['cart'][$productId] = [
            'name' => $found['name'],
            'price' => $found['price'],
            'qty' => 1,
        ];
    }

    $count = array_sum(array_column($_SESSION['cart'], 'qty'));

    echo json_encode([
        'success' => true,
        'message' => $found['name'] . ' added to cart',
        'cart_count' => $count,
    ]);
    exit;
}

if ($method === 'GET') {
    $count = array_sum(array_column($_SESSION['cart'], 'qty'));
    echo json_encode([
        'success' => true,
        'cart' => $_SESSION['cart'],
        'cart_count' => $count,
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed']);
