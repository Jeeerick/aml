<?php
header('Content-Type: application/json');
require_once '../config/database.php';

// Get POST data
$title = $_POST['title'] ?? '';
$description = $_POST['description'] ?? '';
$reason = $_POST['reason'] ?? '';
$assigned_to = $_POST['assigned_to'] ?? null;
$level = $_POST['level'] ?? 'level2';
$due_date = $_POST['due_date'] ?? null;
$link = $_POST['link'] ?? '';

// Validate required fields
if (empty($title)) {
    echo json_encode(['success' => false, 'message' => 'Title is required']);
    exit;
}

try {
    // Generate item number
    $itemNumber = 'AML-' . date('ym') . '-' . str_pad(rand(0, 999), 3, '0', STR_PAD_LEFT);
    
    // Check if item number already exists (unlikely but just in case)
    $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM items WHERE item_number = ?");
    $checkStmt->execute([$itemNumber]);
    $count = $checkStmt->fetchColumn();
    
    if ($count > 0) {
        // Try again with a different random number
        $itemNumber = 'AML-' . date('ym') . '-' . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);
    }
    
    // Insert item
    $sql = "INSERT INTO items (item_number, title, description, reason, assigned_to, level, due_date, link) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $itemNumber,
        $title,
        $description,
        $reason,
        $assigned_to ?: null,
        $level,
        $due_date ?: null,
        $link
    ]);
    
    $itemId = $pdo->lastInsertId();
    
    // Get the created item with user name
    $stmt = $pdo->prepare("
        SELECT i.*, u.name as assigned_name 
        FROM items i 
        LEFT JOIN users u ON i.assigned_to = u.id 
        WHERE i.id = ?
    ");
    $stmt->execute([$itemId]);
    $item = $stmt->fetch();
    
    echo json_encode(['success' => true, 'item' => $item]);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>