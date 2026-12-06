<?php
if (!defined('SISAUSAHA_ENTRY')) {http_response_code(403); exit;}
if (!rows("SHOW COLUMNS FROM materials LIKE 'photo'")) {q('ALTER TABLE materials ADD COLUMN photo VARCHAR(80) NULL');}
// V4: create new tables without modifying historical orders.
q("CREATE TABLE IF NOT EXISTS seller_payment_accounts (seller_id INT PRIMARY KEY, bank VARCHAR(80) NOT NULL, account_number VARCHAR(80) NOT NULL, account_name VARCHAR(120) NOT NULL, FOREIGN KEY (seller_id) REFERENCES users(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
q("CREATE TABLE IF NOT EXISTS order_payments (order_id INT PRIMARY KEY, status VARCHAR(30) NOT NULL DEFAULT 'Menunggu pembayaran', bank VARCHAR(80) NOT NULL, account_number VARCHAR(80) NOT NULL, account_name VARCHAR(120) NOT NULL, proof MEDIUMBLOB NULL, mime VARCHAR(40) NULL, note VARCHAR(250) NULL, submitted_at DATETIME NULL, reviewed_at DATETIME NULL, FOREIGN KEY (order_id) REFERENCES orders(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
// V6 - Fitur chat pembeli dan penjual
q("CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id),
    FOREIGN KEY (receiver_id) REFERENCES users(id),
    INDEX idx_chat (sender_id, receiver_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
// Kolom tambahan untuk instalasi lama; tidak mengubah data historis.
foreach ([
    ['materials','latitude','DECIMAL(10,8) NULL'],
    ['materials','longitude','DECIMAL(11,8) NULL'],
    ['materials','normal_price','DECIMAL(12,2) NULL'],
    ['orders','payment_method','VARCHAR(20) NULL'],
    ['orders','normal_price_snapshot','DECIMAL(12,2) NULL']
] as [$table,$column,$type]) {
    if (!rows("SHOW COLUMNS FROM `$table` LIKE '$column'")) {
        q("ALTER TABLE `$table` ADD COLUMN `$column` $type");
    }
}
q("CREATE TABLE IF NOT EXISTS reviews (id INT AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL UNIQUE, buyer_id INT NOT NULL, material_id INT NOT NULL, rating TINYINT NOT NULL, comment TEXT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_material(material_id), INDEX idx_buyer(buyer_id), CHECK (rating BETWEEN 1 AND 5)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
