<?php
$page_title = 'Manage Bookings';
require_once '../../includes/auth.php';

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

// Check if user is logged in
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Check if user is admin
if (!$auth->isAdmin()) {
    header('Location: login.php?error=access_denied');
    exit;
}

$action = $_GET['action'] ?? 'list';
$bookingId = (int)($_GET['id'] ?? 0);
$message = '';
$error = '';

// Handle actions
if ($action === 'confirm' && $bookingId) {
    try {
        $db->query("UPDATE bookings SET status = 'PAID' WHERE id = ? AND status = 'PENDING'", [$bookingId]);
        $message = 'Payment confirmed successfully!';
    } catch (Exception $e) {
        $error = 'Failed to confirm payment: ' . $e->getMessage();
    }
}

if ($action === 'cancel' && $bookingId) {
    try {
        // Check if booking exists and can be cancelled
        $booking = $db->fetch("SELECT status FROM bookings WHERE id = ?", [$bookingId]);
        if (!$booking) {
            $error = 'Booking not found';
        } elseif ($booking['status'] === 'CANCELLED') {
            $error = 'Booking is already cancelled';
        } else {
            $result = $db->query("UPDATE bookings SET status = 'CANCELLED' WHERE id = ? AND status != 'CANCELLED'", [$bookingId]);
            if ($result->rowCount() > 0) {
                $message = 'Booking cancelled successfully!';
            } else {
                $error = 'Booking could not be cancelled. It may have already been cancelled.';
            }
        }
    } catch (Exception $e) {
        $error = 'Failed to cancel booking: ' . $e->getMessage();
    }
}

// Get filter parameters
$statusFilter = $_GET['status'] ?? 'all';
$dateFilter = $_GET['date'] ?? '';

// Build query with filters
$sql = "
    SELECT b.*, u.name as user_name, u.email as user_email, 
           m.title as movie_title, m.poster_url,
           s.start_time, s.end_time, sc.name as screen_name,
           b.seats as seat_ids
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN showtimes s ON b.showtime_id = s.id
    JOIN movies m ON s.movie_id = m.id
    JOIN screens sc ON s.screen_id = sc.id
    WHERE 1=1
";

$params = [];

if ($statusFilter !== 'all') {
    $sql .= " AND b.status = ?";
    $params[] = $statusFilter;
}

if ($dateFilter) {
    $sql .= " AND DATE(s.start_time) = ?";
    $params[] = $dateFilter;
}

$sql .= " ORDER BY b.created_at DESC";

$bookings = $db->fetchAll($sql, $params);

// Process seat details for each booking
foreach ($bookings as &$booking) {
    $seatIds = json_decode($booking['seat_ids'], true);
    $seatDetails = [];
    
    if ($seatIds && is_array($seatIds)) {
        foreach ($seatIds as $seatId) {
            $seat = $db->fetch("SELECT seat_code, seat_type, row_number, col_number FROM seats WHERE id = ?", [$seatId]);
            if ($seat) {
                $seatDetails[] = $seat['seat_code'] . ' (' . $seat['seat_type'] . ')';
            }
        }
    }
    
    $booking['seat_details'] = implode(', ', $seatDetails);
    unset($booking['seat_ids']); // Remove the raw JSON data
}

// Get booking statistics
$stats = [
    'total' => $db->fetch("SELECT COUNT(*) as count FROM bookings")['count'],
    'pending' => $db->fetch("SELECT COUNT(*) as count FROM bookings WHERE status = 'PENDING'")['count'],
    'paid' => $db->fetch("SELECT COUNT(*) as count FROM bookings WHERE status = 'PAID'")['count'],
    'cancelled' => $db->fetch("SELECT COUNT(*) as count FROM bookings WHERE status = 'CANCELLED'")['count'],
    'revenue' => $db->fetch("SELECT SUM(total_price) as revenue FROM bookings WHERE status = 'PAID'")['revenue'] ?? 0,
];

include '../../includes/header.php';
include '../../includes/admin_navbar.php';
?>

<div class="container-fluid py-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="text-light mb-1">
                        <i class="bi bi-receipt me-2"></i>Manage Bookings
                    </h2>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Dashboard</a></li>
                            <li class="breadcrumb-item active">Bookings</li>
                        </ol>
                    </nav>
                </div>
                <div>
                    <button class="btn btn-outline-info" onclick="location.reload()">
                        <i class="bi bi-arrow-clockwise me-2"></i>Refresh
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Messages -->
    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i><?php echo htmlspecialchars($message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-netflix-card text-center">
                <div class="card-body">
                    <i class="bi bi-receipt text-info mb-2" style="font-size: 2rem;"></i>
                    <h4 class="text-light"><?php echo $stats['total']; ?></h4>
                    <p class="text-muted mb-0">Total Bookings</p>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-netflix-card text-center">
                <div class="card-body">
                    <i class="bi bi-clock text-warning mb-2" style="font-size: 2rem;"></i>
                    <h4 class="text-light"><?php echo $stats['pending']; ?></h4>
                    <p class="text-muted mb-0">Pending Payment</p>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-netflix-card text-center">
                <div class="card-body">
                    <i class="bi bi-check-circle text-success mb-2" style="font-size: 2rem;"></i>
                    <h4 class="text-light"><?php echo $stats['paid']; ?></h4>
                    <p class="text-muted mb-0">Confirmed</p>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-netflix-card text-center">
                <div class="card-body">
                    <i class="bi bi-currency-dollar text-danger mb-2" style="font-size: 2rem;"></i>
                    <h4 class="text-light">PKR<?php echo number_format($stats['revenue'], 2); ?></h4>
                    <p class="text-muted mb-0">Total Revenue</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card bg-netflix-card">
                <div class="card-body">
                    <form method="GET" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label for="status" class="form-label text-light">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All Status</option>
                                <option value="PENDING" <?php echo $statusFilter === 'PENDING' ? 'selected' : ''; ?>>Pending</option>
                                <option value="PAID" <?php echo $statusFilter === 'PAID' ? 'selected' : ''; ?>>Paid</option>
                                <option value="CANCELLED" <?php echo $statusFilter === 'CANCELLED' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        
                        <div class="col-md-4">
                            <label for="date" class="form-label text-light">Show Date</label>
                            <input type="date" class="form-control" id="date" name="date" value="<?php echo htmlspecialchars($dateFilter); ?>">
                        </div>
                        
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-danger me-2">
                                <i class="bi bi-funnel me-2"></i>Filter
                            </button>
                            <a href="bookings.php" class="btn btn-outline-light">
                                <i class="bi bi-x-circle me-2"></i>Clear
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bookings List -->
    <div class="row">
        <div class="col-12">
            <div class="card bg-netflix-card">
                <div class="card-header">
                    <h5 class="text-light mb-0">
                        Bookings (<?php echo count($bookings); ?> results)
                        <?php if ($statusFilter !== 'all'): ?>
                            - <span class="badge bg-info"><?php echo ucfirst($statusFilter); ?></span>
                        <?php endif; ?>
                    </h5>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($bookings)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-receipt text-muted" style="font-size: 4rem;"></i>
                            <h4 class="mt-3 text-muted">No Bookings Found</h4>
                            <p class="text-muted">No bookings match your current filters.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-dark table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Booking ID</th>
                                        <th>Customer</th>
                                        <th>Movie & Show</th>
                                        <th>Seats</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Booked On</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bookings as $booking): ?>
                                        <tr>
                                            <td>
                                                <strong class="text-light">#<?php echo $booking['id']; ?></strong>
                                            </td>
                                            <td>
                                                <div>
                                                    <strong class="text-light"><?php echo htmlspecialchars($booking['user_name']); ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($booking['user_email']); ?></small>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <img src="<?php echo htmlspecialchars(getImageUrl($booking['poster_url'])); ?>" 
                                                         alt="<?php echo htmlspecialchars($booking['movie_title']); ?>"
                                                         class="rounded me-2" 
                                                         style="width: 40px; height: 60px; object-fit: cover;"
                                                         onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNjAiIHZpZXdCb3g9IjAgMCA0MCA2MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHJlY3Qgd2lkdGg9IjQwIiBoZWlnaHQ9IjYwIiBmaWxsPSIjMzMzIi8+CjxwYXRoIGQ9Ik0yMCAzMEwyNSAzNUgxNUwyMCAzMFoiIGZpbGw9IiM2NjYiLz4KPHR4dCB4PSIyMCIgeT0iNDAiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSI2IiBmaWxsPSIjOTk5IiB0ZXh0LWFuY2hvcj0ibWlkZGxlIj5ObyBJbWFnZTwvdGV4dD4KPC9zdmc+Cg=='; this.onerror=null;">
                                                    <div>
                                                        <h6 class="text-light mb-1"><?php echo htmlspecialchars($booking['movie_title']); ?></h6>
                                                        <small class="text-muted d-block"><?php echo htmlspecialchars($booking['screen_name']); ?></small>
                                                        <small class="text-muted">
                                                            <?php echo date('M j, g:i A', strtotime($booking['start_time'])); ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <small class="text-light"><?php echo htmlspecialchars($booking['seat_details']); ?></small>
                                            </td>
                                            <td>
                                                <strong class="text-light">PKR<?php echo number_format($booking['total_price'], 2); ?></strong>
                                            </td>
                                            <td>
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
                                                <?php if ($booking['status'] === 'PENDING' && strtotime($booking['start_time']) < time()): ?>
                                                    <br><small class="text-danger">Expired</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo date('M j, Y g:i A', strtotime($booking['created_at'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <?php if ($booking['status'] === 'PENDING'): ?>
                                                        <button class="btn btn-success" 
                                                                onclick="confirmPayment(<?php echo $booking['id']; ?>)"
                                                                title="Confirm Payment">
                                                            <i class="bi bi-check-circle"></i>
                                                        </button>
                                                        <button class="btn btn-danger" 
                                                                onclick="cancelBooking(<?php echo $booking['id']; ?>)"
                                                                title="Cancel Booking">
                                                            <i class="bi bi-x-circle"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                    <button class="btn btn-outline-info" 
                                                            onclick="viewBookingDetails(<?php echo $booking['id']; ?>)"
                                                            title="View Details">
                                                        <i class="bi bi-eye"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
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
// Confirm payment
function confirmPayment(bookingId) {
    if (confirm('Mark this booking as PAID? The customer has completed the payment at reception.')) {
        window.location.href = `bookings.php?action=confirm&id=${bookingId}`;
    }
}

// Cancel booking
function cancelBooking(bookingId) {
    if (confirm('Cancel this booking? This action cannot be undone.')) {
        window.location.href = `bookings.php?action=cancel&id=${bookingId}`;
    }
}

// View booking details
function viewBookingDetails(bookingId) {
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
    
    // In a real implementation, you would fetch detailed booking information via AJAX
    setTimeout(() => {
        document.getElementById('bookingDetailsContent').innerHTML = `
            <div class="text-center">
                <h4 class="text-light">Booking #${bookingId}</h4>
                <p class="text-muted">Detailed booking information would be displayed here.</p>
                <p class="text-muted">This would include full customer details, seat map, payment history, etc.</p>
                <div class="mt-4">
                    <button class="btn btn-outline-light" onclick="printTicket(${bookingId})">
                        <i class="bi bi-printer me-2"></i>Print Ticket
                    </button>
                    <button class="btn btn-outline-info ms-2" onclick="sendEmail(${bookingId})">
                        <i class="bi bi-envelope me-2"></i>Send Email
                    </button>
                </div>
            </div>
        `;
    }, 1000);
}

// Print ticket (placeholder)
function printTicket(bookingId) {
    alert('Print ticket functionality would be implemented here.');
}

// Send email (placeholder)
function sendEmail(bookingId) {
    alert('Send email functionality would be implemented here.');
}

// Auto-refresh for pending bookings
document.body.dataset.autoRefresh = 'true';

// Real-time updates for pending payments
function checkPendingPayments() {
    const pendingBadges = document.querySelectorAll('.badge.bg-warning');
    console.log(`Checking ${pendingBadges.length} pending payments...`);
    // You could implement real-time payment status updates here
}

// Check every 30 seconds
setInterval(checkPendingPayments, 30000);

// Initialize animations
document.addEventListener('DOMContentLoaded', function() {
    const rows = document.querySelectorAll('tbody tr');
    rows.forEach((row, index) => {
        row.style.animationDelay = `${index * 0.05}s`;
        row.classList.add('fade-in');
    });
});
</script>

<?php include '../../includes/footer.php'; ?>
