/**
 * SP Hostel Management System
 * Contact Page JavaScript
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
    
    // Initialize FAQ accordions
    initFAQAccordions();
    
    // Initialize scroll to form functionality
    initScrollToForm();
    
    // Add form validation
    initFormValidation();
    
    // Update copyright year
    updateCopyrightYear();
});

/**
 * Initialize FAQ accordion functionality
 */
function initFAQAccordions() {
    const faqItems = document.querySelectorAll('.faq-item');
    
    faqItems.forEach(item => {
        const question = item.querySelector('.faq-question');
        
        question.addEventListener('click', function() {
            // Close all FAQ items
            faqItems.forEach(faqItem => {
                if (faqItem !== item) {
                    faqItem.classList.remove('active');
                }
            });
            
            // Toggle active class on current item
            item.classList.toggle('active');
        });
    });
}

/**
 * Initialize scroll to contact form
 */
function initScrollToForm() {
    const scrollToFormLinks = document.querySelectorAll('.scroll-to-form');
    
    scrollToFormLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            const formSection = document.querySelector('.contact-form-section');
            
            if (formSection) {
                // Calculate position to scroll to
                const formPosition = formSection.getBoundingClientRect().top + window.pageYOffset;
                
                // Scroll smoothly to form
                window.scrollTo({
                    top: formPosition - 100, // Offset to account for fixed header
                    behavior: 'smooth'
                });
                
                // Focus on first form input after scrolling
                setTimeout(() => {
                    const nameInput = document.getElementById('name');
                    if (nameInput) {
                        nameInput.focus();
                    }
                }, 800);
            }
        });
    });
}

/**
 * Initialize form validation
 */
function initFormValidation() {
    const contactForm = document.querySelector('.contact-form');
    
    if (contactForm) {
        contactForm.addEventListener('submit', function(e) {
            let hasError = false;
            
            // Get form inputs
            const nameInput = document.getElementById('name');
            const emailInput = document.getElementById('email');
            const messageInput = document.getElementById('message');
            
            // Validate name
            if (!nameInput.value.trim()) {
                highlightError(nameInput);
                hasError = true;
            } else {
                removeError(nameInput);
            }
            
            // Validate email
            if (!validateEmail(emailInput.value.trim())) {
                highlightError(emailInput);
                hasError = true;
            } else {
                removeError(emailInput);
            }
            
            // Validate message
            if (!messageInput.value.trim()) {
                highlightError(messageInput);
                hasError = true;
            } else {
                removeError(messageInput);
            }
            
            // If form has errors, prevent submission
            if (hasError) {
                e.preventDefault();
                
                // Scroll to first error
                const firstError = document.querySelector('.form-control.error');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstError.focus();
                }
            }
        });
        
        // Add input event listeners to clear errors on input
        const formInputs = contactForm.querySelectorAll('.form-control');
        formInputs.forEach(input => {
            input.addEventListener('input', function() {
                removeError(this);
            });
        });
    }
}

/**
 * Highlight error on form input
 * @param {HTMLElement} input 
 */
function highlightError(input) {
    input.classList.add('error');
    input.style.borderColor = 'var(--danger-color)';
    input.style.backgroundColor = 'rgba(231, 76, 60, 0.05)';
}

/**
 * Remove error highlight from form input
 * @param {HTMLElement} input 
 */
function removeError(input) {
    input.classList.remove('error');
    input.style.borderColor = '';
    input.style.backgroundColor = '';
}

/**
 * Validate email format
 * @param {string} email 
 * @returns {boolean}
 */
function validateEmail(email) {
    const re = /^(([^<>()[\]\\.,;:\s@"]+(\.[^<>()[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/;
    return re.test(String(email).toLowerCase());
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