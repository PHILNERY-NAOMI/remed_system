USE pharmacy_remed;
ALTER TABLE pharmacies ADD COLUMN latitude DECIMAL(10,7) NULL, ADD COLUMN longitude DECIMAL(10,7) NULL;
CREATE TABLE IF NOT EXISTS drug_orders (
 id INT AUTO_INCREMENT PRIMARY KEY,
 pharmacy_id INT NOT NULL,
 drug_name VARCHAR(150) NOT NULL,
 customer_name VARCHAR(150) NOT NULL,
 customer_location VARCHAR(255) NOT NULL,
 phone_number VARCHAR(50) NOT NULL,
 prescription_text TEXT NULL,
 prescription_file VARCHAR(255) NULL,
 payment_method ENUM('Mobile Money','Payment on Delivery') NOT NULL,
 status VARCHAR(30) DEFAULT 'Pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (pharmacy_id) REFERENCES pharmacies(id) ON DELETE CASCADE
);
