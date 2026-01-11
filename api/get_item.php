<?php
header('Content-Type: application/json');
require_once '../config/database.php';

// Get GET data
$item_id = $_GET['id'] ?? 0;

if (empty($item_id)) {
    echo json_encode(['success' => false, 'message' => 'Item ID is required']);
    exit;
}

try {
    // Get item with user name
    $stmt = $pdo->prepare("
        SELECT i.*, u.name as assigned_name 
        FROM items i 
        LEFT JOIN users u ON i.assigned_to = u.id 
        WHERE i.id = ?
    ");
    $stmt->execute([$item_id]);
    $item = $stmt->fetch();
    
    if ($item) {
        echo json_encode(['success' => true, 'item' => $item]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Item not found']);
    }
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>