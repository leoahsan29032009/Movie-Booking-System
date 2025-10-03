<?php
$page_title = 'Manage Showtimes';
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

$action = $_GET['action'] ?? 'list';
$showtimeId = (int)($_GET['id'] ?? 0);
$message = '';
$error = '';

// Handle form submissions
if ($_POST) {
    if ($action === 'add' || $action === 'edit') {
        $movieId = (int)($_POST['movie_id'] ?? 0);
        $screenId = (int)($_POST['screen_id'] ?? 0);
        $startTime = $_POST['start_time'] ?? '';
        $endTime = $_POST['end_time'] ?? '';
        $bookable = isset($_POST['bookable']) ? 1 : 0;
        
        // Basic validation
        if (!$movieId || !$screenId || empty($startTime) || empty($endTime)) {
            $error = 'Please fill in all required fields.';
        } elseif (strtotime($startTime) <= time()) {
            $error = 'Start time must be in the future.';
        } elseif (strtotime($endTime) <= strtotime($startTime)) {
            $error = 'End time must be after start time.';
        } else {
            // Check for conflicts
            $conflictSql = "SELECT COUNT(*) as count FROM showtimes 
                           WHERE screen_id = ? AND id != ? AND 
                           ((start_time <= ? AND end_time > ?) OR (start_time < ? AND end_time >= ?))";
            $conflicts = $db->fetch($conflictSql, [$screenId, $showtimeId, $startTime, $startTime, $endTime, $endTime]);
            
            if ($conflicts['count'] > 0) {
                $error = 'This showtime conflicts with an existing showtime on the same screen.';
            } else {
                try {
                    if ($action === 'add') {
                        $db->query(
                            "INSERT INTO showtimes (movie_id, screen_id, start_time, end_time, bookable) VALUES (?, ?, ?, ?, ?)",
                            [$movieId, $screenId, $startTime, $endTime, $bookable]
                        );
                        $message = 'Showtime added successfully!';
                    } else {
                        $db->query(
                            "UPDATE showtimes SET movie_id=?, screen_id=?, start_time=?, end_time=?, bookable=? WHERE id=?",
                            [$movieId, $screenId, $startTime, $endTime, $bookable, $showtimeId]
                        );
                        $message = 'Showtime updated successfully!';
                    }
                } catch (Exception $e) {
                    $error = 'Database error: ' . $e->getMessage();
                }
            }
        }
    }
}

// Handle delete action
if ($action === 'delete' && $showtimeId) {
    try {
        // Check if showtime has bookings
        $bookings = $db->fetch("SELECT COUNT(*) as count FROM bookings WHERE showtime_id = ?", [$showtimeId]);
        if ($bookings['count'] > 0) {
            $error = 'Cannot delete showtime with existing bookings.';
        } else {
            $db->query("DELETE FROM showtimes WHERE id = ?", [$showtimeId]);
            header('Location: showtimes.php?message=deleted');
            exit;
        }
    } catch (Exception $e) {
        $error = 'Cannot delete showtime: ' . $e->getMessage();
    }
}

// Get showtime data for editing
$showtime = null;
if ($action === 'edit' && $showtimeId) {
    $showtime = $db->fetch("SELECT * FROM showtimes WHERE id = ?", [$showtimeId]);
    if (!$showtime) {
        header('Location: showtimes.php');
        exit;
    }
}

// Get movies and screens for dropdowns
$movies = $db->fetchAll("SELECT id, title FROM movies WHERE bookable = 1 ORDER BY title");
$screens = $db->fetchAll("SELECT id, name FROM screens ORDER BY name");

// Get all showtimes for listing
if ($action === 'list') {
    $showtimes = $db->fetchAll("
        SELECT s.*, m.title as movie_title, m.poster_url, sc.name as screen_name,
               (SELECT COUNT(*) FROM bookings b WHERE b.showtime_id = s.id) as total_bookings,
               (SELECT COUNT(*) FROM bookings b WHERE b.showtime_id = s.id AND b.status = 'PAID') as confirmed_bookings
        FROM showtimes s
        JOIN movies m ON s.movie_id = m.id
        JOIN screens sc ON s.screen_id = sc.id
        ORDER BY s.start_time DESC
    ");
}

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
                        <i class="bi bi-calendar3 me-2"></i>
                        <?php echo $action === 'add' ? 'Add New Showtime' : ($action === 'edit' ? 'Edit Showtime' : 'Manage Showtimes'); ?>
                    </h2>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Dashboard</a></li>
                            <li class="breadcrumb-item active">Showtimes</li>
                        </ol>
                    </nav>
                </div>
                <div>
                    <?php if ($action === 'list'): ?>
                        <a href="showtimes.php?action=add" class="btn btn-danger">
                            <i class="bi bi-plus-circle me-2"></i>Add Showtime
                        </a>
                    <?php else: ?>
                        <a href="showtimes.php" class="btn btn-outline-light">
                            <i class="bi bi-arrow-left me-2"></i>Back to List
                        </a>
                    <?php endif; ?>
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
    
    <?php if (isset($_GET['message']) && $_GET['message'] === 'deleted'): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>Showtime deleted successfully!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($action === 'list'): ?>
        <!-- Showtimes List -->
        <div class="row">
            <div class="col-12">
                <div class="card bg-netflix-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="text-light mb-0">All Showtimes (<?php echo count($showtimes); ?>)</h5>
                        <div class="btn-group" role="group">
                            <input type="radio" class="btn-check" name="timeFilter" id="all" value="all" checked>
                            <label class="btn btn-outline-secondary" for="all">All</label>
                            
                            <input type="radio" class="btn-check" name="timeFilter" id="upcoming" value="upcoming">
                            <label class="btn btn-outline-info" for="upcoming">Upcoming</label>
                            
                            <input type="radio" class="btn-check" name="timeFilter" id="past" value="past">
                            <label class="btn btn-outline-warning" for="past">Past</label>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($showtimes)): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-calendar3 text-muted" style="font-size: 4rem;"></i>
                                <h4 class="mt-3 text-muted">No Showtimes Found</h4>
                                <p class="text-muted">Start by scheduling your first showtime.</p>
                                <a href="showtimes.php?action=add" class="btn btn-danger">
                                    <i class="bi bi-plus-circle me-2"></i>Add Showtime
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-dark table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Movie</th>
                                            <th>Screen</th>
                                            <th>Date & Time</th>
                                            <th>Status</th>
                                            <th>Bookings</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($showtimes as $showtime): ?>
                                            <?php 
                                            $isUpcoming = strtotime($showtime['start_time']) > time();
                                            $isPast = strtotime($showtime['end_time']) < time();
                                            ?>
                                            <tr class="showtime-row" 
                                                data-status="<?php echo $isUpcoming ? 'upcoming' : ($isPast ? 'past' : 'current'); ?>">
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?php echo htmlspecialchars($showtime['poster_url']); ?>" 
                                                             alt="<?php echo htmlspecialchars($showtime['movie_title']); ?>"
                                                             class="rounded me-3" 
                                                             style="width: 50px; height: 75px; object-fit: cover;">
                                                        <div>
                                                            <h6 class="text-light mb-1"><?php echo htmlspecialchars($showtime['movie_title']); ?></h6>
                                                            <small class="text-muted">ID: <?php echo $showtime['id']; ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="text-light"><?php echo htmlspecialchars($showtime['screen_name']); ?></span>
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong class="text-light"><?php echo date('M j, Y', strtotime($showtime['start_time'])); ?></strong>
                                                        <br>
                                                        <small class="text-muted">
                                                            <?php echo date('g:i A', strtotime($showtime['start_time'])); ?> - 
                                                            <?php echo date('g:i A', strtotime($showtime['end_time'])); ?>
                                                        </small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php if ($isPast): ?>
                                                        <span class="badge bg-secondary">Completed</span>
                                                    <?php elseif ($isUpcoming): ?>
                                                        <span class="badge bg-<?php echo $showtime['bookable'] ? 'success' : 'warning'; ?>">
                                                            <?php echo $showtime['bookable'] ? 'Bookable' : 'Not Bookable'; ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-info">In Progress</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <div>
                                                        <span class="badge bg-success"><?php echo $showtime['confirmed_bookings']; ?></span>
                                                        <span class="text-muted">/</span>
                                                        <span class="badge bg-warning"><?php echo $showtime['total_bookings']; ?></span>
                                                    </div>
                                                    <small class="text-muted d-block">Paid/Total</small>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="../booking.php?showtime=<?php echo $showtime['id']; ?>" 
                                                           class="btn btn-outline-info" 
                                                           target="_blank"
                                                           title="View Booking">
                                                            <i class="bi bi-ticket"></i>
                                                        </a>
                                                        <a href="showtimes.php?action=edit&id=<?php echo $showtime['id']; ?>" 
                                                           class="btn btn-outline-warning"
                                                           title="Edit">
                                                            <i class="bi bi-pencil"></i>
                                                        </a>
                                                        <button class="btn btn-outline-danger" 
                                                                onclick="deleteShowtime(<?php echo $showtime['id']; ?>)"
                                                                title="Delete">
                                                            <i class="bi bi-trash"></i>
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
        
    <?php else: ?>
        <!-- Add/Edit Showtime Form -->
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <form method="POST" class="needs-validation" novalidate>
                    <div class="card bg-netflix-card">
                        <div class="card-header">
                            <h5 class="text-light mb-0">Showtime Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="movie_id" class="form-label text-light">Movie *</label>
                                    <select class="form-select" id="movie_id" name="movie_id" required>
                                        <option value="">Select Movie</option>
                                        <?php foreach ($movies as $movie): ?>
                                            <option value="<?php echo $movie['id']; ?>" 
                                                    <?php echo ($showtime['movie_id'] ?? '') == $movie['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($movie['title']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback">Please select a movie.</div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="screen_id" class="form-label text-light">Screen *</label>
                                    <select class="form-select" id="screen_id" name="screen_id" required>
                                        <option value="">Select Screen</option>
                                        <?php foreach ($screens as $screen): ?>
                                            <option value="<?php echo $screen['id']; ?>" 
                                                    <?php echo ($showtime['screen_id'] ?? '') == $screen['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($screen['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback">Please select a screen.</div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="start_time" class="form-label text-light">Start Time *</label>
                                    <input type="datetime-local" class="form-control" id="start_time" name="start_time" 
                                           value="<?php echo $showtime ? date('Y-m-d\TH:i', strtotime($showtime['start_time'])) : ''; ?>" 
                                           required>
                                    <div class="invalid-feedback">Please provide a start time.</div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="end_time" class="form-label text-light">End Time *</label>
                                    <input type="datetime-local" class="form-control" id="end_time" name="end_time" 
                                           value="<?php echo $showtime ? date('Y-m-d\TH:i', strtotime($showtime['end_time'])) : ''; ?>" 
                                           required>
                                    <div class="invalid-feedback">Please provide an end time.</div>
                                </div>
                            </div>
                            
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="bookable" name="bookable" 
                                       <?php echo ($showtime['bookable'] ?? 1) ? 'checked' : ''; ?>>
                                <label class="form-check-label text-light" for="bookable">
                                    Allow bookings for this showtime
                                </label>
                            </div>
                            
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle me-2"></i>
                                <strong>Note:</strong> Make sure there are no conflicting showtimes on the same screen.
                            </div>
                        </div>
                        
                        <div class="card-footer">
                            <button type="submit" class="btn btn-danger">
                                <i class="bi bi-save me-2"></i>
                                <?php echo $action === 'add' ? 'Add Showtime' : 'Update Showtime'; ?>
                            </button>
                            <a href="showtimes.php" class="btn btn-outline-light ms-2">Cancel</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
// Filter showtimes
document.querySelectorAll('input[name="timeFilter"]').forEach(radio => {
    radio.addEventListener('change', function() {
        const filter = this.value;
        const rows = document.querySelectorAll('.showtime-row');
        
        rows.forEach(row => {
            const status = row.dataset.status;
            if (filter === 'all' || 
                (filter === 'upcoming' && status === 'upcoming') ||
                (filter === 'past' && status === 'past')) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });
});

// Auto-calculate end time based on movie duration
document.getElementById('movie_id')?.addEventListener('change', function() {
    const movieId = this.value;
    if (movieId) {
        // In a real implementation, you would fetch movie duration via AJAX
        // and auto-calculate end time based on start time + duration
    }
});

// Delete showtime
function deleteShowtime(showtimeId) {
    if (confirm('Are you sure you want to delete this showtime? This action cannot be undone.')) {
        window.location.href = `showtimes.php?action=delete&id=${showtimeId}`;
    }
}

// Form validation
(function() {
    'use strict';
    window.addEventListener('load', function() {
        var forms = document.getElementsByClassName('needs-validation');
        var validation = Array.prototype.filter.call(forms, function(form) {
            form.addEventListener('submit', function(event) {
                if (form.checkValidity() === false) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    }, false);
})();
</script>

<?php include '../../includes/footer.php'; ?>
