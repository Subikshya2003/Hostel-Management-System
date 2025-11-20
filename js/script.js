// Global JavaScript functionality for the Hostel Management System

document.addEventListener('DOMContentLoaded', function() {
    // Toggle password visibility
    const toggleButtons = document.querySelectorAll('.toggle-password');
    if (toggleButtons.length > 0) {
        toggleButtons.forEach(button => {
            button.addEventListener('click', function() {
                const targetId = this.getAttribute('data-target');
                const passwordInput = document.querySelector(targetId);
                
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    this.innerHTML = '<i class="fas fa-eye-slash"></i>';
                } else {
                    passwordInput.type = 'password';
                    this.innerHTML = '<i class="fas fa-eye"></i>';
                }
            });
        });
    }
    
    // Confirmation dialogs for delete actions
    const confirmLinks = document.querySelectorAll('a[data-confirm]');
    if (confirmLinks.length > 0) {
        confirmLinks.forEach(link => {
            link.addEventListener('click', function(event) {
                const message = this.getAttribute('data-confirm');
                if (!confirm(message)) {
                    event.preventDefault();
                }
            });
        });
    }
    
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    if (alerts.length > 0) {
        setTimeout(() => {
            alerts.forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => {
                    alert.style.display = 'none';
                }, 500);
            });
        }, 5000);
    }
    
    // Filter tables based on input
    const tableFilter = document.getElementById('table-filter');
    if (tableFilter) {
        tableFilter.addEventListener('input', function() {
            const filterValue = this.value.toLowerCase();
            const table = document.querySelector('table');
            const rows = table.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(filterValue)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    }
    
    // Room filter in room management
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
    
    // Form validation for required fields
    const forms = document.querySelectorAll('form');
    if (forms.length > 0) {
        forms.forEach(form => {
            form.addEventListener('submit', function(event) {
                const requiredFields = form.querySelectorAll('[required]');
                let isValid = true;
                
                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        isValid = false;
                        field.classList.add('is-invalid');
                    } else {
                        field.classList.remove('is-invalid');
                    }
                });
                
                if (!isValid) {
                    event.preventDefault();
                    alert('Please fill in all required fields.');
                }
            });
        });
    }
    
    // Date inputs - set min date to today for future dates
    const futureDateInputs = document.querySelectorAll('input[type="date"][data-future-only="true"]');
    if (futureDateInputs.length > 0) {
        const today = new Date().toISOString().split('T')[0];
        futureDateInputs.forEach(input => {
            input.setAttribute('min', today);
        });
    }
    
    // Add CSS class to highlight current navigation item
    const currentPage = window.location.pathname.split('/').pop();
    const navLinks = document.querySelectorAll('.nav-links a');
    
    navLinks.forEach(link => {
        const href = link.getAttribute('href');
        if (href.includes(currentPage)) {
            link.classList.add('active');
        }
    });

    // Initialize print receipt button if it exists
    const printButton = document.getElementById('print-receipt');
    if (printButton) {
        printButton.addEventListener('click', printReceipt);
    }
    
    // Search functionality
    const searchInput = document.getElementById('search-input');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const searchableItems = document.querySelectorAll('[data-searchable]');
            
            searchableItems.forEach(item => {
                const searchableText = item.textContent.toLowerCase();
                
                if (searchableText.includes(searchTerm)) {
                    item.style.display = '';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    }
    
    // Date picker initialization (if needed)
    const datePickers = document.querySelectorAll('.date-picker');
    if (datePickers.length > 0) {
        datePickers.forEach(picker => {
            picker.type = 'date';
        });
    }
    
    // Initialize any charts for dashboard
    const occupancyChartCanvas = document.getElementById('occupancy-chart');
    if (occupancyChartCanvas) {
        // Implement chart functionality if needed
        // Note: This would require a charting library like Chart.js
        console.log('Charts would be initialized here if a chart library is included');
    }

    // Menu Toggle for Mobile Navigation
    const menuToggle = document.querySelector('.menu-toggle');
    const navLinksMobile = document.querySelector('.nav-links');
    
    if (menuToggle) {
        menuToggle.addEventListener('click', function() {
            navLinksMobile.classList.toggle('active');
            this.classList.toggle('active');
        });
    }
    
    // Close menu when clicking outside
    document.addEventListener('click', function(event) {
        if (!event.target.closest('.nav-links') && !event.target.closest('.menu-toggle') && navLinksMobile.classList.contains('active')) {
            navLinksMobile.classList.remove('active');
            menuToggle.classList.remove('active');
        }
    });
});

// Function to calculate and display payment details
function calculatePayment(amount, dueDate) {
    const amountElement = document.getElementById('payment-amount');
    const dueDateElement = document.getElementById('payment-due-date');
    const totalElement = document.getElementById('payment-total');
    
    if (amountElement && dueDateElement && totalElement) {
        const today = new Date();
        const due = new Date(dueDate);
        const diffTime = due - today;
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
        
        let lateFee = 0;
        if (diffDays < 0) {
            lateFee = Math.abs(diffDays) * 50; // ₹50 per day late fee
        }
        
        const total = parseFloat(amount) + lateFee;
        
        dueDateElement.textContent = dueDate;
        amountElement.textContent = '₹' + parseFloat(amount).toFixed(2);
        totalElement.textContent = '₹' + total.toFixed(2);
        
        if (lateFee > 0) {
            document.getElementById('late-fee-container').style.display = 'block';
            document.getElementById('late-fee').textContent = '₹' + lateFee.toFixed(2);
        } else {
            document.getElementById('late-fee-container').style.display = 'none';
        }
    }
}

// Print function for receipts
function printReceipt() {
    const printContents = document.getElementById('receipt-container').innerHTML;
    const originalContents = document.body.innerHTML;
    
    document.body.innerHTML = printContents;
    window.print();
    document.body.innerHTML = originalContents;
    
    // Reattach event listeners after printing
    document.addEventListener('DOMContentLoaded', function() {
        const printButton = document.getElementById('print-receipt');
        if (printButton) {
            printButton.addEventListener('click', printReceipt);
        }
    });
}

// Mobile menu toggle
function toggleMobileMenu() {
    const navLinks = document.querySelector('.nav-links');
    navLinks.classList.toggle('show');
}

// Dynamic form fields
function addFormField(containerId, templateId) {
    const container = document.getElementById(containerId);
    const template = document.getElementById(templateId);
    
    if (container && template) {
        const clone = template.content.cloneNode(true);
        container.appendChild(clone);
        
        // Update any indices or IDs if needed
        const newIndex = container.children.length - 1;
        const newField = container.lastElementChild;
        
        const inputs = newField.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            const oldName = input.getAttribute('name');
            if (oldName) {
                input.setAttribute('name', oldName.replace(/\[\d+\]/, `[${newIndex}]`));
            }
        });
    }
}

function removeFormField(button) {
    const fieldContainer = button.closest('.form-field');
    if (fieldContainer) {
        fieldContainer.remove();
    }
} 