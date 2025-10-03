<?php
$page_title = 'Admin Dashboard';
require_once '../../includes/auth.php';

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

// Get dashboard statistics
$stats = [
    'total_movies' => $db->fetch("SELECT COUNT(*) as count FROM movies")['count'],
    'active_movies' => $db->fetch("SELECT COUNT(*) as count FROM movies WHERE bookable = 1")['count'],
    'total_screens' => $db->fetch("SELECT COUNT(*) as count FROM screens")['count'],
    'total_showtimes' => $db->fetch("SELECT COUNT(*) as count FROM showtimes WHERE start_time > NOW()")['count'],
    'total_bookings' => $db->fetch("SELECT COUNT(*) as count FROM bookings")['count'],
    'pending_payments' => $db->fetch("SELECT COUNT(*) as count FROM bookings WHERE status = 'PENDING'")['count'],
    'confirmed_bookings' => $db->fetch("SELECT COUNT(*) as count FROM bookings WHERE status = 'PAID'")['count'],
    'total_revenue' => $db->fetch("SELECT SUM(total_price) as revenue FROM bookings WHERE status = 'PAID'")['revenue'] ?? 0,
];

// Recent bookings
$recentBookings = $db->fetchAll("
    SELECT b.*, u.name as user_name, u.email, m.title as movie_title, st.start_time, s.name as screen_name
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN showtimes st ON b.showtime_id = st.id
    JOIN movies m ON st.movie_id = m.id
    JOIN screens s ON st.screen_id = s.id
    ORDER BY b.created_at DESC
    LIMIT 10
");

// Popular movies (by bookings)
$popularMovies = $db->fetchAll("
    SELECT m.title, m.poster_url, COUNT(b.id) as booking_count, SUM(b.total_price) as revenue
    FROM movies m
    LEFT JOIN showtimes st ON m.id = st.movie_id
    LEFT JOIN bookings b ON st.id = b.showtime_id AND b.status = 'PAID'
    WHERE m.bookable = 1
    GROUP BY m.id, m.title, m.poster_url
    ORDER BY booking_count DESC, revenue DESC
    LIMIT 6
");

include '../../includes/header.php';
include '../../includes/admin_navbar.php';
?>

<div class="container-fluid py-4 admin-dashboard">
    <!-- Admin Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
                <div class="mb-3 mb-md-0">
                    <h2 class="text-light mb-1">
                        <i class="bi bi-speedometer2 me-2"></i>Admin Dashboard
                    </h2>
                    <p class="text-muted mb-0">Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="../index.php" class="btn btn-outline-light">
                        <i class="bi bi-house me-2"></i>View Site
                    </a>
                    <button class="btn btn-outline-info" onclick="location.reload()">
                        <i class="bi bi-arrow-clockwise me-2"></i>Refresh
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row g-4 mb-5">
        <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6">
            <div class="card bg-dark text-center h-100 stats-card" style="background: linear-gradient(135deg, #1a1a1a 0%, #2a2a2a 100%) !important; border: 1px solid #444 !important;">
                <div class="card-body d-flex flex-column justify-content-center">
                    <div class="stats-icon mb-3">
                        <i class="bi bi-film text-primary"></i>
                    </div>
                    <h3 class="text-light mb-2"><?php echo $stats['active_movies']; ?></h3>
                    <p class="text-light mb-1">Active Movies</p>
                    <small class="text-light"><?php echo $stats['total_movies']; ?> total</small>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6">
            <div class="card bg-dark text-center h-100 stats-card" style="background: linear-gradient(135deg, #1a1a1a 0%, #2a2a2a 100%) !important; border: 1px solid #444 !important;">
                <div class="card-body d-flex flex-column justify-content-center">
                    <div class="stats-icon mb-3">
                        <i class="bi bi-display text-info"></i>
                    </div>
                    <h3 class="text-light mb-2"><?php echo $stats['total_screens']; ?></h3>
                    <p class="text-light mb-1">Total Screens</p>
                    <small class="text-light"><?php echo $stats['total_showtimes']; ?> upcoming shows</small>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6">
            <div class="card bg-dark text-center h-100 stats-card" style="background: linear-gradient(135deg, #1a1a1a 0%, #2a2a2a 100%) !important; border: 1px solid #444 !important;">
                <div class="card-body d-flex flex-column justify-content-center">
                    <div class="stats-icon mb-3">
                        <i class="bi bi-ticket-perforated text-warning"></i>
                    </div>
                    <h3 class="text-light mb-2"><?php echo $stats['confirmed_bookings']; ?></h3>
                    <p class="text-light mb-1">Confirmed Bookings</p>
                    <small class="text-light"><?php echo $stats['pending_payments']; ?> pending payment</small>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6">
            <div class="card bg-dark text-center h-100 stats-card" style="background: linear-gradient(135deg, #1a1a1a 0%, #2a2a2a 100%) !important; border: 1px solid #444 !important;">
                <div class="card-body d-flex flex-column justify-content-center">
                    <div class="stats-icon mb-3">
                        <i class="bi bi-currency-dollar text-success"></i>
                    </div>
                    <h3 class="text-light mb-2">PKR<?php echo number_format($stats['total_revenue'], 2); ?></h3>
                    <p class="text-light mb-1">Total Revenue</p>
                    <small class="text-light">From <?php echo $stats['total_bookings']; ?> bookings</small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="row mb-5">
        <div class="col-12">
            <h4 class="text-light mb-4">
                <i class="bi bi-lightning me-2"></i>Quick Actions
            </h4>
            <div class="row g-3">
                <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6">
                    <a href="movies.php?action=add" class="btn btn-outline-primary w-100 p-3 quick-action-btn">
                        <i class="bi bi-plus-circle mb-2"></i>
                        <div>Add New Movie</div>
                    </a>
                </div>
                <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6">
                    <a href="screens.php?action=add" class="btn btn-outline-info w-100 p-3 quick-action-btn">
                        <i class="bi bi-plus-square mb-2"></i>
                        <div>Add New Screen</div>
                    </a>
                </div>
                <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6">
                    <a href="showtimes.php?action=add" class="btn btn-outline-warning w-100 p-3 quick-action-btn">
                        <i class="bi bi-calendar-plus mb-2"></i>
                        <div>Schedule Showtime</div>
                    </a>
                </div>
                <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6">
                    <a href="bookings.php" class="btn btn-outline-success w-100 p-3 quick-action-btn">
                        <i class="bi bi-cash-stack mb-2"></i>
                        <div>Confirm Payments</div>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row g-4">
        <!-- Recent Bookings -->
        <div class="col-xl-8 col-lg-7 mb-4">
            <div class="card bg-dark h-100" style="background: linear-gradient(135deg, #1a1a1a 0%, #2a2a2a 100%) !important; border: 1px solid #444 !important;">
                <div class="card-header d-flex justify-content-between align-items-center" style="background: #333 !important; border-bottom: 1px solid #444 !important;">
                    <h5 class="text-light mb-0">
                        <i class="bi bi-clock-history me-2"></i>Recent Bookings
                    </h5>
                    <a href="bookings.php" class="btn btn-sm btn-outline-light">View All</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($recentBookings)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-inbox text-muted" style="font-size: 4rem;"></i>
                            <h5 class="text-muted mt-3">No Recent Bookings</h5>
                            <p class="text-muted">New bookings will appear here</p>
                            <a href="bookings.php" class="btn btn-outline-primary mt-2">
                                <i class="bi bi-eye me-2"></i>View All Bookings
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-dark table-hover mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Customer</th>
                                        <th>Movie</th>
                                        <th>Showtime</th>
                                        <th>Screen</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentBookings as $booking): ?>
                                        <tr>
                                            <td>
                                                <div>
                                                    <strong class="text-light"><?php echo htmlspecialchars($booking['user_name']); ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($booking['email']); ?></small>
                                                </div>
                                            </td>
                                            <td class="text-light"><?php echo htmlspecialchars($booking['movie_title']); ?></td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo date('M j, g:i A', strtotime($booking['start_time'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <small class="text-info">
                                                    <?php echo htmlspecialchars($booking['screen_name']); ?>
                                                </small>
                                            </td>
                                            <td class="text-light">PKR<?php echo number_format($booking['total_price'], 2); ?></td>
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
                                            </td>
                                            <td>
                                                <?php if ($booking['status'] === 'PENDING'): ?>
                                                    <button class="btn btn-sm btn-success" 
                                                            onclick="confirmPayment(<?php echo $booking['id']; ?>)">
                                                        <i class="bi bi-check-circle"></i>
                                                    </button>
                                                <?php endif; ?>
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
        
        <!-- Popular Movies -->
        <div class="col-xl-4 col-lg-5 mb-4">
            <div class="card bg-dark h-100" style="background: linear-gradient(135deg, #1a1a1a 0%, #2a2a2a 100%) !important; border: 1px solid #444 !important;">
                <div class="card-header d-flex justify-content-between align-items-center" style="background: #333 !important; border-bottom: 1px solid #444 !important;">
                    <h5 class="text-light mb-0">
                        <i class="bi bi-star me-2"></i>Popular Movies
                    </h5>
                    <a href="movies.php" class="btn btn-sm btn-outline-light">Manage</a>
                </div>
                <div class="card-body">
                    <?php if (empty($popularMovies)): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-film text-muted" style="font-size: 3rem;"></i>
                            <h6 class="text-muted mt-2">No Booking Data Yet</h6>
                            <p class="text-muted small">Popular movies will appear here</p>
                        </div>
                    <?php else: ?>
                        <div class="popular-movies-list">
                            <?php foreach ($popularMovies as $movie): ?>
                                <div class="d-flex align-items-center mb-3 popular-movie-item">
                                    <img src="<?php echo htmlspecialchars($movie['poster_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($movie['title']); ?>"
                                         class="rounded me-3 movie-poster-thumb" 
                                         style="width: 50px; height: 75px; object-fit: cover;">
                                    <div class="flex-grow-1">
                                        <h6 class="text-light mb-1"><?php echo htmlspecialchars($movie['title']); ?></h6>
                                        <small class="text-muted">
                                            <?php echo $movie['booking_count']; ?> bookings • PKR<?php echo number_format($movie['revenue'], 0); ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-refresh dashboard every 30 seconds
document.body.dataset.autoRefresh = 'true';

// Confirm payment function
function confirmPayment(bookingId) {
    if (confirm('Mark this booking as PAID?')) {
        window.location.href = `bookings.php?action=confirm&id=${bookingId}`;
    }
}

// Initialize dashboard animations
document.addEventListener('DOMContentLoaded', function() {
    const cards = document.querySelectorAll('.card');
    cards.forEach((card, index) => {
        card.style.animationDelay = `${index * 0.1}s`;
        card.classList.add('fade-in');
    });
});

// Real-time updates simulation
function updateStats() {
    // You could implement real-time stat updates here
    console.log('Updating dashboard stats...');
}

// Update stats every minute
setInterval(updateStats, 60000);
</script>

<?php include '../../includes/footer.php'; ?>
