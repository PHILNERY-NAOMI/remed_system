-- sql/pharmacy_inventory_schema.sql
-- Run this in phpMyAdmin against remed_db (after schema.sql / admin_schema.sql).
-- Creates:
--   1) drug_catalog       -> a shared, admin-curated list of drugs every
--                            pharmacy can quickly add from.
--   2) pharmacy_inventory -> each pharmacy's own stock. Always scoped by
--                            pharmacy_id (never by pharmacy name), so two
--                            pharmacies can stock the same drug without
--                            their records ever mixing.

USE pharmacy_remed;

-- ---------------------------------------------------------------
-- 1) Shared drug catalog
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS drug_catalog (
    id                    INT AUTO_INCREMENT PRIMARY KEY,
    drug_name             VARCHAR(150) NOT NULL,
    dosage                VARCHAR(100) DEFAULT NULL,
    category              VARCHAR(100) DEFAULT NULL,
    requires_prescription TINYINT(1)   NOT NULL DEFAULT 0,
    created_at            TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------
-- 2) Per-pharmacy inventory
--    catalog_id is nullable: NULL means the pharmacy typed in a fully
--    custom drug that isn't in the shared catalog.
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pharmacy_inventory (
    id                    INT AUTO_INCREMENT PRIMARY KEY,
    pharmacy_id           INT NOT NULL,
    catalog_id            INT DEFAULT NULL,
    drug_name             VARCHAR(150) NOT NULL,
    dosage                VARCHAR(100) DEFAULT NULL,
    category              VARCHAR(100) DEFAULT NULL,
    requires_prescription TINYINT(1)   NOT NULL DEFAULT 0,
    quantity              INT          NOT NULL DEFAULT 0,
    unit_price            DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    batch_number          VARCHAR(80)  DEFAULT NULL,
    manufacturer          VARCHAR(150) DEFAULT NULL,
    expiry_date           DATE         DEFAULT NULL,
    notes                 VARCHAR(500) DEFAULT NULL,
    created_at            TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at            TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_inventory_pharmacy
        FOREIGN KEY (pharmacy_id) REFERENCES pharmacies(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_inventory_catalog
        FOREIGN KEY (catalog_id) REFERENCES drug_catalog(id)
        ON DELETE SET NULL,

    INDEX idx_inventory_pharmacy (pharmacy_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------
-- Seed the catalog with a starter list of common drugs so pharmacies
-- have something to add from right away. Safe to run multiple times.
-- ---------------------------------------------------------------
INSERT INTO drug_catalog (drug_name, dosage, category, requires_prescription)
SELECT * FROM (SELECT 'Paracetamol' AS drug_name, '500mg' AS dosage, 'Pain Relief' AS category, 0 AS requires_prescription) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Paracetamol' AND dosage = '500mg')
UNION ALL SELECT * FROM (SELECT 'Ibuprofen', '400mg', 'Pain Relief', 0) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Ibuprofen' AND dosage = '400mg')
UNION ALL SELECT * FROM (SELECT 'Aspirin', '300mg', 'Pain Relief', 0) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Aspirin' AND dosage = '300mg')
UNION ALL SELECT * FROM (SELECT 'Amoxicillin', '500mg', 'Antibiotics', 1) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Amoxicillin' AND dosage = '500mg')
UNION ALL SELECT * FROM (SELECT 'Azithromycin', '250mg', 'Antibiotics', 1) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Azithromycin' AND dosage = '250mg')
UNION ALL SELECT * FROM (SELECT 'Ciprofloxacin', '500mg', 'Antibiotics', 1) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Ciprofloxacin' AND dosage = '500mg')
UNION ALL SELECT * FROM (SELECT 'Metronidazole', '400mg', 'Antibiotics', 1) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Metronidazole' AND dosage = '400mg')
UNION ALL SELECT * FROM (SELECT 'Cetirizine', '10mg', 'Allergy', 0) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Cetirizine' AND dosage = '10mg')
UNION ALL SELECT * FROM (SELECT 'Loratadine', '10mg', 'Allergy', 0) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Loratadine' AND dosage = '10mg')
UNION ALL SELECT * FROM (SELECT 'Diphenhydramine', '25mg', 'Allergy', 0) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Diphenhydramine' AND dosage = '25mg')
UNION ALL SELECT * FROM (SELECT 'Omeprazole', '20mg', 'Digestive Health', 0) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Omeprazole' AND dosage = '20mg')
UNION ALL SELECT * FROM (SELECT 'Ranitidine', '150mg', 'Digestive Health', 0) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Ranitidine' AND dosage = '150mg')
UNION ALL SELECT * FROM (SELECT 'Loperamide', '2mg', 'Digestive Health', 0) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Loperamide' AND dosage = '2mg')
UNION ALL SELECT * FROM (SELECT 'Oral Rehydration Salts', 'Sachet', 'Digestive Health', 0) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Oral Rehydration Salts' AND dosage = 'Sachet')
UNION ALL SELECT * FROM (SELECT 'Metformin', '500mg', 'Diabetes', 1) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Metformin' AND dosage = '500mg')
UNION ALL SELECT * FROM (SELECT 'Glimepiride', '2mg', 'Diabetes', 1) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Glimepiride' AND dosage = '2mg')
UNION ALL SELECT * FROM (SELECT 'Insulin Glargine', '100IU/ml', 'Diabetes', 1) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Insulin Glargine' AND dosage = '100IU/ml')
UNION ALL SELECT * FROM (SELECT 'Amlodipine', '5mg', 'Cardiovascular', 1) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Amlodipine' AND dosage = '5mg')
UNION ALL SELECT * FROM (SELECT 'Atorvastatin', '20mg', 'Cardiovascular', 1) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Atorvastatin' AND dosage = '20mg')
UNION ALL SELECT * FROM (SELECT 'Losartan', '50mg', 'Cardiovascular', 1) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Losartan' AND dosage = '50mg')
UNION ALL SELECT * FROM (SELECT 'Salbutamol Inhaler', '100mcg', 'Respiratory', 1) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Salbutamol Inhaler' AND dosage = '100mcg')
UNION ALL SELECT * FROM (SELECT 'Cough Syrup (Dextromethorphan)', '100ml', 'Respiratory', 0) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Cough Syrup (Dextromethorphan)' AND dosage = '100ml')
UNION ALL SELECT * FROM (SELECT 'Vitamin C', '500mg', 'Vitamins & Supplements', 0) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Vitamin C' AND dosage = '500mg')
UNION ALL SELECT * FROM (SELECT 'Vitamin D3', '1000IU', 'Vitamins & Supplements', 0) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Vitamin D3' AND dosage = '1000IU')
UNION ALL SELECT * FROM (SELECT 'Multivitamin', 'Tablet', 'Vitamins & Supplements', 0) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Multivitamin' AND dosage = 'Tablet')
UNION ALL SELECT * FROM (SELECT 'Folic Acid', '5mg', 'Vitamins & Supplements', 0) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Folic Acid' AND dosage = '5mg')
UNION ALL SELECT * FROM (SELECT 'Hydrocortisone Cream', '1%', 'Skin Care', 0) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Hydrocortisone Cream' AND dosage = '1%')
UNION ALL SELECT * FROM (SELECT 'Clotrimazole Cream', '1%', 'Skin Care', 0) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Clotrimazole Cream' AND dosage = '1%')
UNION ALL SELECT * FROM (SELECT 'Diazepam', '5mg', 'Mental Health', 1) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Diazepam' AND dosage = '5mg')
UNION ALL SELECT * FROM (SELECT 'Sertraline', '50mg', 'Mental Health', 1) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Sertraline' AND dosage = '50mg')
UNION ALL SELECT * FROM (SELECT 'Tramadol', '50mg', 'Pain Relief', 1) t
WHERE NOT EXISTS (SELECT 1 FROM drug_catalog WHERE drug_name = 'Tramadol' AND dosage = '50mg');
