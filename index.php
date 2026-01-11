<?php
require_once 'config/database.php';

// Get summary statistics
$statsStmt = $pdo->query("
    SELECT 
        COUNT(*) as total_items,
        SUM(CASE WHEN progress = 'Closed' THEN 1 ELSE 0 END) as closed_items,
        SUM(CASE WHEN progress LIKE 'Open%' THEN 1 ELSE 0 END) as open_items,
        SUM(CASE WHEN progress = 'Open (delay)' THEN 1 ELSE 0 END) as delayed_items,
        SUM(CASE WHEN progress = 'Open (on time)' THEN 1 ELSE 0 END) as ontime_items
    FROM items
");
$stats = $statsStmt->fetch();

// Get recent items
$recentStmt = $pdo->query("
    SELECT i.*, u.name as assigned_name 
    FROM items i 
    LEFT JOIN users u ON i.assigned_to = u.id 
    ORDER BY i.created_date DESC 
    LIMIT 5
");
$recentItems = $recentStmt->fetchAll();

// Get users with their open and closed item counts
$usersStmt = $pdo->query("
    SELECT u.*, 
           COUNT(i.id) as item_count,
           SUM(CASE WHEN i.progress = 'Closed' THEN 1 ELSE 0 END) as closed_count,
           SUM(CASE WHEN i.progress LIKE 'Open%' THEN 1 ELSE 0 END) as open_count,
           SUM(CASE WHEN i.progress = 'Open (on time)' THEN 1 ELSE 0 END) as ontime_count,
           SUM(CASE WHEN i.progress = 'Open (delay)' THEN 1 ELSE 0 END) as delayed_count
    FROM users u
    LEFT JOIN items i ON u.id = i.assigned_to
    GROUP BY u.id
    ORDER BY item_count DESC
");
$users = $usersStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AML - Activity Management List</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="welcome-section">
            <h1>Welcome to Activity Management List (AML)</h1>
            <p class="subtitle">Track and manage all team activities efficiently</p>
            
            <!-- Quick Stats -->
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-tasks"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['total_items'] ?? 0; ?></h3>
                        <p>Total Items</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: #e8f5e9;">
                        <i class="fas fa-check-circle" style="color: #27ae60;"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['closed_items'] ?? 0; ?></h3>
                        <p>Completed</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: #fff3e0;">
                        <i class="fas fa-clock" style="color: #f39c12;"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['open_items'] ?? 0; ?></h3>
                        <p>In Progress</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: #fde8e8;">
                        <i class="fas fa-exclamation-circle" style="color: #e74c3c;"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['delayed_items'] ?? 0; ?></h3>
                        <p>Delayed</p>
                    </div>
                </div>
            </div>
            
            <!-- Team Member Stats (Open/Closed Items) -->
            <div class="dashboard-card" style="margin-top: 30px;">
                <div class="card-header">
                    <h2><i class="fas fa-users"></i> Team Member Activity</h2>
                </div>
                <div class="card-body">
                    <div class="team-stats-grid">
                        <?php foreach ($users as $user): 
                            $completionRate = $user['item_count'] > 0 ? round(($user['closed_count'] / $user['item_count']) * 100, 1) : 0;
                        ?>
                        <div class="team-member-stat">
                            <div class="member-header">
                                <div class="member-avatar" style="background-color: <?php echo $user['avatar_color']; ?>">
                                    <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                </div>
                                <div class="member-info">
                                    <h4><?php echo htmlspecialchars($user['name']); ?></h4>
                                    <p><?php echo $user['item_count']; ?> total items</p>
                                </div>
                            </div>
                            <div class="member-stats">
                                <div class="stat-item">
                                    <span class="stat-label">Open Items</span>
                                    <span class="stat-value open"><?php echo $user['open_count']; ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label">Closed Items</span>
                                    <span class="stat-value closed"><?php echo $user['closed_count']; ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label">On Time</span>
                                    <span class="stat-value ontime"><?php echo $user['ontime_count']; ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label">Delayed</span>
                                    <span class="stat-value delayed"><?php echo $user['delayed_count']; ?></span>
                                </div>
                            </div>
                            <div class="completion-rate">
                                <span class="rate-label">Completion Rate</span>
                                <div class="rate-bar">
                                    <div class="rate-fill" style="width: <?php echo $completionRate; ?>%"></div>
                                </div>
                                <span class="rate-value"><?php echo $completionRate; ?>%</span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <style>
                        .team-stats-grid {
                            display: grid;
                            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
                            gap: 20px;
                        }
                        
                        .team-member-stat {
                            background: #f8f9fa;
                            border-radius: 10px;
                            padding: 20px;
                            border-left: 4px solid #4b6cb7;
                        }
                        
                        .member-header {
                            display: flex;
                            align-items: center;
                            gap: 15px;
                            margin-bottom: 15px;
                            padding-bottom: 15px;
                            border-bottom: 1px solid #dee2e6;
                        }
                        
                        .member-avatar {
                            width: 50px;
                            height: 50px;
                            border-radius: 50%;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            color: white;
                            font-weight: 600;
                            font-size: 1.2rem;
                        }
                        
                        .member-info h4 {
                            margin: 0;
                            color: #2c3e50;
                        }
                        
                        .member-info p {
                            margin: 5px 0 0 0;
                            color: #6c757d;
                            font-size: 0.9rem;
                        }
                        
                        .member-stats {
                            display: grid;
                            grid-template-columns: repeat(2, 1fr);
                            gap: 10px;
                            margin-bottom: 15px;
                        }
                        
                        .stat-item {
                            background: white;
                            padding: 10px;
                            border-radius: 6px;
                            text-align: center;
                        }
                        
                        .stat-label {
                            display: block;
                            font-size: 0.8rem;
                            color: #6c757d;
                            margin-bottom: 5px;
                        }
                        
                        .stat-value {
                            font-weight: 600;
                            font-size: 1.2rem;
                        }
                        
                        .stat-value.open {
                            color: #3498db;
                        }
                        
                        .stat-value.closed {
                            color: #27ae60;
                        }
                        
                        .stat-value.ontime {
                            color: #27ae60;
                        }
                        
                        .stat-value.delayed {
                            color: #e74c3c;
                        }
                        
                        .completion-rate {
                            display: flex;
                            align-items: center;
                            gap: 15px;
                            padding-top: 15px;
                            border-top: 1px solid #dee2e6;
                        }
                        
                        .rate-label {
                            font-size: 0.9rem;
                            color: #6c757d;
                            min-width: 120px;
                        }
                        
                        .rate-bar {
                            flex: 1;
                            height: 8px;
                            background-color: #e0e0e0;
                            border-radius: 4px;
                            overflow: hidden;
                        }
                        
                        .rate-fill {
                            height: 100%;
                            background: linear-gradient(to right, #4b6cb7, #182848);
                            border-radius: 4px;
                        }
                        
                        .rate-value {
                            font-weight: 600;
                            color: #4b6cb7;
                            min-width: 50px;
                            text-align: right;
                        }
                    </style>
                </div>
            </div>
            
            <!-- Recent Activities -->
            <div class="dashboard-card" style="margin-top: 30px;">
                <div class="card-header">
                    <h2><i class="fas fa-history"></i> Recent Activities</h2>
                </div>
                <div class="card-body">
                    <div class="activity-list">
                        <?php foreach ($recentItems as $item): 
                            $statusClass = '';
                            if ($item['progress'] === 'Open (on time)') $statusClass = 'open-ontime';
                            if ($item['progress'] === 'Open (delay)') $statusClass = 'open-delay';
                            if ($item['progress'] === 'Closed') $statusClass = 'closed';
                        ?>
                        <div class="activity-item">
                            <div class="activity-icon">
                                <i class="fas fa-tasks"></i>
                            </div>
                            <div class="activity-content">
                                <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                                <p>Assigned to: <?php echo htmlspecialchars($item['assigned_name']); ?></p>
                                <div class="activity-meta">
                                    <span class="item-number"><?php echo $item['item_number']; ?></span>
                                    <span class="due-date">Due: <?php echo $item['due_date'] ? date('M d, Y', strtotime($item['due_date'])) : 'Not set'; ?></span>
                                </div>
                            </div>
                            <div class="activity-status">
                                <span class="status-badge <?php echo $statusClass; ?>"><?php echo $item['progress']; ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <!-- Quick Action Cards -->
            <div class="quick-actions">
                <a href="pages/list.php?action=add" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-plus-circle"></i>
                    </div>
                    <h3>Add New Item</h3>
                    <p>Create a new activity item</p>
                </a>
                
                <a href="pages/kanban.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-columns"></i>
                    </div>
                    <h3>Kanban Board</h3>
                    <p>Visualize your workflow</p>
                </a>
                
                <a href="pages/calendar.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <h3>Calendar View</h3>
                    <p>See deadlines at a glance</p>
                </a>
                
                <a href="pages/overview.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-chart-pie"></i>
                    </div>
                    <h3>Full Report</h3>
                    <p>Detailed analytics</p>
                </a>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <!-- Quick Add Modal -->
    <div id="quickAddModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Quick Add Item</h2>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <form id="quickAddForm">
                    <div class="form-group">
                        <label for="quickTitle">Title *</label>
                        <input type="text" id="quickTitle" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="quickAssigned">Assigned To</label>
                        <select id="quickAssigned" class="form-control">
                            <option value="">Select team member</option>
                            <?php foreach ($users as $user): ?>
                            <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="quickDueDate">Due Date</label>
                        <input type="date" id="quickDueDate" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="quickLevel">Priority Level</label>
                        <select id="quickLevel" class="form-control">
                            <option value="level1">Level 1 (Low)</option>
                            <option value="level2">Level 2 (Medium)</option>
                            <option value="level3">Level 3 (High)</option>
                            <option value="level4">Level 4 (Critical)</option>
                        </select>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary modal-close">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Item</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="js/script.js"></script>
    <script>
        // Quick add modal functionality
        document.addEventListener('DOMContentLoaded', function() {
            const quickAddForm = document.getElementById('quickAddForm');
            if (quickAddForm) {
                quickAddForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    const formData = new FormData();
                    formData.append('title', document.getElementById('quickTitle').value);
                    formData.append('assigned_to', document.getElementById('quickAssigned').value);
                    formData.append('due_date', document.getElementById('quickDueDate').value);
                    formData.append('level', document.getElementById('quickLevel').value);
                    formData.append('action', 'quick_add');
                    
                    fetch('api/add_item.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showNotification('Item added successfully!', 'success');
                            closeModal(document.getElementById('quickAddModal'));
                            quickAddForm.reset();
                            // Reload page after 1 second to show new item
                            setTimeout(() => location.reload(), 1000);
                        } else {
                            showNotification('Error: ' + data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showNotification('Error adding item', 'error');
                    });
                });
            }
        });
        
        function openQuickAddModal() {
            openModal('quickAddModal');
        }
        
        // Show notification function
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
                    <p>${message}</p>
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
        
        // Open modal function
        function openModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            }
        }
        
        // Close modal function
        function closeModal(modal) {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    </script>
</body>
</html>