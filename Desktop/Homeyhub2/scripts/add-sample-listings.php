<?php
/**
 * Add Sample Listings with Images
 * This script creates sample property listings using images from public/images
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

echo "Adding sample listings with images...\n\n";

try {
    $db = getDBConnection();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get the first user (or create a test user)
    $stmt = $db->query("SELECT id FROM users LIMIT 1");
    $user = $stmt->fetch();
    
    if (!$user) {
        echo "❌ No users found. Please create a user account first.\n";
        exit(1);
    }
    
    $userId = $user['id'];
    echo "Using user ID: $userId\n\n";
    
    // Sample listings data
    $listings = [
        [
            'title' => 'Modern Apartment in La Marsa',
            'description' => 'Beautiful modern apartment with sea view, fully furnished, perfect location near the beach.',
            'property_type' => 'apartment',
            'listing_type' => 'rent',
            'billing_type' => 'monthly',
            'price' => 1200,
            'address' => 'Avenue Habib Bourguiba',
            'city' => 'La Marsa',
            'latitude' => 36.8065,
            'longitude' => 10.3256,
            'bedrooms' => 2,
            'bathrooms' => 1,
            'area' => 85,
            'image' => '1.jfif',
            'features' => ['Sea View', 'Fully Furnished', 'Parking Available', 'Balcony']
        ],
        [
            'title' => 'Luxury Villa in Sidi Bou Said',
            'description' => 'Stunning luxury villa with private pool, garden, and panoramic views. Perfect for families.',
            'property_type' => 'villa',
            'listing_type' => 'sale',
            'billing_type' => null,
            'price' => 850000,
            'address' => 'Rue des Andalous',
            'city' => 'Sidi Bou Said',
            'latitude' => 36.8686,
            'longitude' => 10.3417,
            'bedrooms' => 4,
            'bathrooms' => 3,
            'area' => 280,
            'image' => '2.jfif',
            'features' => ['Private Pool', 'Garden', 'Parking', 'Security System', 'Maid Room']
        ],
        [
            'title' => 'Cozy House in Ariana',
            'description' => 'Charming family house in quiet neighborhood, close to schools and shopping centers.',
            'property_type' => 'house',
            'listing_type' => 'rent',
            'billing_type' => 'monthly',
            'price' => 1500,
            'address' => 'Rue de la République',
            'city' => 'Ariana',
            'latitude' => 36.8601,
            'longitude' => 10.1936,
            'bedrooms' => 3,
            'bathrooms' => 2,
            'area' => 120,
            'image' => '3.jfif',
            'features' => ['Garden', 'Garage', 'Quiet Neighborhood', 'Near Schools']
        ],
        [
            'title' => 'Studio Apartment in Tunis Center',
            'description' => 'Compact and modern studio apartment in the heart of Tunis, ideal for students or professionals.',
            'property_type' => 'apartment',
            'listing_type' => 'rent',
            'billing_type' => 'monthly',
            'price' => 600,
            'address' => 'Avenue Habib Bourguiba',
            'city' => 'Tunis',
            'latitude' => 36.8065,
            'longitude' => 10.1815,
            'bedrooms' => 0,
            'bathrooms' => 1,
            'area' => 35,
            'image' => 'prop.png',
            'features' => ['City Center', 'Fully Furnished', 'Near Metro', 'Modern Design']
        ],
        [
            'title' => 'Commercial Space in La Soukra',
            'description' => 'Prime commercial space in busy shopping area, perfect for retail or office use.',
            'property_type' => 'commercial',
            'listing_type' => 'rent',
            'billing_type' => 'monthly',
            'price' => 2500,
            'address' => 'Route de la Soukra',
            'city' => 'La Soukra',
            'latitude' => 36.8889,
            'longitude' => 10.2417,
            'bedrooms' => 0,
            'bathrooms' => 1,
            'area' => 150,
            'image' => 'prop2.png',
            'features' => ['High Traffic Area', 'Parking Available', 'Storefront', 'Air Conditioning']
        ]
    ];
    
    $added = 0;
    $skipped = 0;
    
    foreach ($listings as $index => $listing) {
        // Check if image exists
        $imagePath = __DIR__ . '/../public/images/' . $listing['image'];
        if (!file_exists($imagePath)) {
            echo "⚠️  Skipping: Image not found - {$listing['image']}\n";
            $skipped++;
            continue;
        }
        
        // Insert property
        $stmt = $db->prepare("
            INSERT INTO properties (
                user_id, title, description, property_type, listing_type, billing_type, 
                price, address, city, latitude, longitude, bedrooms, bathrooms, area, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
        ");
        
        if ($stmt->execute([
            $userId,
            $listing['title'],
            $listing['description'],
            $listing['property_type'],
            $listing['listing_type'],
            $listing['billing_type'],
            $listing['price'],
            $listing['address'],
            $listing['city'],
            $listing['latitude'],
            $listing['longitude'],
            $listing['bedrooms'],
            $listing['bathrooms'],
            $listing['area']
        ])) {
            $propertyId = $db->lastInsertId();
            echo "✓ Added: {$listing['title']} (ID: $propertyId)\n";
            
            // Add image to database (using direct path since image already exists)
            $imageRelativePath = '/public/images/' . $listing['image'];
            $stmt = $db->prepare("INSERT INTO property_images (property_id, image_path, is_primary, display_order) VALUES (?, ?, 1, 0)");
            $stmt->execute([$propertyId, $imageRelativePath]);
            echo "  → Image added: {$listing['image']}\n";
            
            // Add features
            if (!empty($listing['features'])) {
                $stmt = $db->prepare("INSERT INTO property_features (property_id, feature_name) VALUES (?, ?)");
                foreach ($listing['features'] as $feature) {
                    $stmt->execute([$propertyId, $feature]);
                }
                echo "  → Features added: " . count($listing['features']) . "\n";
            }
            
            $added++;
        } else {
            echo "❌ Failed to add: {$listing['title']}\n";
            $skipped++;
        }
        
        echo "\n";
    }
    
    echo "✅ Complete!\n";
    echo "Added: $added listings\n";
    if ($skipped > 0) {
        echo "Skipped: $skipped listings\n";
    }
    
} catch (PDOException $e) {
    echo "\n❌ Database Error: " . $e->getMessage() . "\n";
    echo "Error Code: " . $e->getCode() . "\n";
    exit(1);
} catch (Exception $e) {
    echo "\n❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>




