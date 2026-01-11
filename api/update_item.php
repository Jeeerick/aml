<?php
header('Content-Type: application/json');
require_once '../config/database.php';

// Get POST data
$item_id = $_POST['item_id'] ?? 0;
$title = $_POST['title'] ?? '';
$description = $_POST['description'] ?? '';
$reason = $_POST['reason'] ?? '';
$assigned_to = $_POST['assigned_to'] ?? null;
$level = $_POST['level'] ?? 'level2';
$progress = $_POST['progress'] ?? 'Open (on time)';
$due_date = $_POST['due_date'] ?? null;
$closed_date = $_POST['closed_date'] ?? null;
$link = $_POST['link'] ?? '';

// Validate required fields
if (empty($item_id) || empty($title)) {
    echo json_encode(['success' => false, 'message' => 'Item ID and Title are required']);
    exit;
}

try {
    // Build update query
    $sql = "UPDATE items SET 
            title = ?, 
            description = ?, 
            reason = ?, 
            assigned_to = ?, 
            level = ?, 
            progress = ?, 
            due_date = ?, 
            link = ?";
    
    $params = [
        $title,
        $description,
        $reason,
        $assigned_to ?: null,
        $level,
        $progress,
        $due_date ?: null,
        $link
    ];
    
    // Add closed_date if provided and progress is Closed
    if ($progress === 'Closed' && $closed_date) {
        $sql .= ", closed_date = ?";
        $params[] = $closed_date;
    } else if ($progress !== 'Closed') {
        $sql .= ", closed_date = NULL";
    }
    
    $sql .= " WHERE id = ?";
    $params[] = $item_id;
    
    // Execute update
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    // Get updated item
    $stmt = $pdo->prepare("
        SELECT i.*, u.name as assigned_name 
        FROM items i 
        LEFT JOIN users u ON i.assigned_to = u.id 
        WHERE i.id = ?
    ");
    $stmt->execute([$item_id]);
    $item = $stmt->fetch();
    
    echo json_encode(['success' => true, 'item' => $item]);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>