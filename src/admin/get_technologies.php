<?php
require_once '../includes/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    $pdo = getDBConnection();
    $stmt = $pdo->query("SELECT name, description FROM technologies ORDER BY name ASC");
    $technologies = $stmt->fetchAll();
    
    header('Content-Type: application/json');
    echo json_encode(['technologies' => $technologies]);
} catch (PDOException $e) {
    error_log("Database error in get_technologies.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Database error']);
}
?>
