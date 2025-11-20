/**
 * SP Hostel Management System
 * Modern UI JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
    // Mobile navigation toggle
    const menuToggle = document.querySelector('.menu-toggle');
    const navLinks = document.querySelector('.nav-links');
    
    if (menuToggle) {
        menuToggle.addEventListener('click', function() {
            navLinks.classList.toggle('active');
        });
    }
    
    // Add fade-in animation to main content
    const mainContent = document.querySelector('.container');
    if (mainContent) {
        mainContent.classList.add('fade-in');
    }
    
    // Initialize tooltips
    initTooltips();
    
    // Confirm before delete actions
    initDeleteConfirmations();
    
    // Room filter functionality
    initRoomFilter();
    
    // Initialize image previews for uploads
    initImagePreviews();
    
    // Form validation
    initFormValidation();
    
    // Enhance tables with sorting and searching
    enhanceTables();
});

/**
 * Initialize tooltips on elements with data-tooltip attribute
 */
function initTooltips() {
    const tooltipElements = document.querySelectorAll('[data-tooltip]');
    
    tooltipElements.forEach(element => {
        element.addEventListener('mouseenter', function(e) {
            const tooltipText = this.getAttribute('data-tooltip');
            
            const tooltip = document.createElement('div');
            tooltip.className = 'tooltip';
            tooltip.textContent = tooltipText;
            
            document.body.appendChild(tooltip);
            
            const rect = this.getBoundingClientRect();
            const tooltipHeight = tooltip.offsetHeight;
            
            tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
            tooltip.style.top = rect.top - tooltipHeight - 10 + window.scrollY + 'px';
            
            setTimeout(() => {
                tooltip.classList.add('show');
            }, 10);
            
            this.addEventListener('mouseleave', function() {
                tooltip.classList.remove('show');
                setTimeout(() => {
                    document.body.removeChild(tooltip);
                }, 200);
            }, { once: true });
        });
    });
}

/**
 * Initialize delete confirmations
 */
function initDeleteConfirmations() {
    const deleteButtons = document.querySelectorAll('[data-confirm]');
    
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            const confirmMessage = this.getAttribute('data-confirm');
            if (!confirm(confirmMessage)) {
                e.preventDefault();
            }
        });
    });
}

/**
 * Initialize room filter
 */
function initRoomFilter() {
    const roomFilter = document.getElementById('room-filter');
    
    if (roomFilter) {
        roomFilter.addEventListener('change', function() {
            const value = this.value;
            const rooms = document.querySelectorAll('.room-item');
            
            rooms.forEach(room => {
                const availability = room.getAttribute('data-availability');
                
                if (value === 'all' || availability === value) {
                    room.style.display = '';
                } else {
                    room.style.display = 'none';
                }
            });
        });
    }
}

/**
 * Initialize image previews for file uploads
 */
function initImagePreviews() {
    const imageInputs = document.querySelectorAll('input[type="file"][accept*="image"]');
    
    imageInputs.forEach(input => {
        input.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                const previewContainer = document.createElement('div');
                previewContainer.className = 'image-preview';
                
                // Remove any existing preview
                const existingPreview = this.parentNode.querySelector('.image-preview');
                if (existingPreview) {
                    existingPreview.remove();
                }
                
                reader.onload = function(e) {
                    previewContainer.innerHTML = `
                        <div class="preview-image-container">
                            <img src="${e.target.result}" alt="Preview" class="preview-image">
                        </div>
                        <p class="preview-filename">${file.name}</p>
                    `;
                };
                
                reader.readAsDataURL(file);
                this.parentNode.appendChild(previewContainer);
            }
        });
    });
}

/**
 * Form validation
 */
function initFormValidation() {
    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            let isValid = true;
            
            // Get all required fields
            const requiredFields = form.querySelectorAll('[required]');
            
            requiredFields.forEach(field => {
                // Reset validation state
                field.classList.remove('is-invalid');
                
                // Remove existing error message
                const existingError = field.parentNode.querySelector('.error-message');
                if (existingError) {
                    existingError.remove();
                }
                
                // Check if field is empty
                if (!field.value.trim()) {
                    isValid = false;
                    field.classList.add('is-invalid');
                    
                    // Create error message
                    const errorMsg = document.createElement('div');
                    errorMsg.className = 'error-message';
                    errorMsg.textContent = 'This field is required';
                    
                    // Insert error message after the field
                    field.parentNode.insertBefore(errorMsg, field.nextSibling);
                }
                
                // Validate email fields
                if (field.type === 'email' && field.value.trim()) {
                    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailRegex.test(field.value.trim())) {
                        isValid = false;
                        field.classList.add('is-invalid');
                        
                        const errorMsg = document.createElement('div');
                        errorMsg.className = 'error-message';
                        errorMsg.textContent = 'Please enter a valid email address';
                        
                        field.parentNode.insertBefore(errorMsg, field.nextSibling);
                    }
                }
            });
            
            if (!isValid) {
                e.preventDefault();
            }
        });
    });
}

/**
 * Enhance tables with sorting and searching
 */
function enhanceTables() {
    const tables = document.querySelectorAll('.table-container');
    
    tables.forEach(tableContainer => {
        const table = tableContainer.querySelector('table');
        
        if (table && table.querySelector('th')) {
            // Create search input
            const searchContainer = document.createElement('div');
            searchContainer.className = 'table-search';
            searchContainer.innerHTML = `
                <input type="text" class="form-control search-input" placeholder="Search...">
            `;
            
            tableContainer.insertBefore(searchContainer, table);
            
            const searchInput = searchContainer.querySelector('.search-input');
            
            searchInput.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                const rows = table.querySelectorAll('tbody tr');
                
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    if (text.includes(searchTerm)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
            
            // Make headers sortable
            const headers = table.querySelectorAll('th');
            
            headers.forEach((header, index) => {
                header.style.cursor = 'pointer';
                header.setAttribute('data-sortable', 'true');
                header.setAttribute('data-sort-direction', 'none');
                
                // Add sort indicator
                const sortIndicator = document.createElement('span');
                sortIndicator.className = 'sort-indicator';
                header.appendChild(sortIndicator);
                
                header.addEventListener('click', function() {
                    const direction = this.getAttribute('data-sort-direction');
                    const newDirection = direction === 'asc' ? 'desc' : 'asc';
                    
                    // Reset all headers
                    headers.forEach(h => {
                        h.setAttribute('data-sort-direction', 'none');
                        h.querySelector('.sort-indicator').textContent = '';
                    });
                    
                    // Set new direction and indicator on clicked header
                    this.setAttribute('data-sort-direction', newDirection);
                    this.querySelector('.sort-indicator').textContent = newDirection === 'asc' ? ' ↑' : ' ↓';
                    
                    // Sort the table
                    sortTable(table, index, newDirection);
                });
            });
        }
    });
}

/**
 * Sort table function
 */
function sortTable(table, columnIndex, direction) {
    const rows = Array.from(table.querySelectorAll('tbody tr'));
    const tbody = table.querySelector('tbody');
    
    rows.sort((a, b) => {
        const aValue = a.cells[columnIndex].textContent.trim();
        const bValue = b.cells[columnIndex].textContent.trim();
        
        // Check if values are numbers
        const aNum = parseFloat(aValue.replace(/[^0-9.-]+/g, ''));
        const bNum = parseFloat(bValue.replace(/[^0-9.-]+/g, ''));
        
        if (!isNaN(aNum) && !isNaN(bNum)) {
            return direction === 'asc' ? aNum - bNum : bNum - aNum;
        }
        
        // Sort as strings
        return direction === 'asc' 
            ? aValue.localeCompare(bValue) 
            : bValue.localeCompare(aValue);
    });
    
    // Remove all rows
    while (tbody.firstChild) {
        tbody.removeChild(tbody.firstChild);
    }
    
    // Add sorted rows
    rows.forEach(row => {
        tbody.appendChild(row);
    });
}

/**
 * Toggle Add Room Form
 */
function toggleAddRoomForm() {
    const formContainer = document.getElementById('room-form');
    if (formContainer) {
        formContainer.style.display = formContainer.style.display === 'none' ? 'block' : 'none';
    }
}

/**
 * Show notification
 */
function showNotification(message, type = 'success') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <div class="notification-icon">
            <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
        </div>
        <div class="notification-content">
            <p>${message}</p>
        </div>
        <button class="notification-close">&times;</button>
    `;
    
    document.body.appendChild(notification);
    
    // Show with animation
    setTimeout(() => {
        notification.classList.add('show');
    }, 10);
    
    // Auto hide after 5 seconds
    const hideTimeout = setTimeout(() => {
        hideNotification(notification);
    }, 5000);
    
    // Close button
    const closeButton = notification.querySelector('.notification-close');
    closeButton.addEventListener('click', () => {
        clearTimeout(hideTimeout);
        hideNotification(notification);
    });
}

/**
 * Hide notification
 */
function hideNotification(notification) {
    notification.classList.remove('show');
    
    // Remove after animation completes
    setTimeout(() => {
        if (notification.parentNode) {
            notification.parentNode.removeChild(notification);
        }
    }, 300);
}

// Export functions for global use
window.toggleAddRoomForm = toggleAddRoomForm;
window.showNotification = showNotification; 