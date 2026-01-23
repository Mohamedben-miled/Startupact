<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$propertyId = isset($_POST['property_id']) ? (int)$_POST['property_id'] : 0;
$senderName = sanitize($_POST['sender_name'] ?? '');
$senderEmail = sanitize($_POST['sender_email'] ?? '');
$senderPhone = sanitize($_POST['sender_phone'] ?? '');
$message = sanitize($_POST['message'] ?? '');

// Validation
if (!$propertyId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Property ID is required']);
    exit;
}

if (empty($senderName) || empty($senderEmail) || empty($message)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Name, email, and message are required']);
    exit;
}

if (!filter_var($senderEmail, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid email address']);
    exit;
}

// Check if property exists
$db = getDBConnection();
$stmt = $db->prepare("SELECT id FROM properties WHERE id = ?");
$stmt->execute([$propertyId]);
if (!$stmt->fetch()) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Property not found']);
    exit;
}

// Get sender user ID if logged in
$senderId = isLoggedIn() ? $_SESSION['user_id'] : null;

// Insert message
$stmt = $db->prepare("
    INSERT INTO messages (property_id, sender_id, sender_name, sender_email, sender_phone, message)
    VALUES (?, ?, ?, ?, ?, ?)
");

if ($stmt->execute([$propertyId, $senderId, $senderName, $senderEmail, $senderPhone, $message])) {
    echo json_encode(['success' => true, 'message' => 'Message sent successfully']);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to send message']);
}

