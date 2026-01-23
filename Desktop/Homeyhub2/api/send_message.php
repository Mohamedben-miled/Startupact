<?php
/**
 * Send a new message
 */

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

$conversationId = isset($_POST['conversation_id']) ? (int)$_POST['conversation_id'] : 0;
$message = isset($_POST['message']) ? trim($_POST['message']) : '';
$currentUserId = $_SESSION['user_id'];

if (!$conversationId) {
    echo json_encode(['success' => false, 'message' => 'Conversation ID is required']);
    exit;
}

if (empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Message cannot be empty']);
    exit;
}

// Sanitize message
$message = sanitize($message);

if (strlen($message) > 5000) {
    echo json_encode(['success' => false, 'message' => 'Message is too long']);
    exit;
}

$db = getDBConnection();

try {
    // Verify user has access to this conversation
    $stmt = $db->prepare("
        SELECT id FROM conversations 
        WHERE id = ? 
          AND (user_one_id = ? OR user_two_id = ?)
    ");
    $stmt->execute([$conversationId, $currentUserId, $currentUserId]);
    
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Access denied']);
        exit;
    }
    
    // Insert message
    $stmt = $db->prepare("
        INSERT INTO messages (conversation_id, sender_id, message) 
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$conversationId, $currentUserId, $message]);
    
    $messageId = $db->lastInsertId();
    
    // Update conversation last_message_at
    $updateStmt = $db->prepare("
        UPDATE conversations 
        SET last_message_at = NOW() 
        WHERE id = ?
    ");
    $updateStmt->execute([$conversationId]);
    
    // Get the created message
    $stmt = $db->prepare("
        SELECT 
            m.id,
            m.sender_id,
            m.message,
            m.is_read,
            m.created_at,
            u.full_name as sender_name,
            u.username as sender_username
        FROM messages m
        INNER JOIN users u ON m.sender_id = u.id
        WHERE m.id = ?
    ");
    $stmt->execute([$messageId]);
    $newMessage = $stmt->fetch(PDO::FETCH_ASSOC);
    $newMessage['is_sent'] = true;
    $newMessage['is_read'] = false;
    
    echo json_encode([
        'success' => true,
        'message' => $newMessage
    ]);
    
} catch (PDOException $e) {
    error_log("Send message error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}

