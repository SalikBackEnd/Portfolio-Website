<?php
require_once '../includes/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['order']) || !is_array($input['order'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid order data']);
    exit;
}

try {
    $pdo = getDBConnection();
    $pdo->beginTransaction();
    
    // Update display order for each collaborator
    foreach ($input['order'] as $item) {
        if (!isset($item['id']) || !isset($item['display_order'])) {
            continue;
        }
        
        $id = (int)$item['id'];
        $display_order = (int)$item['display_order'];
        
        $stmt = $pdo->prepare("UPDATE collaborators SET display_order = ? WHERE id = ?");
        $stmt->execute([$display_order, $id]);
    }
    
    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Display order updated successfully']);
    
} catch (PDOException $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
