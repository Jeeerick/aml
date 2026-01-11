<?php
// Get current page for active state
$current_page = basename($_SERVER['PHP_SELF']);
?>
<header class="header">
    <div class="header-left">
        <div class="logo">
            <div class="logo-icon">
                <i class="fas fa-tasks"></i>
            </div>
            <div class="logo-text">
                <h1>AML</h1>
                <p>Activity Management List</p>
            </div>
        </div>
    </div>
    
    <div class="header-center">
        <nav class="navbar">
            <ul>
                <li><a href="http://localhost/aml/index.php" class="<?php echo ($current_page == 'index.php') ? 'active' : ''; ?>"><i class="fas fa-home"></i> Home</a></li>
                <li><a href="overview.php" class="<?php echo ($current_page == 'overview.php') ? 'active' : ''; ?>"><i class="fas fa-chart-bar"></i> Overview</a></li>
                <li><a href="list.php" class="<?php echo ($current_page == 'list.php') ? 'active' : ''; ?>"><i class="fas fa-list"></i> List</a></li>
                <li><a href="kanban.php" class="<?php echo ($current_page == 'kanban.php') ? 'active' : ''; ?>"><i class="fas fa-columns"></i> Kanban</a></li>
                <li><a href="calendar.php" class="<?php echo ($current_page == 'calendar.php') ? 'active' : ''; ?>"><i class="fas fa-calendar-alt"></i> Calendar</a></li>
            </ul>
        </nav>
    </div>
    
    <div class="header-right">
        <div class="header-actions">
            <button class="btn btn-primary btn-sm" onclick="openQuickAddModal()">
                <i class="fas fa-plus"></i> Quick Add
            </button>
        </div>
        <div class="user-profile">
            <div class="user-avatar">
                <i class="fas fa-user-circle"></i>
            </div>
            <div class="user-info">
                <span class="user-name">Team Administrator</span>
                <span class="user-role">Admin</span>
            </div>
        </div>
    </div>
</header>