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

$propertyId = isset($_POST['property_id']) ? (int)$_POST['property_id'] : 0;

if (!$propertyId) {
    echo json_encode(['success' => false, 'message' => 'Invalid property ID']);
    exit;
}

$db = getDBConnection();

// Verify ownership
$stmt = $db->prepare("SELECT id FROM properties WHERE id = ? AND user_id = ?");
$stmt->execute([$propertyId, $_SESSION['user_id']]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Property not found or access denied']);
    exit;
}

$title = sanitize($_POST['title'] ?? '');
$description = sanitize($_POST['description'] ?? '');
$propertyType = sanitize($_POST['property_type'] ?? '');
$listingType = sanitize($_POST['listing_type'] ?? '');
$price = isset($_POST['price']) ? (float)$_POST['price'] : 0;
$address = sanitize($_POST['address'] ?? '');
$city = sanitize($_POST['city'] ?? '');
$latitude = isset($_POST['latitude']) && $_POST['latitude'] !== '' ? (float)$_POST['latitude'] : null;
$longitude = isset($_POST['longitude']) && $_POST['longitude'] !== '' ? (float)$_POST['longitude'] : null;
$bedrooms = isset($_POST['bedrooms']) && $_POST['bedrooms'] !== '' ? (int)$_POST['bedrooms'] : 0;
$bathrooms = isset($_POST['bathrooms']) && $_POST['bathrooms'] !== '' ? (int)$_POST['bathrooms'] : 0;
$area = isset($_POST['area']) && $_POST['area'] !== '' ? (float)$_POST['area'] : 0;
$status = sanitize($_POST['status'] ?? 'active');
$features = isset($_POST['features']) ? $_POST['features'] : '';

// Validation
if (empty($title)) {
    echo json_encode(['success' => false, 'message' => 'Title is required']);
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

// Update property
$stmt = $db->prepare("
    UPDATE properties 
    SET title = ?, description = ?, property_type = ?, listing_type = ?, price = ?, 
        address = ?, city = ?, latitude = ?, longitude = ?, bedrooms = ?, bathrooms = ?, 
        area = ?, status = ?
    WHERE id = ? AND user_id = ?
");

if ($stmt->execute([
    $title, $description, $propertyType, $listingType, $price,
    $address, $city, $latitude, $longitude, $bedrooms, $bathrooms, $area, $status,
    $propertyId, $_SESSION['user_id']
])) {
    // Update features
    $db->prepare("DELETE FROM property_features WHERE property_id = ?")->execute([$propertyId]);
    if (!empty($features)) {
        $stmt = $db->prepare("INSERT INTO property_features (property_id, feature_name) VALUES (?, ?)");
        foreach (explode("\n", $features) as $feature) {
            $feature = trim(sanitize($feature));
            if (!empty($feature)) {
                $stmt->execute([$propertyId, $feature]);
            }
        }
    }
    
    echo json_encode(['success' => true, 'message' => 'Property updated successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update property']);
}
?>

