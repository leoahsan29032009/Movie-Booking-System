<?php
require_once '../config/db.php';
require_once '../src/Services/MovieService.php';

$movieService = new MovieService();
$movies = $movieService->getAllMovies();

// Filter active movies only
$activeMovies = array_filter($movies, function($movie) {
    return $movie['bookable'] == 1;
});

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container-fluid py-4">
    <!-- Hero Section -->
    <div class="row mb-5">
        <div class="col-12">
            <div class="hero-section text-center py-5">
                <h1 class="display-4 text-light mb-3">
                    <i class="bi bi-film me-3"></i>Now Showing
                </h1>
                <p class="lead text-muted">Discover amazing movies and book your tickets</p>
                <div class="d-flex justify-content-center gap-3 flex-wrap">
                    <a href="#movies" class="btn btn-danger btn-lg">
                        <i class="bi bi-play-circle me-2"></i>Browse Movies
                    </a>
                    <a href="booking.php" class="btn btn-outline-light btn-lg">
                        <i class="bi bi-ticket-perforated me-2"></i>Book Tickets
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Movies Grid -->
    <div id="movies" class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="text-light mb-0">
                    <i class="bi bi-collection-play me-2"></i>All Movies
                </h2>
                <div class="text-muted">
                    <?php echo count($activeMovies); ?> movies available
                </div>
            </div>
            
            <?php if (empty($activeMovies)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-film text-muted" style="font-size: 4rem;"></i>
                    <h4 class="mt-3 text-muted">No Movies Available</h4>
                    <p class="text-muted">Check back later for new releases!</p>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($activeMovies as $movie): ?>
                        <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                            <div class="card bg-netflix-card h-100 movie-card">
                                <div class="position-relative">
                                    <img src="<?php echo htmlspecialchars($movieService->getImageUrl($movie['poster_url'])); ?>" 
                                         class="card-img-top" 
                                         alt="<?php echo htmlspecialchars($movie['title']); ?>"
                                         style="height: 400px; object-fit: cover;"
                                         onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMzAwIiBoZWlnaHQ9IjQwMCIgdmlld0JveD0iMCAwIDMwMCA0MDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIzMDAiIGhlaWdodD0iNDAwIiBmaWxsPSIjMzMzIi8+CjxwYXRoIGQ9Ik0xNTAgMjAwTDE3NSAyMjVIMTI1TDE1MCAyMDBaIiBmaWxsPSIjNjY2Ii8+Cjx0ZXh0IHg9IjE1MCIgeT0iMjgwIiBmb250LWZhbWlseT0iQXJpYWwiIGZvbnQtc2l6ZT0iMTgiIGZpbGw9IiM5OTkiIHRleHQtYW5jaG9yPSJtaWRkbGUiPkltYWdlIE5vdCBGb3VuZDwvdGV4dD4KPC9zdmc+Cg=='; this.onerror=null;">
                                    
                                    <!-- Movie Info Overlay -->
                                    <div class="position-absolute top-0 end-0 p-2">
                                        <span class="badge bg-danger"><?php echo htmlspecialchars($movie['rating']); ?></span>
                                    </div>
                                    
                                    <!-- Runtime Badge -->
                                    <div class="position-absolute bottom-0 start-0 p-2">
                                        <span class="badge bg-dark bg-opacity-75">
                                            <i class="bi bi-clock me-1"></i><?php echo $movie['runtime']; ?> min
                                        </span>
                                    </div>
                                    
                                    <!-- Hover Overlay -->
                                    <div class="movie-overlay position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center">
                                        <div class="text-center">
                                            <a href="movie.php?id=<?php echo $movie['id']; ?>" 
                                               class="btn btn-danger btn-lg mb-2">
                                                <i class="bi bi-play-circle me-2"></i>View Details
                                            </a>
                                            <br>
                                            <a href="booking.php?movie_id=<?php echo $movie['id']; ?>" 
                                               class="btn btn-outline-light">
                                                <i class="bi bi-ticket-perforated me-2"></i>Book Now
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="card-body">
                                    <h5 class="card-title text-light mb-2">
                                        <?php echo htmlspecialchars($movie['title']); ?>
                                    </h5>
                                    
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($movie['genre']); ?></span>
                                        <small class="text-muted">
                                            <i class="bi bi-calendar me-1"></i>
                                            <?php echo date('M d, Y', strtotime($movie['release_date'])); ?>
                                        </small>
                                    </div>
                                    
                                    <p class="card-text text-muted small mb-3">
                                        <?php echo substr(htmlspecialchars($movie['description']), 0, 100); ?>
                                        <?php if (strlen($movie['description']) > 100): ?>...<?php endif; ?>
                                    </p>
                                    
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            <i class="bi bi-translate me-1"></i><?php echo htmlspecialchars($movie['language']); ?>
                                        </small>
                                        <div class="text-warning">
                                            <i class="bi bi-star-fill"></i>
                                            <i class="bi bi-star-fill"></i>
                                            <i class="bi bi-star-fill"></i>
                                            <i class="bi bi-star-fill"></i>
                                            <i class="bi bi-star"></i>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="card-footer bg-transparent border-0">
                                    <div class="d-grid gap-2">
                                        <a href="movie.php?id=<?php echo $movie['id']; ?>" 
                                           class="btn btn-outline-light">
                                            <i class="bi bi-info-circle me-2"></i>More Details
                                        </a>
                                        <a href="booking.php?movie_id=<?php echo $movie['id']; ?>" 
                                           class="btn btn-danger">
                                            <i class="bi bi-ticket-perforated me-2"></i>Book Tickets
                                        </a>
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

<style>
.movie-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border: 1px solid #333;
}

.movie-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.5);
}

.movie-overlay {
    background: rgba(0, 0, 0, 0.8);
    opacity: 0;
    transition: opacity 0.3s ease;
}

.movie-card:hover .movie-overlay {
    opacity: 1;
}

.hero-section {
    background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
    border-radius: 15px;
    margin-bottom: 2rem;
}

.card-img-top {
    transition: transform 0.3s ease;
}

.movie-card:hover .card-img-top {
    transform: scale(1.05);
}

.badge {
    font-size: 0.75rem;
}

.btn {
    transition: all 0.3s ease;
}

.btn:hover {
    transform: translateY(-2px);
}
</style>

<script>
// Add smooth scrolling for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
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

// Add loading animation for movie cards
document.addEventListener('DOMContentLoaded', function() {
    const movieCards = document.querySelectorAll('.movie-card');
    movieCards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });
});
</script>

<?php include '../includes/footer.php'; ?>





