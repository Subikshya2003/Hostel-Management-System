/**
 * SP Hostel Management System
 * Facilities Page JavaScript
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
    
    // Initialize tabs functionality
    initTabs();
    
    // Initialize room details modal
    initRoomDetailsModal();
    
    // Initialize gallery lightbox
    initGalleryLightbox();
    
    // Update copyright year
    updateCopyrightYear();
});

/**
 * Initialize tab functionality for room types
 */
function initTabs() {
    const tabButtons = document.querySelectorAll('.tab-btn');
    const tabPanes = document.querySelectorAll('.tab-pane');
    
    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            // Get target tab
            const targetId = this.getAttribute('data-target');
            const targetPane = document.getElementById(targetId);
            
            // Remove active class from all buttons and panes
            tabButtons.forEach(btn => btn.classList.remove('active'));
            tabPanes.forEach(pane => pane.classList.remove('active'));
            
            // Add active class to current button and pane
            this.classList.add('active');
            targetPane.classList.add('active');
        });
    });
}

/**
 * Initialize room details modal
 */
function initRoomDetailsModal() {
    // Create modal HTML
    const modalHTML = `
        <div id="roomDetailsModal" class="modal">
            <div class="modal-content">
                <span class="close-modal">&times;</span>
                <div class="modal-body">
                    <div class="modal-slider">
                        <img id="modalImage" src="" alt="Room Image">
                    </div>
                    <div class="modal-details">
                        <h3 id="modalTitle"></h3>
                        <p id="modalDescription" class="modal-description"></p>
                        <div class="room-features" id="modalFeatures"></div>
                        <div class="room-pricing">
                            <h4>Pricing</h4>
                            <p id="modalPrice" class="price"></p>
                            <p id="modalPriceNote" class="price-note"></p>
                        </div>
                        <div class="room-cta">
                            <a href="#" class="btn btn-primary" id="modalBookNow">Book Now</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Add modal to the page
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    
    // Get modal elements
    const modal = document.getElementById('roomDetailsModal');
    const closeModal = document.querySelector('.close-modal');
    const viewDetailsButtons = document.querySelectorAll('.view-details-btn');
    
    // Add event listeners to "View Details" buttons
    viewDetailsButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Get room details from the closest room-details div
            const roomDetails = this.closest('.room-details');
            const roomImage = this.closest('.room-info').querySelector('.room-image img').src;
            const roomTitle = roomDetails.querySelector('h3').textContent;
            const roomDescription = roomDetails.querySelector('.room-description').textContent;
            const roomFeatures = roomDetails.querySelector('.room-features').innerHTML;
            const roomPrice = roomDetails.querySelector('.price').innerHTML;
            const roomPriceNote = roomDetails.querySelector('.price-note').textContent;
            const bookNowLink = roomDetails.querySelector('.room-cta a').href;
            
            // Update modal content
            document.getElementById('modalImage').src = roomImage;
            document.getElementById('modalTitle').textContent = roomTitle;
            document.getElementById('modalDescription').textContent = roomDescription;
            document.getElementById('modalFeatures').innerHTML = roomFeatures;
            document.getElementById('modalPrice').innerHTML = roomPrice;
            document.getElementById('modalPriceNote').textContent = roomPriceNote;
            document.getElementById('modalBookNow').href = bookNowLink;
            
            // Show modal
            modal.style.display = 'block';
            
            // Prevent body scrolling
            document.body.style.overflow = 'hidden';
        });
    });
    
    // Close modal on X click
    closeModal.addEventListener('click', function() {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    });
    
    // Close modal on outside click
    window.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    });
    
    // Close modal on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modal.style.display === 'block') {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    });
}

/**
 * Initialize gallery lightbox
 */
function initGalleryLightbox() {
    const galleryItems = document.querySelectorAll('.gallery-item img');
    
    // Create lightbox HTML
    const lightboxHTML = `
        <div id="galleryLightbox" class="modal">
            <div class="modal-content" style="background: transparent; box-shadow: none; text-align: center;">
                <span class="close-modal" style="color: white; top: 10px; right: 20px;">&times;</span>
                <img id="lightboxImage" src="" alt="Gallery Image" style="max-width: 90%; max-height: 80vh; margin: 0 auto; border-radius: 8px;">
            </div>
        </div>
    `;
    
    // Add lightbox to the page
    document.body.insertAdjacentHTML('beforeend', lightboxHTML);
    
    // Get lightbox elements
    const lightbox = document.getElementById('galleryLightbox');
    const lightboxImage = document.getElementById('lightboxImage');
    const closeLightbox = lightbox.querySelector('.close-modal');
    
    // Add event listeners to gallery images
    galleryItems.forEach(item => {
        item.addEventListener('click', function() {
            lightboxImage.src = this.src;
            lightbox.style.display = 'block';
            document.body.style.overflow = 'hidden';
        });
    });
    
    // Close lightbox on X click
    closeLightbox.addEventListener('click', function() {
        lightbox.style.display = 'none';
        document.body.style.overflow = 'auto';
    });
    
    // Close lightbox on outside click
    lightbox.addEventListener('click', function(e) {
        if (e.target === lightbox) {
            lightbox.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    });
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