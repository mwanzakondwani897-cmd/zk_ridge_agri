<?php
require_once 'config/database.php';

try {
    $db = getDB();
    
    // Add photo_path column to livestock_inventory
    $db->exec("
        ALTER TABLE livestock_inventory 
        ADD COLUMN photo_path VARCHAR(255) DEFAULT NULL AFTER status;
    ");

    echo "Database updated successfully: Added photo_path to livestock_inventory.\n";

} catch (Exception $e) {
    // If column exists, it will throw an exception, which is fine to ignore or print
    echo "Notice/Error: " . $e->getMessage() . "\n";
}
