<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Require login
if (!isLoggedIn()) {
    setFlashMessage('error', 'Please login to delete images');
    redirect('/login.php');
}

$imageId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$imageId) {
    setFlashMessage('error', 'Image not found');
    redirect('/my-properties.php');
}

$db = getDBConnection();

// Verify ownership through property
$stmt = $db->prepare("
    SELECT pi.id 
    FROM property_images pi
    JOIN properties p ON pi.property_id = p.id
    WHERE pi.id = ? AND p.user_id = ?
");
$stmt->execute([$imageId, $_SESSION['user_id']]);

if (!$stmt->fetch()) {
    setFlashMessage('error', 'Image not found or access denied');
    redirect('/my-properties.php');
}

// Delete image
if (deletePropertyImage($imageId)) {
    setFlashMessage('success', 'Image deleted successfully');
} else {
    setFlashMessage('error', 'Failed to delete image');
}

// Redirect back to edit page if property ID is provided
if (isset($_GET['property_id'])) {
    redirect('/edit-property.php?id=' . (int)$_GET['property_id']);
} else {
    redirect('/my-properties.php');
}

