<?php
$page_title = 'Book Tickets';
require_once '../includes/auth.php';

// Helper function to get correct image URL
function getImageUrl($posterUrl) {
    if (empty($posterUrl)) {
        return '';
    }
    
    // If it's already a full URL, return as is
    if (strpos($posterUrl, 'http') === 0) {
        return $posterUrl;
    }
    
    // If it's a relative path, make it relative to the project root
    if (strpos($posterUrl, 'uploads/') === 0) {
        return '../' . $posterUrl;
    }
    
    return $posterUrl;
}

// Require login for booking
$auth->requireLogin();

$showtimeId = (int)($_GET['showtime'] ?? 0);
if (!$showtimeId) {
    header('Location: index.php');
    exit;
}

// Get showtime details with movie and screen info
$showtime = $db->fetch("
    SELECT s.*, m.title, m.poster_url, m.runtime, m.rating, 
           sc.name as screen_name, sc.`rows`, sc.`cols`
    FROM showtimes s
    JOIN movies m ON s.movie_id = m.id
    JOIN screens sc ON s.screen_id = sc.id
    WHERE s.id = ? AND s.bookable = 1 AND s.start_time > NOW()
", [$showtimeId]);

if (!$showtime) {
    header('Location: index.php?message=invalid_showtime');
    exit;
}

// Get all seats for this screen
try {
    $seats = $db->fetchAll("
        SELECT * FROM seats 
        WHERE screen_id = ? 
        ORDER BY row_number, col_number
    ", [$showtime['screen_id']]);
} catch (Exception $e) {
    error_log("Error fetching seats: " . $e->getMessage());
    echo "Error loading seats. Please try again.";
    exit;
}

// Debug: Check seats data
if (empty($seats)) {
    echo "No seats found for screen ID: " . $showtime['screen_id'];
    exit;
}

// Debug: Check seats structure
error_log("Seats count: " . count($seats));
error_log("Showtime screen_id: " . $showtime['screen_id']);
if (isset($seats[0])) {
    error_log("First seat data: " . print_r($seats[0], true));
    error_log("First seat type: " . gettype($seats[0]));
}

// Get booked seats for this showtime
$bookedSeats = $db->fetchAll("
    SELECT seats 
    FROM bookings b
    WHERE b.showtime_id = ? AND b.status IN ('PENDING', 'PAID')
", [$showtimeId]);

// Process JSON seats data
$bookedSeatIds = [];
foreach ($bookedSeats as $booking) {
    $seats = json_decode($booking['seats'], true);
    if (is_array($seats)) {
        $bookedSeatIds = array_merge($bookedSeatIds, $seats);
    }
}

// Process booking submission
$error = '';
$success = '';

// Debug: Log POST data
if ($_POST) {
    error_log("Booking POST data: " . print_r($_POST, true));
}

if ($_POST && isset($_POST['seats']) && isset($_POST['total_price'])) {
    $selectedSeatIds = json_decode($_POST['seats'], true);
    $totalPrice = (float)$_POST['total_price']; // Total price without convenience fee
    $userId = $_SESSION['user_id'];
    
    if (empty($selectedSeatIds)) {
        $error = 'Please select at least one seat.';
    } else {
        // Verify seats are still available
        $conflictSeats = $db->fetchAll("
            SELECT seats 
            FROM bookings b
            WHERE b.showtime_id = ? AND b.status IN ('PENDING', 'PAID')
        ", [$showtimeId]);
        
        $conflictSeatIds = [];
        foreach ($conflictSeats as $booking) {
            $seats = json_decode($booking['seats'], true);
            if (is_array($seats)) {
                $conflictSeatIds = array_merge($conflictSeatIds, $seats);
            }
        }
        
        $hasConflict = !empty(array_intersect($selectedSeatIds, $conflictSeatIds));
        
        if ($hasConflict) {
            $error = 'Some selected seats are no longer available. Please refresh and select again.';
        } else {
            // Create booking
            try {
                $db->query(
                    "INSERT INTO bookings (user_id, showtime_id, seats, total_price, status) VALUES (?, ?, ?, ?, 'PENDING')",
                    [$userId, $showtimeId, json_encode($selectedSeatIds), $totalPrice]
                );
                
                header('Location: dashboard.php?message=booking_success');
                exit;
            } catch (Exception $e) {
                $error = 'Booking failed. Please try again.';
            }
        }
    }
}

include '../includes/header.php';
?>

<div class="container py-4">
    <!-- Booking Header -->
    <div class="row mb-4">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Home</a></li>
                    <li class="breadcrumb-item"><a href="movie.php?id=<?php echo $showtime['movie_id']; ?>" class="text-decoration-none"><?php echo htmlspecialchars($showtime['title']); ?></a></li>
                    <li class="breadcrumb-item active">Book Tickets</li>
                </ol>
            </nav>
            
            <div class="card bg-netflix-card">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-2">
                            <img src="<?php echo htmlspecialchars(getImageUrl($showtime['poster_url'])); ?>" 
                                 alt="<?php echo htmlspecialchars($showtime['title']); ?>"
                                 class="img-fluid rounded"
                                 style="max-height: 120px;"
                                 onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTIwIiBoZWlnaHQ9IjE4MCIgdmlld0JveD0iMCAwIDEyMCAxODAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIxMjAiIGhlaWdodD0iMTgwIiBmaWxsPSIjMzMzIi8+CjxwYXRoIGQ9Ik02MCA5MEw3NSAxMDVINDU2MCA5MFoiIGZpbGw9IiM2NjYiLz4KPHR4dCB4PSI2MCIgeT0iMTIwIiBmb250LWZhbWlseT0iQXJpYWwiIGZvbnQtc2l6ZT0iMTAiIGZpbGw9IiM5OTkiIHRleHQtYW5jaG9yPSJtaWRkbGUiPk5vIEltYWdlPC90ZXh0Pgo8L3N2Zz4K'; this.onerror=null;">
                        </div>
                        <div class="col-md-6">
                            <h4 class="text-light mb-2"><?php echo htmlspecialchars($showtime['title']); ?></h4>
                            <div class="text-muted">
                                <p class="mb-1">
                                    <i class="bi bi-calendar3 me-2"></i>
                                    <?php echo date('l, F j, Y', strtotime($showtime['start_time'])); ?>
                                </p>
                                <p class="mb-1">
                                    <i class="bi bi-clock me-2"></i>
                                    <?php echo date('g:i A', strtotime($showtime['start_time'])); ?> - <?php echo date('g:i A', strtotime($showtime['end_time'])); ?>
                                </p>
                                <p class="mb-0">
                                    <i class="bi bi-geo-alt me-2"></i>
                                    <?php echo htmlspecialchars($showtime['screen_name']); ?>
                                </p>
                            </div>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <span class="badge bg-danger fs-6 px-3 py-2"><?php echo htmlspecialchars($showtime['rating']); ?></span>
                            <p class="text-muted mt-2 mb-0">
                                <i class="bi bi-clock me-1"></i>
                                <?php echo $showtime['runtime']; ?> minutes
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <div class="row">
        <!-- Seat Map -->
        <div class="col-lg-8">
            <div class="seat-map">
                <h5 class="text-light mb-4">
                    <i class="bi bi-grid-3x3-gap me-2"></i>Select Your Seats
                </h5>
                
                <!-- Screen -->
                <div class="screen"></div>
                
                <!-- Seats Grid -->
                <div class="seats-grid">
                    <?php
                    // Group seats by row
                    $seatsByRow = [];
                    foreach ($seats as $seat) {
                        // Check if seat is an array and has the required keys
                        if (is_array($seat) && isset($seat['row_number'])) {
                            $seatsByRow[$seat['row_number']][] = $seat;
                        } else {
                            error_log("Invalid seat data: " . print_r($seat, true));
                        }
                    }
                    
                    foreach ($seatsByRow as $rowNum => $rowSeats):
                    ?>
                        <div class="seat-row">
                            <div class="row-label"><?php echo chr(64 + $rowNum); ?></div>
                            <?php foreach ($rowSeats as $seat): ?>
                                <div class="seat <?php 
                                    if (in_array($seat['id'], $bookedSeatIds)) {
                                        echo 'occupied';
                                    } else {
                                        echo 'available';
                                    }
                                ?>"
                                     data-seat-id="<?php echo $seat['id']; ?>"
                                     data-seat-code="<?php echo htmlspecialchars($seat['seat_code']); ?>"
                                     data-price="<?php echo $seat['price']; ?>"
                                     title="<?php echo htmlspecialchars($seat['seat_code']) . ' - PKR' . $seat['price']; ?>">
                                    <?php echo $seat['col_number']; ?>
                                </div>
                            <?php endforeach; ?>
                            <div class="row-label"><?php echo chr(64 + $rowNum); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Seat Legend -->
                <div class="seat-legend">
                    <div class="legend-item">
                        <div class="legend-seat seat available"></div>
                        <span class="text-light">Available</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-seat seat occupied"></div>
                        <span class="text-light">Occupied</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Booking Summary -->
        <div class="col-lg-4">
            <div class="booking-summary">
                <h5 class="text-light mb-4">
                    <i class="bi bi-receipt me-2"></i>Booking Summary
                </h5>
                
                <div class="mb-3">
                    <h6 class="text-light">Selected Seats:</h6>
                    <div id="selectedSeats">
                        <span class="text-muted">No seats selected</span>
                    </div>
                </div>
                
                <hr class="border-secondary">
                
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Subtotal:</span>
                    <span class="text-light">PKR<span id="totalPrice">0.00</span></span>
                </div>
                
                
                <hr class="border-secondary">
                
                <div class="d-flex justify-content-between mb-4">
                    <strong class="text-light">Total Amount:</strong>
                    <strong class="text-danger">PKR<span id="finalTotal">0.00</span></strong>
                </div>
                
                <form method="POST" id="bookingForm">
                    <input type="hidden" name="showtime_id" value="<?php echo $showtimeId; ?>">
                    
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>Payment:</strong> Cash payment at reception counter after booking confirmation.
                    </div>
                    
                    <button type="submit" id="bookButton" class="btn btn-danger btn-lg w-100" disabled>
                        <i class="bi bi-credit-card me-2"></i>Confirm Booking
                    </button>
                </form>
                
                <div class="mt-3">
                    <small class="text-muted">
                        <i class="bi bi-shield-check me-1"></i>
                        Your booking will be held for 15 minutes for payment.
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Total calculation is now handled in main.js

// Initialize seat selection
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded, initializing seat selection...');
    
    // Check if initializeSeatSelection function exists
    if (typeof initializeSeatSelection === 'function') {
        console.log('initializeSeatSelection function found, calling it...');
        try {
            initializeSeatSelection();
            console.log('initializeSeatSelection completed successfully');
        } catch (error) {
            console.error('Error in initializeSeatSelection:', error);
        }
    } else {
        console.error('initializeSeatSelection function not found!');
    }
    
    // updateBookingSummary is now handled in main.js
});

// Auto-refresh seat availability every 30 seconds
setInterval(function() {
    // You could implement real-time seat updates here
    console.log('Checking seat availability...');
}, 30000);

// Additional seat selection improvements
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded, initializing seat selection...');
    
    // Wait a bit for everything to load
    setTimeout(() => {
        const allSeats = document.querySelectorAll('.seat');
        console.log('Found seats:', allSeats.length);
        
        allSeats.forEach(seat => {
            if (!seat.classList.contains('occupied')) {
                seat.classList.add('available');
                seat.style.cursor = 'pointer';
            } else {
                seat.style.cursor = 'not-allowed';
            }
        });
        
        console.log('Available seats:', document.querySelectorAll('.seat.available').length);
        
        // Force initialize seat selection
        if (typeof initializeSeatSelection === 'function') {
            console.log('Calling initializeSeatSelection...');
            initializeSeatSelection();
        } else {
            console.log('initializeSeatSelection function not found!');
        }
        
    }, 200);
});

// Debug: Add form submission logging
document.addEventListener('DOMContentLoaded', function() {
    const bookingForm = document.getElementById('bookingForm');
    if (bookingForm) {
        bookingForm.addEventListener('submit', function(e) {
            console.log('Form submitted!');
            console.log('Form data:', new FormData(this));
            
            const seatsInput = this.querySelector('input[name="seats"]');
            const totalInput = this.querySelector('input[name="total_price"]');
            
            console.log('Seats input:', seatsInput ? seatsInput.value : 'Not found');
            console.log('Total input:', totalInput ? totalInput.value : 'Not found');
        });
    }
    
    // Debug: Check if seats are found
    setTimeout(function() {
        const seats = document.querySelectorAll('.seat.available');
        console.log('Debug: Found', seats.length, 'available seats');
        
        if (seats.length === 0) {
            console.log('No seats found! Checking all seats...');
            const allSeats = document.querySelectorAll('.seat');
            console.log('Total seats found:', allSeats.length);
            
            allSeats.forEach((seat, index) => {
                console.log(`Seat ${index}:`, seat.className, seat.dataset);
            });
        } else {
            console.log('Seats found, main handler should work');
        }
        
        // Test display elements
        const selectedSeatsDisplay = document.getElementById('selectedSeats');
        const totalPriceDisplay = document.getElementById('totalPrice');
        console.log('Display elements test:');
        console.log('selectedSeatsDisplay:', selectedSeatsDisplay);
        console.log('totalPriceDisplay:', totalPriceDisplay);
        
        if (selectedSeatsDisplay) {
            console.log('Testing selectedSeatsDisplay update...');
            selectedSeatsDisplay.innerHTML = '<span class="badge bg-danger me-1">TEST</span>';
            setTimeout(() => {
                selectedSeatsDisplay.innerHTML = '<span class="text-muted">No seats selected</span>';
            }, 2000);
        }
        
        // Test total display update
        console.log('Testing total display update...');
        updateTotalDisplay();
        
        // Test buttons removed - seat selection is now working!
    }, 1000);
});
</script>

<?php include '../includes/footer.php'; ?>
