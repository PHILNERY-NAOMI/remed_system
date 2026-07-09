<?php
/**
 * actions/inventory_delete.php
 * Deletes one inventory row. The WHERE clause always includes both the
 * item's id AND the logged-in pharmacy_id from the session, so a
 * pharmacy can only ever delete its own stock.
 */

require __DIR__ . '/../includes/pharmacy_auth.php'; // starts session too
header('Content-Type: application/json');

if (empty($_SESSION['pharmacy_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'You must be logged in as a pharmacy.']);
    exit;
}

require __DIR__ . '/../config/db.php';

$pharmacyId = (int) $_SESSION['pharmacy_id'];
$itemId     = isset($_POST['id']) ? (int) $_POST['id'] : 0;

if (!$itemId) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

try {
    $stmt = $pdo->prepare('DELETE FROM pharmacy_inventory WHERE id = :id AND pharmacy_id = :pharmacy_id');
    $stmt->execute(['id' => $itemId, 'pharmacy_id' => $pharmacyId]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Inventory item not found.']);
        exit;
    }

    echo json_encode(['success' => true, 'message' => 'Item removed from your inventory.']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Could not delete this item. Please try again.',
        'debug'   => defined('APP_DEBUG') && APP_DEBUG ? $e->getMessage() : null,
    ]);
}
