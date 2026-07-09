<?php
/**
 * actions/inventory_add.php
 * Adds one drug to the logged-in pharmacy's inventory.
 *
 * source = "catalog": the drug's name/dosage/category/prescription flag
 *          are re-fetched server-side from drug_catalog using catalog_id
 *          (never trusted from the client), so the record can't be
 *          tampered with via the browser.
 * source = "custom": the pharmacy supplies the drug's own details.
 *
 * pharmacy_id is ALWAYS taken from the session — never from the request
 * body — so an item can never be inserted under the wrong pharmacy.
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
$source     = $_POST['source'] ?? 'custom';

/* ---------- Shared fields ---------- */
$quantity    = isset($_POST['quantity']) ? (int) $_POST['quantity'] : -1;
$unitPrice   = isset($_POST['unit_price']) ? (float) $_POST['unit_price'] : -1;
$expiryDate  = trim($_POST['expiry_date'] ?? '');
$batchNumber = trim($_POST['batch_number'] ?? '') ?: null;
$manufacturer = trim($_POST['manufacturer'] ?? '') ?: null;
$notes       = trim($_POST['notes'] ?? '') ?: null;

$errors = [];
if ($quantity < 0)  $errors['quantity']    = 'Enter a valid quantity.';
if ($unitPrice < 0) $errors['unit_price']  = 'Enter a valid unit price.';
if ($expiryDate === '' || !DateTime::createFromFormat('Y-m-d', $expiryDate)) {
    $errors['expiry_date'] = 'Enter a valid expiry date.';
}

$drugName = '';
$dosage = null;
$category = null;
$requiresPrescription = 0;
$catalogId = null;

if ($source === 'catalog') {
    $catalogId = isset($_POST['catalog_id']) ? (int) $_POST['catalog_id'] : 0;
    if (!$catalogId) {
        $errors['catalog_id'] = 'Please choose a drug from the catalog.';
    } else {
        $stmt = $pdo->prepare('SELECT drug_name, dosage, category, requires_prescription FROM drug_catalog WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $catalogId]);
        $catalogDrug = $stmt->fetch();
        if (!$catalogDrug) {
            $errors['catalog_id'] = 'That catalog drug could not be found.';
        } else {
            $drugName = $catalogDrug['drug_name'];
            $dosage = $catalogDrug['dosage'];
            $category = $catalogDrug['category'];
            $requiresPrescription = (int) $catalogDrug['requires_prescription'];
        }
    }
} else {
    $drugName = trim($_POST['drug_name'] ?? '');
    $dosage = trim($_POST['dosage'] ?? '') ?: null;
    $category = trim($_POST['category'] ?? '') ?: null;
    $requiresPrescription = isset($_POST['requires_prescription']) && (int) $_POST['requires_prescription'] === 1 ? 1 : 0;

    if ($drugName === '') $errors['drug_name'] = 'Drug name is required.';
}

if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Please fix the errors below.', 'errors' => $errors]);
    exit;
}

try {
    $stmt = $pdo->prepare('
        INSERT INTO pharmacy_inventory
            (pharmacy_id, catalog_id, drug_name, dosage, category, requires_prescription,
             quantity, unit_price, batch_number, manufacturer, expiry_date, notes)
        VALUES
            (:pharmacy_id, :catalog_id, :drug_name, :dosage, :category, :requires_prescription,
             :quantity, :unit_price, :batch_number, :manufacturer, :expiry_date, :notes)
    ');
    $stmt->execute([
        'pharmacy_id'           => $pharmacyId,
        'catalog_id'            => $catalogId,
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
    ]);

    $newId = (int) $pdo->lastInsertId();

    echo json_encode([
        'success' => true,
        'message' => $drugName . ' was added to your inventory.',
        'item' => [
            'id'                    => $newId,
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
        'message' => 'Could not add this drug. Please try again.',
        'debug'   => defined('APP_DEBUG') && APP_DEBUG ? $e->getMessage() : null,
    ]);
}
