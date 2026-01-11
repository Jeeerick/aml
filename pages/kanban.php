<?php
require_once '../config/database.php';

// Get items grouped by progress
$itemsStmt = $pdo->query("
    SELECT i.*, u.name as assigned_name 
    FROM items i 
    LEFT JOIN users u ON i.assigned_to = u.id 
    ORDER BY i.due_date ASC, i.created_date DESC
");
$allItems = $itemsStmt->fetchAll();

// Group items by progress
$itemsByProgress = [
    'Open (on time)' => [],
    'Open (delay)' => [],
    'Closed' => []
];

foreach ($allItems as $item) {
    $itemsByProgress[$item['progress']][] = $item;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kanban Board - AML</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-columns"></i> Kanban Board
            </h1>
            <div class="header-actions">
                <button class="btn btn-secondary" onclick="printView()">
                    <i class="fas fa-print"></i> Print
                </button>
                <button class="btn btn-primary" onclick="openModal('addItemModal')">
                    <i class="fas fa-plus"></i> Add Item
                </button>
            </div>
        </div>
        
        <div class="kanban-container">
            <!-- Open (On Time) Column -->
            <div class="kanban-column" data-progress="Open (on time)">
                <div class="kanban-column-header">
                    <div class="column-title">
                        <h3>Open (On Time)</h3>
                        <span class="column-subtitle">On track items</span>
                    </div>
                    <span class="kanban-column-count"><?php echo count($itemsByProgress['Open (on time)']); ?></span>
                </div>
                <div class="kanban-items" id="ontime-column">
                    <?php foreach ($itemsByProgress['Open (on time)'] as $item): ?>
                    <div class="kanban-item" data-item-id="<?php echo $item['id']; ?>" draggable="true">
                        <div class="kanban-item-header">
                            <span class="kanban-item-number"><?php echo $item['item_number']; ?></span>
                            <span class="level-badge <?php echo $item['level']; ?>"><?php echo $item['level']; ?></span>
                        </div>
                        <div class="kanban-item-title"><?php echo htmlspecialchars($item['title']); ?></div>
                        <div class="kanban-item-details">
                            <?php echo htmlspecialchars(substr($item['description'] ?? 'No description', 0, 100)); ?>
                            <?php if (strlen($item['description'] ?? '') > 100): ?>...<?php endif; ?>
                        </div>
                        <div class="kanban-item-footer">
                            <div class="kanban-item-assigned">
                                <div class="assigned-avatar">
                                    <?php echo strtoupper(substr($item['assigned_name'] ?? 'U', 0, 1)); ?>
                                </div>
                                <span><?php echo htmlspecialchars($item['assigned_name'] ?? 'Unassigned'); ?></span>
                            </div>
                            <div class="kanban-item-date">
                                <i class="far fa-calendar-alt"></i>
                                <?php echo $item['due_date'] ? date('M d', strtotime($item['due_date'])) : 'No due date'; ?>
                            </div>
                        </div>
                        <div class="kanban-item-status status-badge open-ontime">
                            <?php echo $item['progress']; ?>
                        </div>
                        <div class="kanban-item-actions">
                            <button class="action-btn view" onclick="viewItem(<?php echo $item['id']; ?>)" data-tooltip="View Details">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="action-btn edit" onclick="editItem(<?php echo $item['id']; ?>)" data-tooltip="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <?php if (empty($itemsByProgress['Open (on time)'])): ?>
                    <div class="empty-kanban-state">
                        <i class="fas fa-check-circle"></i>
                        <p>No items in this column</p>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="kanban-column-footer">
                    <button class="btn btn-sm btn-block" onclick="openModal('addItemModal')">
                        <i class="fas fa-plus"></i> Add Item
                    </button>
                </div>
            </div>
            
            <!-- Open (Delayed) Column -->
            <div class="kanban-column" data-progress="Open (delay)">
                <div class="kanban-column-header">
                    <div class="column-title">
                        <h3>Open (Delayed)</h3>
                        <span class="column-subtitle">Needs attention</span>
                    </div>
                    <span class="kanban-column-count"><?php echo count($itemsByProgress['Open (delay)']); ?></span>
                </div>
                <div class="kanban-items" id="delay-column">
                    <?php foreach ($itemsByProgress['Open (delay)'] as $item): ?>
                    <div class="kanban-item" data-item-id="<?php echo $item['id']; ?>" draggable="true">
                        <div class="kanban-item-header">
                            <span class="kanban-item-number"><?php echo $item['item_number']; ?></span>
                            <span class="level-badge <?php echo $item['level']; ?>"><?php echo $item['level']; ?></span>
                        </div>
                        <div class="kanban-item-title"><?php echo htmlspecialchars($item['title']); ?></div>
                        <div class="kanban-item-details">
                            <?php echo htmlspecialchars(substr($item['description'] ?? 'No description', 0, 100)); ?>
                            <?php if (strlen($item['description'] ?? '') > 100): ?>...<?php endif; ?>
                        </div>
                        <div class="kanban-item-footer">
                            <div class="kanban-item-assigned">
                                <div class="assigned-avatar">
                                    <?php echo strtoupper(substr($item['assigned_name'] ?? 'U', 0, 1)); ?>
                                </div>
                                <span><?php echo htmlspecialchars($item['assigned_name'] ?? 'Unassigned'); ?></span>
                            </div>
                            <div class="kanban-item-date overdue">
                                <i class="fas fa-exclamation-circle"></i>
                                <?php echo $item['due_date'] ? date('M d', strtotime($item['due_date'])) : 'No due date'; ?>
                            </div>
                        </div>
                        <div class="kanban-item-status status-badge open-delay">
                            <?php echo $item['progress']; ?>
                        </div>
                        <div class="kanban-item-actions">
                            <button class="action-btn view" onclick="viewItem(<?php echo $item['id']; ?>)" data-tooltip="View Details">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="action-btn edit" onclick="editItem(<?php echo $item['id']; ?>)" data-tooltip="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <?php if (empty($itemsByProgress['Open (delay)'])): ?>
                    <div class="empty-kanban-state">
                        <i class="fas fa-check-circle"></i>
                        <p>No delayed items</p>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="kanban-column-footer">
                    <button class="btn btn-sm btn-block" onclick="openModal('addItemModal')">
                        <i class="fas fa-plus"></i> Add Item
                    </button>
                </div>
            </div>
            
            <!-- Closed Column -->
            <div class="kanban-column" data-progress="Closed">
                <div class="kanban-column-header">
                    <div class="column-title">
                        <h3>Closed</h3>
                        <span class="column-subtitle">Completed items</span>
                    </div>
                    <span class="kanban-column-count"><?php echo count($itemsByProgress['Closed']); ?></span>
                </div>
                <div class="kanban-items" id="closed-column">
                    <?php foreach ($itemsByProgress['Closed'] as $item): ?>
                    <div class="kanban-item" data-item-id="<?php echo $item['id']; ?>" draggable="true">
                        <div class="kanban-item-header">
                            <span class="kanban-item-number"><?php echo $item['item_number']; ?></span>
                            <span class="level-badge <?php echo $item['level']; ?>"><?php echo $item['level']; ?></span>
                        </div>
                        <div class="kanban-item-title"><?php echo htmlspecialchars($item['title']); ?></div>
                        <div class="kanban-item-details">
                            <?php echo htmlspecialchars(substr($item['description'] ?? 'No description', 0, 100)); ?>
                            <?php if (strlen($item['description'] ?? '') > 100): ?>...<?php endif; ?>
                        </div>
                        <div class="kanban-item-footer">
                            <div class="kanban-item-assigned">
                                <div class="assigned-avatar">
                                    <?php echo strtoupper(substr($item['assigned_name'] ?? 'U', 0, 1)); ?>
                                </div>
                                <span><?php echo htmlspecialchars($item['assigned_name'] ?? 'Unassigned'); ?></span>
                            </div>
                            <div class="kanban-item-date">
                                <i class="far fa-calendar-check"></i>
                                <?php echo $item['closed_date'] ? date('M d', strtotime($item['closed_date'])) : 'No date'; ?>
                            </div>
                        </div>
                        <div class="kanban-item-status status-badge closed">
                            <?php echo $item['progress']; ?>
                        </div>
                        <div class="kanban-item-actions">
                            <button class="action-btn view" onclick="viewItem(<?php echo $item['id']; ?>)" data-tooltip="View Details">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <?php if (empty($itemsByProgress['Closed'])): ?>
                    <div class="empty-kanban-state">
                        <i class="fas fa-inbox"></i>
                        <p>No completed items</p>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="kanban-column-footer">
                    <button class="btn btn-sm btn-block" onclick="openModal('addItemModal')">
                        <i class="fas fa-plus"></i> Add Item
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Kanban Statistics -->
        <div class="stats-container" style="margin-top: 30px;">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-columns"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo count($allItems); ?></h3>
                    <p>Total Items</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #e8f5e9;">
                    <i class="fas fa-check-circle" style="color: #27ae60;"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo count($itemsByProgress['Closed']); ?></h3>
                    <p>Completed</p>
                    <small><?php echo count($allItems) > 0 ? round((count($itemsByProgress['Closed']) / count($allItems)) * 100, 1) : 0; ?>%</small>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #fff3e0;">
                    <i class="fas fa-clock" style="color: #f39c12;"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo count($itemsByProgress['Open (on time)']); ?></h3>
                    <p>On Track</p>
                    <small><?php echo count($allItems) > 0 ? round((count($itemsByProgress['Open (on time)']) / count($allItems)) * 100, 1) : 0; ?>%</small>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #fde8e8;">
                    <i class="fas fa-exclamation-circle" style="color: #e74c3c;"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo count($itemsByProgress['Open (delay)']); ?></h3>
                    <p>Delayed</p>
                    <small><?php echo count($allItems) > 0 ? round((count($itemsByProgress['Open (delay)']) / count($allItems)) * 100, 1) : 0; ?>%</small>
                </div>
            </div>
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
                    
                    <?php
                    // Get users for dropdown
                    $usersStmt = $pdo->query("SELECT id, name FROM users ORDER BY name");
                    $users = $usersStmt->fetchAll();
                    ?>
                    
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
    
    <script src="../js/script.js"></script>
    <script>
        // Initialize kanban drag and drop
        document.addEventListener('DOMContentLoaded', function() {
            initializeKanbanDragDrop();
            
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
        });
        
        // View item details
        function viewItem(itemId) {
            fetch(`../api/get_item.php?id=${itemId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const item = data.item;
                    const modalBody = document.querySelector('#itemDetailsModal .modal-body');
                    
                    const createdDate = new Date(item.created_date).toLocaleDateString();
                    const dueDate = item.due_date ? new Date(item.due_date).toLocaleDateString() : 'Not set';
                    const closedDate = item.closed_date ? new Date(item.closed_date).toLocaleDateString() : 'Not closed';
                    
                    let statusClass = 'open-ontime';
                    if (item.progress === 'Open (delay)') statusClass = 'open-delay';
                    if (item.progress === 'Closed') statusClass = 'closed';
                    
                    let levelClass = 'level1';
                    if (item.level === 'level2') levelClass = 'level2';
                    if (item.level === 'level3') levelClass = 'level3';
                    if (item.level === 'level4') levelClass = 'level4';
                    
                    modalBody.innerHTML = `
                        <div class="item-details">
                            <div class="detail-header">
                                <h3>${item.title}</h3>
                                <div class="item-meta">
                                    <span class="item-number">${item.item_number}</span>
                                    <span class="item-created">Created: ${createdDate}</span>
                                </div>
                            </div>
                            
                            <div class="detail-stats">
                                <div class="stat">
                                    <span class="stat-label">Status</span>
                                    <span class="status-badge ${statusClass}">${item.progress}</span>
                                </div>
                                <div class="stat">
                                    <span class="stat-label">Priority</span>
                                    <span class="level-badge ${levelClass}">${item.level}</span>
                                </div>
                                <div class="stat">
                                    <span class="stat-label">Assigned To</span>
                                    <span>${item.assigned_name || 'Not assigned'}</span>
                                </div>
                            </div>
                            
                            <div class="detail-dates">
                                <div class="date-item">
                                    <span class="date-label">Due Date</span>
                                    <span class="date-value">${dueDate}</span>
                                </div>
                                <div class="date-item">
                                    <span class="date-label">Closed Date</span>
                                    <span class="date-value">${closedDate}</span>
                                </div>
                            </div>
                            
                            <div class="detail-section">
                                <h4>Description</h4>
                                <p>${item.description || 'No description provided'}</p>
                            </div>
                            
                            <div class="detail-section">
                                <h4>Reason</h4>
                                <p>${item.reason || 'No reason provided'}</p>
                            </div>
                            
                            ${item.link ? `
                            <div class="detail-section">
                                <h4>Link</h4>
                                <p><a href="${item.link}" target="_blank">${item.link}</a></p>
                            </div>
                            ` : ''}
                            
                            <div class="detail-actions">
                                <button class="btn btn-primary" onclick="editItem(${item.id})">
                                    <i class="fas fa-edit"></i> Edit Item
                                </button>
                                <button class="btn btn-secondary" onclick="addWeeklyUpdate(${item.id})">
                                    <i class="fas fa-calendar-plus"></i> Add Weekly Update
                                </button>
                            </div>
                        </div>
                    `;
                    
                    openModal('itemDetailsModal');
                } else {
                    showNotification('Error loading item details', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error loading item details', 'error');
            });
        }
        
        // Edit item
        function editItem(itemId) {
            fetch(`../api/get_item.php?id=${itemId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const item = data.item;
                    
                    document.getElementById('editItemId').value = item.id;
                    document.getElementById('editTitle').value = item.title;
                    document.getElementById('editDescription').value = item.description || '';
                    document.getElementById('editReason').value = item.reason || '';
                    document.getElementById('editAssignedTo').value = item.assigned_to || '';
                    document.getElementById('editLevel').value = item.level;
                    document.getElementById('editProgress').value = item.progress;
                    document.getElementById('editDueDate').value = item.due_date || '';
                    document.getElementById('editLink').value = item.link || '';
                    
                    // Handle closed date
                    const closedDateGroup = document.getElementById('editClosedDateGroup');
                    const closedDateInput = document.getElementById('editClosedDate');
                    
                    if (item.progress === 'Closed') {
                        closedDateGroup.style.display = 'block';
                        closedDateInput.value = item.closed_date || new Date().toISOString().split('T')[0];
                    } else {
                        closedDateGroup.style.display = 'none';
                        closedDateInput.value = '';
                    }
                    
                    // Add change listener for progress
                    const progressSelect = document.getElementById('editProgress');
                    progressSelect.addEventListener('change', function() {
                        if (this.value === 'Closed') {
                            closedDateGroup.style.display = 'block';
                            if (!closedDateInput.value) {
                                closedDateInput.value = new Date().toISOString().split('T')[0];
                            }
                        } else {
                            closedDateGroup.style.display = 'none';
                        }
                    });
                    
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
        
        // Print view
        function printView() {
            window.print();
        }
        
        // Add weekly update
        function addWeeklyUpdate(itemId) {
            openModal('weeklyUpdateModal');
            document.getElementById('updateItemId').value = itemId;
            document.getElementById('update_date').value = new Date().toISOString().split('T')[0];
        }
        
        // Initialize weekly update form
        document.addEventListener('DOMContentLoaded', function() {
            const weeklyUpdateForm = document.getElementById('weeklyUpdateForm');
            if (weeklyUpdateForm) {
                weeklyUpdateForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    const formData = new FormData(this);
                    
                    fetch('../api/add_update.php', {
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
        });
    </script>
    
    <style>
        .kanban-container {
            display: flex;
            gap: 20px;
            overflow-x: auto;
            padding: 20px 0;
            min-height: 70vh;
        }
        
        .kanban-column {
            min-width: 350px;
            background-color: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            flex: 1;
        }
        
        .kanban-column-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #dee2e6;
        }
        
        .column-title h3 {
            margin: 0;
            font-size: 1.2rem;
            color: #2c3e50;
        }
        
        .column-subtitle {
            font-size: 0.85rem;
            color: #6c757d;
            display: block;
            margin-top: 5px;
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
            min-height: 400px;
        }
        
        .kanban-item {
            background: white;
            border-radius: 8px;
            padding: 15px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            cursor: move;
            transition: all 0.3s;
            border-left: 4px solid #4b6cb7;
            position: relative;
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
            line-height: 1.4;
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
            margin-bottom: 10px;
        }
        
        .kanban-item-assigned {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.85rem;
        }
        
        .assigned-avatar {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background-color: #4b6cb7;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 600;
        }
        
        .kanban-item-date {
            font-size: 0.8rem;
            color: #6c757d;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .kanban-item-date.overdue {
            color: #e74c3c;
        }
        
        .kanban-item-status {
            position: absolute;
            top: 15px;
            right: 15px;
            font-size: 0.7rem;
            padding: 3px 8px;
        }
        
        .kanban-item-actions {
            display: flex;
            gap: 8px;
            justify-content: flex-end;
            margin-top: 10px;
            border-top: 1px solid #eee;
            padding-top: 10px;
        }
        
        .kanban-item-actions .action-btn {
            width: 30px;
            height: 30px;
            font-size: 0.8rem;
        }
        
        .empty-kanban-state {
            text-align: center;
            padding: 40px 20px;
            color: #6c757d;
        }
        
        .empty-kanban-state i {
            font-size: 3rem;
            color: #dee2e6;
            margin-bottom: 15px;
        }
        
        .empty-kanban-state p {
            margin: 0;
        }
        
        .kanban-column-footer {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #dee2e6;
        }
        
        .kanban-column-footer .btn {
            width: 100%;
        }
        
        /* Item Details Styles */
        .item-details {
            padding: 10px;
        }
        
        .detail-header {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #dee2e6;
        }
        
        .detail-header h3 {
            margin: 0 0 10px 0;
            color: #2c3e50;
        }
        
        .item-meta {
            display: flex;
            gap: 20px;
            font-size: 0.9rem;
            color: #6c757d;
        }
        
        .item-number {
            font-weight: 500;
            color: #4b6cb7;
        }
        
        .detail-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
        }
        
        .stat-label {
            display: block;
            font-size: 0.85rem;
            color: #6c757d;
            margin-bottom: 5px;
        }
        
        .detail-dates {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .date-item {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
        }
        
        .date-label {
            display: block;
            font-size: 0.85rem;
            color: #6c757d;
            margin-bottom: 5px;
        }
        
        .date-value {
            font-weight: 500;
            color: #2c3e50;
        }
        
        .detail-section {
            margin-bottom: 20px;
        }
        
        .detail-section h4 {
            margin: 0 0 10px 0;
            color: #2c3e50;
            font-size: 1rem;
        }
        
        .detail-section p {
            margin: 0;
            line-height: 1.6;
            color: #495057;
        }
        
        .detail-actions {
            display: flex;
            gap: 10px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #dee2e6;
        }
        
        /* Responsive */
        @media (max-width: 1200px) {
            .kanban-container {
                flex-direction: column;
            }
            
            .kanban-column {
                min-width: 100%;
            }
        }
    </style>
</body>
</html>