-- sql/migrate_pharmacies.sql
-- Safely patches an EXISTING `pharmacies` table (e.g. from earlier REMED
-- work) so it has every column the registration form needs, WITHOUT
-- dropping the table or losing any data already in it.
--
-- Run this in phpMyAdmin's SQL tab against remed_db instead of schema.sql
-- if you already have a pharmacies table.

USE pharmacy_remed;

ALTER TABLE pharmacies
  ADD COLUMN IF NOT EXISTS pharmacy_name    VARCHAR(150) NOT NULL DEFAULT '' AFTER id,
  ADD COLUMN IF NOT EXISTS owner_name       VARCHAR(150) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS email            VARCHAR(150) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS password_hash    VARCHAR(255) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS years_experience INT NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS city             VARCHAR(100) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS area             VARCHAR(100) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS phone_number     VARCHAR(30)  NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS profile_picture  VARCHAR(255) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS license_document VARCHAR(255) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS status           ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  ADD COLUMN IF NOT EXISTS created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN IF NOT EXISTS updated_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- Ensure email has a unique constraint (only adds it if missing)
-- If this errors saying the key already exists, that's fine — ignore it.
ALTER TABLE pharmacies ADD UNIQUE KEY unique_email (email);

DESCRIBE pharmacies;
