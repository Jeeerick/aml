<?php
require_once '../config/database.php';

// Get current month and year
$month = isset($_GET['month']) ? intval($_GET['month']) : date('n');
$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');

// Validate month and year
if ($month < 1 || $month > 12) $month = date('n');
if ($year < 2020 || $year > 2030) $year = date('Y');

// Get items for the current month
$startDate = date('Y-m-01', mktime(0, 0, 0, $month, 1, $year));
$endDate = date('Y-m-t', mktime(0, 0, 0, $month, 1, $year));

$itemsStmt = $pdo->prepare("
    SELECT i.*, u.name as assigned_name 
    FROM items i 
    LEFT JOIN users u ON i.assigned_to = u.id 
    WHERE (i.due_date BETWEEN ? AND ?) OR (i.closed_date BETWEEN ? AND ?)
    ORDER BY i.due_date ASC, i.created_date DESC
");
$itemsStmt->execute([$startDate, $endDate, $startDate, $endDate]);
$items = $itemsStmt->fetchAll();

// Group items by date
$itemsByDate = [];
foreach ($items as $item) {
    // Check due dates
    if ($item['due_date'] && $item['due_date'] >= $startDate && $item['due_date'] <= $endDate) {
        $dateKey = $item['due_date'];
        if (!isset($itemsByDate[$dateKey])) {
            $itemsByDate[$dateKey] = [];
        }
        $itemsByDate[$dateKey][] = [
            'type' => 'due',
            'item' => $item
        ];
    }
    
    // Check closed dates
    if ($item['closed_date'] && $item['closed_date'] >= $startDate && $item['closed_date'] <= $endDate) {
        $dateKey = $item['closed_date'];
        if (!isset($itemsByDate[$dateKey])) {
            $itemsByDate[$dateKey] = [];
        }
        $itemsByDate[$dateKey][] = [
            'type' => 'closed',
            'item' => $item
        ];
    }
}

// Get month name
$monthName = date('F', mktime(0, 0, 0, $month, 1, $year));

// Calculate previous and next months
$prevMonth = $month - 1;
$prevYear = $year;
if ($prevMonth < 1) {
    $prevMonth = 12;
    $prevYear = $year - 1;
}

$nextMonth = $month + 1;
$nextYear = $year;
if ($nextMonth > 12) {
    $nextMonth = 1;
    $nextYear = $year + 1;
}

// Get days in month
$daysInMonth = date('t', mktime(0, 0, 0, $month, 1, $year));
$firstDay = date('N', mktime(0, 0, 0, $month, 1, $year)); // 1 (Monday) through 7 (Sunday)

// Get today's date
$today = date('Y-m-d');
$currentDay = date('j');
$currentMonth = date('n');
$currentYear = date('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendar - AML</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-calendar-alt"></i> Activity Calendar
            </h1>
            <div class="header-actions">
                <button class="btn btn-secondary" onclick="goToToday()">
                    <i class="fas fa-calendar-day"></i> Today
                </button>
                <button class="btn btn-primary" onclick="openModal('addItemModal')">
                    <i class="fas fa-plus"></i> Add Item
                </button>
            </div>
        </div>
        
        <!-- Calendar Navigation -->
        <div class="calendar-navigation">
            <div class="nav-controls">
                <a href="?month=<?php echo $prevMonth; ?>&year=<?php echo $prevYear; ?>" class="btn btn-secondary">
                    <i class="fas fa-chevron-left"></i> Previous
                </a>
                <h2><?php echo $monthName . ' ' . $year; ?></h2>
                <a href="?month=<?php echo $nextMonth; ?>&year=<?php echo $nextYear; ?>" class="btn btn-secondary">
                    Next <i class="fas fa-chevron-right"></i>
                </a>
            </div>
            
            <div class="view-controls">
                <button class="btn btn-sm btn-secondary active" onclick="changeView('month')">
                    Month
                </button>
                <button class="btn btn-sm btn-secondary" onclick="changeView('week')">
                    Week
                </button>
                <button class="btn btn-sm btn-secondary" onclick="changeView('day')">
                    Day
                </button>
            </div>
        </div>
        
        <!-- Calendar Stats -->
        <div class="stats-container" style="margin-bottom: 30px;">
            <?php
            // Calculate stats for this month
            $dueThisMonth = array_filter($items, function($item) use ($month, $year) {
                return $item['due_date'] && date('n', strtotime($item['due_date'])) == $month && date('Y', strtotime($item['due_date'])) == $year;
            });
            
            $closedThisMonth = array_filter($items, function($item) use ($month, $year) {
                return $item['closed_date'] && date('n', strtotime($item['closed_date'])) == $month && date('Y', strtotime($item['closed_date'])) == $year;
            });
            
            $overdueThisMonth = array_filter($items, function($item) {
                return $item['progress'] === 'Open (delay)' && $item['due_date'] && strtotime($item['due_date']) < strtotime(date('Y-m-d'));
            });
            ?>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-calendar"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo count($dueThisMonth); ?></h3>
                    <p>Due This Month</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #e8f5e9;">
                    <i class="fas fa-check-circle" style="color: #27ae60;"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo count($closedThisMonth); ?></h3>
                    <p>Closed This Month</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #fff3e0;">
                    <i class="fas fa-clock" style="color: #f39c12;"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo count($items) - count($closedThisMonth); ?></h3>
                    <p>In Progress</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #fde8e8;">
                    <i class="fas fa-exclamation-circle" style="color: #e74c3c;"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo count($overdueThisMonth); ?></h3>
                    <p>Overdue</p>
                </div>
            </div>
        </div>
        
        <!-- Month View -->
        <div id="monthView" class="calendar-view">
            <div class="calendar-grid month-grid">
                <!-- Day headers -->
                <div class="calendar-day-header">Mon</div>
                <div class="calendar-day-header">Tue</div>
                <div class="calendar-day-header">Wed</div>
                <div class="calendar-day-header">Thu</div>
                <div class="calendar-day-header">Fri</div>
                <div class="calendar-day-header">Sat</div>
                <div class="calendar-day-header">Sun</div>
                
                <!-- Empty cells for days before the first day of month -->
                <?php for ($i = 1; $i < $firstDay; $i++): ?>
                <div class="calendar-day empty"></div>
                <?php endfor; ?>
                
                <!-- Days of the month -->
                <?php for ($day = 1; $day <= $daysInMonth; $day++): 
                    $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $day);
                    $isToday = ($day == $currentDay && $month == $currentMonth && $year == $currentYear);
                    $hasEvents = isset($itemsByDate[$dateStr]);
                ?>
                <div class="calendar-day <?php echo $isToday ? 'today' : ''; ?> <?php echo $hasEvents ? 'has-events' : ''; ?>">
                    <div class="day-header">
                        <span class="day-number"><?php echo $day; ?></span>
                        <?php if ($isToday): ?>
                        <span class="today-badge">Today</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="day-events">
                        <?php if (isset($itemsByDate[$dateStr])): 
                            foreach ($itemsByDate[$dateStr] as $event):
                                $item = $event['item'];
                                $isDue = $event['type'] === 'due';
                                $statusClass = '';
                                if ($item['progress'] === 'Open (on time)') $statusClass = 'open-ontime';
                                if ($item['progress'] === 'Open (delay)') $statusClass = 'open-delay';
                                if ($item['progress'] === 'Closed') $statusClass = 'closed';
                        ?>
                        <div class="calendar-event <?php echo $isDue ? 'due-event' : 'closed-event'; ?> <?php echo $statusClass; ?>" 
                             onclick="viewItem(<?php echo $item['id']; ?>)"
                             data-tooltip="<?php echo htmlspecialchars($item['title']) . ' - ' . ($isDue ? 'Due' : 'Closed'); ?>">
                            <div class="event-icon">
                                <i class="fas <?php echo $isDue ? 'fa-flag' : 'fa-check-circle'; ?>"></i>
                            </div>
                            <div class="event-content">
                                <div class="event-title"><?php echo htmlspecialchars(substr($item['title'], 0, 20)); ?></div>
                                <div class="event-meta">
                                    <span class="event-type"><?php echo $isDue ? 'Due' : 'Closed'; ?></span>
                                    <span class="event-assigned"><?php echo htmlspecialchars(substr($item['assigned_name'] ?? 'Unassigned', 0, 10)); ?></span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; endif; ?>
                    </div>
                </div>
                <?php endfor; ?>
                
                <!-- Empty cells for days after the last day of month -->
                <?php 
                $totalCells = 42; // 6 weeks * 7 days
                $filledCells = ($firstDay - 1) + $daysInMonth;
                $emptyCells = $totalCells - $filledCells;
                for ($i = 0; $i < $emptyCells; $i++):
                ?>
                <div class="calendar-day empty"></div>
                <?php endfor; ?>
            </div>
        </div>
        
        <!-- Week View (Hidden by default) -->
        <div id="weekView" class="calendar-view" style="display: none;">
            <div class="week-view-container">
                <!-- Week view will be loaded dynamically -->
            </div>
        </div>
        
        <!-- Day View (Hidden by default) -->
        <div id="dayView" class="calendar-view" style="display: none;">
            <div class="day-view-container">
                <!-- Day view will be loaded dynamically -->
            </div>
        </div>
        
        <!-- Upcoming Deadlines -->
        <div class="dashboard-card" style="margin-top: 40px;">
            <div class="card-header">
                <h2><i class="fas fa-clock"></i> Upcoming Deadlines (Next 7 Days)</h2>
            </div>
            <div class="card-body">
                <?php
                // Get upcoming deadlines
                $nextWeek = date('Y-m-d', strtotime('+7 days'));
                $upcomingStmt = $pdo->prepare("
                    SELECT i.*, u.name as assigned_name 
                    FROM items i 
                    LEFT JOIN users u ON i.assigned_to = u.id 
                    WHERE i.due_date BETWEEN ? AND ? 
                    AND i.progress != 'Closed'
                    ORDER BY i.due_date ASC
                    LIMIT 10
                ");
                $upcomingStmt->execute([date('Y-m-d'), $nextWeek]);
                $upcomingItems = $upcomingStmt->fetchAll();
                ?>
                
                <?php if (empty($upcomingItems)): ?>
                <div class="empty-state" style="padding: 20px; text-align: center;">
                    <i class="fas fa-check-circle empty-state-icon"></i>
                    <h3>No Upcoming Deadlines</h3>
                    <p>All items are either completed or have no imminent due dates.</p>
                </div>
                <?php else: ?>
                <div class="upcoming-list">
                    <?php foreach ($upcomingItems as $item): 
                        $dueDate = new DateTime($item['due_date']);
                        $today = new DateTime();
                        $interval = $today->diff($dueDate);
                        $daysLeft = $interval->days;
                        $isOverdue = $interval->invert && !$interval->days == 0;
                        
                        if ($isOverdue) {
                            $daysText = 'Overdue by ' . $daysLeft . ' day' . ($daysLeft != 1 ? 's' : '');
                            $daysClass = 'overdue';
                        } else {
                            $daysText = $daysLeft == 0 ? 'Due today' : ($daysLeft == 1 ? 'Due tomorrow' : 'Due in ' . $daysLeft . ' days');
                            $daysClass = $daysLeft <= 2 ? 'urgent' : ($daysLeft <= 5 ? 'warning' : 'normal');
                        }
                    ?>
                    <div class="upcoming-item">
                        <div class="upcoming-item-main">
                            <div class="upcoming-item-title">
                                <strong><?php echo htmlspecialchars($item['title']); ?></strong>
                                <span class="upcoming-item-number"><?php echo $item['item_number']; ?></span>
                            </div>
                            <div class="upcoming-item-meta">
                                <span class="upcoming-assigned">
                                    <i class="fas fa-user"></i>
                                    <?php echo htmlspecialchars($item['assigned_name'] ?? 'Unassigned'); ?>
                                </span>
                                <span class="upcoming-level level-badge <?php echo $item['level']; ?>">
                                    <?php echo $item['level']; ?>
                                </span>
                            </div>
                        </div>
                        <div class="upcoming-item-dates">
                            <div class="upcoming-due-date">
                                <i class="far fa-calendar-alt"></i>
                                <?php echo date('M d, Y', strtotime($item['due_date'])); ?>
                            </div>
                            <div class="upcoming-days-left <?php echo $daysClass; ?>">
                                <?php echo $daysText; ?>
                            </div>
                        </div>
                        <div class="upcoming-item-actions">
                            <button class="action-btn view" onclick="viewItem(<?php echo $item['id']; ?>)" data-tooltip="View">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="action-btn edit" onclick="editItem(<?php echo $item['id']; ?>)" data-tooltip="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Recently Closed Items -->
        <div class="dashboard-card" style="margin-top: 30px;">
            <div class="card-header">
                <h2><i class="fas fa-check-circle"></i> Recently Closed Items (Last 7 Days)</h2>
            </div>
            <div class="card-body">
                <?php
                // Get recently closed items
                $lastWeek = date('Y-m-d', strtotime('-7 days'));
                $closedStmt = $pdo->prepare("
                    SELECT i.*, u.name as assigned_name 
                    FROM items i 
                    LEFT JOIN users u ON i.assigned_to = u.id 
                    WHERE i.closed_date BETWEEN ? AND ? 
                    ORDER BY i.closed_date DESC
                    LIMIT 10
                ");
                $closedStmt->execute([$lastWeek, date('Y-m-d')]);
                $recentlyClosed = $closedStmt->fetchAll();
                ?>
                
                <?php if (empty($recentlyClosed)): ?>
                <div class="empty-state" style="padding: 20px; text-align: center;">
                    <i class="fas fa-inbox empty-state-icon"></i>
                    <h3>No Recently Closed Items</h3>
                    <p>No items have been closed in the last 7 days.</p>
                </div>
                <?php else: ?>
                <div class="closed-list">
                    <?php foreach ($recentlyClosed as $item): ?>
                    <div class="closed-item">
                        <div class="closed-item-main">
                            <div class="closed-item-title">
                                <strong><?php echo htmlspecialchars($item['title']); ?></strong>
                                <span class="closed-item-number"><?php echo $item['item_number']; ?></span>
                            </div>
                            <div class="closed-item-meta">
                                <span class="closed-assigned">
                                    <i class="fas fa-user"></i>
                                    <?php echo htmlspecialchars($item['assigned_name'] ?? 'Unassigned'); ?>
                                </span>
                                <span class="closed-duration">
                                    <i class="far fa-clock"></i>
                                    <?php
                                    $created = new DateTime($item['created_date']);
                                    $closed = new DateTime($item['closed_date']);
                                    $interval = $created->diff($closed);
                                    echo $interval->days . ' day' . ($interval->days != 1 ? 's' : '');
                                    ?>
                                </span>
                            </div>
                        </div>
                        <div class="closed-item-dates">
                            <div class="closed-date">
                                <i class="far fa-calendar-check"></i>
                                Closed on <?php echo date('M d, Y', strtotime($item['closed_date'])); ?>
                            </div>
                        </div>
                        <div class="closed-item-actions">
                            <button class="action-btn view" onclick="viewItem(<?php echo $item['id']; ?>)" data-tooltip="View">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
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
        // Calendar functionality
        document.addEventListener('DOMContentLoaded', function() {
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
            
            // Initialize calendar events
            initializeCalendarEvents();
        });
        
        // Go to today
        function goToToday() {
            const today = new Date();
            const month = today.getMonth() + 1;
            const year = today.getFullYear();
            window.location.href = `?month=${month}&year=${year}`;
        }
        
        // Change calendar view
        function changeView(view) {
            const monthView = document.getElementById('monthView');
            const weekView = document.getElementById('weekView');
            const dayView = document.getElementById('dayView');
            const buttons = document.querySelectorAll('.view-controls .btn');
            
            // Remove active class from all buttons
            buttons.forEach(btn => btn.classList.remove('active'));
            
            // Show selected view and hide others
            if (view === 'month') {
                monthView.style.display = 'block';
                weekView.style.display = 'none';
                dayView.style.display = 'none';
                event.target.classList.add('active');
            } else if (view === 'week') {
                monthView.style.display = 'none';
                weekView.style.display = 'block';
                dayView.style.display = 'none';
                event.target.classList.add('active');
                loadWeekView();
            } else if (view === 'day') {
                monthView.style.display = 'none';
                weekView.style.display = 'none';
                dayView.style.display = 'block';
                event.target.classList.add('active');
                loadDayView(new Date());
            }
        }
        
        // Load week view
        function loadWeekView() {
            // This would be implemented with AJAX to load week data
            const weekViewContainer = document.querySelector('.week-view-container');
            weekViewContainer.innerHTML = `
                <div style="text-align: center; padding: 40px;">
                    <i class="fas fa-calendar-week" style="font-size: 3rem; color: #dee2e6; margin-bottom: 20px;"></i>
                    <h3>Week View</h3>
                    <p>Week view functionality would be implemented here.</p>
                    <p>It would show a detailed view of items for the current week.</p>
                </div>
            `;
        }
        
        // Load day view
        function loadDayView(date) {
            // This would be implemented with AJAX to load day data
            const dayViewContainer = document.querySelector('.day-view-container');
            const dateStr = date.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
            
            dayViewContainer.innerHTML = `
                <div style="text-align: center; padding: 40px;">
                    <i class="fas fa-calendar-day" style="font-size: 3rem; color: #dee2e6; margin-bottom: 20px;"></i>
                    <h3>Day View: ${dateStr}</h3>
                    <p>Day view functionality would be implemented here.</p>
                    <p>It would show a timeline view of items for the selected day.</p>
                </div>
            `;
        }
        
        // Initialize calendar events
        function initializeCalendarEvents() {
            // Add click handlers to calendar events
            document.querySelectorAll('.calendar-event').forEach(event => {
                event.addEventListener('click', function() {
                    const itemId = this.getAttribute('onclick').match(/viewItem\((\d+)\)/)[1];
                    viewItem(itemId);
                });
            });
        }
        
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
        
        // Add weekly update
        function addWeeklyUpdate(itemId) {
            // This would open the weekly update modal
            showNotification('Weekly update feature would open here', 'info');
        }
        
        // Calendar styles
        const calendarStyles = `
            .calendar-navigation {
                background: white;
                border-radius: 12px;
                padding: 20px;
                margin-bottom: 30px;
                box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
                display: flex;
                justify-content: space-between;
                align-items: center;
                flex-wrap: wrap;
                gap: 20px;
            }
            
            .nav-controls {
                display: flex;
                align-items: center;
                gap: 20px;
            }
            
            .nav-controls h2 {
                margin: 0;
                color: #2c3e50;
                font-size: 1.5rem;
                min-width: 200px;
                text-align: center;
            }
            
            .view-controls {
                display: flex;
                gap: 10px;
            }
            
            .calendar-view {
                background: white;
                border-radius: 12px;
                overflow: hidden;
                box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            }
            
            .calendar-grid {
                display: grid;
                grid-template-columns: repeat(7, 1fr);
                gap: 1px;
                background-color: #dee2e6;
            }
            
            .calendar-day-header {
                background: #4b6cb7;
                color: white;
                padding: 15px 10px;
                text-align: center;
                font-weight: 600;
                font-size: 0.9rem;
            }
            
            .calendar-day {
                background: white;
                min-height: 120px;
                padding: 10px;
                position: relative;
                transition: all 0.3s;
            }
            
            .calendar-day:hover {
                background-color: #f8f9fa;
                transform: translateY(-2px);
                z-index: 1;
                box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            }
            
            .calendar-day.today {
                background-color: #e3f2fd;
            }
            
            .calendar-day.has-events {
                border-right: 3px solid #4b6cb7;
            }
            
            .calendar-day.empty {
                background-color: #f8f9fa;
                min-height: 120px;
            }
            
            .day-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 10px;
                padding-bottom: 5px;
                border-bottom: 1px solid #eee;
            }
            
            .day-number {
                font-weight: 600;
                color: #2c3e50;
                font-size: 1.1rem;
            }
            
            .today-badge {
                background-color: #e74c3c;
                color: white;
                font-size: 0.7rem;
                padding: 2px 6px;
                border-radius: 10px;
                font-weight: 500;
            }
            
            .day-events {
                display: flex;
                flex-direction: column;
                gap: 5px;
            }
            
            .calendar-event {
                padding: 5px;
                border-radius: 4px;
                cursor: pointer;
                transition: all 0.2s;
                display: flex;
                align-items: center;
                gap: 5px;
                font-size: 0.75rem;
            }
            
            .calendar-event:hover {
                transform: translateX(3px);
            }
            
            .calendar-event.due-event {
                background-color: #fff3e0;
                border-left: 3px solid #f39c12;
            }
            
            .calendar-event.closed-event {
                background-color: #e8f5e9;
                border-left: 3px solid #27ae60;
            }
            
            .calendar-event.open-ontime {
                background-color: #d4edda;
                border-left-color: #27ae60;
            }
            
            .calendar-event.open-delay {
                background-color: #f8d7da;
                border-left-color: #e74c3c;
            }
            
            .calendar-event.closed {
                background-color: #d1ecf1;
                border-left-color: #17a2b8;
            }
            
            .event-icon {
                width: 16px;
                height: 16px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 0.7rem;
            }
            
            .event-content {
                flex: 1;
                overflow: hidden;
            }
            
            .event-title {
                font-weight: 500;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            
            .event-meta {
                display: flex;
                justify-content: space-between;
                font-size: 0.65rem;
                color: #6c757d;
                margin-top: 2px;
            }
            
            .upcoming-list,
            .closed-list {
                display: flex;
                flex-direction: column;
                gap: 15px;
            }
            
            .upcoming-item,
            .closed-item {
                display: flex;
                align-items: center;
                gap: 20px;
                padding: 15px;
                background-color: #f8f9fa;
                border-radius: 8px;
                transition: all 0.3s;
            }
            
            .upcoming-item:hover,
            .closed-item:hover {
                background-color: #e9ecef;
                transform: translateX(5px);
            }
            
            .upcoming-item-main,
            .closed-item-main {
                flex: 1;
            }
            
            .upcoming-item-title,
            .closed-item-title {
                display: flex;
                align-items: center;
                gap: 10px;
                margin-bottom: 5px;
            }
            
            .upcoming-item-number,
            .closed-item-number {
                font-size: 0.85rem;
                color: #6c757d;
                background-color: #e9ecef;
                padding: 2px 8px;
                border-radius: 10px;
            }
            
            .upcoming-item-meta,
            .closed-item-meta {
                display: flex;
                gap: 15px;
                font-size: 0.85rem;
                color: #6c757d;
            }
            
            .upcoming-assigned,
            .closed-assigned,
            .closed-duration {
                display: flex;
                align-items: center;
                gap: 5px;
            }
            
            .upcoming-item-dates,
            .closed-item-dates {
                min-width: 200px;
            }
            
            .upcoming-due-date,
            .closed-date {
                display: flex;
                align-items: center;
                gap: 8px;
                margin-bottom: 5px;
                font-size: 0.9rem;
            }
            
            .upcoming-days-left {
                font-size: 0.85rem;
                font-weight: 500;
                padding: 3px 8px;
                border-radius: 10px;
                display: inline-block;
            }
            
            .upcoming-days-left.urgent {
                background-color: #f8d7da;
                color: #721c24;
            }
            
            .upcoming-days-left.warning {
                background-color: #fff3cd;
                color: #856404;
            }
            
            .upcoming-days-left.normal {
                background-color: #d4edda;
                color: #155724;
            }
            
            .upcoming-days-left.overdue {
                background-color: #dc3545;
                color: white;
            }
            
            .upcoming-item-actions,
            .closed-item-actions {
                display: flex;
                gap: 8px;
            }
            
            @media (max-width: 1200px) {
                .upcoming-item,
                .closed-item {
                    flex-direction: column;
                    align-items: flex-start;
                    gap: 10px;
                }
                
                .upcoming-item-dates,
                .closed-item-dates {
                    width: 100%;
                }
                
                .upcoming-item-actions,
                .closed-item-actions {
                    width: 100%;
                    justify-content: flex-end;
                }
            }
            
            @media (max-width: 768px) {
                .calendar-navigation {
                    flex-direction: column;
                    align-items: stretch;
                }
                
                .nav-controls {
                    flex-direction: column;
                    gap: 10px;
                }
                
                .view-controls {
                    justify-content: center;
                }
                
                .calendar-day {
                    min-height: 80px;
                }
                
                .calendar-event {
                    font-size: 0.65rem;
                }
                
                .event-meta {
                    flex-direction: column;
                    gap: 1px;
                }
            }
        `;
        
        // Add calendar styles to document
        const styleSheet = document.createElement('style');
        styleSheet.textContent = calendarStyles;
        document.head.appendChild(styleSheet);
    </script>
</body>
</html>