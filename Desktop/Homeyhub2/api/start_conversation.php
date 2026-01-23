<?php
/**
 * Start a new conversation or get existing one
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

$receiverId = isset($_POST['receiver_id']) ? (int)$_POST['receiver_id'] : 0;
$currentUserId = $_SESSION['user_id'];

if (!$receiverId) {
    echo json_encode(['success' => false, 'message' => 'Receiver ID is required']);
    exit;
}

if ($receiverId == $currentUserId) {
    echo json_encode(['success' => false, 'message' => 'Cannot message yourself']);
    exit;
}

$db = getDBConnection();

try {
    // Check if conversation already exists
    $stmt = $db->prepare("
        SELECT id FROM conversations 
        WHERE (user_one_id = ? AND user_two_id = ?) 
           OR (user_one_id = ? AND user_two_id = ?)
        LIMIT 1
    ");
    $stmt->execute([$currentUserId, $receiverId, $receiverId, $currentUserId]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Return existing conversation
        echo json_encode([
            'success' => true,
            'conversation_id' => $existing['id'],
            'message' => 'Conversation already exists'
        ]);
    } else {
        // Create new conversation (always store smaller ID as user_one_id)
        $userOneId = min($currentUserId, $receiverId);
        $userTwoId = max($currentUserId, $receiverId);
        
        $stmt = $db->prepare("
            INSERT INTO conversations (user_one_id, user_two_id) 
            VALUES (?, ?)
        ");
        $stmt->execute([$userOneId, $userTwoId]);
        
        $conversationId = $db->lastInsertId();
        
        echo json_encode([
            'success' => true,
            'conversation_id' => $conversationId,
            'message' => 'Conversation created'
        ]);
    }
} catch (PDOException $e) {
    error_log("Start conversation error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}

