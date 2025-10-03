<?php
$page_title = 'My Dashboard';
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

// Require login
$auth->requireLogin();

$userId = $_SESSION['user_id'];

// Get user's active bookings (exclude cancelled)
$bookings = $db->fetchAll("
    SELECT b.*, m.title, m.poster_url, s.start_time, s.end_time, sc.name as screen_name,
           b.seats as seat_ids
    FROM bookings b
    JOIN showtimes s ON b.showtime_id = s.id
    JOIN movies m ON s.movie_id = m.id
    JOIN screens sc ON s.screen_id = sc.id
    WHERE b.user_id = ? AND b.status != 'CANCELLED'
    ORDER BY b.created_at DESC
", [$userId]);

// Process seat details for each booking
foreach ($bookings as &$booking) {
    $seatIds = json_decode($booking['seat_ids'], true);
    $seatDetails = [];
    
    if ($seatIds && is_array($seatIds)) {
        foreach ($seatIds as $seatId) {
            $seat = $db->fetch("SELECT seat_code, price FROM seats WHERE id = ?", [$seatId]);
            if ($seat) {
                $seatDetails[] = $seat['seat_code'] . ' (PKR' . $seat['price'] . ')';
            }
        }
    }
    
    $booking['seat_details'] = implode(', ', $seatDetails);
    unset($booking['seat_ids']); // Remove the raw JSON data
}

// Get booking statistics (exclude cancelled bookings from total)
$stats = $db->fetch("
    SELECT 
        COUNT(CASE WHEN status != 'CANCELLED' THEN 1 END) as total_bookings,
        SUM(CASE WHEN status = 'PAID' THEN 1 ELSE 0 END) as paid_bookings,
        SUM(CASE WHEN status = 'PENDING' THEN 1 ELSE 0 END) as pending_bookings,
        SUM(CASE WHEN status = 'CANCELLED' THEN 1 ELSE 0 END) as cancelled_bookings,
        SUM(CASE WHEN status = 'PAID' THEN total_price ELSE 0 END) as total_spent
    FROM bookings 
    WHERE user_id = ?
", [$userId]);

include '../includes/header.php';
?>

<div class="container py-4">
    <!-- Welcome Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="text-light mb-1">Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h2>
                    <p class="text-muted mb-0">Manage your movie bookings and preferences</p>
                </div>
                <div>
                    <a href="index.php" class="btn btn-outline-danger">
                        <i class="bi bi-film me-2"></i>Browse Movies
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Success/Error Messages -->
    <?php if (isset($_GET['message'])): ?>
        <div class="row mb-4">
            <div class="col-12">
                <?php if ($_GET['message'] === 'booking_success'): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="bi bi-check-circle me-2"></i>
                        <strong>Booking Confirmed!</strong> Please visit the reception counter to complete payment within 15 minutes.
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Statistics Cards -->
    <div class="row mb-5">
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="card bg-netflix-card h-100">
                <div class="card-body text-center">
                    <i class="bi bi-ticket-perforated text-danger mb-3" style="font-size: 2.5rem;"></i>
                    <h3 class="text-light"><?php echo $stats['total_bookings']; ?></h3>
                    <p class="text-muted mb-0">Total Bookings</p>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="card bg-netflix-card h-100">
                <div class="card-body text-center">
                    <i class="bi bi-check-circle text-success mb-3" style="font-size: 2.5rem;"></i>
                    <h3 class="text-light"><?php echo $stats['paid_bookings']; ?></h3>
                    <p class="text-muted mb-0">Confirmed</p>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="card bg-netflix-card h-100">
                <div class="card-body text-center">
                    <i class="bi bi-clock text-warning mb-3" style="font-size: 2.5rem;"></i>
                    <h3 class="text-light"><?php echo $stats['pending_bookings']; ?></h3>
                    <p class="text-muted mb-0">Pending Payment</p>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="card bg-netflix-card h-100">
                <div class="card-body text-center">
                    <i class="bi bi-currency-dollar text-info mb-3" style="font-size: 2.5rem;"></i>
                    <h3 class="text-light">PKR<?php echo number_format($stats['total_spent'], 2); ?></h3>
                    <p class="text-muted mb-0">Total Spent</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bookings Section -->
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3 class="text-light mb-0">
                    <i class="bi bi-list-ul me-2"></i>My Bookings
                </h3>
                <div class="btn-group" role="group">
                    <input type="radio" class="btn-check" name="statusFilter" id="all" value="all" checked>
                    <label class="btn btn-outline-secondary" for="all">All</label>
                    
                    <input type="radio" class="btn-check" name="statusFilter" id="pending" value="PENDING">
                    <label class="btn btn-outline-warning" for="pending">Pending</label>
                    
                    <input type="radio" class="btn-check" name="statusFilter" id="paid" value="PAID">
                    <label class="btn btn-outline-success" for="paid">Paid</label>
                    
                    <input type="radio" class="btn-check" name="statusFilter" id="cancelled" value="CANCELLED">
                    <label class="btn btn-outline-danger" for="cancelled">Cancelled</label>
                </div>
            </div>
            
            <?php if (empty($bookings)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-ticket text-muted" style="font-size: 4rem;"></i>
                    <h4 class="mt-3 text-muted">No Bookings Yet</h4>
                    <p class="text-muted">You haven't made any movie bookings. Start exploring our movies!</p>
                    <a href="index.php" class="btn btn-danger">
                        <i class="bi bi-film me-2"></i>Browse Movies
                    </a>
                </div>
            <?php else: ?>
                <div class="row" id="bookingsContainer">
                    <?php foreach ($bookings as $booking): ?>
                        <div class="col-lg-6 mb-4 booking-item" data-status="<?php echo $booking['status']; ?>" data-booking-id="<?php echo $booking['id']; ?>">
                            <div class="card bg-netflix-card h-100">
                                <div class="row g-0 h-100">
                                    <div class="col-md-4">
                                        <img src="<?php echo htmlspecialchars(getImageUrl($booking['poster_url'])); ?>" 
                                             alt="<?php echo htmlspecialchars($booking['title']); ?>"
                                             class="img-fluid rounded-start h-100 w-100" 
                                             style="object-fit: cover; min-height: 200px;"
                                             onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjMwMCIgdmlld0JveD0iMCAwIDIwMCAzMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyMDAiIGhlaWdodD0iMzAwIiBmaWxsPSIjMzMzIi8+CjxwYXRoIGQ9Ik0xMDAgMTUwTDEyNSAxNzVINzVMMTAwIDE1MFoiIGZpbGw9IiM2NjYiLz4KPHR4dCB4PSIxMDAiIHk9IjIwMCIgZm9udC1mYW1pbHk9IkFyaWFsIiBmb250LXNpemU9IjE0IiBmaWxsPSIjOTk5IiB0ZXh0LWFuY2hvcj0ibWlkZGxlIj5JbWFnZSBOb3QgRm91bmQ8L3RleHQ+Cjwvc3ZnPgo='; this.onerror=null;">
                                    </div>
                                    <div class="col-md-8">
                                        <div class="card-body h-100 d-flex flex-column">
                                            <div class="flex-grow-1">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <h5 class="card-title text-light mb-1">
                                                        <?php echo htmlspecialchars($booking['title']); ?>
                                                    </h5>
                                                    <span class="badge bg-<?php 
                                                        echo match($booking['status']) {
                                                            'PAID' => 'success',
                                                            'PENDING' => 'warning',
                                                            'CANCELLED' => 'danger',
                                                            default => 'secondary'
                                                        };
                                                    ?>">
                                                        <?php echo $booking['status']; ?>
                                                    </span>
                                                </div>
                                                
                                                <div class="booking-details mb-3">
                                                    <p class="text-muted mb-1">
                                                        <i class="bi bi-calendar3 me-2"></i>
                                                        <?php echo date('M j, Y', strtotime($booking['start_time'])); ?>
                                                    </p>
                                                    <p class="text-muted mb-1">
                                                        <i class="bi bi-clock me-2"></i>
                                                        <?php echo date('g:i A', strtotime($booking['start_time'])); ?>
                                                    </p>
                                                    <p class="text-muted mb-1">
                                                        <i class="bi bi-geo-alt me-2"></i>
                                                        <?php echo htmlspecialchars($booking['screen_name']); ?>
                                                    </p>
                                                    <p class="text-muted mb-2">
                                                        <i class="bi bi-chair me-2"></i>
                                                        <?php echo htmlspecialchars($booking['seat_details']); ?>
                                                    </p>
                                                </div>
                                            </div>
                                            
                                            <div class="booking-footer">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <strong class="text-danger">PKR<?php echo number_format($booking['total_price'], 2); ?></strong>
                                                        <br>
                                                        <small class="text-muted">
                                                            Booked on <?php echo date('M j', strtotime($booking['created_at'])); ?>
                                                        </small>
                                                    </div>
                                                    <div>
                                                        <?php 
                                                        $canCancel = in_array($booking['status'], ['PENDING', 'PAID']) && strtotime($booking['start_time']) > time();
                                                        ?>
                                                        <?php if ($canCancel): ?>
                                                            <button class="btn btn-sm btn-outline-danger" 
                                                                    onclick="cancelBooking(<?php echo $booking['id']; ?>)">
                                                                <i class="bi bi-x-circle me-1"></i>Cancel
                                                            </button>
                                                        <?php endif; ?>
                                                        
                                                        <button class="btn btn-sm btn-outline-info" 
                                                                onclick="showBookingDetails(<?php echo $booking['id']; ?>)">
                                                            <i class="bi bi-eye me-1"></i>Details
                                                        </button>
                                                    </div>
                                                </div>
                                                
                                                <?php if ($booking['status'] === 'PENDING'): ?>
                                                    <div class="mt-2">
                                                        <small class="text-warning">
                                                            <i class="bi bi-exclamation-triangle me-1"></i>
                                                            Please complete payment at reception counter
                                                        </small>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Booking Details Modal -->
<div class="modal fade" id="bookingDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content bg-netflix-card">
            <div class="modal-header border-secondary">
                <h5 class="modal-title text-light">
                    <i class="bi bi-receipt me-2"></i>Booking Details
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="bookingDetailsContent">
                <!-- Content will be loaded dynamically -->
            </div>
        </div>
    </div>
</div>

<script>
// Filter bookings by status
document.querySelectorAll('input[name="statusFilter"]').forEach(radio => {
    radio.addEventListener('change', function() {
        const status = this.value;
        const bookings = document.querySelectorAll('.booking-item');
        
        bookings.forEach(booking => {
            if (status === 'all' || booking.dataset.status === status) {
                booking.style.display = 'block';
                booking.classList.add('fade-in');
            } else {
                booking.style.display = 'none';
            }
        });
    });
});

// Cancel booking function
function cancelBooking(bookingId) {
    console.log('Attempting to cancel booking ID:', bookingId);
    
    // Prevent multiple clicks
    const cancelButton = document.querySelector(`[onclick="cancelBooking(${bookingId})"]`);
    if (cancelButton && cancelButton.disabled) {
        console.log('Cancel request already in progress');
        return;
    }
    
    if (confirm('Are you sure you want to cancel this booking?')) {
        // Disable the button to prevent multiple clicks
        if (cancelButton) {
            cancelButton.disabled = true;
            cancelButton.innerHTML = '<i class="bi bi-hourglass-split"></i> Cancelling...';
        }
        
        fetch('cancel_booking.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ booking_id: bookingId })
        })
        .then(response => {
            console.log('Response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Response data:', data);
            if (data.success) {
                showAlert('Booking cancelled successfully', 'success');
                // Hide the booking row instead of reloading the page
                const bookingRow = document.querySelector(`[data-booking-id="${bookingId}"]`);
                if (bookingRow) {
                    bookingRow.style.opacity = '0.5';
                    bookingRow.style.textDecoration = 'line-through';
                    setTimeout(() => {
                        bookingRow.remove();
                    }, 1000);
                } else {
                    // Fallback to page reload if row not found
                    setTimeout(() => location.reload(), 1500);
                }
            } else {
                showAlert('Failed to cancel booking: ' + data.message, 'danger');
                // Re-enable the button on failure
                if (cancelButton) {
                    cancelButton.disabled = false;
                    cancelButton.innerHTML = '<i class="bi bi-x-circle"></i> Cancel';
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('An error occurred while cancelling the booking', 'danger');
            // Re-enable the button on error
            if (cancelButton) {
                cancelButton.disabled = false;
                cancelButton.innerHTML = '<i class="bi bi-x-circle"></i> Cancel';
            }
        });
    }
}

// Show booking details
function showBookingDetails(bookingId) {
    // You would fetch and display detailed booking information
    const modal = new bootstrap.Modal(document.getElementById('bookingDetailsModal'));
    document.getElementById('bookingDetailsContent').innerHTML = `
        <div class="text-center">
            <div class="spinner-border text-danger" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-2 text-muted">Loading booking details...</p>
        </div>
    `;
    modal.show();
    
    // Simulate loading (replace with actual AJAX call)
    setTimeout(() => {
        document.getElementById('bookingDetailsContent').innerHTML = `
            <div class="text-center">
                <p class="text-muted">Detailed booking information would be displayed here.</p>
                <p class="text-muted">This would include QR code, payment details, terms, etc.</p>
            </div>
        `;
    }, 1000);
}

// Initialize animations
document.addEventListener('DOMContentLoaded', function() {
    const bookingItems = document.querySelectorAll('.booking-item');
    bookingItems.forEach((item, index) => {
        item.style.animationDelay = `${index * 0.1}s`;
        item.classList.add('fade-in');
    });
});
</script>

<?php include '../includes/footer.php'; ?>
