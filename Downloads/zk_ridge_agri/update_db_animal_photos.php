<?php
require_once 'config/database.php';

try {
    $db = getDB();
    
    // Create livestock_photos table
    $db->exec("
        CREATE TABLE IF NOT EXISTS livestock_photos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            animal_id INT NOT NULL,
            user_id INT NOT NULL,
            photo_path VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (animal_id) REFERENCES livestock_inventory(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    echo "Database updated successfully: Created livestock_photos table.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
