<?php
header('Content-Type: application/json');
require_once '../config/database.php';

// Get POST data
$item_id = $_POST['item_id'] ?? 0;

if (empty($item_id)) {
    echo json_encode(['success' => false, 'message' => 'Item ID is required']);
    exit;
}

try {
    // Delete the item
    $stmt = $pdo->prepare("DELETE FROM items WHERE id = ?");
    $stmt->execute([$item_id]);
    
    echo json_encode(['success' => true, 'message' => 'Item deleted successfully']);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>