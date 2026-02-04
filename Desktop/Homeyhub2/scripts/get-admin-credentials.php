<?php
/**
 * Get Admin Login Credentials
 */

require_once __DIR__ . '/../config/config.php';

try {
    $db = getDBConnection();
    
    // Get admin user
    $stmt = $db->prepare("SELECT id, username, email, full_name, role FROM users WHERE username = 'admin' OR role = 'admin' LIMIT 1");
    $stmt->execute();
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo "Admin Account Details:\n";
        echo str_repeat("=", 50) . "\n";
        echo "Username: {$admin['username']}\n";
        echo "Email: {$admin['email']}\n";
        echo "Full Name: {$admin['full_name']}\n";
        echo "Role: {$admin['role']}\n";
        echo "User ID: {$admin['id']}\n";
        echo "\n";
        echo "⚠️  Note: Password is hashed in database.\n";
        echo "If you don't know the password, you can:\n";
        echo "1. Use password reset feature (if available)\n";
        echo "2. Reset password directly in database\n";
        echo "3. Check if there's a default password\n";
    } else {
        echo "No admin user found.\n";
    }
    
    // Check for common default passwords
    echo "\n" . str_repeat("=", 50) . "\n";
    echo "Common default passwords to try:\n";
    echo "- admin\n";
    echo "- password\n";
    echo "- admin123\n";
    echo "- root\n";
    echo "- 123456\n";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>




