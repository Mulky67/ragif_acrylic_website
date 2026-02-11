// assets/js/main.js (Updated Version)
document.addEventListener('DOMContentLoaded', function() {
    // Mobile menu toggle
    const navToggle = document.querySelector('.nav-toggle');
    const navMenu = document.querySelector('.nav-menu');
    
    if (navToggle) {
        navToggle.addEventListener('click', function() {
            navMenu.classList.toggle('active');
            navToggle.innerHTML = navMenu.classList.contains('active') 
                ? '<i class="fas fa-times"></i>' 
                : '<i class="fas fa-bars"></i>';
        });
    }
    
    // Close mobile menu when clicking outside
    document.addEventListener('click', function(event) {
        if (navMenu && navMenu.classList.contains('active') && 
            !navMenu.contains(event.target) && 
            !navToggle.contains(event.target)) {
            navMenu.classList.remove('active');
            navToggle.innerHTML = '<i class="fas fa-bars"></i>';
        }
    });
    
    // Navbar scroll effect
    window.addEventListener('scroll', function() {
        const navbar = document.querySelector('.navbar');
        if (window.scrollY > 50) {
            navbar.style.background = 'rgba(255, 255, 255, 0.95)';
            navbar.style.backdropFilter = 'blur(10px)';
            navbar.style.boxShadow = '0 4px 20px rgba(0, 0, 0, 0.1)';
        } else {
            navbar.style.background = 'rgba(255, 255, 255, 0.8)';
            navbar.style.boxShadow = 'none';
        }
    });
    
    // Animation on scroll
    const animateOnScroll = function() {
        const elements = document.querySelectorAll('.animate-slide-up, .animate-slide-left, .animate-slide-right, .animate-scale-up');
        
        elements.forEach(element => {
            const elementPosition = element.getBoundingClientRect().top;
            const screenPosition = window.innerHeight / 1.2;
            
            if (elementPosition < screenPosition) {
                element.style.opacity = '1';
                element.style.transform = 'translateY(0) translateX(0) scale(1)';
                element.classList.add('animated');
            }
        });
    };
    
    // Set initial styles for animated elements
    document.querySelectorAll('.animate-slide-up').forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(30px)';
        el.style.transition = 'opacity 0.8s ease, transform 0.8s ease';
    });
    
    document.querySelectorAll('.animate-slide-left').forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateX(-50px)';
        el.style.transition = 'opacity 0.8s ease, transform 0.8s ease';
    });
    
    document.querySelectorAll('.animate-slide-right').forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateX(50px)';
        el.style.transition = 'opacity 0.8s ease, transform 0.8s ease';
    });
    
    document.querySelectorAll('.animate-scale-up').forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'scale(0.9)';
        el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
    });
    
    // Initial check
    setTimeout(animateOnScroll, 100);
    
    // Check on scroll
    window.addEventListener('scroll', animateOnScroll);
    
    // Product card hover effect enhancement
    const productCards = document.querySelectorAll('.product-card');
    productCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.zIndex = '10';
            this.style.boxShadow = '0 20px 40px rgba(0, 0, 0, 0.15)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.zIndex = '1';
            this.style.boxShadow = 'var(--shadow-light)';
        });
    });
    
    // Acrylic blur animation
    const acrylicBlurs = document.querySelectorAll('.acrylic-blur');
    acrylicBlurs.forEach((blur, index) => {
        // Add random delay to each blur element
        const delay = index * 0.5;
        blur.style.animationDelay = `${delay}s`;
        
        // Randomize animation duration
        const duration = 8 + Math.random() * 4;
        blur.style.animationDuration = `${duration}s`;
    });
    
    // Testimonial auto-rotate for mobile
    if (window.innerWidth < 768) {
        const testimonialCards = document.querySelectorAll('.testimonial-card');
        if (testimonialCards.length > 3) {
            let currentIndex = 0;
            const maxIndex = testimonialCards.length - 1;
            
            // Initially hide all but first 3
            testimonialCards.forEach((card, index) => {
                if (index > 2) {
                    card.style.display = 'none';
                }
            });
            
            // Auto rotate every 5 seconds
            setInterval(() => {
                // Hide current batch
                for (let i = currentIndex; i < currentIndex + 3; i++) {
                    if (testimonialCards[i]) {
                        testimonialCards[i].style.opacity = '0';
                        setTimeout(() => {
                            testimonialCards[i].style.display = 'none';
                        }, 300);
                    }
                }
                
                // Calculate next batch
                currentIndex = (currentIndex + 3) % (maxIndex + 1);
                
                // Show next batch
                setTimeout(() => {
                    for (let i = currentIndex; i < currentIndex + 3; i++) {
                        if (testimonialCards[i]) {
                            testimonialCards[i].style.display = 'block';
                            setTimeout(() => {
                                testimonialCards[i].style.opacity = '1';
                            }, 10);
                        }
                    }
                }, 300);
            }, 5000);
        }
    }
    
    // Image error handling
    document.querySelectorAll('img').forEach(img => {
        img.addEventListener('error', function() {
            console.log('Image failed to load:', this.src);
            
            // Try to show placeholder if it exists
            const placeholder = this.nextElementSibling;
            if (placeholder && placeholder.classList.contains('product-placeholder')) {
                placeholder.style.display = 'flex';
            }
        });
    });
    
    // Form submission for contact form (if exists)
    const contactForm = document.querySelector('.contact-form');
    if (contactForm) {
        contactForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Simple form validation
            const name = this.querySelector('input[name="name"]');
            const email = this.querySelector('input[name="email"]');
            const message = this.querySelector('textarea[name="message"]');
            
            let isValid = true;
            
            // Validate name
            if (!name.value.trim()) {
                showError(name, 'Nama harus diisi');
                isValid = false;
            } else {
                clearError(name);
            }
            
            // Validate email
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!email.value.trim()) {
                showError(email, 'Email harus diisi');
                isValid = false;
            } else if (!emailRegex.test(email.value)) {
                showError(email, 'Email tidak valid');
                isValid = false;
            } else {
                clearError(email);
            }
            
            // Validate message
            if (!message.value.trim()) {
                showError(message, 'Pesan harus diisi');
                isValid = false;
            } else {
                clearError(message);
            }
            
            if (isValid) {
                // Show loading state
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengirim...';
                submitBtn.disabled = true;
                
                // Simulate form submission
                setTimeout(() => {
                    // Show success message
                    alert('Terima kasih! Pesan Anda telah berhasil dikirim. Kami akan menghubungi Anda segera.');
                    
                    // Reset form
                    this.reset();
                    
                    // Restore button
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }, 1500);
            }
        });
        
        function showError(input, message) {
            const formGroup = input.closest('.form-group');
            if (formGroup) {
                // Remove existing error
                const existingError = formGroup.querySelector('.error-message');
                if (existingError) {
                    existingError.remove();
                }
                
                // Add error message
                const error = document.createElement('div');
                error.className = 'error-message';
                error.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
                formGroup.appendChild(error);
                
                // Add error class to input
                input.classList.add('error');
            }
        }
        
        function clearError(input) {
            const formGroup = input.closest('.form-group');
            if (formGroup) {
                // Remove error message
                const error = formGroup.querySelector('.error-message');
                if (error) {
                    error.remove();
                }
                
                // Remove error class from input
                input.classList.remove('error');
            }
        }
    }
    
    // Counter animation for statistics (if exists)
    const counters = document.querySelectorAll('.counter');
    if (counters.length > 0) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const counter = entry.target;
                    const target = parseInt(counter.getAttribute('data-target'));
                    const duration = 2000; // 2 seconds
                    const increment = target / (duration / 16); // 60fps
                    let current = 0;
                    
                    const updateCounter = () => {
                        current += increment;
                        if (current < target) {
                            counter.textContent = Math.floor(current);
                            setTimeout(updateCounter, 16);
                        } else {
                            counter.textContent = target;
                        }
                    };
                    
                    updateCounter();
                    observer.unobserve(counter);
                }
            });
        }, { threshold: 0.5 });
        
        counters.forEach(counter => {
            observer.observe(counter);
        });
    }
    
    // Initialize tooltips
    const tooltips = document.querySelectorAll('[title]');
    tooltips.forEach(element => {
        element.addEventListener('mouseenter', function(e) {
            const title = this.getAttribute('title');
            if (title) {
                const tooltip = document.createElement('div');
                tooltip.className = 'tooltip';
                tooltip.textContent = title;
                document.body.appendChild(tooltip);
                
                const rect = this.getBoundingClientRect();
                tooltip.style.left = (rect.left + rect.width / 2 - tooltip.offsetWidth / 2) + 'px';
                tooltip.style.top = (rect.top - tooltip.offsetHeight - 10) + 'px';
                
                this.setAttribute('data-tooltip', title);
                this.removeAttribute('title');
            }
        });
        
        element.addEventListener('mouseleave', function() {
            const tooltip = document.querySelector('.tooltip');
            if (tooltip) {
                tooltip.remove();
            }
            
            const originalTitle = this.getAttribute('data-tooltip');
            if (originalTitle) {
                this.setAttribute('title', originalTitle);
                this.removeAttribute('data-tooltip');
            }
        });
    });
    
    // Add CSS for tooltips
    const tooltipStyle = document.createElement('style');
    tooltipStyle.textContent = `
        .tooltip {
            position: fixed;
            background: rgba(0, 0, 0, 0.8);
            color: white;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 0.9rem;
            z-index: 10000;
            pointer-events: none;
            white-space: nowrap;
            transform: translateY(-5px);
            opacity: 0;
            animation: tooltipFadeIn 0.2s ease forwards;
        }
        
        @keyframes tooltipFadeIn {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    `;
    document.head.appendChild(tooltipStyle);
});