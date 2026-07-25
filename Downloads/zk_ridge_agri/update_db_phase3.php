<?php
require_once 'config/database.php';

try {
    $db = getDB();
    
    // Create farm_profiles table
    $db->exec("
        CREATE TABLE IF NOT EXISTS farm_profiles (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            location_name VARCHAR(255) NOT NULL,
            area_hectares DECIMAL(10, 2) NOT NULL,
            boundary_geojson TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // Create soil_assessments table
    $db->exec("
        CREATE TABLE IF NOT EXISTS soil_assessments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            ph_level DECIMAL(4, 2) NOT NULL,
            target_crop VARCHAR(100) NOT NULL,
            recommendation TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // Create livestock_assessments table
    $db->exec("
        CREATE TABLE IF NOT EXISTS livestock_assessments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            facility_type VARCHAR(100) NOT NULL,
            area_sqm DECIMAL(10, 2) NOT NULL,
            max_capacity INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    echo "Phase 3 database updates completed successfully.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
