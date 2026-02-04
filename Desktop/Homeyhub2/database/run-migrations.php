<?php
/**
 * Database Migration Runner
 * Run this file once to add required columns for rental and sale tracking
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Only allow running from command line or localhost for security
$allowed = false;
if (php_sapi_name() === 'cli') {
    $allowed = true;
} elseif (isset($_SERVER['REMOTE_ADDR']) && in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1', 'localhost'])) {
    $allowed = true;
}

if (!$allowed) {
    die('This script can only be run from command line or localhost for security reasons.');
}

echo "Starting database migrations...\n\n";

try {
    $db = getDBConnection();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Migration 1: Add rental tracking columns
    echo "1. Adding rental tracking columns (billing_type, rented_since)...\n";
    
    // Check if billing_type exists
    $check = $db->query("SHOW COLUMNS FROM properties LIKE 'billing_type'");
    if ($check->rowCount() == 0) {
        $db->exec("ALTER TABLE properties ADD COLUMN billing_type ENUM('daily', 'monthly') NULL AFTER listing_type");
        echo "   ✓ Added billing_type column\n";
    } else {
        echo "   - billing_type column already exists\n";
    }
    
    // Check if rented_since exists
    $check = $db->query("SHOW COLUMNS FROM properties LIKE 'rented_since'");
    if ($check->rowCount() == 0) {
        $db->exec("ALTER TABLE properties ADD COLUMN rented_since DATE NULL AFTER status");
        echo "   ✓ Added rented_since column\n";
    } else {
        echo "   - rented_since column already exists\n";
    }
    
    // Set default billing_type for existing rent properties
    $db->exec("UPDATE properties SET billing_type = 'monthly' WHERE listing_type = 'rent' AND billing_type IS NULL");
    echo "   ✓ Set default billing_type for existing rent properties\n";
    
    // Migration 2: Add sale tracking columns
    echo "\n2. Adding sale tracking columns (sold_date, sale_price)...\n";
    
    // Check if sold_date exists
    $check = $db->query("SHOW COLUMNS FROM properties LIKE 'sold_date'");
    if ($check->rowCount() == 0) {
        $db->exec("ALTER TABLE properties ADD COLUMN sold_date DATE NULL AFTER rented_since");
        echo "   ✓ Added sold_date column\n";
    } else {
        echo "   - sold_date column already exists\n";
    }
    
    // Check if sale_price exists
    $check = $db->query("SHOW COLUMNS FROM properties LIKE 'sale_price'");
    if ($check->rowCount() == 0) {
        $db->exec("ALTER TABLE properties ADD COLUMN sale_price DECIMAL(12, 2) NULL AFTER sold_date");
        echo "   ✓ Added sale_price column\n";
    } else {
        echo "   - sale_price column already exists\n";
    }
    
    echo "\n✅ All migrations completed successfully!\n";
    echo "\nYou can now mark properties as Rented or Sold.\n";
    
} catch (PDOException $e) {
    echo "\n❌ Error: " . $e->getMessage() . "\n";
    echo "Error Code: " . $e->getCode() . "\n";
    exit(1);
} catch (Exception $e) {
    echo "\n❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>




