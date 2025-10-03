// Netflix-Inspired Movie Booking System JavaScript

// Check if user is logged in for booking
function checkAuthForBooking() {
    // Check if we're on booking page and user is not logged in
    if (window.location.pathname.includes('booking.php')) {
        // If we're on booking page, the server-side auth should have already handled this
        // This is just a fallback check
        return true;
    }
    return true;
}

// Function to show login requirement alert
function requireLoginForBooking() {
    console.log('requireLoginForBooking called');
    console.log('window.userLoggedIn:', window.userLoggedIn);
    
    // Check if user is actually logged in
    if (typeof window.userLoggedIn !== 'undefined' && window.userLoggedIn === true) {
        console.log('User is logged in, should not show alert');
        // User is logged in, redirect to movie details instead
        return;
    }
    
    console.log('User not logged in, showing alert');
    alert('Please login first to book movie tickets!');
    window.location.href = 'login.php';
}

document.addEventListener('DOMContentLoaded', function() {
    // Check authentication first
    if (!checkAuthForBooking()) {
        return;
    }
    
    // Initialize all components
    initializeMovieCards();
    initializeSeatSelection();
    initializeFilters();
    initializeSearch();
    initializeModals();
    initializeAnimations();
});

// Movie Card Interactions
function initializeMovieCards() {
    const movieCards = document.querySelectorAll('.movie-card');
    
    movieCards.forEach(card => {
        // Add hover effects
        card.addEventListener('mouseenter', function() {
            this.classList.add('zoom-in');
        });
        
        card.addEventListener('mouseleave', function() {
            this.classList.remove('zoom-in');
        });
        
        // Add click navigation
        card.addEventListener('click', function() {
            const movieId = this.dataset.movieId;
            if (movieId) {
                window.location.href = `movie.php?id=${movieId}`;
            }
        });
    });
}

// Seat Selection System
function initializeSeatSelection() {
    console.log('initializeSeatSelection called');
    
    // Wait for DOM to be ready
    setTimeout(() => {
        const seats = document.querySelectorAll('.seat.available');
        const selectedSeatsDisplay = document.getElementById('selectedSeats');
        const totalPriceDisplay = document.getElementById('totalPrice');
        const bookingForm = document.getElementById('bookingForm');
        
        console.log('Found seats:', seats.length);
        console.log('Selected seats display:', selectedSeatsDisplay);
        console.log('Total price display:', totalPriceDisplay);
        console.log('Booking form:', bookingForm);
        
        let selectedSeats = [];
        let totalPrice = 0;
        
        // If no seats found, try with all seats
        if (seats.length === 0) {
            console.log('No .seat.available found, trying all .seat elements');
            const allSeats = document.querySelectorAll('.seat');
            console.log('All seats found:', allSeats.length);
            
            // Make all non-occupied seats available
            allSeats.forEach(seat => {
                if (!seat.classList.contains('occupied')) {
                    seat.classList.add('available');
                }
            });
        }
    
    // Define updateBookingSummary function with access to variables
    function updateBookingSummary() {
        console.log('updateBookingSummary called with:', selectedSeats.length, 'seats');
        
        if (selectedSeatsDisplay) {
            console.log('Updating selected seats display with', selectedSeats.length, 'seats');
            console.log('selectedSeats array:', selectedSeats);
            
            if (selectedSeats.length > 0) {
                const seatBadges = selectedSeats.map(seat => 
                    `<span class="badge bg-danger me-1">${seat.code}</span>`
                ).join('');
                console.log('Setting innerHTML to:', seatBadges);
                selectedSeatsDisplay.innerHTML = seatBadges;
                console.log('After setting innerHTML, element content:', selectedSeatsDisplay.innerHTML);
            } else {
                console.log('Setting innerHTML to no seats message');
                selectedSeatsDisplay.innerHTML = '<span class="text-muted">No seats selected</span>';
                console.log('After setting innerHTML, element content:', selectedSeatsDisplay.innerHTML);
            }
        } else {
            console.log('selectedSeatsDisplay element not found!');
        }
        
        // Update final total (no convenience fee)
        const finalTotalElement = document.getElementById('finalTotal');
        if (finalTotalElement) {
            finalTotalElement.textContent = totalPrice.toFixed(2);
            console.log('Updated final total to:', finalTotalElement.textContent, '(subtotal:', totalPrice, ')');
        } else {
            console.log('finalTotalElement not found!');
        }
        
        if (totalPriceDisplay) {
            totalPriceDisplay.textContent = totalPrice.toFixed(2);
            console.log('Updated total price display to:', totalPriceDisplay.textContent);
        } else {
            console.log('totalPriceDisplay element not found!');
        }
        
        // Update form data
        if (bookingForm) {
            let seatsInput = bookingForm.querySelector('input[name="seats"]');
            if (!seatsInput) {
                console.log('Creating seats input');
                seatsInput = document.createElement('input');
                seatsInput.type = 'hidden';
                seatsInput.name = 'seats';
                bookingForm.appendChild(seatsInput);
            }
            const seatIds = selectedSeats.map(s => s.id);
            seatsInput.value = JSON.stringify(seatIds);
            console.log('Seats input value:', seatsInput.value);
            
            let totalInput = bookingForm.querySelector('input[name="total_price"]');
            if (!totalInput) {
                console.log('Creating total input');
                totalInput = document.createElement('input');
                totalInput.type = 'hidden';
                totalInput.name = 'total_price';
                bookingForm.appendChild(totalInput);
            }
            totalInput.value = totalPrice.toFixed(2);
            console.log('Total input value:', totalInput.value);
        }
        
        // Enable/disable booking button
        const bookButton = document.getElementById('bookButton');
        if (bookButton) {
            bookButton.disabled = selectedSeats.length === 0;
            console.log('Book button disabled:', bookButton.disabled);
        }
    }
    
    // Make updateBookingSummary available globally
    window.updateBookingSummary = updateBookingSummary;
    
    // Initialize the booking summary
    updateBookingSummary();
    
    // Force initial display update
    setTimeout(() => {
        console.log('Force updating display after initialization');
        updateBookingSummary();
    }, 100);
    
    console.log('Attaching click handlers to', seats.length, 'seats');
    
    seats.forEach((seat, index) => {
        // Only log first few seats to avoid spam
        if (index < 5) {
            console.log(`Attaching handler to seat ${index}:`, seat);
        }
        seat.addEventListener('click', function() {
            console.log('Seat clicked:', this);
            
            const seatId = this.dataset.seatId;
            const seatCode = this.dataset.seatCode;
            const seatPrice = parseFloat(this.dataset.price);
            
            console.log('Seat ID:', seatId, 'Code:', seatCode, 'Price:', seatPrice);
            
            if (this.classList.contains('selected')) {
                // Deselect seat
                console.log('Deselecting seat');
                this.classList.remove('selected');
                
                // Restore original color
                this.style.backgroundColor = '';
                this.style.borderColor = '';
                this.style.color = '';
                
                selectedSeats = selectedSeats.filter(s => s.id !== seatId);
                // Recalculate total price from remaining seats
                totalPrice = selectedSeats.reduce((sum, seat) => sum + seat.price, 0);
                console.log('After deselection - selectedSeats:', selectedSeats.length, 'totalPrice:', totalPrice);
            } else {
                // Select seat (unlimited seats)
                console.log('Selecting seat');
                this.classList.add('selected');
                
                // Force red color
                this.style.backgroundColor = '#e50914';
                this.style.borderColor = '#e50914';
                this.style.color = '#ffffff';
                
                selectedSeats.push({
                    id: seatId,
                    code: seatCode,
                    price: seatPrice
                });
                // Recalculate total price from all selected seats
                totalPrice = selectedSeats.reduce((sum, seat) => sum + seat.price, 0);
            }
            
            console.log('Selected seats:', selectedSeats);
            console.log('Total price:', totalPrice);
            
            updateBookingSummary();
            
            // Force a visual update
            setTimeout(() => {
                console.log('Force refreshing display after seat click');
                updateBookingSummary();
            }, 50);
        });
        
        // Test if the seat is clickable
        seat.style.cursor = 'pointer';
        const seatCode = seat.dataset.seatCode;
        const seatPrice = seat.dataset.price;
        seat.title = `Click to select ${seatCode} - PKR${seatPrice}`;
    });
    
    console.log('Click handlers attached to all seats');
    
    // Make updateBookingSummary globally accessible
    window.updateBookingSummary = updateBookingSummary;
    
    }, 100); // Wait 100ms for DOM to be ready
}

// Filter System
function initializeFilters() {
    const filterTags = document.querySelectorAll('.filter-tag');
    const genreSelect = document.getElementById('genreFilter');
    const languageSelect = document.getElementById('languageFilter');
    const ratingSelect = document.getElementById('ratingFilter');
    
    // Filter tag clicks
    filterTags.forEach(tag => {
        tag.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Remove active class from siblings
            const siblings = this.parentElement.querySelectorAll('.filter-tag');
            siblings.forEach(sibling => sibling.classList.remove('active'));
            
            // Add active class to clicked tag
            this.classList.add('active');
            
            // Apply filter
            const filterType = this.dataset.filter;
            const filterValue = this.dataset.value;
            applyFilter(filterType, filterValue);
        });
    });
    
    // Dropdown filters
    [genreSelect, languageSelect, ratingSelect].forEach(select => {
        if (select) {
            select.addEventListener('change', function() {
                applyFilters();
            });
        }
    });
}

function applyFilter(type, value) {
    const url = new URL(window.location);
    
    // Handle "all" filter - clear all filters
    if (type === 'all' || value === 'all') {
        url.searchParams.delete('genre');
        url.searchParams.delete('language');
        url.searchParams.delete('rating');
        url.searchParams.delete('availability');
        url.searchParams.delete('search');
    } else {
        // Clear other filters when applying a specific filter
        if (type === 'genre') {
            url.searchParams.delete('language');
            url.searchParams.delete('rating');
            url.searchParams.delete('availability');
        } else if (type === 'availability') {
            url.searchParams.delete('genre');
            url.searchParams.delete('language');
            url.searchParams.delete('rating');
        }
        
        // Set the new filter
        url.searchParams.set(type, value);
    }
    
    // Add anchor to scroll to movies section
    window.location.href = url.toString() + '#movies-section';
}

function applyFilters() {
    const url = new URL(window.location);
    
    const genre = document.getElementById('genreFilter')?.value;
    const language = document.getElementById('languageFilter')?.value;
    const rating = document.getElementById('ratingFilter')?.value;
    
    // Clear existing filters
    url.searchParams.delete('genre');
    url.searchParams.delete('language');
    url.searchParams.delete('rating');
    
    // Apply new filters
    if (genre && genre !== 'all') url.searchParams.set('genre', genre);
    if (language && language !== 'all') url.searchParams.set('language', language);
    if (rating && rating !== 'all') url.searchParams.set('rating', rating);
    
    window.location.href = url.toString();
}

// Search Functionality
function initializeSearch() {
    const searchForm = document.querySelector('form[action*="index.php"]');
    const searchInput = searchForm?.querySelector('input[name="search"]');
    
    if (searchInput) {
        // Add search suggestions (if needed)
        searchInput.addEventListener('input', debounce(function() {
            const query = this.value.trim();
            if (query.length > 2) {
                // Implement live search suggestions here if needed
            }
        }, 300));
    }
}

// Modal Enhancements
function initializeModals() {
    const modals = document.querySelectorAll('.modal');
    
    modals.forEach(modal => {
        modal.addEventListener('show.bs.modal', function() {
            this.classList.add('fade-in');
        });
        
        modal.addEventListener('hidden.bs.modal', function() {
            this.classList.remove('fade-in');
        });
    });
}

// Animation System
function initializeAnimations() {
    // Intersection Observer for scroll animations
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('fade-in');
            }
        });
    }, observerOptions);
    
    // Observe movie cards
    const movieCards = document.querySelectorAll('.movie-card');
    movieCards.forEach(card => {
        observer.observe(card);
    });
    
    // Observe other elements
    const animatedElements = document.querySelectorAll('.card, .booking-summary');
    animatedElements.forEach(element => {
        observer.observe(element);
    });
}

// Utility Functions
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function showAlert(message, type = 'info', duration = 5000) {
    // Create alert element
    const alert = document.createElement('div');
    alert.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    alert.style.cssText = 'top: 100px; right: 20px; z-index: 9999; min-width: 300px;';
    
    alert.innerHTML = `
        <i class="bi bi-${getAlertIcon(type)} me-2"></i>
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(alert);
    
    // Auto remove after duration
    setTimeout(() => {
        if (alert.parentElement) {
            alert.remove();
        }
    }, duration);
}

function getAlertIcon(type) {
    const icons = {
        'success': 'check-circle',
        'danger': 'exclamation-triangle',
        'warning': 'exclamation-triangle',
        'info': 'info-circle'
    };
    return icons[type] || 'info-circle';
}

// Trailer Modal
function openTrailer(trailerUrl) {
    const modal = document.getElementById('trailerModal');
    const iframe = modal?.querySelector('iframe');
    
    if (modal && iframe) {
        // Extract YouTube video ID
        const videoId = extractYouTubeId(trailerUrl);
        if (videoId) {
            iframe.src = `https://www.youtube.com/embed/${videoId}?autoplay=1`;
            const bsModal = new bootstrap.Modal(modal);
            bsModal.show();
        }
    }
}

function extractYouTubeId(url) {
    const regex = /(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/;
    const match = url.match(regex);
    return match ? match[1] : null;
}

// Close trailer when modal is hidden
document.addEventListener('hidden.bs.modal', function(e) {
    if (e.target.id === 'trailerModal') {
        const iframe = e.target.querySelector('iframe');
        if (iframe) {
            iframe.src = '';
        }
    }
});

// Booking Confirmation
function confirmBooking(showtimeId) {
    const selectedSeats = document.querySelectorAll('.seat.selected');
    if (selectedSeats.length === 0) {
        showAlert('Please select at least one seat.', 'warning');
        return false;
    }
    
    // Show confirmation modal or proceed with booking
    const confirmed = confirm('Confirm your booking? You will need to pay at reception.');
    return confirmed;
}

// Admin Functions
function deleteMovie(movieId) {
    if (confirm('Are you sure you want to delete this movie? This action cannot be undone.')) {
        window.location.href = `movies.php?action=delete&id=${movieId}`;
    }
}

function deleteShowtime(showtimeId) {
    if (confirm('Are you sure you want to delete this showtime?')) {
        window.location.href = `showtimes.php?action=delete&id=${showtimeId}`;
    }
}

function confirmPayment(bookingId) {
    if (confirm('Mark this booking as PAID?')) {
        window.location.href = `bookings.php?action=confirm&id=${bookingId}`;
    }
}

// Image Upload Preview
function previewImage(input, previewId) {
    const file = input.files[0];
    const preview = document.getElementById(previewId);
    
    if (file && preview) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
}

// Form Validation Enhancement
function validateBookingForm() {
    const selectedSeats = document.querySelectorAll('.seat.selected');
    const showtimeId = document.querySelector('input[name="showtime_id"]')?.value;
    
    if (!showtimeId) {
        showAlert('Invalid showtime selected.', 'danger');
        return false;
    }
    
    if (selectedSeats.length === 0) {
        showAlert('Please select at least one seat.', 'warning');
        return false;
    }
    
    return true;
}

// Auto-refresh for admin panels (optional)
function autoRefresh(interval = 60000) {
    if (document.body.dataset.autoRefresh === 'true') {
        setTimeout(() => {
            location.reload();
        }, interval);
    }
}

// Initialize auto-refresh for admin pages
if (window.location.pathname.includes('/admin/')) {
    autoRefresh(30000); // Refresh every 30 seconds
}

// Smooth scrolling for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// Loading states for forms
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function() {
        const submitBtn = this.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
            
            // Re-enable after 10 seconds as fallback
            setTimeout(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }, 10000);
        }
    });
});

// Dark theme toggle (if needed)
function toggleTheme() {
    document.body.classList.toggle('light-theme');
    localStorage.setItem('theme', document.body.classList.contains('light-theme') ? 'light' : 'dark');
}

// Load saved theme
const savedTheme = localStorage.getItem('theme');
if (savedTheme === 'light') {
    document.body.classList.add('light-theme');
}

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Escape key to close modals
    if (e.key === 'Escape') {
        const openModal = document.querySelector('.modal.show');
        if (openModal) {
            const modal = bootstrap.Modal.getInstance(openModal);
            modal?.hide();
        }
    }
    
    // Ctrl+F to focus search
    if (e.ctrlKey && e.key === 'f') {
        e.preventDefault();
        const searchInput = document.querySelector('input[name="search"]');
        if (searchInput) {
            searchInput.focus();
        }
    }
});

// Console welcome message
console.log('%c🎬 CineMax Movie Booking System', 'color: #e50914; font-size: 20px; font-weight: bold;');
console.log('%cWelcome to the Netflix-inspired movie booking experience!', 'color: #999; font-size: 14px;');
