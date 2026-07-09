<?php
/**
 * actions/inventory_update.php
 * Edits one inventory row. The WHERE clause always includes both the
 * item's id AND the logged-in pharmacy_id from the session, so a
 * pharmacy can only ever edit its own stock — never another pharmacy's,
 * even if someone tampered with the id in the request.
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

$drugName    = trim($_POST['drug_name'] ?? '');
$dosage      = trim($_POST['dosage'] ?? '') ?: null;
$category    = trim($_POST['category'] ?? '') ?: null;
$requiresPrescription = isset($_POST['requires_prescription']) && (int) $_POST['requires_prescription'] === 1 ? 1 : 0;
$quantity    = isset($_POST['quantity']) ? (int) $_POST['quantity'] : -1;
$unitPrice   = isset($_POST['unit_price']) ? (float) $_POST['unit_price'] : -1;
$expiryDate  = trim($_POST['expiry_date'] ?? '');
$batchNumber = trim($_POST['batch_number'] ?? '') ?: null;
$manufacturer = trim($_POST['manufacturer'] ?? '') ?: null;
$notes       = trim($_POST['notes'] ?? '') ?: null;

$errors = [];
if (!$itemId) $errors['id'] = 'Missing item.';
if ($drugName === '') $errors['drug_name'] = 'Drug name is required.';
if ($quantity < 0) $errors['quantity'] = 'Enter a valid quantity.';
if ($unitPrice < 0) $errors['unit_price'] = 'Enter a valid unit price.';
if ($expiryDate === '' || !DateTime::createFromFormat('Y-m-d', $expiryDate)) {
    $errors['expiry_date'] = 'Enter a valid expiry date.';
}

if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Please fix the errors below.', 'errors' => $errors]);
    exit;
}

try {
    // Ownership check first: confirm this item actually belongs to this pharmacy.
    $check = $pdo->prepare('SELECT id FROM pharmacy_inventory WHERE id = :id AND pharmacy_id = :pharmacy_id LIMIT 1');
    $check->execute(['id' => $itemId, 'pharmacy_id' => $pharmacyId]);
    if (!$check->fetch()) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Inventory item not found.']);
        exit;
    }

    $stmt = $pdo->prepare('
        UPDATE pharmacy_inventory SET
            drug_name = :drug_name,
            dosage = :dosage,
            category = :category,
            requires_prescription = :requires_prescription,
            quantity = :quantity,
            unit_price = :unit_price,
            batch_number = :batch_number,
            manufacturer = :manufacturer,
            expiry_date = :expiry_date,
            notes = :notes
        WHERE id = :id AND pharmacy_id = :pharmacy_id
    ');
    $stmt->execute([
        'drug_name'             => $drugName,
        'dosage'                => $dosage,
        'category'              => $category,
        'requires_prescription' => $requiresPrescription,
        'quantity'              => $quantity,
        'unit_price'            => $unitPrice,
        'batch_number'          => $batchNumber,
        'manufacturer'          => $manufacturer,
        'expiry_date'           => $expiryDate,
        'notes'                 => $notes,
        'id'                    => $itemId,
        'pharmacy_id'           => $pharmacyId,
    ]);

    echo json_encode([
        'success' => true,
        'message' => $drugName . ' was updated.',
        'item' => [
            'id'                    => $itemId,
            'drug_name'             => $drugName,
            'dosage'                => $dosage,
            'category'              => $category,
            'requires_prescription' => $requiresPrescription,
            'quantity'              => $quantity,
            'unit_price'            => $unitPrice,
            'batch_number'          => $batchNumber,
            'manufacturer'          => $manufacturer,
            'expiry_date'           => $expiryDate,
            'notes'                 => $notes,
        ],
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Could not update this drug. Please try again.',
        'debug'   => defined('APP_DEBUG') && APP_DEBUG ? $e->getMessage() : null,
    ]);
}
