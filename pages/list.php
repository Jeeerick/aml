<?php
require_once '../config/database.php';

// Handle actions
$action = $_GET['action'] ?? '';
$itemId = $_GET['id'] ?? 0;

// Get filter parameters
$filterStatus = $_GET['status'] ?? '';
$filterAssigned = $_GET['assigned_to'] ?? '';
$filterLevel = $_GET['level'] ?? '';
$filterSearch = $_GET['search'] ?? '';

// Build WHERE clause for filtering
$whereClauses = [];
$params = [];

if ($filterStatus) {
    $whereClauses[] = "i.progress = ?";
    $params[] = $filterStatus;
}

if ($filterAssigned) {
    $whereClauses[] = "i.assigned_to = ?";
    $params[] = $filterAssigned;
}

if ($filterLevel) {
    $whereClauses[] = "i.level = ?";
    $params[] = $filterLevel;
}

if ($filterSearch) {
    $whereClauses[] = "(i.title LIKE ? OR i.description LIKE ? OR i.reason LIKE ? OR i.item_number LIKE ?)";
    $searchTerm = "%{$filterSearch}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$whereSQL = $whereClauses ? "WHERE " . implode(" AND ", $whereClauses) : "";

// Get items with filters
$sql = "SELECT i.*, u.name as assigned_name 
        FROM items i 
        LEFT JOIN users u ON i.assigned_to = u.id 
        {$whereSQL}
        ORDER BY i.created_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

// Get users for filter dropdown
$usersStmt = $pdo->query("SELECT id, name FROM users ORDER BY name");
$users = $usersStmt->fetchAll();

// Get item details if viewing/editing
$currentItem = null;
if ($itemId) {
    $itemStmt = $pdo->prepare("SELECT i.*, u.name as assigned_name FROM items i LEFT JOIN users u ON i.assigned_to = u.id WHERE i.id = ?");
    $itemStmt->execute([$itemId]);
    $currentItem = $itemStmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>List Management - AML</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-list"></i> Activity List Management
            </h1>
            <div class="header-actions">
                <button class="btn btn-secondary" onclick="toggleViewMode('list')">
                    <i class="fas fa-list"></i> List View
                </button>
                <button class="btn btn-secondary" onclick="toggleViewMode('kanban')">
                    <i class="fas fa-columns"></i> Kanban View
                </button>
                <button class="btn btn-primary" onclick="openModal('addItemModal')">
                    <i class="fas fa-plus"></i> Add New Item
                </button>
            </div>
        </div>
        
        <!-- Filter Controls -->
        <div class="filter-controls">
            <form id="filterForm" method="get" action="list.php">
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="filterStatus">Status</label>
                        <select id="filterStatus" name="status" class="form-control">
                            <option value="">All Status</option>
                            <option value="Open (on time)" <?php echo $filterStatus === 'Open (on time)' ? 'selected' : ''; ?>>Open (On Time)</option>
                            <option value="Open (delay)" <?php echo $filterStatus === 'Open (delay)' ? 'selected' : ''; ?>>Open (Delayed)</option>
                            <option value="Closed" <?php echo $filterStatus === 'Closed' ? 'selected' : ''; ?>>Closed</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="filterAssigned">Assigned To</label>
                        <select id="filterAssigned" name="assigned_to" class="form-control">
                            <option value="">All Team Members</option>
                            <?php foreach ($users as $user): ?>
                            <option value="<?php echo $user['id']; ?>" <?php echo $filterAssigned == $user['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($user['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="filterLevel">Priority Level</label>
                        <select id="filterLevel" name="level" class="form-control">
                            <option value="">All Levels</option>
                            <option value="level1" <?php echo $filterLevel === 'level1' ? 'selected' : ''; ?>>Level 1 (Low)</option>
                            <option value="level2" <?php echo $filterLevel === 'level2' ? 'selected' : ''; ?>>Level 2 (Medium)</option>
                            <option value="level3" <?php echo $filterLevel === 'level3' ? 'selected' : ''; ?>>Level 3 (High)</option>
                            <option value="level4" <?php echo $filterLevel === 'level4' ? 'selected' : ''; ?>>Level 4 (Critical)</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="filterSearch">Search</label>
                        <div style="display: flex; gap: 10px;">
                            <input type="text" id="filterSearch" name="search" class="form-control" 
                                   placeholder="Search items..." value="<?php echo htmlspecialchars($filterSearch); ?>">
                            <button type="button" class="btn btn-secondary" onclick="document.getElementById('filterSearch').value = ''; document.getElementById('filterForm').submit();">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Apply Filters
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="window.location.href = 'list.php'">
                            <i class="fas fa-redo"></i> Reset
                        </button>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- List View -->
        <div id="listView">
            <?php if (empty($items)): ?>
            <div class="empty-state">
                <i class="fas fa-tasks empty-state-icon"></i>
                <h3>No Items Found</h3>
                <p><?php echo $filterStatus || $filterAssigned || $filterLevel || $filterSearch ? 'Try adjusting your filters' : 'Get started by adding your first activity item'; ?></p>
                <?php if (!($filterStatus || $filterAssigned || $filterLevel || $filterSearch)): ?>
                <button class="btn btn-primary" onclick="openModal('addItemModal')">
                    <i class="fas fa-plus"></i> Add Your First Item
                </button>
                <?php else: ?>
                <button class="btn btn-secondary" onclick="window.location.href = 'list.php'">
                    <i class="fas fa-redo"></i> Clear Filters
                </button>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th data-sort="item_number">Item # <i class="fas fa-sort"></i></th>
                            <th data-sort="created_date">Created <i class="fas fa-sort"></i></th>
                            <th data-sort="title">Item <i class="fas fa-sort"></i></th>
                            <th>Description</th>
                            <th>Reason</th>
                            <th data-sort="assigned_name">Assigned To <i class="fas fa-sort"></i></th>
                            <th data-sort="level">Level <i class="fas fa-sort"></i></th>
                            <th data-sort="progress">Progress <i class="fas fa-sort"></i></th>
                            <th data-sort="due_date">Due Date <i class="fas fa-sort"></i></th>
                            <th data-sort="closed_date">Closed Date <i class="fas fa-sort"></i></th>
                            <th>Link</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): 
                            $statusClass = '';
                            if ($item['progress'] === 'Open (on time)') $statusClass = 'open-ontime';
                            if ($item['progress'] === 'Open (delay)') $statusClass = 'open-delay';
                            if ($item['progress'] === 'Closed') $statusClass = 'closed';
                            
                            $levelClass = '';
                            if ($item['level'] === 'level1') $levelClass = 'level1';
                            if ($item['level'] === 'level2') $levelClass = 'level2';
                            if ($item['level'] === 'level3') $levelClass = 'level3';
                            if ($item['level'] === 'level4') $levelClass = 'level4';
                        ?>
                        <tr data-item-id="<?php echo $item['id']; ?>">
                            <td><strong><?php echo $item['item_number']; ?></strong></td>
                            <td><?php echo date('M d, Y', strtotime($item['created_date'])); ?></td>
                            <td><strong><?php echo htmlspecialchars($item['title']); ?></strong></td>
                            <td><?php echo htmlspecialchars(substr($item['description'] ?? '', 0, 50)) . (strlen($item['description'] ?? '') > 50 ? '...' : ''); ?></td>
                            <td><?php echo htmlspecialchars(substr($item['reason'] ?? '', 0, 50)) . (strlen($item['reason'] ?? '') > 50 ? '...' : ''); ?></td>
                            <td><?php echo htmlspecialchars($item['assigned_name'] ?? 'Not assigned'); ?></td>
                            <td><span class="level-badge <?php echo $levelClass; ?>"><?php echo $item['level']; ?></span></td>
                            <td><span class="status-badge <?php echo $statusClass; ?>"><?php echo $item['progress']; ?></span></td>
                            <td><?php echo $item['due_date'] ? date('M d, Y', strtotime($item['due_date'])) : '-'; ?></td>
                            <td><?php echo $item['closed_date'] ? date('M d, Y', strtotime($item['closed_date'])) : '-'; ?></td>
                            <td>
                                <?php if ($item['link']): ?>
                                <a href="<?php echo htmlspecialchars($item['link']); ?>" target="_blank" data-tooltip="<?php echo htmlspecialchars($item['link']); ?>">
                                    <i class="fas fa-external-link-alt"></i> View
                                </a>
                                <?php else: ?>
                                -
                                <?php endif; ?>
                            </td>
                            <td class="action-cell">
                                <div class="action-buttons">
                                    <button class="action-btn view" onclick="viewItem(<?php echo $item['id']; ?>)" data-tooltip="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="action-btn edit" onclick="editItem(<?php echo $item['id']; ?>)" data-tooltip="Edit Item">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="action-btn update" onclick="addWeeklyUpdate(<?php echo $item['id']; ?>)" data-tooltip="Add Weekly Update">
                                        <i class="fas fa-calendar-plus"></i>
                                    </button>
                                    <button class="action-btn delete" onclick="confirmDelete(<?php echo $item['id']; ?>, '<?php echo addslashes($item['title']); ?>')" data-tooltip="Delete Item">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Summary Stats -->
            <div class="stats-container" style="margin-top: 30px;">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-list"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo count($items); ?></h3>
                        <p>Filtered Items</p>
                    </div>
                </div>
                
                <?php
                $closedCount = array_filter($items, fn($item) => $item['progress'] === 'Closed');
                $delayedCount = array_filter($items, fn($item) => $item['progress'] === 'Open (delay)');
                $ontimeCount = array_filter($items, fn($item) => $item['progress'] === 'Open (on time)');
                ?>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: #e8f5e9;">
                        <i class="fas fa-check-circle" style="color: #27ae60;"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo count($closedCount); ?></h3>
                        <p>Completed</p>
                        <small><?php echo count($items) > 0 ? round((count($closedCount) / count($items)) * 100, 1) : 0; ?>%</small>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: #fff3e0;">
                        <i class="fas fa-clock" style="color: #f39c12;"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo count($ontimeCount); ?></h3>
                        <p>On Time</p>
                        <small><?php echo count($items) > 0 ? round((count($ontimeCount) / count($items)) * 100, 1) : 0; ?>%</small>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: #fde8e8;">
                        <i class="fas fa-exclamation-circle" style="color: #e74c3c;"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo count($delayedCount); ?></h3>
                        <p>Delayed</p>
                        <small><?php echo count($items) > 0 ? round((count($delayedCount) / count($items)) * 100, 1) : 0; ?>%</small>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Kanban View (Hidden by default) -->
        <div id="kanbanView" style="display: none;">
            <div class="kanban-container">
                <div class="kanban-column" data-progress="Open (on time)">
                    <div class="kanban-column-header">
                        <h3>Open (On Time)</h3>
                        <span class="kanban-column-count"><?php echo count($ontimeCount); ?></span>
                    </div>
                    <div class="kanban-items">
                        <?php foreach ($items as $item): 
                            if ($item['progress'] === 'Open (on time)'): 
                        ?>
                        <div class="kanban-item" data-item-id="<?php echo $item['id']; ?>" draggable="true">
                            <div class="kanban-item-header">
                                <span class="kanban-item-number"><?php echo $item['item_number']; ?></span>
                                <span class="level-badge <?php echo $item['level'] === 'level1' ? 'level1' : ($item['level'] === 'level2' ? 'level2' : ($item['level'] === 'level3' ? 'level3' : 'level4')); ?>">
                                    <?php echo $item['level']; ?>
                                </span>
                            </div>
                            <div class="kanban-item-title"><?php echo htmlspecialchars($item['title']); ?></div>
                            <div class="kanban-item-details">
                                <?php echo htmlspecialchars(substr($item['description'] ?? 'No description', 0, 100)); ?>
                                <?php if (strlen($item['description'] ?? '') > 100): ?>...<?php endif; ?>
                            </div>
                            <div class="kanban-item-footer">
                                <div class="kanban-item-assigned">
                                    <i class="fas fa-user"></i>
                                    <?php echo htmlspecialchars($item['assigned_name'] ?? 'Unassigned'); ?>
                                </div>
                                <div class="kanban-item-date">
                                    Due: <?php echo $item['due_date'] ? date('M d', strtotime($item['due_date'])) : 'No due date'; ?>
                                </div>
                            </div>
                            <div class="kanban-item-actions">
                                <button class="action-btn view" onclick="viewItem(<?php echo $item['id']; ?>)" data-tooltip="View">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="action-btn edit" onclick="editItem(<?php echo $item['id']; ?>)" data-tooltip="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                            </div>
                        </div>
                        <?php endif; endforeach; ?>
                    </div>
                </div>
                
                <div class="kanban-column" data-progress="Open (delay)">
                    <div class="kanban-column-header">
                        <h3>Open (Delayed)</h3>
                        <span class="kanban-column-count"><?php echo count($delayedCount); ?></span>
                    </div>
                    <div class="kanban-items">
                        <?php foreach ($items as $item): 
                            if ($item['progress'] === 'Open (delay)'): 
                        ?>
                        <div class="kanban-item" data-item-id="<?php echo $item['id']; ?>" draggable="true">
                            <div class="kanban-item-header">
                                <span class="kanban-item-number"><?php echo $item['item_number']; ?></span>
                                <span class="level-badge <?php echo $item['level'] === 'level1' ? 'level1' : ($item['level'] === 'level2' ? 'level2' : ($item['level'] === 'level3' ? 'level3' : 'level4')); ?>">
                                    <?php echo $item['level']; ?>
                                </span>
                            </div>
                            <div class="kanban-item-title"><?php echo htmlspecialchars($item['title']); ?></div>
                            <div class="kanban-item-details">
                                <?php echo htmlspecialchars(substr($item['description'] ?? 'No description', 0, 100)); ?>
                                <?php if (strlen($item['description'] ?? '') > 100): ?>...<?php endif; ?>
                            </div>
                            <div class="kanban-item-footer">
                                <div class="kanban-item-assigned">
                                    <i class="fas fa-user"></i>
                                    <?php echo htmlspecialchars($item['assigned_name'] ?? 'Unassigned'); ?>
                                </div>
                                <div class="kanban-item-date">
                                    Due: <?php echo $item['due_date'] ? date('M d', strtotime($item['due_date'])) : 'No due date'; ?>
                                </div>
                            </div>
                            <div class="kanban-item-actions">
                                <button class="action-btn view" onclick="viewItem(<?php echo $item['id']; ?>)" data-tooltip="View">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="action-btn edit" onclick="editItem(<?php echo $item['id']; ?>)" data-tooltip="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                            </div>
                        </div>
                        <?php endif; endforeach; ?>
                    </div>
                </div>
                
                <div class="kanban-column" data-progress="Closed">
                    <div class="kanban-column-header">
                        <h3>Closed</h3>
                        <span class="kanban-column-count"><?php echo count($closedCount); ?></span>
                    </div>
                    <div class="kanban-items">
                        <?php foreach ($items as $item): 
                            if ($item['progress'] === 'Closed'): 
                        ?>
                        <div class="kanban-item" data-item-id="<?php echo $item['id']; ?>" draggable="true">
                            <div class="kanban-item-header">
                                <span class="kanban-item-number"><?php echo $item['item_number']; ?></span>
                                <span class="level-badge <?php echo $item['level'] === 'level1' ? 'level1' : ($item['level'] === 'level2' ? 'level2' : ($item['level'] === 'level3' ? 'level3' : 'level4')); ?>">
                                    <?php echo $item['level']; ?>
                                </span>
                            </div>
                            <div class="kanban-item-title"><?php echo htmlspecialchars($item['title']); ?></div>
                            <div class="kanban-item-details">
                                <?php echo htmlspecialchars(substr($item['description'] ?? 'No description', 0, 100)); ?>
                                <?php if (strlen($item['description'] ?? '') > 100): ?>...<?php endif; ?>
                            </div>
                            <div class="kanban-item-footer">
                                <div class="kanban-item-assigned">
                                    <i class="fas fa-user"></i>
                                    <?php echo htmlspecialchars($item['assigned_name'] ?? 'Unassigned'); ?>
                                </div>
                                <div class="kanban-item-date">
                                    Closed: <?php echo $item['closed_date'] ? date('M d', strtotime($item['closed_date'])) : 'No date'; ?>
                                </div>
                            </div>
                            <div class="kanban-item-actions">
                                <button class="action-btn view" onclick="viewItem(<?php echo $item['id']; ?>)" data-tooltip="View">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        <?php endif; endforeach; ?>
                    </div>
                </div>
            </div>
            
            <style>
                .kanban-container {
                    display: flex;
                    gap: 20px;
                    overflow-x: auto;
                    padding: 20px 0;
                }
                
                .kanban-column {
                    min-width: 350px;
                    background-color: #f8f9fa;
                    border-radius: 12px;
                    padding: 20px;
                    display: flex;
                    flex-direction: column;
                }
                
                .kanban-column-header {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    margin-bottom: 20px;
                    padding-bottom: 15px;
                    border-bottom: 2px solid #dee2e6;
                }
                
                .kanban-column-header h3 {
                    margin: 0;
                    font-size: 1.1rem;
                    color: #2c3e50;
                }
                
                .kanban-column-count {
                    background-color: #4b6cb7;
                    color: white;
                    width: 30px;
                    height: 30px;
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 0.9rem;
                    font-weight: 600;
                }
                
                .kanban-items {
                    flex: 1;
                    display: flex;
                    flex-direction: column;
                    gap: 15px;
                    min-height: 200px;
                }
                
                .kanban-item {
                    background: white;
                    border-radius: 8px;
                    padding: 15px;
                    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
                    cursor: move;
                    transition: all 0.3s;
                    border-left: 4px solid #4b6cb7;
                }
                
                .kanban-item:hover {
                    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
                    transform: translateY(-2px);
                }
                
                .kanban-item.dragging {
                    opacity: 0.5;
                    transform: rotate(5deg);
                }
                
                .kanban-column.drag-over {
                    background-color: #e9ecef;
                }
                
                .kanban-item-header {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    margin-bottom: 10px;
                }
                
                .kanban-item-number {
                    font-size: 0.85rem;
                    color: #6c757d;
                    font-weight: 500;
                }
                
                .kanban-item-title {
                    font-weight: 600;
                    color: #2c3e50;
                    margin-bottom: 10px;
                    font-size: 1rem;
                }
                
                .kanban-item-details {
                    font-size: 0.9rem;
                    color: #6c757d;
                    margin-bottom: 15px;
                    line-height: 1.4;
                }
                
                .kanban-item-footer {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    font-size: 0.85rem;
                    color: #6c757d;
                    margin-bottom: 10px;
                }
                
                .kanban-item-assigned {
                    display: flex;
                    align-items: center;
                    gap: 5px;
                }
                
                .kanban-item-actions {
                    display: flex;
                    gap: 8px;
                    justify-content: flex-end;
                }
                
                .kanban-item-actions .action-btn {
                    width: 30px;
                    height: 30px;
                    font-size: 0.8rem;
                }
            </style>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    
    <!-- Add Item Modal -->
    <div id="addItemModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-plus-circle"></i> Add New Activity Item</h2>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <form id="addItemForm" action="../api/add_item.php" method="POST">
                    <div class="form-group">
                        <label for="title">Title *</label>
                        <input type="text" id="title" name="title" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="reason">Reason</label>
                        <textarea id="reason" name="reason" class="form-control" rows="2"></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="assigned_to">Assigned To</label>
                            <select id="assigned_to" name="assigned_to" class="form-control">
                                <option value="">Select team member</option>
                                <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="level">Priority Level</label>
                            <select id="level" name="level" class="form-control" required>
                                <option value="level1">Level 1 (Low)</option>
                                <option value="level2" selected>Level 2 (Medium)</option>
                                <option value="level3">Level 3 (High)</option>
                                <option value="level4">Level 4 (Critical)</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="due_date">Due Date</label>
                            <input type="date" id="due_date" name="due_date" class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="link">Link (Optional)</label>
                            <input type="url" id="link" name="link" class="form-control" placeholder="https://...">
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary modal-close">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Item</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Item Modal -->
    <div id="editItemModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Edit Activity Item</h2>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <form id="editItemForm" action="../api/update_item.php" method="POST">
                    <input type="hidden" id="editItemId" name="item_id">
                    
                    <div class="form-group">
                        <label for="editTitle">Title *</label>
                        <input type="text" id="editTitle" name="title" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="editDescription">Description</label>
                        <textarea id="editDescription" name="description" class="form-control" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="editReason">Reason</label>
                        <textarea id="editReason" name="reason" class="form-control" rows="2"></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="editAssignedTo">Assigned To</label>
                            <select id="editAssignedTo" name="assigned_to" class="form-control">
                                <option value="">Select team member</option>
                                <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="editLevel">Priority Level</label>
                            <select id="editLevel" name="level" class="form-control" required>
                                <option value="level1">Level 1 (Low)</option>
                                <option value="level2">Level 2 (Medium)</option>
                                <option value="level3">Level 3 (High)</option>
                                <option value="level4">Level 4 (Critical)</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="editProgress">Progress Status</label>
                            <select id="editProgress" name="progress" class="form-control" required>
                                <option value="Open (on time)">Open (On Time)</option>
                                <option value="Open (delay)">Open (Delayed)</option>
                                <option value="Closed">Closed</option>
                            </select>
                        </div>
                        
                        <div class="form-group" id="editClosedDateGroup" style="display: none;">
                            <label for="editClosedDate">Closed Date</label>
                            <input type="date" id="editClosedDate" name="closed_date" class="form-control">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="editDueDate">Due Date</label>
                            <input type="date" id="editDueDate" name="due_date" class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="editLink">Link (Optional)</label>
                            <input type="url" id="editLink" name="link" class="form-control" placeholder="https://...">
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary modal-close">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Item</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Item Details Modal -->
    <div id="itemDetailsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-info-circle"></i> Item Details</h2>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <!-- Content will be loaded dynamically -->
            </div>
        </div>
    </div>
    
    <!-- Weekly Update Modal -->
    <div id="weeklyUpdateModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-calendar-plus"></i> Add Weekly Update (MOM)</h2>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <form id="weeklyUpdateForm" action="../api/add_update.php" method="POST">
                    <input type="hidden" id="updateItemId" name="item_id">
                    
                    <div class="form-group">
                        <label for="update_date">Update Date *</label>
                        <input type="date" id="update_date" name="update_date" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="minutes_of_meeting">Minutes of Meeting (MOM) *</label>
                        <textarea id="minutes_of_meeting" name="minutes_of_meeting" class="form-control" rows="6" required placeholder="Enter the discussion points, decisions, and action items from the weekly meeting..."></textarea>
                        <small class="form-text">Document key discussions, decisions made, and next steps for this item.</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="updated_by">Updated By</label>
                        <select id="updated_by" name="updated_by" class="form-control">
                            <option value="">Select your name</option>
                            <?php foreach ($users as $user): ?>
                            <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary modal-close">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Weekly Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Include the main JavaScript file -->
    <script src="../js/script.js"></script>
    
    <!-- List Page Specific JavaScript -->
    <script>
        // Initialize list page specific functionality
        document.addEventListener('DOMContentLoaded', function() {
            console.log('List page initialized');
            
            // Load preferred view mode
            const preferredView = localStorage.getItem('preferredView') || 'list';
            toggleViewMode(preferredView);
            
            // Update active view toggle buttons
            document.querySelectorAll('.view-toggle').forEach(btn => {
                btn.classList.remove('active');
                if ((preferredView === 'list' && btn.textContent.includes('List')) || 
                    (preferredView === 'kanban' && btn.textContent.includes('Kanban'))) {
                    btn.classList.add('active');
                }
            });
            
            // Add item form submission
            const addItemForm = document.getElementById('addItemForm');
            if (addItemForm) {
                addItemForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    const formData = new FormData(this);
                    
                    fetch(this.action, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showNotification('Item added successfully!', 'success');
                            closeModal(document.getElementById('addItemModal'));
                            addItemForm.reset();
                            
                            // Reload page after 1 second
                            setTimeout(() => location.reload(), 1000);
                        } else {
                            showNotification('Error adding item: ' + data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showNotification('Error adding item', 'error');
                    });
                });
            }
            
            // Toggle closed date field based on progress
            const progressSelect = document.getElementById('editProgress');
            const closedDateGroup = document.getElementById('editClosedDateGroup');
            
            if (progressSelect && closedDateGroup) {
                progressSelect.addEventListener('change', function() {
                    if (this.value === 'Closed') {
                        closedDateGroup.style.display = 'block';
                        
                        // Set today's date if closed date is empty
                        const closedDateInput = document.getElementById('editClosedDate');
                        if (!closedDateInput.value) {
                            const today = new Date().toISOString().split('T')[0];
                            closedDateInput.value = today;
                        }
                    } else {
                        closedDateGroup.style.display = 'none';
                    }
                });
            }
            
            // Edit item form submission
            const editItemForm = document.getElementById('editItemForm');
            if (editItemForm) {
                editItemForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    const formData = new FormData(this);
                    
                    fetch(this.action, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showNotification('Item updated successfully!', 'success');
                            closeModal(document.getElementById('editItemModal'));
                            
                            // Reload page after 1 second
                            setTimeout(() => location.reload(), 1000);
                        } else {
                            showNotification('Error updating item: ' + data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showNotification('Error updating item', 'error');
                    });
                });
            }
            
            // Weekly update form submission
            const weeklyUpdateForm = document.getElementById('weeklyUpdateForm');
            if (weeklyUpdateForm) {
                weeklyUpdateForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    const formData = new FormData(this);
                    
                    fetch(this.action, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showNotification('Weekly update added successfully!', 'success');
                            closeModal(document.getElementById('weeklyUpdateModal'));
                            weeklyUpdateForm.reset();
                        } else {
                            showNotification('Error adding update: ' + data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showNotification('Error adding update', 'error');
                    });
                });
            }
            
            // Initialize sortable tables if they exist
            if (document.querySelector('.data-table')) {
                initializeSortableTables();
            }
        });
        
        // Toggle between list and kanban view
        function toggleViewMode(mode) {
            const listView = document.getElementById('listView');
            const kanbanView = document.getElementById('kanbanView');
            
            if (mode === 'list') {
                listView.style.display = 'block';
                kanbanView.style.display = 'none';
                localStorage.setItem('preferredView', 'list');
            } else {
                listView.style.display = 'none';
                kanbanView.style.display = 'block';
                localStorage.setItem('preferredView', 'kanban');
            }
        }
        
        // View item details
        function viewItem(itemId) {
            console.log('Viewing item:', itemId);
            openModal('itemDetailsModal');
            
            // Load item details via API
            fetch(`../api/get_item.php?id=${itemId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayItemDetails(data.item);
                    loadItemUpdates(itemId);
                } else {
                    showNotification('Error loading item details', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error loading item details', 'error');
            });
        }
        
        // Display item details in modal
        function displayItemDetails(item) {
            const modalBody = document.querySelector('#itemDetailsModal .modal-body');
            
            // Format dates
            const createdDate = formatDateForDisplay(item.created_date);
            const dueDate = item.due_date ? formatDateForDisplay(item.due_date) : 'Not set';
            const closedDate = item.closed_date ? formatDateForDisplay(item.closed_date) : 'Not closed';
            
            // Status badge class
            let statusClass = 'open-ontime';
            if (item.progress === 'Open (delay)') statusClass = 'open-delay';
            if (item.progress === 'Closed') statusClass = 'closed';
            
            // Level badge class
            let levelClass = 'level1';
            if (item.level === 'level2') levelClass = 'level2';
            if (item.level === 'level3') levelClass = 'level3';
            if (item.level === 'level4') levelClass = 'level4';
            
            let html = `
                <div class="item-details-view">
                    <div class="detail-section">
                        <h3>${escapeHtml(item.title)}</h3>
                        <p class="item-meta">
                            <span class="item-number">${item.item_number}</span>
                            <span class="item-created">Created: ${createdDate}</span>
                        </p>
                    </div>
                    
                    <div class="detail-grid">
                        <div class="detail-item">
                            <label>Status</label>
                            <span class="status-badge ${statusClass}">${item.progress}</span>
                        </div>
                        
                        <div class="detail-item">
                            <label>Priority Level</label>
                            <span class="level-badge ${levelClass}">${item.level}</span>
                        </div>
                        
                        <div class="detail-item">
                            <label>Assigned To</label>
                            <p>${escapeHtml(item.assigned_name || 'Not assigned')}</p>
                        </div>
                        
                        <div class="detail-item">
                            <label>Due Date</label>
                            <p>${dueDate}</p>
                        </div>
                        
                        <div class="detail-item">
                            <label>Closed Date</label>
                            <p>${closedDate}</p>
                        </div>
                    </div>
                    
                    <div class="detail-section">
                        <label>Description</label>
                        <p>${escapeHtml(item.description || 'No description provided')}</p>
                    </div>
                    
                    <div class="detail-section">
                        <label>Reason</label>
                        <p>${escapeHtml(item.reason || 'No reason provided')}</p>
                    </div>
                    
                    ${item.link ? `
                    <div class="detail-section">
                        <label>Link</label>
                        <p><a href="${escapeHtml(item.link)}" target="_blank">${escapeHtml(item.link)}</a></p>
                    </div>
                    ` : ''}
                    
                    <div class="detail-section">
                        <div class="section-header">
                            <h4>Weekly Updates (MOM)</h4>
                            <button class="btn btn-primary btn-sm" onclick="addWeeklyUpdate(${item.id})">
                                <i class="fas fa-plus"></i> Add Update
                            </button>
                        </div>
                        <div id="itemUpdatesContainer" class="updates-container">
                            <!-- Updates will be loaded here -->
                        </div>
                    </div>
                </div>
            `;
            
            modalBody.innerHTML = html;
            
            // Load updates
            loadItemUpdates(item.id);
        }
        
        // Edit item
        function editItem(itemId) {
            console.log('Editing item:', itemId);
            
            // First fetch item data
            fetch(`../api/get_item.php?id=${itemId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Populate form
                    document.getElementById('editItemId').value = data.item.id;
                    document.getElementById('editTitle').value = data.item.title;
                    document.getElementById('editDescription').value = data.item.description || '';
                    document.getElementById('editReason').value = data.item.reason || '';
                    document.getElementById('editAssignedTo').value = data.item.assigned_to || '';
                    document.getElementById('editLevel').value = data.item.level;
                    document.getElementById('editProgress').value = data.item.progress;
                    document.getElementById('editDueDate').value = data.item.due_date || '';
                    document.getElementById('editLink').value = data.item.link || '';
                    
                    // Handle closed date
                    const closedDateGroup = document.getElementById('editClosedDateGroup');
                    const closedDateInput = document.getElementById('editClosedDate');
                    
                    if (data.item.progress === 'Closed') {
                        closedDateGroup.style.display = 'block';
                        closedDateInput.value = data.item.closed_date || new Date().toISOString().split('T')[0];
                    } else {
                        closedDateGroup.style.display = 'none';
                        closedDateInput.value = '';
                    }
                    
                    // Open modal
                    openModal('editItemModal');
                } else {
                    showNotification('Error loading item data', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error loading item data', 'error');
            });
        }
        
        // Add weekly update
        function addWeeklyUpdate(itemId) {
            console.log('Adding weekly update for item:', itemId);
            openModal('weeklyUpdateModal');
            
            // Set current date
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('update_date').value = today;
            
            // Store item ID for form submission
            const form = document.getElementById('weeklyUpdateForm');
            if (form) {
                form.dataset.itemId = itemId;
            }
        }
        
        // Confirm deletion
        function confirmDelete(itemId, itemTitle) {
            if (confirm(`Are you sure you want to delete "${itemTitle}"? This action cannot be undone.`)) {
                deleteItem(itemId);
            }
        }
        
        // Delete item via API
        function deleteItem(itemId) {
            const formData = new FormData();
            formData.append('item_id', itemId);
            
            fetch('../api/delete_item.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Item deleted successfully!', 'success');
                    // Remove item from UI
                    const itemElement = document.querySelector(`[data-item-id="${itemId}"]`);
                    if (itemElement) {
                        itemElement.remove();
                    }
                    // Reload after 1 second
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showNotification('Error deleting item: ' + data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error deleting item', 'error');
            });
        }
        
        // Helper functions
        function formatDateForDisplay(dateString) {
            if (!dateString) return '-';
            
            const date = new Date(dateString);
            if (isNaN(date.getTime())) return dateString;
            
            return date.toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            });
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Load item updates
        function loadItemUpdates(itemId) {
            fetch(`../api/get_updates.php?item_id=${itemId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayItemUpdates(data.updates);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }
        
        // Display item updates
        function displayItemUpdates(updates) {
            const container = document.getElementById('itemUpdatesContainer');
            if (!container) return;
            
            if (updates.length === 0) {
                container.innerHTML = '<p class="empty-state-text">No updates yet</p>';
                return;
            }
            
            let html = '<div class="updates-list">';
            
            updates.forEach(update => {
                html += `
                    <div class="update-item">
                        <div class="update-header">
                            <strong>${formatDateForDisplay(update.update_date)}</strong>
                            <span class="update-meta">Added by ${escapeHtml(update.updated_by_name)}</span>
                        </div>
                        <div class="update-content">
                            ${escapeHtml(update.minutes_of_meeting).replace(/\n/g, '<br>')}
                        </div>
                    </div>
                `;
            });
            
            html += '</div>';
            container.innerHTML = html;
        }
        
        // Initialize sortable tables
        function initializeSortableTables() {
            const tableHeaders = document.querySelectorAll('.data-table th[data-sort]');
            
            tableHeaders.forEach(header => {
                header.style.cursor = 'pointer';
                header.addEventListener('click', function() {
                    const column = this.getAttribute('data-sort');
                    const direction = this.getAttribute('data-direction') === 'asc' ? 'desc' : 'asc';
                    
                    // Update all headers
                    tableHeaders.forEach(h => {
                        h.removeAttribute('data-direction');
                        h.classList.remove('sort-asc', 'sort-desc');
                    });
                    
                    // Set current header
                    this.setAttribute('data-direction', direction);
                    this.classList.add(`sort-${direction}`);
                    
                    // Sort table
                    sortTable(column, direction);
                });
            });
        }
        
        // Sort table
        function sortTable(column, direction) {
            const table = document.querySelector('.data-table');
            const tbody = table.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr'));
            
            const index = Array.from(table.querySelectorAll('th')).findIndex(th => 
                th.getAttribute('data-sort') === column
            );
            
            rows.sort((a, b) => {
                const aValue = a.cells[index]?.textContent || '';
                const bValue = b.cells[index]?.textContent || '';
                
                // Handle different data types
                if (column === 'created_date' || column === 'due_date' || column === 'closed_date') {
                    const aDate = new Date(aValue);
                    const bDate = new Date(bValue);
                    return direction === 'asc' ? aDate - bDate : bDate - aDate;
                } else if (column === 'item_number') {
                    // Extract numbers for sorting
                    const aNum = parseInt(aValue.split('-').pop()) || 0;
                    const bNum = parseInt(bValue.split('-').pop()) || 0;
                    return direction === 'asc' ? aNum - bNum : bNum - aNum;
                } else {
                    // String comparison
                    return direction === 'asc' ? 
                        aValue.localeCompare(bValue) : 
                        bValue.localeCompare(aValue);
                }
            });
            
            // Reorder rows
            rows.forEach(row => tbody.appendChild(row));
        }
        
        // Show notification
        function showNotification(message, type = 'info') {
            // Remove existing notification
            const existingNotification = document.querySelector('.notification');
            if (existingNotification) {
                existingNotification.remove();
            }
            
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            
            const icon = type === 'success' ? 'fa-check-circle' : 
                         type === 'error' ? 'fa-exclamation-circle' : 
                         type === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle';
            
            notification.innerHTML = `
                <div class="notification-icon">
                    <i class="fas ${icon}"></i>
                </div>
                <div class="notification-content">
                    <h4>${type.charAt(0).toUpperCase() + type.slice(1)}</h4>
                    <p>${escapeHtml(message)}</p>
                </div>
                <button class="notification-close">
                    <i class="fas fa-times"></i>
                </button>
            `;
            
            // Add to page
            document.body.appendChild(notification);
            
            // Show notification with animation
            setTimeout(() => {
                notification.classList.add('show');
            }, 10);
            
            // Auto remove after 5 seconds
            const autoRemove = setTimeout(() => {
                closeNotification(notification);
            }, 5000);
            
            // Close button
            const closeBtn = notification.querySelector('.notification-close');
            closeBtn.addEventListener('click', () => {
                clearTimeout(autoRemove);
                closeNotification(notification);
            });
        }
        
        // Close notification
        function closeNotification(notification) {
            notification.classList.remove('show');
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 300);
        }
        
        // Open a modal
        function openModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'flex';
                document.body.style.overflow = 'hidden';
                
                // Focus on first input if exists
                const firstInput = modal.querySelector('input, select, textarea');
                if (firstInput) {
                    setTimeout(() => firstInput.focus(), 100);
                }
            }
        }
        
        // Close a modal
        function closeModal(modal) {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    </script>
</body>
</html>