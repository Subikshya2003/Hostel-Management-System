/**
 * SP Hostel Management System
 * Rules Page JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
    // Menu Toggle for Mobile Navigation
    const menuToggle = document.querySelector('.menu-toggle');
    const navLinks = document.querySelector('.nav-links');
    
    if (menuToggle) {
        menuToggle.addEventListener('click', function() {
            navLinks.classList.toggle('active');
            this.classList.toggle('active');
        });
    }
    
    // Close menu when clicking outside
    document.addEventListener('click', function(event) {
        if (!event.target.closest('.nav-links') && !event.target.closest('.menu-toggle') && navLinks.classList.contains('active')) {
            navLinks.classList.remove('active');
            menuToggle.classList.remove('active');
        }
    });
    
    // Initialize rules navigation
    initRulesNav();
    
    // Initialize acknowledgement button
    initAcknowledgementButton();
    
    // Make navigation sticky on scroll
    initStickyNav();
    
    // Update copyright year
    updateCopyrightYear();
});

/**
 * Initialize rules navigation
 */
function initRulesNav() {
    const navItems = document.querySelectorAll('.rules-nav-item');
    const ruleCategories = document.querySelectorAll('.rules-category');
    
    navItems.forEach(item => {
        item.addEventListener('click', function() {
            // Get target category
            const targetId = this.getAttribute('data-target');
            
            // Remove active class from all items
            navItems.forEach(navItem => {
                navItem.classList.remove('active');
            });
            
            // Add active class to current item
            this.classList.add('active');
            
            // Hide all categories
            ruleCategories.forEach(category => {
                category.classList.remove('active');
            });
            
            // Show target category
            document.getElementById(targetId).classList.add('active');
            
            // Scroll to content
            document.querySelector('.rules-content-section').scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        });
    });
}

/**
 * Initialize acknowledgement button
 */
function initAcknowledgementButton() {
    const acknowledgeBtn = document.getElementById('acknowledge-btn');
    const successMessage = document.querySelector('.acknowledgement-success');
    
    if (acknowledgeBtn) {
        acknowledgeBtn.addEventListener('click', function() {
            // In a real application, you would send an AJAX request to save this acknowledgement
            // For now, we'll just show the success message
            
            // Add loading state to button
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            this.disabled = true;
            
            // Simulate server request
            setTimeout(() => {
                // Hide button and show success message
                this.style.display = 'none';
                successMessage.style.display = 'block';
                
                // Store acknowledgement in localStorage for this demo
                localStorage.setItem('rulesAcknowledged', 'true');
            }, 1500);
        });
        
        // Check if already acknowledged
        if (localStorage.getItem('rulesAcknowledged') === 'true') {
            acknowledgeBtn.style.display = 'none';
            successMessage.style.display = 'block';
        }
    }
}

/**
 * Make navigation sticky on scroll
 */
function initStickyNav() {
    const navSection = document.querySelector('.rules-nav-section');
    
    if (navSection) {
        const navOffset = navSection.offsetTop;
        
        window.addEventListener('scroll', function() {
            if (window.pageYOffset >= navOffset) {
                navSection.classList.add('sticky');
                document.body.style.paddingTop = navSection.offsetHeight + 'px';
            } else {
                navSection.classList.remove('sticky');
                document.body.style.paddingTop = 0;
            }
        });
    }
}

/**
 * Update copyright year
 */
function updateCopyrightYear() {
    const yearElement = document.querySelector('.current-year');
    if (yearElement) {
        yearElement.textContent = new Date().getFullYear();
    }
} 