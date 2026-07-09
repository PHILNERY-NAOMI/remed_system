-- sql/schema.sql
-- Run this once against your MySQL database (e.g. via phpMyAdmin in XAMPP)
-- NOTE: if remed_db already exists with a `pharmacies` table from earlier
-- REMED work, compare column names before running this — use ALTER TABLE
-- instead of CREATE TABLE if you just need to add the missing columns.

CREATE DATABASE IF NOT EXISTS remed_db;
USE remed_db;

CREATE TABLE IF NOT EXISTS pharmacies (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    pharmacy_name       VARCHAR(150)  NOT NULL,
    owner_name          VARCHAR(150)  NOT NULL,
    email               VARCHAR(150)  NOT NULL UNIQUE,
    password_hash       VARCHAR(255)  NOT NULL,
    years_experience     INT           NOT NULL,
    city                VARCHAR(100)  NOT NULL,
    area                VARCHAR(100)  NOT NULL,
    phone_number        VARCHAR(30)   NOT NULL,
    profile_picture     VARCHAR(255)  DEFAULT NULL,
    license_document    VARCHAR(255)  NOT NULL,
    status              ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    created_at          TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
