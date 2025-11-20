/**
 * SP Hostel Management System
 * Authentication Pages JavaScript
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
    
    // Initialize password toggle functionality
    initPasswordToggle();
    
    // Initialize password strength meter
    initPasswordStrength();
    
    // Initialize form validation
    initFormValidation();
    
    // Add animation to alerts
    initAlerts();
});

/**
 * Toggle password visibility
 */
function initPasswordToggle() {
    const toggleButtons = document.querySelectorAll('.toggle-password');
    
    toggleButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');
            const passwordInput = document.querySelector(targetId);
            
            // Toggle the type attribute
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            // Toggle the icon
            const icon = this.querySelector('i');
            icon.classList.toggle('fa-eye');
            icon.classList.toggle('fa-eye-slash');
        });
    });
}

/**
 * Password strength meter
 */
/**
 * Password strength meter - only for register page
 */
function initPasswordStrength() {
    // Only initialize on register page
    if (!document.body.classList.contains('register-page')) {
        return;
    }

    const passwordInput = document.getElementById('password');
    if (!passwordInput) return;
    
    // Add password strength container after password input
    const strengthContainer = document.createElement('div');
    strengthContainer.innerHTML = `
        <div class="password-strength"></div>
        <div class="strength-text"></div>
    `;
    
    // Find the parent .input-group and append the strength container
    const inputGroup = passwordInput.closest('.input-group');
    if (inputGroup) {
        inputGroup.appendChild(strengthContainer);
    }
    
    // Add event listener to password input
    passwordInput.addEventListener('input', function() {
        const password = this.value;
        const strengthBar = document.querySelector('.password-strength');
        const strengthText = document.querySelector('.strength-text');
        
        // Check password strength
        const strength = checkPasswordStrength(password);
        
        // Remove all classes
        strengthBar.classList.remove('weak', 'medium', 'strong');
        strengthText.classList.remove('weak', 'medium', 'strong');
        
        if (password.length === 0) {
            strengthBar.style.display = 'none';
            strengthText.style.display = 'none';
        } else {
            strengthBar.style.display = 'block';
            strengthText.style.display = 'block';
            
            // Add appropriate class based on strength
            if (strength === 'weak') {
                strengthBar.classList.add('weak');
                strengthText.classList.add('weak');
                strengthText.textContent = 'Weak password';
            } else if (strength === 'medium') {
                strengthBar.classList.add('medium');
                strengthText.classList.add('medium');
                strengthText.textContent = 'Medium password';
            } else {
                strengthBar.classList.add('strong');
                strengthText.classList.add('strong');
                strengthText.textContent = 'Strong password';
            }
        }
    });
}



function checkPasswordStrength(password) {
    // Password criteria
    const hasUpperCase = /[A-Z]/.test(password);
    const hasLowerCase = /[a-z]/.test(password);
    const hasNumbers = /\d/.test(password);
    const hasSpecialChars = /[!@#$%^&*(),.?":{}|<>]/.test(password);
    
    // Calculate score
    let score = 0;
    if (password.length >= 8) score++;
    if (password.length >= 12) score++;
    if (hasUpperCase) score++;
    if (hasLowerCase) score++;
    if (hasNumbers) score++;
    if (hasSpecialChars) score++;
    
    // Determine strength
    if (score < 3) {
        return 'weak';
    } else if (score < 5) {
        return 'medium';
    } else {
        return 'strong';
    }
}

/**
 * Initialize form validation
 */
function initFormValidation() {
    const registerForm = document.getElementById('register-form');
    if (registerForm) {
        registerForm.addEventListener('submit', function(event) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                event.preventDefault();
                
                // Create alert message
                const alertContainer = document.createElement('div');
                alertContainer.className = 'form-alert form-alert-danger';
                alertContainer.textContent = 'Passwords do not match!';
                
                // Add alert to form
                const formHeader = document.querySelector('.auth-form-header');
                formHeader.insertAdjacentElement('afterend', alertContainer);
                
                // Add shake animation
                alertContainer.classList.add('shake');
                
                // Remove alert after 5 seconds
                setTimeout(() => {
                    alertContainer.remove();
                }, 5000);
            }
        });
    }
}

/**
 * Initialize alert animations
 */
function initAlerts() {
    const alerts = document.querySelectorAll('.alert, .form-alert');
    
    alerts.forEach(alert => {
        // Add close button
        const closeButton = document.createElement('button');
        closeButton.innerHTML = '&times;';
        closeButton.className = 'alert-close';
        closeButton.style.position = 'absolute';
        closeButton.style.right = '10px';
        closeButton.style.top = '10px';
        closeButton.style.background = 'none';
        closeButton.style.border = 'none';
        closeButton.style.cursor = 'pointer';
        closeButton.style.fontSize = '1.2rem';
        
        alert.appendChild(closeButton);
        
        // Add event listener to close button
        closeButton.addEventListener('click', function() {
            alert.style.opacity = '0';
            setTimeout(() => {
                alert.remove();
            }, 300);
        });
        
        // Auto-remove alerts after 5 seconds
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => {
                alert.remove();
            }, 300);
        }, 5000);
    });
}

/**
 * Add floating label effect for inputs
 */
function initFloatingLabels() {
    const inputs = document.querySelectorAll('.input-field');
    
    inputs.forEach(input => {
        // Check if input has value on load
        if (input.value !== '') {
            input.classList.add('has-value');
        }
        
        // Add event listeners
        input.addEventListener('focus', function() {
            this.parentElement.classList.add('focused');
        });
        
        input.addEventListener('blur', function() {
            this.parentElement.classList.remove('focused');
            if (this.value !== '') {
                this.classList.add('has-value');
            } else {
                this.classList.remove('has-value');
            }
        });
    });
} 

