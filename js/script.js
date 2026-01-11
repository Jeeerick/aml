// Global variables
let currentDraggedItem = null;

// Initialize application when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    initializeDatePickers();
    initializeModals();
    initializeTooltips();
    initializeFilters();
    setCurrentYear();
    
    // Initialize specific page functionality
    if (document.querySelector('.kanban-container')) {
        initializeKanbanDragDrop();
    }
    
    if (document.querySelector('#calendar')) {
        initializeCalendar();
    }
    
    // Initialize sortable tables if they exist
    if (document.querySelector('.data-table')) {
        initializeSortableTables();
    }
});

// Set current year in footer
function setCurrentYear() {
    const yearElements = document.querySelectorAll('#current-year');
    yearElements.forEach(el => {
        el.textContent = new Date().getFullYear();
    });
}

// Initialize date pickers
function initializeDatePickers() {
    const dateInputs = document.querySelectorAll('input[type="date"]');
    const today = new Date().toISOString().split('T')[0];
    
    dateInputs.forEach(input => {
        // Set min date to today for due dates
        if (input.id === 'due_date' || input.name === 'due_date') {
            input.min = today;
        }
        
        // Set max date to today for closed dates
        if (input.id === 'closed_date' || input.name === 'closed_date') {
            input.max = today;
        }
        
        // Format date for display
        if (input.value) {
            input.value = formatDateForInput(input.value);
        }
    });
}

// Format date for input field (YYYY-MM-DD)
function formatDateForInput(dateString) {
    if (!dateString) return '';
    
    const date = new Date(dateString);
    if (isNaN(date.getTime())) return dateString;
    
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    
    return `${year}-${month}-${day}`;
}

// Format date for display (MMM DD, YYYY)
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

// Initialize modals
function initializeModals() {
    const modals = document.querySelectorAll('.modal');
    const closeButtons = document.querySelectorAll('.modal-close, .btn-close-modal');
    
    // Close modal when clicking X or close button
    closeButtons.forEach(button => {
        button.addEventListener('click', function() {
            const modal = this.closest('.modal');
            if (modal) {
                closeModal(modal);
            }
        });
    });
    
    // Close modal when clicking outside
    modals.forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal(this);
            }
        });
    });
    
    // Escape key closes modal
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            modals.forEach(modal => {
                if (modal.style.display === 'flex') {
                    closeModal(modal);
                }
            });
        }
    });
    
    // Initialize all modal triggers
    document.querySelectorAll('[data-modal-target]').forEach(trigger => {
        trigger.addEventListener('click', function() {
            const modalId = this.getAttribute('data-modal-target');
            openModal(modalId);
        });
    });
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

// Initialize tooltips
function initializeTooltips() {
    // Create tooltip element
    const tooltip = document.createElement('div');
    tooltip.className = 'tooltip';
    document.body.appendChild(tooltip);
    
    // Add tooltip styles
    const tooltipStyles = document.createElement('style');
    tooltipStyles.textContent = `
        .tooltip {
            position: absolute;
            background: #333;
            color: white;
            padding: 8px 12px;
            border-radius: 4px;
            font-size: 0.85rem;
            z-index: 10000;
            pointer-events: none;
            opacity: 0;
            transition: opacity 0.2s;
            max-width: 300px;
            white-space: nowrap;
        }
        
        .tooltip.show {
            opacity: 1;
        }
        
        [data-tooltip] {
            position: relative;
        }
    `;
    document.head.appendChild(tooltipStyles);
    
    // Add tooltip events
    document.addEventListener('mouseover', function(e) {
        const target = e.target.closest('[data-tooltip]');
        if (target) {
            const text = target.getAttribute('data-tooltip');
            tooltip.textContent = text;
            tooltip.classList.add('show');
            
            const rect = target.getBoundingClientRect();
            tooltip.style.left = rect.left + (rect.width / 2) + 'px';
            tooltip.style.top = rect.top - tooltip.offsetHeight - 10 + 'px';
        }
    });
    
    document.addEventListener('mouseout', function() {
        tooltip.classList.remove('show');
    });
}

// Initialize filter controls
function initializeFilters() {
    const filterForm = document.getElementById('filterForm');
    if (filterForm) {
        filterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            applyFilters();
        });
        
        // Reset filters
        const resetBtn = document.getElementById('resetFilters');
        if (resetBtn) {
            resetBtn.addEventListener('click', function() {
                filterForm.reset();
                applyFilters();
            });
        }
    }
}

// Apply filters to table
function applyFilters() {
    const filters = {
        status: document.getElementById('filterStatus')?.value || '',
        assigned_to: document.getElementById('filterAssigned')?.value || '',
        level: document.getElementById('filterLevel')?.value || '',
        search: document.getElementById('filterSearch')?.value || ''
    };
    
    // In a real application, this would call an API to filter items
    // For now, we'll filter client-side if on list page
    if (window.location.pathname.includes('list.php')) {
        filterTableRows(filters);
    } else {
        // For other pages, redirect to list with filters
        const params = new URLSearchParams();
        Object.entries(filters).forEach(([key, value]) => {
            if (value) params.set(key, value);
        });
        
        if (params.toString()) {
            window.location.href = `pages/list.php?${params.toString()}`;
        } else {
            window.location.href = 'pages/list.php';
        }
    }
}

// Filter table rows client-side
function filterTableRows(filters) {
    const table = document.querySelector('.data-table tbody');
    if (!table) return;
    
    const rows = table.querySelectorAll('tr');
    let visibleCount = 0;
    
    rows.forEach(row => {
        let showRow = true;
        
        // Filter by status
        if (filters.status) {
            const status = row.querySelector('.status-badge')?.textContent || '';
            if (status !== filters.status) {
                showRow = false;
            }
        }
        
        // Filter by assigned to
        if (filters.assigned_to) {
            const assigned = row.cells[5]?.textContent || '';
            if (assigned.trim() !== filters.assigned_to.trim()) {
                showRow = false;
            }
        }
        
        // Filter by level
        if (filters.level) {
            const level = row.querySelector('.level-badge')?.textContent || '';
            if (level !== filters.level) {
                showRow = false;
            }
        }
        
        // Filter by search
        if (filters.search) {
            const searchText = filters.search.toLowerCase();
            let rowText = '';
            
            // Get text from all cells except actions
            Array.from(row.cells).slice(0, -1).forEach(cell => {
                rowText += cell.textContent.toLowerCase() + ' ';
            });
            
            if (!rowText.includes(searchText)) {
                showRow = false;
            }
        }
        
        // Show/hide row
        row.style.display = showRow ? '' : 'none';
        if (showRow) visibleCount++;
    });
    
    // Show empty state if no rows visible
    const emptyState = document.querySelector('.empty-state');
    if (emptyState) {
        emptyState.style.display = visibleCount === 0 ? 'block' : 'none';
    }
}

// Initialize Kanban drag and drop
function initializeKanbanDragDrop() {
    const kanbanItems = document.querySelectorAll('.kanban-item');
    const kanbanColumns = document.querySelectorAll('.kanban-column');
    
    // Make items draggable
    kanbanItems.forEach(item => {
        item.setAttribute('draggable', true);
        
        item.addEventListener('dragstart', function(e) {
            currentDraggedItem = this;
            this.classList.add('dragging');
            e.dataTransfer.setData('text/plain', this.getAttribute('data-item-id'));
            e.dataTransfer.effectAllowed = 'move';
        });
        
        item.addEventListener('dragend', function() {
            this.classList.remove('dragging');
            currentDraggedItem = null;
            
            // Remove drag-over class from all columns
            kanbanColumns.forEach(col => col.classList.remove('drag-over'));
        });
    });
    
    // Make columns drop targets
    kanbanColumns.forEach(column => {
        column.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.classList.add('drag-over');
            e.dataTransfer.dropEffect = 'move';
        });
        
        column.addEventListener('dragenter', function(e) {
            e.preventDefault();
        });
        
        column.addEventListener('dragleave', function() {
            this.classList.remove('drag-over');
        });
        
        column.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('drag-over');
            
            if (currentDraggedItem) {
                const progressStatus = this.getAttribute('data-progress');
                const itemId = currentDraggedItem.getAttribute('data-item-id');
                
                // Update progress in database via API
                updateItemProgress(itemId, progressStatus);
                
                // Move item visually
                this.querySelector('.kanban-items').appendChild(currentDraggedItem);
                
                // Update status badge
                updateStatusBadge(currentDraggedItem, progressStatus);
            }
        });
    });
}

// Update item progress via API
function updateItemProgress(itemId, progress) {
    const formData = new FormData();
    formData.append('item_id', itemId);
    formData.append('progress', progress);
    
    if (progress === 'Closed') {
        const closedDate = new Date().toISOString().split('T')[0];
        formData.append('closed_date', closedDate);
    }
    
    fetch('api/update_progress.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Item status updated successfully!', 'success');
            
            // Update closed date if applicable
            if (progress === 'Closed' && data.closed_date) {
                updateClosedDateInUI(itemId, data.closed_date);
            }
        } else {
            showNotification('Error updating status: ' + data.message, 'error');
            // Revert visual change on error
            location.reload();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error updating status', 'error');
        // Revert visual change on error
        location.reload();
    });
}

// Update status badge on kanban item
function updateStatusBadge(itemElement, progress) {
    const statusBadge = itemElement.querySelector('.kanban-item-status');
    if (statusBadge) {
        statusBadge.textContent = progress;
        statusBadge.className = 'status-badge';
        
        if (progress === 'Open (on time)') {
            statusBadge.classList.add('open-ontime');
        } else if (progress === 'Open (delay)') {
            statusBadge.classList.add('open-delay');
        } else if (progress === 'Closed') {
            statusBadge.classList.add('closed');
        }
    }
}

// Update closed date in UI
function updateClosedDateInUI(itemId, closedDate) {
    // Update in kanban view
    const kanbanItem = document.querySelector(`[data-item-id="${itemId}"] .kanban-item-date`);
    if (kanbanItem) {
        const dateParts = kanbanItem.textContent.split('•');
        if (dateParts.length > 1) {
            kanbanItem.textContent = `Closed: ${formatDateForDisplay(closedDate)} • ${dateParts[1]}`;
        }
    }
    
    // Update in table view
    const tableRow = document.querySelector(`tr[data-item-id="${itemId}"] td:nth-child(10)`);
    if (tableRow) {
        tableRow.textContent = formatDateForDisplay(closedDate);
    }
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

// Initialize calendar
function initializeCalendar() {
    const calendarEl = document.getElementById('calendar');
    if (!calendarEl) return;
    
    // Simple calendar implementation
    const today = new Date();
    const currentMonth = today.getMonth();
    const currentYear = today.getFullYear();
    
    updateCalendar(currentYear, currentMonth);
    
    // Navigation buttons
    const prevBtn = document.querySelector('.prev-month');
    const nextBtn = document.querySelector('.next-month');
    
    if (prevBtn) {
        prevBtn.addEventListener('click', () => {
            updateCalendar(currentYear, currentMonth - 1);
        });
    }
    
    if (nextBtn) {
        nextBtn.addEventListener('click', () => {
            updateCalendar(currentYear, currentMonth + 1);
        });
    }
}

// Update calendar display
function updateCalendar(year, month) {
    // This is a simplified version
    // In a real app, you would fetch events for this month
    const monthNames = ['January', 'February', 'March', 'April', 'May', 'June',
                       'July', 'August', 'September', 'October', 'November', 'December'];
    
    const monthYearEl = document.querySelector('.current-month');
    if (monthYearEl) {
        monthYearEl.textContent = `${monthNames[month]} ${year}`;
    }
}

// Export items to CSV
function exportToCSV() {
    const table = document.querySelector('.data-table');
    if (!table) return;
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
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
        
        csv.push(rowData.join(','));
    });
    
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    
    a.href = url;
    a.download = `aml-export-${new Date().toISOString().split('T')[0]}.csv`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
    
    showNotification('Data exported successfully!', 'success');
}

// Print current view
function printView() {
    window.print();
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
    
    fetch('api/delete_item.php', {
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

// Toggle item details
function toggleItemDetails(itemId) {
    const detailsRow = document.querySelector(`.item-details[data-item-id="${itemId}"]`);
    if (detailsRow) {
        detailsRow.style.display = detailsRow.style.display === 'none' ? 'table-row' : 'none';
    }
}

// Add weekly update for an item
function addWeeklyUpdate(itemId) {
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

// Submit weekly update form
document.addEventListener('DOMContentLoaded', function() {
    const weeklyUpdateForm = document.getElementById('weeklyUpdateForm');
    if (weeklyUpdateForm) {
        weeklyUpdateForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const itemId = this.dataset.itemId;
            const formData = new FormData(this);
            formData.append('item_id', itemId);
            
            fetch('api/add_update.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Weekly update added successfully!', 'success');
                    closeModal(document.getElementById('weeklyUpdateModal'));
                    this.reset();
                    
                    // Refresh updates list if on item details page
                    if (window.location.hash.includes('item-')) {
                        loadItemUpdates(itemId);
                    }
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

// Load item updates
function loadItemUpdates(itemId) {
    fetch(`api/get_updates.php?item_id=${itemId}`)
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
                    <span class="update-meta">Added by ${update.updated_by_name}</span>
                </div>
                <div class="update-content">
                    ${update.minutes_of_meeting.replace(/\n/g, '<br>')}
                </div>
            </div>
        `;
    });
    
    html += '</div>';
    container.innerHTML = html;
}

// Toggle view mode (list/kanban)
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
    
    // Update active button state
    document.querySelectorAll('.view-toggle').forEach(btn => {
        btn.classList.remove('active');
    });
    event.target.classList.add('active');
}

// Load preferred view mode
function loadPreferredView() {
    const preferredView = localStorage.getItem('preferredView') || 'list';
    toggleViewMode(preferredView);
}

// Generate item number
function generateItemNumber() {
    const prefix = 'AML';
    const year = new Date().getFullYear().toString().substr(-2);
    const month = (new Date().getMonth() + 1).toString().padStart(2, '0');
    const random = Math.floor(Math.random() * 1000).toString().padStart(3, '0');
    
    return `${prefix}-${year}${month}-${random}`;
}

// Add item to list (client-side)
function addItemToList(item) {
    const tableBody = document.querySelector('.data-table tbody');
    
    // Create row element
    const row = document.createElement('tr');
    row.setAttribute('data-item-id', item.id);
    
    // Format dates
    const createdDate = formatDateForDisplay(item.created_date);
    const dueDate = item.due_date ? formatDateForDisplay(item.due_date) : '-';
    const closedDate = item.closed_date ? formatDateForDisplay(item.closed_date) : '-';
    
    // Status badge
    let statusClass = 'open-ontime';
    if (item.progress === 'Open (delay)') statusClass = 'open-delay';
    if (item.progress === 'Closed') statusClass = 'closed';
    
    // Level badge
    let levelClass = 'level1';
    if (item.level === 'level2') levelClass = 'level2';
    if (item.level === 'level3') levelClass = 'level3';
    if (item.level === 'level4') levelClass = 'level4';
    
    // Build row HTML
    row.innerHTML = `
        <td>${item.item_number}</td>
        <td>${createdDate}</td>
        <td><strong>${item.title}</strong></td>
        <td>${item.description || '-'}</td>
        <td>${item.reason || '-'}</td>
        <td>${item.assigned_name || '-'}</td>
        <td><span class="level-badge ${levelClass}">${item.level}</span></td>
        <td><span class="status-badge ${statusClass}">${item.progress}</span></td>
        <td>${dueDate}</td>
        <td>${closedDate}</td>
        <td>${item.link ? '<a href="' + item.link + '" target="_blank">View</a>' : '-'}</td>
        <td class="action-cell">
            <div class="action-buttons">
                <button class="action-btn view" onclick="viewItem(${item.id})" data-tooltip="View Details">
                    <i class="fas fa-eye"></i>
                </button>
                <button class="action-btn edit" onclick="editItem(${item.id})" data-tooltip="Edit Item">
                    <i class="fas fa-edit"></i>
                </button>
                <button class="action-btn update" onclick="addWeeklyUpdate(${item.id})" data-tooltip="Add Weekly Update">
                    <i class="fas fa-calendar-plus"></i>
                </button>
                <button class="action-btn delete" onclick="confirmDelete(${item.id}, '${item.title.replace(/'/g, "\\'")}')" data-tooltip="Delete Item">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        </td>
    `;
    
    // Add to table
    if (tableBody) {
        tableBody.insertBefore(row, tableBody.firstChild);
    }
}

// View item details
function viewItem(itemId) {
    openModal('itemDetailsModal');
    
    // Load item details via API
    fetch(`api/get_item.php?id=${itemId}`)
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayItemDetails(data.item);
            loadItemUpdates(itemId);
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
    
    let html = `
        <div class="item-details-view">
            <div class="detail-section">
                <h3>${item.title}</h3>
                <p class="item-meta">
                    <span class="item-number">${item.item_number}</span>
                    <span class="item-created">Created: ${formatDateForDisplay(item.created_date)}</span>
                </p>
            </div>
            
            <div class="detail-grid">
                <div class="detail-item">
                    <label>Status</label>
                    <span class="status-badge ${item.progress === 'Open (on time)' ? 'open-ontime' : item.progress === 'Open (delay)' ? 'open-delay' : 'closed'}">
                        ${item.progress}
                    </span>
                </div>
                
                <div class="detail-item">
                    <label>Priority Level</label>
                    <span class="level-badge level${item.level.charAt(5)}">${item.level}</span>
                </div>
                
                <div class="detail-item">
                    <label>Assigned To</label>
                    <p>${item.assigned_name || 'Not assigned'}</p>
                </div>
                
                <div class="detail-item">
                    <label>Due Date</label>
                    <p>${item.due_date ? formatDateForDisplay(item.due_date) : 'Not set'}</p>
                </div>
                
                <div class="detail-item">
                    <label>Closed Date</label>
                    <p>${item.closed_date ? formatDateForDisplay(item.closed_date) : 'Not closed'}</p>
                </div>
            </div>
            
            <div class="detail-section">
                <label>Description</label>
                <p>${item.description || 'No description provided'}</p>
            </div>
            
            <div class="detail-section">
                <label>Reason</label>
                <p>${item.reason || 'No reason provided'}</p>
            </div>
            
            ${item.link ? `
            <div class="detail-section">
                <label>Link</label>
                <p><a href="${item.link}" target="_blank">${item.link}</a></p>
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
    openModal('editItemModal');
    
    // Load item data via API
    fetch(`api/get_item.php?id=${itemId}`)
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            populateEditForm(data.item);
        } else {
            showNotification('Error loading item data', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error loading item data', 'error');
    });
}

// Populate edit form with item data
function populateEditForm(item) {
    document.getElementById('editItemId').value = item.id;
    document.getElementById('editTitle').value = item.title;
    document.getElementById('editDescription').value = item.description || '';
    document.getElementById('editReason').value = item.reason || '';
    document.getElementById('editAssignedTo').value = item.assigned_to || '';
    document.getElementById('editLevel').value = item.level;
    document.getElementById('editProgress').value = item.progress;
    document.getElementById('editDueDate').value = item.due_date || '';
    document.getElementById('editLink').value = item.link || '';
    
    // Show closed date field if item is closed
    const closedDateGroup = document.getElementById('editClosedDateGroup');
    if (closedDateGroup) {
        closedDateGroup.style.display = item.progress === 'Closed' ? 'block' : 'none';
        if (item.closed_date) {
            document.getElementById('editClosedDate').value = item.closed_date;
        }
    }
    
    // Toggle closed date field based on progress
    const progressSelect = document.getElementById('editProgress');
    if (progressSelect) {
        progressSelect.addEventListener('change', function() {
            if (closedDateGroup) {
                closedDateGroup.style.display = this.value === 'Closed' ? 'block' : 'none';
            }
        });
    }
}

// Submit edit form
document.addEventListener('DOMContentLoaded', function() {
    const editItemForm = document.getElementById('editItemForm');
    if (editItemForm) {
        editItemForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('api/update_item.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Item updated successfully!', 'success');
                    closeModal(document.getElementById('editItemModal'));
                    
                    // Reload page to show updated data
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

// Search functionality
function performSearch() {
    const searchTerm = document.getElementById('searchInput')?.value.toLowerCase() || '';
    const searchableElements = document.querySelectorAll('.searchable');
    
    searchableElements.forEach(element => {
        const text = element.textContent.toLowerCase();
        element.closest('.searchable-container')?.style.display = 
            text.includes(searchTerm) ? '' : 'none';
    });
    
    // Also filter table if on list page
    if (window.location.pathname.includes('list.php')) {
        const filters = {
            search: searchTerm,
            status: document.getElementById('filterStatus')?.value || '',
            assigned_to: document.getElementById('filterAssigned')?.value || '',
            level: document.getElementById('filterLevel')?.value || ''
        };
        filterTableRows(filters);
    }
}

// Initialize search
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        // Perform search on input
        searchInput.addEventListener('input', performSearch);
        
        // Clear search
        const clearSearchBtn = document.getElementById('clearSearch');
        if (clearSearchBtn) {
            clearSearchBtn.addEventListener('click', function() {
                searchInput.value = '';
                performSearch();
            });
        }
    }
});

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

// Add missing API endpoint get_item.php
// This should be created in the api folder