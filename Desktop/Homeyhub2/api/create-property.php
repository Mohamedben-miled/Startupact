<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

// Require login
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$title = sanitize($_POST['title'] ?? '');
$description = sanitize($_POST['description'] ?? '');
$propertyType = sanitize($_POST['property_type'] ?? '');
$listingType = sanitize($_POST['listing_type'] ?? '');
$price = isset($_POST['price']) ? (float)$_POST['price'] : 0;
$billingType = sanitize($_POST['billing_type'] ?? '');
$address = sanitize($_POST['address'] ?? '');
$city = sanitize($_POST['city'] ?? '');
$latitude = isset($_POST['latitude']) && $_POST['latitude'] !== '' ? (float)$_POST['latitude'] : null;
$longitude = isset($_POST['longitude']) && $_POST['longitude'] !== '' ? (float)$_POST['longitude'] : null;
$bedrooms = isset($_POST['bedrooms']) && $_POST['bedrooms'] !== '' ? (int)$_POST['bedrooms'] : 0;
$bathrooms = isset($_POST['bathrooms']) && $_POST['bathrooms'] !== '' ? (int)$_POST['bathrooms'] : 0;
$area = isset($_POST['area']) && $_POST['area'] !== '' ? (float)$_POST['area'] : 0;
$features = isset($_POST['features']) ? $_POST['features'] : '';

// Validate billing_type for rent properties
if ($listingType === 'rent') {
    if (empty($billingType) || !in_array($billingType, ['daily', 'monthly'])) {
        $billingType = 'monthly'; // Default to monthly
    }
} else {
    $billingType = null; // Not applicable for sale properties
}

// Validation
if (empty($title)) {
    echo json_encode(['success' => false, 'message' => 'Title is required']);
    exit;
}

if (empty($propertyType) || !in_array($propertyType, ['apartment', 'house', 'villa', 'land', 'commercial', 'office'])) {
    echo json_encode(['success' => false, 'message' => 'Valid property type is required']);
    exit;
}

if (empty($listingType) || !in_array($listingType, ['rent', 'sale'])) {
    echo json_encode(['success' => false, 'message' => 'Listing type is required']);
    exit;
}

if ($price <= 0) {
    echo json_encode(['success' => false, 'message' => 'Valid price is required']);
    exit;
}

if (empty($address)) {
    echo json_encode(['success' => false, 'message' => 'Address is required']);
    exit;
}

if (empty($city)) {
    echo json_encode(['success' => false, 'message' => 'City is required']);
    exit;
}

// Insert property
$db = getDBConnection();
$stmt = $db->prepare("
    INSERT INTO properties (user_id, title, description, property_type, listing_type, billing_type, price, address, city, latitude, longitude, bedrooms, bathrooms, area, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
");

if ($stmt->execute([
    $_SESSION['user_id'],
    $title,
    $description,
    $propertyType,
    $listingType,
    $billingType,
    $price,
    $address,
    $city,
    $latitude,
    $longitude,
    $bedrooms,
    $bathrooms,
    $area
])) {
    $propertyId = $db->lastInsertId();
    
    // Handle image uploads
    if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
        foreach ($_FILES['images']['tmp_name'] as $key => $tmpName) {
            if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
                $file = [
                    'tmp_name' => $tmpName,
                    'name' => $_FILES['images']['name'][$key],
                    'size' => $_FILES['images']['size'][$key],
                    'type' => $_FILES['images']['type'][$key]
                ];
                uploadPropertyImage($file, $propertyId);
            }
        }
    }
    
    // Add features
    if (!empty($features)) {
        $stmt = $db->prepare("INSERT INTO property_features (property_id, feature_name) VALUES (?, ?)");
        foreach (explode("\n", $features) as $feature) {
            $feature = trim(sanitize($feature));
            if (!empty($feature)) {
                $stmt->execute([$propertyId, $feature]);
            }
        }
    }
    
    echo json_encode(['success' => true, 'message' => 'Property added successfully', 'property_id' => $propertyId]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to add property']);
}
?>

