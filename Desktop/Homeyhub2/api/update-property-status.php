<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$propertyId = isset($_POST['property_id']) ? (int)$_POST['property_id'] : 0;
$status = sanitize($_POST['status'] ?? '');

if (!$propertyId || !in_array($status, ['active', 'inactive', 'sold', 'rented', 'draft'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid property ID or status']);
    exit;
}

$db = getDBConnection();

// Verify ownership
$stmt = $db->prepare("SELECT id, listing_type FROM properties WHERE id = ? AND user_id = ?");
$stmt->execute([$propertyId, $_SESSION['user_id']]);
$property = $stmt->fetch();

if (!$property) {
    echo json_encode(['success' => false, 'message' => 'Property not found or access denied']);
    exit;
}

// If marking as rented and it's a rent property, set rented_since
$rentedSince = null;
if ($status === 'rented' && $property['listing_type'] === 'rent') {
    $rentedSince = date('Y-m-d');
}

// Update property status
if ($rentedSince) {
    $stmt = $db->prepare("UPDATE properties SET status = ?, rented_since = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$status, $rentedSince, $propertyId]);
} else {
    // If changing from rented to another status, clear rented_since
    if ($status !== 'rented') {
        $stmt = $db->prepare("UPDATE properties SET status = ?, rented_since = NULL, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$status, $propertyId]);
    } else {
        $stmt = $db->prepare("UPDATE properties SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$status, $propertyId]);
    }
}

if ($stmt) {
    echo json_encode(['success' => true, 'message' => 'Property status updated successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update property status']);
}
?>

