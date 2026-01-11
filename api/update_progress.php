<?php
header('Content-Type: application/json');
require_once '../config/database.php';

// Get POST data
$item_id = $_POST['item_id'] ?? 0;
$progress = $_POST['progress'] ?? '';
$closed_date = $_POST['closed_date'] ?? null;

if (empty($item_id) || empty($progress)) {
    echo json_encode(['success' => false, 'message' => 'Item ID and Progress are required']);
    exit;
}

try {
    // Build update query
    $sql = "UPDATE items SET progress = ?";
    $params = [$progress];
    
    // Add closed_date if progress is Closed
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
    
    echo json_encode(['success' => true, 'closed_date' => $closed_date]);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?><?php
header('Content-Type: application/json');
require_once '../config/database.php';

// Get POST data
$item_id = $_POST['item_id'] ?? 0;
$progress = $_POST['progress'] ?? '';
$closed_date = $_POST['closed_date'] ?? null;

if (empty($item_id) || empty($progress)) {
    echo json_encode(['success' => false, 'message' => 'Item ID and Progress are required']);
    exit;
}

try {
    // Build update query
    $sql = "UPDATE items SET progress = ?";
    $params = [$progress];
    
    // Add closed_date if progress is Closed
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
    
    echo json_encode(['success' => true, 'closed_date' => $closed_date]);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>