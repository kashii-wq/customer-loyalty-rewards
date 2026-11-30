CREATE DATABASE IF NOT EXISTS customer_loyalty_rewards CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE customer_loyalty_rewards;

CREATE TABLE customers (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 points INT NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE admins (
 id INT AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(80) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE products (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(150) NOT NULL,
 description TEXT,
 points_per_box INT NOT NULL DEFAULT 10,
 active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE rewards (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(150) NOT NULL,
 description TEXT,
 points_required INT NOT NULL,
 active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE reward_codes (
 id INT AUTO_INCREMENT PRIMARY KEY,
 product_id INT NULL,
 code VARCHAR(40) NOT NULL UNIQUE,
 points INT NOT NULL,
 status ENUM('unused','used') NOT NULL DEFAULT 'unused',
 redeemed_by INT NULL,
 redeemed_at DATETIME NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE SET NULL,
 FOREIGN KEY(redeemed_by) REFERENCES customers(id) ON DELETE SET NULL,
 INDEX idx_code_status(code,status)
) ENGINE=InnoDB;

CREATE TABLE point_transactions (
 id INT AUTO_INCREMENT PRIMARY KEY,
 customer_id INT NOT NULL,
 points INT NOT NULL,
 transaction_type ENUM('earned','spent','adjustment') NOT NULL,
 description VARCHAR(255),
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reward_redemptions (
 id INT AUTO_INCREMENT PRIMARY KEY,
 customer_id INT NOT NULL,
 reward_id INT NOT NULL,
 points_spent INT NOT NULL,
 status ENUM('requested','approved','fulfilled','rejected') NOT NULL DEFAULT 'requested',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE CASCADE,
 FOREIGN KEY(reward_id) REFERENCES rewards(id)
) ENGINE=InnoDB;

INSERT INTO products(name,description,points_per_box) VALUES
('Demo Product Box','Sample product for demonstration',10);
INSERT INTO rewards(name,description,points_required) VALUES
('₹50 Store Voucher','A sample voucher reward',50),
('₹100 Store Voucher','A sample voucher reward',100),
('Factory Merchandise','Branded merchandise reward',150);

-- Admin account is created on first run by setup_admin.php.
