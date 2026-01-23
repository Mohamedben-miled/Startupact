<?php
/**
 * Fetch messages for a conversation
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$conversationId = isset($_GET['conversation_id']) ? (int)$_GET['conversation_id'] : 0;
$currentUserId = $_SESSION['user_id'];

if (!$conversationId) {
    echo json_encode(['success' => false, 'message' => 'Conversation ID is required']);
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
    
    // Mark messages as read
    $updateStmt = $db->prepare("
        UPDATE messages 
        SET is_read = TRUE 
        WHERE conversation_id = ? 
          AND sender_id != ?
          AND is_read = FALSE
    ");
    $updateStmt->execute([$conversationId, $currentUserId]);
    
    // Fetch messages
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
        WHERE m.conversation_id = ?
        ORDER BY m.created_at ASC
    ");
    $stmt->execute([$conversationId]);
    
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format messages
    foreach ($messages as &$msg) {
        $msg['is_sent'] = ($msg['sender_id'] == $currentUserId);
        $msg['is_read'] = (bool)$msg['is_read'];
    }
    
    echo json_encode([
        'success' => true,
        'messages' => $messages
    ]);
    
} catch (PDOException $e) {
    error_log("Fetch messages error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}

