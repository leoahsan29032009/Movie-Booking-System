<?php
require_once '../config/db.php';
require_once '../src/Services/MovieService.php';

$movieId = (int)($_GET['id'] ?? 0);
$movieService = new MovieService();
$movie = $movieService->getMovieById($movieId);

if (!$movie) {
    header('Location: movies_improved.php');
    exit;
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container-fluid py-4">
    <!-- Movie Hero Section -->
    <div class="row mb-5">
        <div class="col-12">
            <div class="movie-hero bg-netflix-card rounded-3 overflow-hidden">
                <div class="row g-0">
                    <div class="col-md-4">
                        <img src="<?php echo htmlspecialchars($movieService->getImageUrl($movie['poster_url'])); ?>" 
                             class="img-fluid w-100" 
                             alt="<?php echo htmlspecialchars($movie['title']); ?>"
                             style="height: 500px; object-fit: cover;"
                             onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAwIiBoZWlnaHQ9IjUwMCIgdmlld0JveD0iMCAwIDQwMCA1MDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSI0MDAiIGhlaWdodD0iNTAwIiBmaWxsPSIjMzMzIi8+CjxwYXRoIGQ9Ik0yMDAgMjUwTDIyNSAyNzVIMTc1TDIwMCAyNTBaIiBmaWxsPSIjNjY2Ii8+Cjx0ZXh0IHg9IjIwMCIgeT0iMzUwIiBmb250LWZhbWlseT0iQXJpYWwiIGZvbnQtc2l6ZT0iMjAiIGZpbGw9IiM5OTkiIHRleHQtYW5jaG9yPSJtaWRkbGUiPkltYWdlIE5vdCBGb3VuZDwvdGV4dD4KPC9zdmc+Cg=='; this.onerror=null;">
                    </div>
                    <div class="col-md-8 p-4">
                        <div class="d-flex flex-column h-100">
                            <h1 class="text-light mb-3"><?php echo htmlspecialchars($movie['title']); ?></h1>
                            
                            <div class="d-flex flex-wrap gap-3 mb-3">
                                <span class="badge bg-danger fs-6"><?php echo htmlspecialchars($movie['rating']); ?></span>
                                <span class="badge bg-secondary fs-6"><?php echo htmlspecialchars($movie['genre']); ?></span>
                                <span class="badge bg-info fs-6">
                                    <i class="bi bi-clock me-1"></i><?php echo $movie['runtime']; ?> min
                                </span>
                                <span class="badge bg-warning text-dark fs-6">
                                    <i class="bi bi-translate me-1"></i><?php echo htmlspecialchars($movie['language']); ?>
                                </span>
                            </div>
                            
                            <p class="text-light lead mb-4"><?php echo nl2br(htmlspecialchars($movie['description'])); ?></p>
                            
                            <div class="mt-auto">
                                <div class="d-flex gap-3">
                                    <a href="booking.php?movie_id=<?php echo $movie['id']; ?>" 
                                       class="btn btn-danger btn-lg">
                                        <i class="bi bi-ticket-perforated me-2"></i>Book Tickets
                                    </a>
                                    <?php if (!empty($movie['trailer_url'])): ?>
                                        <button class="btn btn-outline-light btn-lg" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#trailerModal">
                                            <i class="bi bi-play-circle me-2"></i>Watch Trailer
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Cast Section -->
    <?php if (!empty($movie['cast'])): ?>
    <div class="row mb-5">
        <div class="col-12">
            <h3 class="text-light mb-4">
                <i class="bi bi-people me-2"></i>Cast & Crew
            </h3>
            <div class="row">
                <?php foreach ($movie['cast'] as $member): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                        <div class="card bg-netflix-card h-100">
                            <?php if (!empty($member['image_url'])): ?>
                                <img src="<?php echo htmlspecialchars($member['image_url']); ?>" 
                                     class="card-img-top" 
                                     alt="<?php echo htmlspecialchars($member['name']); ?>"
                                     style="height: 200px; object-fit: cover;"
                                     onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgdmlld0JveD0iMCAwIDIwMCAyMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyMDAiIGhlaWdodD0iMjAwIiBmaWxsPSIjMzMzIi8+CjxjaXJjbGUgY3g9IjEwMCIgY3k9IjEwMCIgcj0iNDAiIGZpbGw9IiM2NjYiLz4KPHN2Zz4KPC9zdmc+Cg=='; this.onerror=null;">
                            <?php else: ?>
                                <div class="card-img-top bg-secondary d-flex align-items-center justify-content-center" 
                                     style="height: 200px;">
                                    <i class="bi bi-person text-muted" style="font-size: 3rem;"></i>
                                </div>
                            <?php endif; ?>
                            <div class="card-body text-center">
                                <h6 class="card-title text-light mb-1"><?php echo htmlspecialchars($member['name']); ?></h6>
                                <small class="text-muted"><?php echo htmlspecialchars($member['role']); ?></small>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Movie Info -->
    <div class="row">
        <div class="col-md-8">
            <div class="card bg-netflix-card">
                <div class="card-header">
                    <h5 class="text-light mb-0">Movie Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <strong class="text-light">Release Date:</strong>
                            <p class="text-muted"><?php echo date('F d, Y', strtotime($movie['release_date'])); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong class="text-light">Runtime:</strong>
                            <p class="text-muted"><?php echo $movie['runtime']; ?> minutes</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong class="text-light">Genre:</strong>
                            <p class="text-muted"><?php echo htmlspecialchars($movie['genre']); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong class="text-light">Language:</strong>
                            <p class="text-muted"><?php echo htmlspecialchars($movie['language']); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong class="text-light">Rating:</strong>
                            <p class="text-muted"><?php echo htmlspecialchars($movie['rating']); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong class="text-light">Status:</strong>
                            <p class="text-muted">
                                <span class="badge bg-<?php echo $movie['bookable'] ? 'success' : 'secondary'; ?>">
                                    <?php echo $movie['bookable'] ? 'Available for Booking' : 'Not Available'; ?>
                                </span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card bg-netflix-card">
                <div class="card-header">
                    <h5 class="text-light mb-0">Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="booking.php?movie_id=<?php echo $movie['id']; ?>" 
                           class="btn btn-danger">
                            <i class="bi bi-ticket-perforated me-2"></i>Book Tickets
                        </a>
                        <a href="movies_improved.php" class="btn btn-outline-light">
                            <i class="bi bi-arrow-left me-2"></i>Back to Movies
                        </a>
                        <?php if (!empty($movie['trailer_url'])): ?>
                            <button class="btn btn-outline-info" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#trailerModal">
                                <i class="bi bi-play-circle me-2"></i>Watch Trailer
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Trailer Modal -->
<?php if (!empty($movie['trailer_url'])): ?>
<div class="modal fade" id="trailerModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content bg-dark">
            <div class="modal-header">
                <h5 class="modal-title text-light"><?php echo htmlspecialchars($movie['title']); ?> - Trailer</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div class="ratio ratio-16x9">
                    <iframe src="<?php echo htmlspecialchars($movie['trailer_url']); ?>" 
                            allowfullscreen></iframe>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<style>
.movie-hero {
    background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
}

.card {
    transition: transform 0.3s ease;
}

.card:hover {
    transform: translateY(-2px);
}

.badge {
    font-size: 0.9rem;
}
</style>

<?php include '../includes/footer.php'; ?>





