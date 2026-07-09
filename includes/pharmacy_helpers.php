<?php
/**
 * includes/pharmacy_helpers.php
 * Shared helper functions for pharmacy-facing pages. Every lookup here
 * is scoped strictly by pharmacy_id (the primary key), never by
 * pharmacy_name or email, so records for different pharmacy accounts
 * can never bleed into one another.
 */

/**
 * Fetch a single pharmacy's public-safe details by its database ID.
 * Never returns password_hash. Returns null if the ID doesn't exist.
 */
function get_pharmacy_by_id(PDO $pdo, int $pharmacyId): ?array {
    $stmt = $pdo->prepare(
        'SELECT id, pharmacy_name, owner_name, email, years_experience, city, area,
                phone_number, profile_picture, license_document, status, created_at
         FROM pharmacies
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $pharmacyId]);
    $pharmacy = $stmt->fetch();
    return $pharmacy ?: null;
}

/**
 * Fetch every inventory row that belongs to one specific pharmacy_id.
 * Ordered so items closest to expiring surface first.
 */
function get_pharmacy_inventory(PDO $pdo, int $pharmacyId): array {
    $stmt = $pdo->prepare(
        'SELECT id, pharmacy_id, catalog_id, drug_name, dosage, category,
                requires_prescription, quantity, unit_price, batch_number,
                manufacturer, expiry_date, notes, created_at, updated_at
         FROM pharmacy_inventory
         WHERE pharmacy_id = :pharmacy_id
         ORDER BY (expiry_date IS NULL), expiry_date ASC, created_at DESC'
    );
    $stmt->execute(['pharmacy_id' => $pharmacyId]);
    return $stmt->fetchAll();
}

/**
 * Fetch the full shared drug catalog, alphabetically.
 */
function get_drug_catalog(PDO $pdo): array {
    $stmt = $pdo->query('SELECT id, drug_name, dosage, category, requires_prescription FROM drug_catalog ORDER BY drug_name ASC');
    return $stmt->fetchAll();
}
