<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$db = getDBConnection();

// Get filter parameters
$search = sanitize($_GET['search'] ?? '');
$listingType = sanitize($_GET['listing_type'] ?? '');
$propertyType = sanitize($_GET['property_type'] ?? '');
$city = sanitize($_GET['city'] ?? '');
$minPrice = isset($_GET['min_price']) ? (float)$_GET['min_price'] : null;
$maxPrice = isset($_GET['max_price']) ? (float)$_GET['max_price'] : null;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
$offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;

// Build query
$sql = "SELECT p.*, u.full_name as owner_name,
        (SELECT image_path FROM property_images WHERE property_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
        FROM properties p
        LEFT JOIN users u ON p.user_id = u.id
        WHERE p.status = 'active'";
$params = [];

if (!empty($search)) {
    $sql .= " AND (p.title LIKE ? OR p.description LIKE ? OR p.address LIKE ? OR p.city LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if (!empty($listingType)) {
    $sql .= " AND p.listing_type = ?";
    $params[] = $listingType;
}

if (!empty($propertyType)) {
    $sql .= " AND p.property_type = ?";
    $params[] = $propertyType;
}

if (!empty($city)) {
    $sql .= " AND p.city LIKE ?";
    $params[] = "%$city%";
}

if ($minPrice !== null) {
    $sql .= " AND p.price >= ?";
    $params[] = $minPrice;
}

if ($maxPrice !== null) {
    $sql .= " AND p.price <= ?";
    $params[] = $maxPrice;
}

$sql .= " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

$stmt = $db->prepare($sql);
$stmt->execute($params);
$properties = $stmt->fetchAll();

// Format properties for JSON
$formattedProperties = [];
foreach ($properties as $property) {
    $formattedProperties[] = [
        'id' => $property['id'],
        'title' => $property['title'],
        'description' => $property['description'],
        'property_type' => $property['property_type'],
        'listing_type' => $property['listing_type'],
        'price' => (float)$property['price'],
        'address' => $property['address'],
        'city' => $property['city'],
        'latitude' => $property['latitude'] ? (float)$property['latitude'] : null,
        'longitude' => $property['longitude'] ? (float)$property['longitude'] : null,
        'bedrooms' => (int)$property['bedrooms'],
        'bathrooms' => (int)$property['bathrooms'],
        'area' => $property['area'] ? (float)$property['area'] : null,
        'primary_image' => $property['primary_image'],
        'owner_name' => $property['owner_name']
    ];
}

echo json_encode([
    'success' => true,
    'properties' => $formattedProperties,
    'count' => count($formattedProperties)
]);

