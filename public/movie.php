<?php
require_once '../includes/auth.php';
require_once '../config/db.php';

$movieId = (int)($_GET['id'] ?? 0);
if (!$movieId) {
    header('Location: index.php');
    exit;
}

// Get movie details
$movie = $db->fetch("SELECT * FROM movies WHERE id = ? AND bookable = 1", [$movieId]);
if (!$movie) {
    header('Location: index.php');
    exit;
}

// Get cast
$cast = $db->fetchAll("SELECT * FROM `cast` WHERE movie_id = ? ORDER BY id", [$movieId]);

// Get showtimes (next 7 days)
$showtimes = $db->fetchAll("
    SELECT s.*, sc.name as screen_name 
    FROM showtimes s 
    JOIN screens sc ON s.screen_id = sc.id 
    WHERE s.movie_id = ? AND s.bookable = 1 AND s.start_time > NOW() 
    ORDER BY s.start_time
", [$movieId]);

// Group showtimes by date
$showtimesByDate = [];
foreach ($showtimes as $showtime) {
    $date = date('Y-m-d', strtotime($showtime['start_time']));
    $showtimesByDate[$date][] = $showtime;
}

$page_title = $movie['title'];
include '../includes/header.php';
?>

<div class="container py-4">
    <div class="row">
        <!-- Movie Poster -->
        <div class="col-md-4 mb-4">
            <div class="position-relative">
                <img src="<?php echo htmlspecialchars($movie['poster_url']); ?>" 
                     alt="<?php echo htmlspecialchars($movie['title']); ?>" 
                     class="img-fluid rounded shadow-lg"
                     onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMzAwIiBoZWlnaHQ9IjQ1MCIgdmlld0JveD0iMCAwIDMwMCA0NTAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIzMDAiIGhlaWdodD0iNDUwIiBmaWxsPSIjMzMzIi8+CjxwYXRoIGQ9Ik0xNTAgMjI1TDE3NSAyNTBIMTI1TDE1MCAyMjVaIiBmaWxsPSIjNjY2Ii8+Cjx0ZXh0IHg9IjE1MCIgeT0iMzAwIiBmb250LWZhbWlseT0iQXJpYWwiIGZvbnQtc2l6ZT0iMTgiIGZpbGw9IiM5OTkiIHRleHQtYW5jaG9yPSJtaWRkbGUiPkltYWdlIE5vdCBGb3VuZDwvdGV4dD4KPC9zdmc+Cg=='; this.onerror=null;">
                
                <?php if ($movie['trailer_url']): ?>
                    <button class="btn btn-danger position-absolute top-50 start-50 translate-middle btn-lg rounded-circle"
                            onclick="openTrailer('<?php echo htmlspecialchars($movie['trailer_url']); ?>')"
                            style="width: 80px; height: 80px;">
                        <i class="bi bi-play-fill fs-3"></i>
                    </button>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Movie Details -->
        <div class="col-md-8">
            <div class="mb-4">
                <h1 class="display-5 fw-bold mb-3"><?php echo htmlspecialchars($movie['title']); ?></h1>
                
                <div class="d-flex flex-wrap gap-3 mb-3">
                    <span class="badge bg-danger fs-6 px-3 py-2"><?php echo htmlspecialchars($movie['rating']); ?></span>
                    <span class="text-muted">
                        <i class="bi bi-clock me-1"></i>
                        <?php echo $movie['runtime']; ?> minutes
                    </span>
                    <span class="text-muted">
                        <i class="bi bi-translate me-1"></i>
                        <?php echo htmlspecialchars($movie['language']); ?>
                    </span>
                    <span class="text-muted">
                        <i class="bi bi-calendar me-1"></i>
                        <?php echo date('M j, Y', strtotime($movie['release_date'])); ?>
                    </span>
                </div>
                
                <div class="mb-4">
                    <?php 
                    $genres = explode(',', $movie['genre']);
                    foreach ($genres as $genre): 
                        $genre = trim($genre);
                    ?>
                        <span class="badge bg-secondary me-2 mb-2"><?php echo htmlspecialchars($genre); ?></span>
                    <?php endforeach; ?>
                </div>
                
                <p class="lead text-light-emphasis"><?php echo nl2br(htmlspecialchars($movie['description'])); ?></p>
            </div>
            
            <!-- Action Buttons -->
            <div class="d-flex gap-3 mb-4">
                <?php if ($movie['trailer_url']): ?>
                    <button class="btn btn-danger btn-lg" 
                            onclick="openTrailer('<?php echo htmlspecialchars($movie['trailer_url']); ?>')">
                        <i class="bi bi-play-fill me-2"></i>Watch Trailer
                    </button>
                <?php endif; ?>
                
                <?php if (!empty($showtimes)): ?>
                    <a href="#showtimes" class="btn btn-outline-light btn-lg">
                        <i class="bi bi-ticket-perforated me-2"></i>Book Tickets
                    </a>
                <?php endif; ?>
                
                <button class="btn btn-outline-secondary" onclick="shareMovie()">
                    <i class="bi bi-share me-2"></i>Share
                </button>
            </div>
        </div>
    </div>
    
    <!-- Cast Section -->
    <?php if (!empty($cast)): ?>
    <div class="row mt-5">
        <div class="col-12">
            <h3 class="mb-4">
                <i class="bi bi-people me-2"></i>Cast
                <small class="text-muted">(<?php echo count($cast); ?> members)</small>
            </h3>
            <div class="cast-names-list">
                <?php foreach ($cast as $index => $member): ?>
                    <span class="cast-name-item">
                        <strong><?php echo htmlspecialchars($member['name']); ?></strong>
                        <?php if ($member['role']): ?>
                            <span class="text-muted">as <?php echo htmlspecialchars($member['role']); ?></span>
                        <?php endif; ?>
                    </span>
                    <?php if ($index < count($cast) - 1): ?>
                        <span class="cast-separator">•</span>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Showtimes Section -->
    <?php if (!empty($showtimes)): ?>
    <div class="row mt-5" id="showtimes">
        <div class="col-12">
            <h3 class="mb-4">
                <i class="bi bi-clock me-2"></i>Showtimes
            </h3>
            
            <?php foreach ($showtimesByDate as $date => $dayShowtimes): ?>
                <div class="card bg-netflix-card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0 text-light">
                            <i class="bi bi-calendar3 me-2"></i>
                            <?php echo date('l, F j, Y', strtotime($date)); ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($dayShowtimes as $showtime): ?>
                                <div class="col-lg-4 col-md-6 mb-3">
                                    <div class="border border-secondary rounded p-3 h-100">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <h6 class="text-danger mb-0">
                                                <?php echo date('g:i A', strtotime($showtime['start_time'])); ?>
                                            </h6>
                                            <small class="text-muted">
                                                <?php echo htmlspecialchars($showtime['screen_name']); ?>
                                            </small>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted">
                                                Ends: <?php echo date('g:i A', strtotime($showtime['end_time'])); ?>
                                            </small>
                                            <?php if ($auth->isLoggedIn()): ?>
                                                <a href="booking.php?showtime=<?php echo $showtime['id']; ?>" 
                                                   class="btn btn-danger btn-sm">
                                                    <i class="bi bi-ticket me-1"></i>Book
                                                </a>
                                            <?php else: ?>
                                                <button onclick="requireLoginForBooking()" 
                                                        class="btn btn-danger btn-sm">
                                                    <i class="bi bi-ticket me-1"></i>Book
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php else: ?>
    <div class="row mt-5">
        <div class="col-12">
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <strong>No showtimes available</strong> - This movie is currently not scheduled for any shows.
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Trailer Modal -->
<div class="modal fade" id="trailerModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bg-netflix-card">
            <div class="modal-header border-secondary">
                <h5 class="modal-title text-light">
                    <i class="bi bi-play-circle me-2"></i>
                    <?php echo htmlspecialchars($movie['title']); ?> - Trailer
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div class="ratio ratio-16x9">
                    <iframe src="" frameborder="0" allowfullscreen></iframe>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function shareMovie() {
    if (navigator.share) {
        navigator.share({
            title: '<?php echo htmlspecialchars($movie['title']); ?>',
            text: 'Check out this movie on CineMax!',
            url: window.location.href
        });
    } else {
        // Fallback - copy to clipboard
        navigator.clipboard.writeText(window.location.href).then(() => {
            showAlert('Movie link copied to clipboard!', 'success');
        });
    }
}

// Smooth scroll to showtimes
document.querySelectorAll('a[href="#showtimes"]').forEach(link => {
    link.addEventListener('click', function(e) {
        e.preventDefault();
        document.getElementById('showtimes').scrollIntoView({
            behavior: 'smooth'
        });
    });
});

// Add fade-in animation to sections
document.addEventListener('DOMContentLoaded', function() {
    const sections = document.querySelectorAll('.row');
    sections.forEach((section, index) => {
        section.style.animationDelay = `${index * 0.2}s`;
        section.classList.add('fade-in');
    });
    
    // Cast names animation
    const castNames = document.querySelectorAll('.cast-name-item');
    castNames.forEach((name, index) => {
        name.style.animationDelay = `${index * 0.1}s`;
        name.classList.add('fade-in');
    });
});
</script>

<?php include '../includes/footer.php'; ?>
