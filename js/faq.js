/**
 * SP Hostel Management System
 * FAQ Page JavaScript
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
    
    // Initialize category tabs
    initCategoryTabs();
    
    // Initialize search functionality
    initSearch();
    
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
            // Toggle active class on current item
            item.classList.toggle('active');
        });
    });
}

/**
 * Initialize category tabs
 */
function initCategoryTabs() {
    const categoryItems = document.querySelectorAll('.category-item');
    const categoryContents = document.querySelectorAll('.faq-category-content');
    
    categoryItems.forEach(item => {
        item.addEventListener('click', function() {
            // Get target category
            const targetId = this.getAttribute('data-target');
            
            // Remove active class from all items and contents
            categoryItems.forEach(catItem => {
                catItem.classList.remove('active');
            });
            
            categoryContents.forEach(content => {
                content.classList.remove('active');
            });
            
            // Add active class to current item
            this.classList.add('active');
            
            // Show target content
            if (targetId === 'all') {
                document.getElementById('all').classList.add('active');
            } else {
                document.getElementById(targetId).classList.add('active');
            }
            
            // Scroll to content
            document.querySelector('.faq-content-section').scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        });
    });
}

/**
 * Initialize search functionality
 */
function initSearch() {
    const searchInput = document.getElementById('faq-search');
    const searchBtn = document.getElementById('search-btn');
    const resetBtn = document.querySelector('.reset-search');
    const noResults = document.querySelector('.no-results');
    const faqItems = document.querySelectorAll('.faq-item');
    const allCategoryContent = document.getElementById('all');
    const categoryItems = document.querySelectorAll('.category-item');
    
    // Search function
    function performSearch() {
        const searchTerm = searchInput.value.trim().toLowerCase();
        
        if (searchTerm === '') {
            // Reset search if empty
            resetSearch();
            return;
        }
        
        // Show all category content
        document.querySelectorAll('.faq-category-content').forEach(content => {
            content.classList.remove('active');
        });
        allCategoryContent.classList.add('active');
        
        // Reset category tabs
        categoryItems.forEach(item => {
            item.classList.remove('active');
            if (item.getAttribute('data-target') === 'all') {
                item.classList.add('active');
            }
        });
        
        // Filter FAQ items
        let matchFound = false;
        
        faqItems.forEach(item => {
            const question = item.querySelector('.faq-question h3').textContent.toLowerCase();
            const answer = item.querySelector('.faq-answer p').textContent.toLowerCase();
            
            if (question.includes(searchTerm) || answer.includes(searchTerm)) {
                item.style.display = 'block';
                
                // Highlight matches in question
                const questionText = item.querySelector('.faq-question h3').textContent;
                const highlightedQuestion = highlightText(questionText, searchTerm);
                item.querySelector('.faq-question').classList.add('highlight');
                
                // Highlight matches in answer
                const answerText = item.querySelector('.faq-answer p').textContent;
                const highlightedAnswer = highlightText(answerText, searchTerm);
                item.querySelector('.faq-answer p').innerHTML = highlightedAnswer;
                
                // Open FAQ items with matches
                item.classList.add('active');
                
                matchFound = true;
            } else {
                item.style.display = 'none';
            }
        });
        
        // Show no results message if no matches found
        if (matchFound) {
            noResults.style.display = 'none';
        } else {
            noResults.style.display = 'block';
        }
    }
    
    // Reset search function
    function resetSearch() {
        searchInput.value = '';
        
        // Show all FAQ items
        faqItems.forEach(item => {
            item.style.display = 'block';
            item.querySelector('.faq-question').classList.remove('highlight');
            
            // Reset highlighted text in answer
            const answerElement = item.querySelector('.faq-answer p');
            answerElement.innerHTML = answerElement.textContent;
            
            // Close all expanded items
            item.classList.remove('active');
        });
        
        // Hide no results message
        noResults.style.display = 'none';
    }
    
    // Highlight search term in text
    function highlightText(text, searchTerm) {
        const regex = new RegExp(`(${escapeRegExp(searchTerm)})`, 'gi');
        return text.replace(regex, '<mark>$1</mark>');
    }
    
    // Escape regex special characters
    function escapeRegExp(string) {
        return string.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }
    
    // Add event listeners
    searchBtn.addEventListener('click', performSearch);
    
    searchInput.addEventListener('keyup', function(e) {
        if (e.key === 'Enter') {
            performSearch();
        }
        
        // Reset if search input is cleared
        if (this.value === '') {
            resetSearch();
        }
    });
    
    // Reset search button
    if (resetBtn) {
        resetBtn.addEventListener('click', resetSearch);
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