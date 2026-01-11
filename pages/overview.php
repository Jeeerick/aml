<?php
require_once '../config/database.php';

// Get summary statistics
$statsStmt = $pdo->query("
    SELECT 
        COUNT(*) as total_items,
        SUM(CASE WHEN progress = 'Closed' THEN 1 ELSE 0 END) as closed_items,
        SUM(CASE WHEN progress LIKE 'Open%' THEN 1 ELSE 0 END) as open_items,
        SUM(CASE WHEN progress = 'Open (delay)' THEN 1 ELSE 0 END) as delayed_items,
        SUM(CASE WHEN progress = 'Open (on time)' THEN 1 ELSE 0 END) as ontime_items,
        AVG(CASE WHEN progress = 'Closed' AND due_date IS NOT NULL AND closed_date IS NOT NULL 
            THEN DATEDIFF(closed_date, due_date) ELSE NULL END) as avg_days_late
    FROM items
");
$stats = $statsStmt->fetch();

// Get items by member - FIXED SQL SYNTAX
$memberStmt = $pdo->query("
    SELECT u.id, u.name, u.avatar_color,
           COUNT(i.id) as total_assigned,
           SUM(CASE WHEN i.progress = 'Closed' THEN 1 ELSE 0 END) as closed,
           SUM(CASE WHEN i.progress = 'Open (on time)' THEN 1 ELSE 0 END) as ontime,
           SUM(CASE WHEN i.progress = 'Open (delay)' THEN 1 ELSE 0 END) as delayed,
           SUM(CASE WHEN i.due_date < CURDATE() AND i.progress LIKE 'Open%' THEN 1 ELSE 0 END) as overdue
    FROM users u
    LEFT JOIN items i ON u.id = i.assigned_to
    GROUP BY u.id, u.name, u.avatar_color
    ORDER BY total_assigned DESC
");
$members = $memberStmt->fetchAll();

// Get items by status
$statusStmt = $pdo->query("
    SELECT progress, COUNT(*) as count
    FROM items
    GROUP BY progress
    ORDER BY FIELD(progress, 'Open (on time)', 'Open (delay)', 'Closed')
");
$statusStats = $statusStmt->fetchAll();

// Get items by level
$levelStmt = $pdo->query("
    SELECT level, COUNT(*) as count
    FROM items
    GROUP BY level
    ORDER BY level
");
$levelStats = $levelStmt->fetchAll();

// Get recent weekly updates
$updatesStmt = $pdo->query("
    SELECT w.*, i.title as item_title, i.item_number, u.name as updated_by_name
    FROM weekly_updates w
    JOIN items i ON w.item_id = i.id
    JOIN users u ON w.updated_by = u.id
    ORDER BY w.update_date DESC, w.created_at DESC
    LIMIT 10
");
$recentUpdates = $updatesStmt->fetchAll();

// Calculate percentages
$closedPercentage = $stats['total_items'] > 0 ? round(($stats['closed_items'] / $stats['total_items']) * 100, 1) : 0;
$openPercentage = $stats['total_items'] > 0 ? round(($stats['open_items'] / $stats['total_items']) * 100, 1) : 0;
$ontimePercentage = $stats['open_items'] > 0 ? round(($stats['ontime_items'] / $stats['open_items']) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Overview - AML</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-chart-bar"></i> Dashboard Overview
            </h1>
            <div class="header-actions">
                <button class="btn btn-secondary" onclick="printView()">
                    <i class="fas fa-print"></i> Print Report
                </button>
                <button class="btn btn-primary" onclick="exportToCSV()">
                    <i class="fas fa-file-export"></i> Export Data
                </button>
            </div>
        </div>
        
        <!-- Summary Statistics -->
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
                    <small><?php echo $closedPercentage; ?>% of total</small>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #fff3e0;">
                    <i class="fas fa-clock" style="color: #f39c12;"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['open_items'] ?? 0; ?></h3>
                    <p>In Progress</p>
                    <small><?php echo $openPercentage; ?>% of total</small>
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
        
        <!-- Team Member Stats (Added open/closed counts) -->
        <div class="dashboard-card" style="margin-top: 30px;">
            <div class="card-header">
                <h2><i class="fas fa-users"></i> Team Member Statistics</h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Team Member</th>
                                <th>Total Assigned</th>
                                <th>Open Items</th>
                                <th>Closed Items</th>
                                <th>On Time</th>
                                <th>Delayed</th>
                                <th>Completion Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($members as $member): 
                                $openItems = $member['ontime'] + $member['delayed'];
                                $completionRate = $member['total_assigned'] > 0 ? round(($member['closed'] / $member['total_assigned']) * 100, 1) : 0;
                            ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <div class="member-avatar-small" style="background-color: <?php echo $member['avatar_color']; ?>">
                                            <?php echo strtoupper(substr($member['name'], 0, 1)); ?>
                                        </div>
                                        <?php echo htmlspecialchars($member['name']); ?>
                                    </div>
                                </td>
                                <td><?php echo $member['total_assigned']; ?></td>
                                <td><span class="open-count"><?php echo $openItems; ?></span></td>
                                <td><span class="closed-count"><?php echo $member['closed']; ?></span></td>
                                <td><span class="ontime-count"><?php echo $member['ontime']; ?></span></td>
                                <td><span class="delayed-count"><?php echo $member['delayed']; ?></span></td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <span><?php echo $completionRate; ?>%</span>
                                        <div style="flex: 1; height: 8px; background-color: #e0e0e0; border-radius: 4px; overflow: hidden;">
                                            <div style="height: 100%; width: <?php echo $completionRate; ?>%; background-color: <?php echo $completionRate >= 80 ? '#27ae60' : ($completionRate >= 50 ? '#f39c12' : '#e74c3c'); ?>;"></div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <style>
                    .member-avatar-small {
                        width: 30px;
                        height: 30px;
                        border-radius: 50%;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        color: white;
                        font-weight: 600;
                        font-size: 0.9rem;
                    }
                    
                    .open-count {
                        color: #3498db;
                        font-weight: 600;
                    }
                    
                    .closed-count {
                        color: #27ae60;
                        font-weight: 600;
                    }
                    
                    .ontime-count {
                        color: #3498db;
                        font-weight: 600;
                    }
                    
                    .delayed-count {
                        color: #f39c12;
                        font-weight: 600;
                    }
                </style>
            </div>
        </div>
        
        <!-- Charts and Graphs -->
        <div class="dashboard-grid">
            <div class="dashboard-card">
                <div class="card-header">
                    <h2><i class="fas fa-chart-pie"></i> Status Distribution</h2>
                </div>
                <div class="card-body">
                    <canvas id="statusChart" height="250"></canvas>
                </div>
            </div>
            
            <div class="dashboard-card">
                <div class="card-header">
                    <h2><i class="fas fa-chart-bar"></i> Priority Level Distribution</h2>
                </div>
                <div class="card-body">
                    <canvas id="levelChart" height="250"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Recent Weekly Updates -->
        <div class="dashboard-card" style="margin-top: 30px;">
            <div class="card-header">
                <h2><i class="fas fa-calendar-week"></i> Recent Weekly Updates (MOM)</h2>
            </div>
            <div class="card-body">
                <div class="updates-list">
                    <?php if (empty($recentUpdates)): ?>
                    <div class="empty-state" style="padding: 20px; text-align: center;">
                        <i class="fas fa-calendar-times empty-state-icon"></i>
                        <h3>No Weekly Updates Yet</h3>
                        <p>Weekly updates will appear here once added to items.</p>
                    </div>
                    <?php else: ?>
                        <?php foreach ($recentUpdates as $update): ?>
                        <div class="update-item">
                            <div class="update-header">
                                <div class="update-title">
                                    <strong><?php echo htmlspecialchars($update['item_title']); ?></strong>
                                    <span class="update-item-number"><?php echo $update['item_number']; ?></span>
                                </div>
                                <div class="update-meta">
                                    <span class="update-date">
                                        <i class="fas fa-calendar-alt"></i>
                                        <?php echo date('M d, Y', strtotime($update['update_date'])); ?>
                                    </span>
                                    <span class="update-author">
                                        <i class="fas fa-user"></i>
                                        <?php echo htmlspecialchars($update['updated_by_name']); ?>
                                    </span>
                                </div>
                            </div>
                            <div class="update-content">
                                <?php echo nl2br(htmlspecialchars($update['minutes_of_meeting'])); ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    
    <script>
        // Initialize charts
        document.addEventListener('DOMContentLoaded', function() {
            // Status Distribution Chart
            const statusCtx = document.getElementById('statusChart').getContext('2d');
            const statusChart = new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Open (On Time)', 'Open (Delayed)', 'Closed'],
                    datasets: [{
                        data: [
                            <?php echo $stats['ontime_items'] ?? 0; ?>,
                            <?php echo $stats['delayed_items'] ?? 0; ?>,
                            <?php echo $stats['closed_items'] ?? 0; ?>
                        ],
                        backgroundColor: [
                            '#27ae60',
                            '#e74c3c',
                            '#3498db'
                        ],
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 20,
                                usePointStyle: true
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.raw || 0;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = total > 0 ? Math.round((value / total) * 100) : 0;
                                    return `${label}: ${value} (${percentage}%)`;
                                }
                            }
                        }
                    }
                }
            });
            
            // Level Distribution Chart
            const levelCtx = document.getElementById('levelChart').getContext('2d');
            const levelChart = new Chart(levelCtx, {
                type: 'bar',
                data: {
                    labels: ['Level 1', 'Level 2', 'Level 3', 'Level 4'],
                    datasets: [{
                        label: 'Number of Items',
                        data: [
                            <?php echo $levelStats[0]['count'] ?? 0; ?>,
                            <?php echo $levelStats[1]['count'] ?? 0; ?>,
                            <?php echo $levelStats[2]['count'] ?? 0; ?>,
                            <?php echo $levelStats[3]['count'] ?? 0; ?>
                        ],
                        backgroundColor: [
                            'rgba(75, 108, 183, 0.7)',
                            'rgba(52, 152, 219, 0.7)',
                            'rgba(243, 156, 18, 0.7)',
                            'rgba(231, 76, 60, 0.7)'
                        ],
                        borderColor: [
                            'rgb(75, 108, 183)',
                            'rgb(52, 152, 219)',
                            'rgb(243, 156, 18)',
                            'rgb(231, 76, 60)'
                        ],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });
        });
        
        // Print view
        function printView() {
            window.print();
        }
        
        // Export to CSV
        function exportToCSV() {
            // Get all table data
            const tables = document.querySelectorAll('.data-table');
            let csvContent = "data:text/csv;charset=utf-8,";
            
            tables.forEach((table, tableIndex) => {
                const rows = table.querySelectorAll('tr');
                const tableData = [];
                
                rows.forEach(row => {
                    const rowData = [];
                    const cells = row.querySelectorAll('th, td');
                    
                    cells.forEach(cell => {
                        // Skip action buttons
                        if (!cell.classList.contains('action-cell')) {
                            let text = cell.textContent.trim();
                            // Escape quotes and wrap in quotes if contains comma
                            if (text.includes(',') || text.includes('"') || text.includes('\n')) {
                                text = '"' + text.replace(/"/g, '""') + '"';
                            }
                            rowData.push(text);
                        }
                    });
                    
                    if (rowData.length > 0) {
                        tableData.push(rowData.join(','));
                    }
                });
                
                if (tableData.length > 0) {
                    if (tableIndex > 0) {
                        csvContent += "\n\n";
                    }
                    csvContent += tableData.join("\n");
                }
            });
            
            const encodedUri = encodeURI(csvContent);
            const link = document.createElement("a");
            link.setAttribute("href", encodedUri);
            link.setAttribute("download", `aml-overview-${new Date().toISOString().split('T')[0]}.csv`);
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            showNotification('Overview data exported successfully!', 'success');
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
    </script>
    <script src="../js/script.js"></script>
</body>
</html>