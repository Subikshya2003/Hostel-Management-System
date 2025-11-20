/**
 * SP Hostel Management System
 * Home Page JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
  // Initialize animations
  initAnimations();
  
  // Initialize counter animation
  initCounters();
  
  // Initialize scroll reveal effects
  initScrollReveal();
  
  // Initialize testimonial slider
  initTestimonialSlider();
  
  // Add scroll event listener for navbar
  initScrollNavbar();
  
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
  
  // Animate statistics counters
  animateStats();
  
  // Update copyright year
  updateCopyrightYear();
});

/**
 * Initialize animations on load
 */
function initAnimations() {
  // Add fade-in-up class to elements that should animate on load
  const heroTitle = document.querySelector('.hero-title');
  const heroSubtitle = document.querySelector('.hero-subtitle');
  const heroButtons = document.querySelector('.hero-buttons');
  const heroImage = document.querySelector('.hero-image');
  
  if(heroTitle) setTimeout(() => heroTitle.classList.add('fade-in-up'), 100);
  if(heroSubtitle) setTimeout(() => heroSubtitle.classList.add('fade-in-up'), 300);
  if(heroButtons) setTimeout(() => heroButtons.classList.add('fade-in-up'), 500);
  if(heroImage) setTimeout(() => heroImage.classList.add('fade-in-right'), 300);
  
  // Add animated shapes to hero section
  const heroSection = document.querySelector('.hero-section');
  if(heroSection) {
    const shape1 = document.createElement('div');
    shape1.className = 'animated-shape shape-1';
    
    const shape2 = document.createElement('div');
    shape2.className = 'animated-shape shape-2';
    
    const shape3 = document.createElement('div');
    shape3.className = 'animated-shape shape-3';
    
    heroSection.appendChild(shape1);
    heroSection.appendChild(shape2);
    heroSection.appendChild(shape3);
  }
}

/**
 * Animate number counters
 */
function initCounters() {
  const counters = document.querySelectorAll('.stat-number');
  
  counters.forEach(counter => {
    const target = parseInt(counter.getAttribute('data-target'));
    if(isNaN(target)) return;
    
    const duration = 2000; // Animation duration in milliseconds
    const steps = 60; // Number of steps to reach the target
    const stepValue = target / steps;
    let current = 0;
    const increment = target / (duration / (1000 / 60)); // 60fps
    
    const updateCounter = () => {
      current += increment;
      if(current > target) current = target;
      
      counter.textContent = Math.floor(current);
      
      if(current < target) {
        requestAnimationFrame(updateCounter);
      }
    };
    
    // Start the animation when the element is in view
    const observer = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if(entry.isIntersecting) {
          updateCounter();
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.5 });
    
    observer.observe(counter);
  });
}

/**
 * Initialize scroll reveal animation
 */
function initScrollReveal() {
  const elements = document.querySelectorAll('.feature-card, .testimonial-card, .about-image, .about-content');
  
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if(entry.isIntersecting) {
        entry.target.classList.add('fade-in-up');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.1, rootMargin: '0px 0px -100px 0px' });
  
  elements.forEach(element => {
    element.classList.add('opacity-0');
    observer.observe(element);
  });
}

/**
 * Initialize testimonial slider
 */
function initTestimonialSlider() {
  const testimonialGrid = document.querySelector('.testimonials-grid');
  if(!testimonialGrid) return;
  
  // Only initialize slider on mobile
  const initSlider = () => {
    if(window.innerWidth < 768) {
      const testimonials = testimonialGrid.querySelectorAll('.testimonial-card');
      if(testimonials.length <= 1) return;
      
      // Add slider controls
      const sliderControls = document.createElement('div');
      sliderControls.className = 'slider-controls';
      
      sliderControls.innerHTML = `
        <button class="slider-prev"><i class="fas fa-chevron-left"></i></button>
        <div class="slider-dots"></div>
        <button class="slider-next"><i class="fas fa-chevron-right"></i></button>
      `;
      
      testimonialGrid.parentNode.appendChild(sliderControls);
      
      // Create dots
      const dotsContainer = sliderControls.querySelector('.slider-dots');
      
      testimonials.forEach((_, index) => {
        const dot = document.createElement('span');
        dot.className = index === 0 ? 'dot active' : 'dot';
        dot.setAttribute('data-index', index);
        dotsContainer.appendChild(dot);
        
        dot.addEventListener('click', () => {
          showTestimonial(index);
        });
      });
      
      // Add event listeners to controls
      const prevButton = sliderControls.querySelector('.slider-prev');
      const nextButton = sliderControls.querySelector('.slider-next');
      
      let currentIndex = 0;
      
      prevButton.addEventListener('click', () => {
        currentIndex = (currentIndex - 1 + testimonials.length) % testimonials.length;
        showTestimonial(currentIndex);
      });
      
      nextButton.addEventListener('click', () => {
        currentIndex = (currentIndex + 1) % testimonials.length;
        showTestimonial(currentIndex);
      });
      
      // Show testimonial function
      function showTestimonial(index) {
        testimonials.forEach((testimonial, i) => {
          testimonial.style.display = i === index ? 'block' : 'none';
        });
        
        const dots = dotsContainer.querySelectorAll('.dot');
        dots.forEach((dot, i) => {
          dot.classList.toggle('active', i === index);
        });
        
        currentIndex = index;
      }
      
      // Initialize with first testimonial
      showTestimonial(0);
    } else {
      // Remove slider controls if screen is larger
      const controls = testimonialGrid.parentNode.querySelector('.slider-controls');
      if(controls) controls.remove();
      
      // Reset all testimonials to display
      const testimonials = testimonialGrid.querySelectorAll('.testimonial-card');
      testimonials.forEach(testimonial => {
        testimonial.style.display = 'block';
      });
    }
  };
  
  // Initialize on load and resize
  initSlider();
  window.addEventListener('resize', initSlider);
}

/**
 * Add scrolling effect to navbar
 */
function initScrollNavbar() {
  const navbar = document.querySelector('header');
  if(!navbar) return;
  
  window.addEventListener('scroll', () => {
    if(window.scrollY > 100) {
      navbar.classList.add('navbar-scrolled');
    } else {
      navbar.classList.remove('navbar-scrolled');
    }
  });
}

/**
 * Add parallax effect to section backgrounds
 */
window.addEventListener('scroll', function() {
  const parallaxElements = document.querySelectorAll('.parallax-bg');
  
  parallaxElements.forEach(element => {
    const scrollPosition = window.pageYOffset;
    const speed = element.getAttribute('data-speed') || 0.5;
    
    element.style.transform = `translateY(${scrollPosition * speed}px)`;
  });
});

/**
 * Add CSS class to elements with opacity-0 
 * for smooth fade-in transition
 */
document.querySelectorAll('.opacity-0').forEach(element => {
  element.style.opacity = '0';
  element.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
});

/**
 * Animate statistics counters on scroll
 */
function animateStats() {
  const statNumbers = document.querySelectorAll('.stat-number');
  
  if (statNumbers.length > 0) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          const target = entry.target;
          const targetValue = parseInt(target.getAttribute('data-target'));
          let currentValue = 0;
          const duration = 2000; // ms
          const step = Math.ceil(targetValue / (duration / 20));
          
          const counter = setInterval(() => {
            currentValue += step;
            if (currentValue > targetValue) {
              target.textContent = targetValue;
              clearInterval(counter);
            } else {
              target.textContent = currentValue;
            }
          }, 20);
          
          observer.unobserve(target);
        }
      });
    }, { threshold: 0.5 });
    
    statNumbers.forEach(stat => {
      observer.observe(stat);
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

// document.addEventListener('DOMContentLoaded', function() {
//     const checkInDate = document.getElementById('checkInDate');
//     const duration = document.getElementById('duration');
//     const checkOutDate = document.getElementById('checkOutDate');
    
//     // Set minimum check-in date to tomorrow
//     const tomorrow = new Date();
//     tomorrow.setDate(tomorrow.getDate() + 1);
//     checkInDate.min = tomorrow.toISOString().split('T')[0];
    
//     // Calculate check-out date when either field changes
//     [checkInDate, duration].forEach(el => {
//         el.addEventListener('change', calculateCheckOutDate);
//     });
    
//     function calculateCheckOutDate() {
//         if (checkInDate.value && duration.value) {
//             const startDate = new Date(checkInDate.value);
//             const months = parseInt(duration.value);
            
//             // Calculate end date by adding months
//             const endDate = new Date(startDate);
//             endDate.setMonth(endDate.getMonth() + months);
            
//             // Format as YYYY-MM-DD
//             checkOutDate.value = endDate.toISOString().split('T')[0];
//         }
//     }
// });