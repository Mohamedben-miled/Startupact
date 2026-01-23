<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

// Require login
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$propertyId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$propertyId) {
    echo json_encode(['success' => false, 'message' => 'Invalid property ID']);
    exit;
}

$db = getDBConnection();

// Get property
$stmt = $db->prepare("SELECT * FROM properties WHERE id = ? AND user_id = ?");
$stmt->execute([$propertyId, $_SESSION['user_id']]);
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

