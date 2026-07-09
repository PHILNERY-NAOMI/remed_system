<?php
/**
 * actions/update_pharmacy_status.php
 * Admin-only AJAX endpoint to approve or reject a pharmacy registration.
 * Expects POST: pharmacy_id, action ("approve" | "reject").
 */

require __DIR__ . '/../includes/admin_auth.php'; // starts session too
header('Content-Type: application/json');

if (empty($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'You must be logged in as an admin.']);
    exit;
}

require __DIR__ . '/../config/db.php';

$pharmacyId = isset($_POST['pharmacy_id']) ? (int) $_POST['pharmacy_id'] : 0;
$action     = $_POST['action'] ?? '';

$allowedActions = ['approve' => 'approved', 'reject' => 'rejected'];

if (!$pharmacyId || !isset($allowedActions[$action])) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$newStatus = $allowedActions[$action];

try {
    $stmt = $pdo->prepare('UPDATE pharmacies SET status = :status WHERE id = :id');
    $stmt->execute(['status' => $newStatus, 'id' => $pharmacyId]);

    if ($stmt->rowCount() === 0) {
        // Either the pharmacy doesn't exist, or it already had this status —
        // check which, so we still respond helpfully.
        $check = $pdo->prepare('SELECT id FROM pharmacies WHERE id = :id');
        $check->execute(['id' => $pharmacyId]);
        if (!$check->fetch()) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Pharmacy not found.']);
            exit;
        }
    }

    echo json_encode([
        'success'    => true,
        'message'    => 'Pharmacy has been ' . $newStatus . '.',
        'new_status' => $newStatus,
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Could not update status. Please try again.',
        'debug'   => defined('APP_DEBUG') && APP_DEBUG ? $e->getMessage() : null,
    ]);
}
