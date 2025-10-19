<?php
require_once '../includes/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid message ID']);
    exit;
}

try {
    $pdo = getDBConnection();
    $message_id = (int)$_GET['id'];
    
    $stmt = $pdo->prepare("SELECT * FROM contact_messages WHERE id = ?");
    $stmt->execute([$message_id]);
    $message = $stmt->fetch();
    
    if (!$message) {
        http_response_code(404);
        echo json_encode(['error' => 'Message not found']);
        exit;
    }
    
    // Mark as read if it's new
    if ($message['status'] === 'new') {
        $update_stmt = $pdo->prepare("UPDATE contact_messages SET status = 'read' WHERE id = ?");
        $update_stmt->execute([$message_id]);
    }
    
    header('Content-Type: application/json');
    echo json_encode(['message' => $message]);
} catch (PDOException $e) {
    error_log("Database error in get_message.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Database error']);
}
?>
