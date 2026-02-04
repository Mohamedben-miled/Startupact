<?php
/**
 * Add 35 Sample Listings with Images
 * This script creates diverse property listings using images from public/images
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

echo "Adding 35 sample listings with images...\n\n";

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
    
    // Available images (will cycle through these)
    $availableImages = ['1.jfif', '2.jfif', '3.jfif', 'prop.png', 'prop2.png'];
    
    // Tunisian cities with coordinates
    $cities = [
        ['name' => 'Tunis', 'lat' => 36.8065, 'lng' => 10.1815],
        ['name' => 'La Marsa', 'lat' => 36.8065, 'lng' => 10.3256],
        ['name' => 'Sidi Bou Said', 'lat' => 36.8686, 'lng' => 10.3417],
        ['name' => 'Ariana', 'lat' => 36.8601, 'lng' => 10.1936],
        ['name' => 'La Soukra', 'lat' => 36.8889, 'lng' => 10.2417],
        ['name' => 'Sousse', 'lat' => 35.8254, 'lng' => 10.6360],
        ['name' => 'Hammamet', 'lat' => 36.4000, 'lng' => 10.6167],
        ['name' => 'Sfax', 'lat' => 34.7406, 'lng' => 10.7603],
        ['name' => 'Bizerte', 'lat' => 37.2744, 'lng' => 9.8739],
        ['name' => 'Monastir', 'lat' => 35.7833, 'lng' => 10.8333],
    ];
    
    // Property types (matching database ENUM)
    $propertyTypes = ['apartment', 'house', 'villa', 'office', 'land', 'commercial'];
    
    // Sample features pool
    $featurePools = [
        'apartment' => ['Balcony', 'Elevator', 'Parking', 'Security', 'Air Conditioning', 'Fully Furnished', 'Sea View', 'Near Metro'],
        'house' => ['Garden', 'Garage', 'Parking', 'Security System', 'Quiet Neighborhood', 'Near Schools', 'Terrace', 'Storage Room'],
        'villa' => ['Private Pool', 'Garden', 'Parking', 'Security System', 'Maid Room', 'Sea View', 'Terrace', 'Garage'],
        'office' => ['High Traffic Area', 'Parking Available', 'Storefront', 'Air Conditioning', 'Elevator', 'Security'],
        'land' => ['Buildable', 'Good Location', 'Near Infrastructure', 'Clear Title', 'Flat Terrain'],
        'commercial' => ['High Traffic Area', 'Parking Available', 'Storefront', 'Air Conditioning', 'Storage Space', 'Good Visibility']
    ];
    
    // Generate 35 diverse listings
    $listings = [];
    $imageIndex = 0;
    
    for ($i = 1; $i <= 35; $i++) {
        $city = $cities[array_rand($cities)];
        $propertyType = $propertyTypes[array_rand($propertyTypes)];
        $listingType = rand(0, 1) ? 'rent' : 'sale';
        
        // Generate realistic data based on property type
        $bedrooms = 0;
        $bathrooms = 1;
        $area = 0;
        $price = 0;
        
        switch ($propertyType) {
            case 'apartment':
                $bedrooms = rand(1, 3);
                $bathrooms = rand(1, 2);
                $area = rand(60, 120);
                $price = $listingType === 'rent' ? rand(800, 2000) : rand(150000, 400000);
                break;
            case 'house':
                $bedrooms = rand(2, 4);
                $bathrooms = rand(2, 3);
                $area = rand(100, 200);
                $price = $listingType === 'rent' ? rand(1200, 2500) : rand(300000, 600000);
                break;
            case 'villa':
                $bedrooms = rand(3, 5);
                $bathrooms = rand(3, 4);
                $area = rand(200, 400);
                $price = $listingType === 'rent' ? rand(2500, 5000) : rand(600000, 1500000);
                break;
            case 'office':
                $bedrooms = 0;
                $bathrooms = 1;
                $area = rand(50, 200);
                $price = $listingType === 'rent' ? rand(1000, 3000) : rand(200000, 500000);
                break;
            case 'commercial':
                $bedrooms = 0;
                $bathrooms = 1;
                $area = rand(80, 300);
                $price = $listingType === 'rent' ? rand(1500, 4000) : rand(300000, 800000);
                break;
            case 'land':
                $bedrooms = 0;
                $bathrooms = 0;
                $area = rand(200, 1000);
                $price = $listingType === 'rent' ? rand(500, 1500) : rand(50000, 300000);
                break;
        }
        
        // Select features
        $features = [];
        if (isset($featurePools[$propertyType])) {
            $pool = $featurePools[$propertyType];
            $numFeatures = rand(3, min(6, count($pool)));
            $selectedFeatures = array_rand($pool, $numFeatures);
            if (!is_array($selectedFeatures)) {
                $selectedFeatures = [$selectedFeatures];
            }
            foreach ($selectedFeatures as $idx) {
                $features[] = $pool[$idx];
            }
        }
        
        // Generate title
        $titles = [
            'apartment' => ['Modern Apartment', 'Luxury Apartment', 'Cozy Apartment', 'Spacious Apartment', 'Elegant Apartment', 'Compact Apartment'],
            'house' => ['Family House', 'Traditional House', 'Modern House', 'Charming House', 'Spacious House'],
            'villa' => ['Luxury Villa', 'Modern Villa', 'Beachfront Villa', 'Elegant Villa', 'Spacious Villa'],
            'office' => ['Office Space', 'Business Office', 'Professional Office', 'Modern Office', 'Prime Office'],
            'land' => ['Buildable Land', 'Prime Land', 'Residential Land', 'Commercial Land', 'Investment Land'],
            'commercial' => ['Commercial Space', 'Retail Space', 'Shop Space', 'Business Space', 'Storefront']
        ];
        
        $titlePrefix = $titles[$propertyType][array_rand($titles[$propertyType])];
        $title = $titlePrefix . ' in ' . $city['name'];
        
        // Generate description
        $descriptions = [
            'apartment' => 'Beautiful ' . strtolower($titlePrefix) . ' in excellent condition, perfect location with easy access to amenities.',
            'house' => 'Charming ' . strtolower($titlePrefix) . ' ideal for families, located in a quiet and safe neighborhood.',
            'villa' => 'Stunning ' . strtolower($titlePrefix) . ' with premium finishes and exceptional features, perfect for luxury living.',
            'office' => 'Professional ' . strtolower($titlePrefix) . ' in prime business location, ready for immediate use.',
            'land' => 'Prime ' . strtolower($titlePrefix) . ' with excellent development potential and clear title.',
            'commercial' => 'Prime ' . strtolower($titlePrefix) . ' in high-traffic area, perfect for retail or business operations.'
        ];
        
        $description = $descriptions[$propertyType];
        
        // Select image (cycle through available images)
        $image = $availableImages[$imageIndex % count($availableImages)];
        $imageIndex++;
        
        // Generate address
        $streets = ['Avenue Habib Bourguiba', 'Rue de la République', 'Avenue de la Liberté', 'Rue des Andalous', 'Route de la Soukra', 'Boulevard 9 Avril', 'Avenue Mohamed V', 'Rue de Carthage'];
        $address = $streets[array_rand($streets)] . ' ' . rand(1, 200);
        
        $listings[] = [
            'title' => $title,
            'description' => $description,
            'property_type' => $propertyType,
            'listing_type' => $listingType,
            'billing_type' => $listingType === 'rent' ? (rand(0, 1) ? 'monthly' : 'daily') : null,
            'price' => $price,
            'address' => $address,
            'city' => $city['name'],
            'latitude' => $city['lat'] + (rand(-100, 100) / 10000), // Add small random offset
            'longitude' => $city['lng'] + (rand(-100, 100) / 10000),
            'bedrooms' => $bedrooms,
            'bathrooms' => $bathrooms,
            'area' => $area,
            'image' => $image,
            'features' => $features
        ];
    }
    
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
            echo "✓ [" . ($index + 1) . "/35] Added: {$listing['title']} (ID: $propertyId)\n";
            echo "  → {$listing['property_type']} | {$listing['listing_type']} | " . number_format($listing['price'], 0) . " DT\n";
            
            // Add image to database
            $imageRelativePath = '/public/images/' . $listing['image'];
            $stmt = $db->prepare("INSERT INTO property_images (property_id, image_path, is_primary, display_order) VALUES (?, ?, 1, 0)");
            $stmt->execute([$propertyId, $imageRelativePath]);
            
            // Add features
            if (!empty($listing['features'])) {
                $stmt = $db->prepare("INSERT INTO property_features (property_id, feature_name) VALUES (?, ?)");
                foreach ($listing['features'] as $feature) {
                    $stmt->execute([$propertyId, $feature]);
                }
            }
            
            $added++;
        } else {
            echo "❌ Failed to add: {$listing['title']}\n";
            $skipped++;
        }
    }
    
    echo "\n" . str_repeat("=", 50) . "\n";
    echo "✅ Complete!\n";
    echo "Added: $added listings\n";
    if ($skipped > 0) {
        echo "Skipped: $skipped listings\n";
    }
    echo "\n";
    
} catch (PDOException $e) {
    echo "\n❌ Database Error: " . $e->getMessage() . "\n";
    echo "Error Code: " . $e->getCode() . "\n";
    exit(1);
} catch (Exception $e) {
    echo "\n❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>

