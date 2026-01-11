<?php
header('Content-Type: application/json');
require_once '../config/database.php';

// Get POST data
$item_id = $_POST['item_id'] ?? 0;
$update_date = $_POST['update_date'] ?? '';
$minutes_of_meeting = $_POST['minutes_of_meeting'] ?? '';
$updated_by = $_POST['updated_by'] ?? null;

// Validate required fields
if (empty($item_id) || empty($update_date) || empty($minutes_of_meeting)) {
    echo json_encode(['success' => false, 'message' => 'Item ID, Update Date, and Minutes are required']);
    exit;
}

try {
    // Insert weekly update
    $sql = "INSERT INTO weekly_updates (item_id, update_date, minutes_of_meeting, updated_by) 
            VALUES (?, ?, ?, ?)";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $item_id,
        $update_date,
        $minutes_of_meeting,
        $updated_by ?: null
    ]);
    
    $updateId = $pdo->lastInsertId();
    
    // Get the created update with user name
    $stmt = $pdo->prepare("
        SELECT w.*, u.name as updated_by_name, i.title as item_title, i.item_number
        FROM weekly_updates w
        JOIN items i ON w.item_id = i.id
        LEFT JOIN users u ON w.updated_by = u.id
        WHERE w.id = ?
    ");
    $stmt->execute([$updateId]);
    $update = $stmt->fetch();
    
    echo json_encode(['success' => true, 'update' => $update]);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>