<?php
require_once 'config/database.php';

try {
    $db = getDB();
    
    // Create livestock_inventory table
    $db->exec("
        CREATE TABLE IF NOT EXISTS livestock_inventory (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            tag_number VARCHAR(100) NOT NULL,
            species VARCHAR(100) NOT NULL,
            breed VARCHAR(100) DEFAULT NULL,
            birth_date DATE NOT NULL,
            status ENUM('Active', 'Sold', 'Deceased') DEFAULT 'Active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    echo "Phase 4 database updates completed successfully.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
