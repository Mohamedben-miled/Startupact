<?php
/**
 * Fetch all conversations for the logged-in user
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$currentUserId = $_SESSION['user_id'];
$db = getDBConnection();

try {
    // Get all conversations where user is participant
    $stmt = $db->prepare("
        SELECT 
            c.id,
            c.user_one_id,
            c.user_two_id,
            c.last_message_at,
            CASE 
                WHEN c.user_one_id = ? THEN c.user_two_id
                ELSE c.user_one_id
            END as other_user_id,
            u.full_name as other_user_name,
            u.username as other_user_username,
            (
                SELECT COUNT(*) 
                FROM messages m 
                WHERE m.conversation_id = c.id 
                  AND m.sender_id != ? 
                  AND m.is_read = FALSE
            ) as unread_count,
            (
                SELECT m.message 
                FROM messages m 
                WHERE m.conversation_id = c.id 
                ORDER BY m.created_at DESC 
                LIMIT 1
            ) as last_message
        FROM conversations c
        INNER JOIN users u ON (
            (c.user_one_id = ? AND u.id = c.user_two_id) OR
            (c.user_two_id = ? AND u.id = c.user_one_id)
        )
        WHERE c.user_one_id = ? OR c.user_two_id = ?
        ORDER BY c.last_message_at DESC
    ");
    
    $stmt->execute([
        $currentUserId, $currentUserId, 
        $currentUserId, $currentUserId,
        $currentUserId, $currentUserId
    ]);
    
    $conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format conversations
    foreach ($conversations as &$conv) {
        $conv['last_message'] = $conv['last_message'] ? substr($conv['last_message'], 0, 50) : 'No messages yet';
        $conv['unread_count'] = (int)$conv['unread_count'];
        $conv['last_message_at'] = $conv['last_message_at'];
    }
    
    echo json_encode([
        'success' => true,
        'conversations' => $conversations
    ]);
    
} catch (PDOException $e) {
    error_log("Fetch conversations error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}

