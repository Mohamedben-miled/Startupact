<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$propertyId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$propertyId) {
    echo json_encode(['success' => false, 'message' => 'Invalid property ID']);
    exit;
}

$db = getDBConnection();

// Get property - allow viewing any active property (not just user's own)
// If user is logged in and owns the property, they can see it even if inactive
$isLoggedIn = isLoggedIn();
$userId = $isLoggedIn ? $_SESSION['user_id'] : null;

if ($isLoggedIn && $userId) {
    // Logged in: can view own properties (any status) or any active property
    $stmt = $db->prepare("SELECT * FROM properties WHERE id = ? AND (user_id = ? OR status = 'active')");
    $stmt->execute([$propertyId, $userId]);
} else {
    // Not logged in: can only view active properties
    $stmt = $db->prepare("SELECT * FROM properties WHERE id = ? AND status = 'active'");
    $stmt->execute([$propertyId]);
}

$property = $stmt->fetch();

if (!$property) {
    echo json_encode(['success' => false, 'message' => 'Property not found or access denied']);
    exit;
}

// Get features
$features = getPropertyFeatures($propertyId);
$property['features'] = implode("\n", $features);

// Get images
$images = getPropertyImages($propertyId);
$property['images'] = $images;

echo json_encode(['success' => true, 'property' => $property]);
?>

