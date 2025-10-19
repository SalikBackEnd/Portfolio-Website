// Main JavaScript for Salik Ahmed Portfolio

document.addEventListener('DOMContentLoaded', function() {
    // Initialize all functionality
    initNavigation();
    initMobileMenu();
    initSmoothScrolling();
    initProjectToggle();
    initContactForm();
    initScrollEffects();
    initTypingEffect();
    initCollaboratorsFilter();
});

// Navigation functionality
function initNavigation() {
    const navbar = document.getElementById('navbar');
    const navLinks = document.querySelectorAll('.nav-link');
    
    // Navbar scroll effect
    window.addEventListener('scroll', function() {
        if (window.scrollY > 100) {
            navbar.classList.add('bg-white', 'shadow-lg');
            navbar.classList.remove('bg-white/90');
        } else {
            navbar.classList.add('bg-white/90');
            navbar.classList.remove('bg-white', 'shadow-lg');
        }
    });
    
    // Active link highlighting
    window.addEventListener('scroll', function() {
        let current = '';
        const sections = document.querySelectorAll('section[id]');
        
        sections.forEach(section => {
            const sectionTop = section.offsetTop;
            const sectionHeight = section.clientHeight;
            if (window.scrollY >= (sectionTop - 200)) {
                current = section.getAttribute('id');
            }
        });
        
        navLinks.forEach(link => {
            link.classList.remove('text-blue-600', 'font-semibold');
            link.classList.add('text-gray-700');
            if (link.getAttribute('href') === '#' + current) {
                link.classList.remove('text-gray-700');
                link.classList.add('text-blue-600', 'font-semibold');
            }
        });
    });
}

// Mobile menu functionality
function initMobileMenu() {
    const mobileMenuButton = document.getElementById('mobile-menu-button');
    const mobileMenu = document.getElementById('mobile-menu');
    const menuIcon = mobileMenuButton.querySelector('i');
    
    mobileMenuButton.addEventListener('click', function() {
        mobileMenu.classList.toggle('hidden');
        
        if (mobileMenu.classList.contains('hidden')) {
            menuIcon.classList.remove('fa-times');
            menuIcon.classList.add('fa-bars');
        } else {
            menuIcon.classList.remove('fa-bars');
            menuIcon.classList.add('fa-times');
        }
    });
    
    // Close mobile menu when clicking on a link
    const mobileLinks = mobileMenu.querySelectorAll('a');
    mobileLinks.forEach(link => {
        link.addEventListener('click', function() {
            mobileMenu.classList.add('hidden');
            menuIcon.classList.remove('fa-times');
            menuIcon.classList.add('fa-bars');
        });
    });
}

// Smooth scrolling for navigation links
function initSmoothScrolling() {
    const links = document.querySelectorAll('a[href^="#"]');
    
    links.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            const targetId = this.getAttribute('href');
            const targetSection = document.querySelector(targetId);
            
            if (targetSection) {
                const offsetTop = targetSection.offsetTop - 80; // Account for fixed navbar
                
                window.scrollTo({
                    top: offsetTop,
                    behavior: 'smooth'
                });
            }
        });
    });
}

// Project section toggle
function initProjectToggle() {
    const viewAllButton = document.getElementById('view-all-projects');
    const allProjectsSection = document.getElementById('all-projects');
    
    if (viewAllButton && allProjectsSection) {
        viewAllButton.addEventListener('click', function() {
            if (allProjectsSection.classList.contains('hidden')) {
                allProjectsSection.classList.remove('hidden');
                allProjectsSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                this.textContent = 'Show Featured Only';
            } else {
                allProjectsSection.classList.add('hidden');
                this.textContent = 'View All Projects';
                document.getElementById('projects').scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    }
}

// Contact form functionality
function initContactForm() {
    const contactForm = document.getElementById('contact-form');
    
    if (contactForm) {
        contactForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitButton = this.querySelector('button[type="submit"]');
            const originalText = submitButton.innerHTML;
            
            // Show loading state
            submitButton.classList.add('form-loading');
            submitButton.disabled = true;
            submitButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Sending...';
            
            // Get form data
            const formData = new FormData(this);
            
            // Send AJAX request
            fetch('includes/contact_handler.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                // Remove loading state
                submitButton.classList.remove('form-loading');
                submitButton.disabled = false;
                submitButton.innerHTML = originalText;
                
                // Show message
                showMessage(data.message, data.success ? 'success' : 'error');
                
                // Reset form if successful
                if (data.success) {
                    this.reset();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                
                // Remove loading state
                submitButton.classList.remove('form-loading');
                submitButton.disabled = false;
                submitButton.innerHTML = originalText;
                
                showMessage('An error occurred while sending your message. Please try again.', 'error');
            });
        });
    }
}

// Show message function
function showMessage(message, type) {
    // Remove existing messages
    const existingMessages = document.querySelectorAll('.message');
    existingMessages.forEach(msg => msg.remove());
    
    // Create new message
    const messageDiv = document.createElement('div');
    messageDiv.className = `message ${type}`;
    messageDiv.textContent = message;
    
    // Insert message before the form
    const contactForm = document.getElementById('contact-form');
    contactForm.parentNode.insertBefore(messageDiv, contactForm);
    
    // Auto-remove message after 5 seconds
    setTimeout(() => {
        messageDiv.remove();
    }, 5000);
}

// Scroll effects
function initScrollEffects() {
    // Parallax effect for hero section
    window.addEventListener('scroll', function() {
        const scrolled = window.pageYOffset;
        const heroSection = document.getElementById('home');
        
        if (heroSection) {
            const rate = scrolled * -0.5;
            heroSection.style.transform = `translateY(${rate}px)`;
        }
    });
    
    // Animate elements on scroll
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate-fade-in');
            }
        });
    }, observerOptions);
    
    // Observe elements for animation
    const animateElements = document.querySelectorAll('.project-card, .skill-item');
    animateElements.forEach(el => observer.observe(el));
}

// Typing effect for hero title
function initTypingEffect() {
    const heroTitle = document.querySelector('#home h1');
    
    if (heroTitle) {
        const originalText = heroTitle.textContent;
        const firstPart = "Hi, I'm Salik ";
        const secondPart = "Ahmed";
        const finalPart = "Backend";
        
        let animationCycle = 0;
        
        const startTypingAnimation = function() {
            // Clear any existing cursor
            const existingCursor = heroTitle.querySelector('.typing-cursor');
            if (existingCursor) {
                existingCursor.remove();
            }
            
            heroTitle.textContent = '';
            
            // Create a cursor element
            const cursor = document.createElement('span');
            cursor.className = 'typing-cursor';
            cursor.textContent = '|';
            cursor.style.color = '#3b82f6';
            cursor.style.fontWeight = 'bold';
            cursor.style.animation = 'blink 1s infinite';
            heroTitle.appendChild(cursor);
            
            let i = 0;
            let isTyping = true;
            let isBackspacing = false;
            let isRetyping = false;
            
            const typeWriter = function() {
                if (isTyping) {
                    // Type the first part + second part
                    if (i < (firstPart + secondPart).length) {
                        const char = (firstPart + secondPart).charAt(i);
                        const textNode = document.createTextNode(char);
                        heroTitle.insertBefore(textNode, cursor);
                        i++;
                        setTimeout(typeWriter, 100);
                    } else {
                        // Finished typing "Hi, I'm Salik Ahmed"
                        isTyping = false;
                        setTimeout(() => {
                            isBackspacing = true;
                            i = (firstPart + secondPart).length - 1;
                            typeWriter();
                        }, 2000); // Wait 2 seconds before backspacing
                    }
                } else if (isBackspacing) {
                    // Backspace "Ahmed"
                    if (i >= firstPart.length) {
                        const lastTextNode = heroTitle.childNodes[heroTitle.childNodes.length - 2]; // Second to last (before cursor)
                        if (lastTextNode && lastTextNode.nodeType === Node.TEXT_NODE) {
                            lastTextNode.remove();
                        }
                        i--;
                        setTimeout(typeWriter, 50); // Faster backspacing
                    } else {
                        // Finished backspacing, start retyping
                        isBackspacing = false;
                        isRetyping = true;
                        i = 0;
                        setTimeout(typeWriter, 500); // Brief pause before retyping
                    }
                } else if (isRetyping) {
                    // Type "Backend"
                    if (i < finalPart.length) {
                        const char = finalPart.charAt(i);
                        const textNode = document.createTextNode(char);
                        heroTitle.insertBefore(textNode, cursor);
                        i++;
                        setTimeout(typeWriter, 100);
                    } else {
                        // Finished typing "Hi, I'm Salik Backend"
                        setTimeout(() => {
                            // Hide cursor after final text
                            cursor.style.display = 'none';
                            
                            // Wait 3 seconds then restart the animation
                            setTimeout(() => {
                                animationCycle++;
                                startTypingAnimation();
                            }, 3000);
                        }, 1000);
                    }
                }
            };
            
            // Start the typing animation
            typeWriter();
        };
        
        // Start the first animation cycle after a short delay
        setTimeout(startTypingAnimation, 1000);
    }
}

// Utility functions
function debounce(func, wait, immediate) {
    let timeout;
    return function executedFunction() {
        const context = this;
        const args = arguments;
        const later = function() {
            timeout = null;
            if (!immediate) func.apply(context, args);
        };
        const callNow = immediate && !timeout;
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
        if (callNow) func.apply(context, args);
    };
}

// Add CSS for fade-in animation
const style = document.createElement('style');
style.textContent = `
    .animate-fade-in {
        animation: fadeInUp 0.6s ease forwards;
    }
    
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
`;
document.head.appendChild(style);

// Lazy loading for images
function initLazyLoading() {
    const images = document.querySelectorAll('img[data-src]');
    
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                img.src = img.dataset.src;
                img.classList.remove('lazy');
                imageObserver.unobserve(img);
            }
        });
    });
    
    images.forEach(img => imageObserver.observe(img));
}

// Initialize lazy loading
initLazyLoading();

// Performance optimization: Preload critical resources
function preloadCriticalResources() {
    const criticalImages = [
        'assets/images/project1.jpg',
        'assets/images/project2.jpg',
        'assets/images/project3.jpg'
    ];
    
    criticalImages.forEach(src => {
        const link = document.createElement('link');
        link.rel = 'preload';
        link.as = 'image';
        link.href = src;
        document.head.appendChild(link);
    });
}

// Initialize preloading
preloadCriticalResources();

// Collaborators search and filter functionality
function initCollaboratorsFilter() {
    const searchInput = document.getElementById('collaborator-search');
    const techFilter = document.getElementById('tech-filter');
    const collaboratorsGrid = document.getElementById('collaborators-grid');
    const noResults = document.getElementById('no-results');
    const collaboratorCards = document.querySelectorAll('.collaborator-card');
    
    if (!searchInput || !techFilter || !collaboratorsGrid) return;
    
    // Debounced search function
    const debouncedFilter = debounce(filterCollaborators, 300);
    
    // Event listeners
    searchInput.addEventListener('input', debouncedFilter);
    techFilter.addEventListener('change', debouncedFilter);
    
    function filterCollaborators() {
        const searchTerm = searchInput.value.toLowerCase().trim();
        const selectedTech = techFilter.value.toLowerCase();
        
        let visibleCount = 0;
        
        collaboratorCards.forEach(card => {
            const name = card.dataset.name || '';
            const role = card.dataset.role || '';
            const stack = card.dataset.stack || '';
            
            // Check if card matches search term
            const matchesSearch = !searchTerm || 
                name.includes(searchTerm) || 
                role.includes(searchTerm) ||
                stack.includes(searchTerm);
            
            // Check if card matches tech filter
            const matchesTech = !selectedTech || 
                stack.includes(selectedTech) ||
                role.includes(selectedTech);
            
            // Show/hide card based on filters
            if (matchesSearch && matchesTech) {
                card.style.display = 'block';
                card.style.animation = 'fadeInUp 0.3s ease forwards';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });
        
        // Show/hide no results message
        if (visibleCount === 0) {
            noResults.classList.remove('hidden');
            collaboratorsGrid.style.display = 'none';
        } else {
            noResults.classList.add('hidden');
            collaboratorsGrid.style.display = 'grid';
        }
    }
    
    // Initialize filter on page load
    filterCollaborators();
}
