<?php
$page_title = 'Home - Now Showing';
require_once '../includes/auth.php';
require_once '../config/db.php';

// Get filter parameters
$search = trim($_GET['search'] ?? '');
$genre = $_GET['genre'] ?? '';
$language = $_GET['language'] ?? '';
$rating = $_GET['rating'] ?? '';
$availability = $_GET['availability'] ?? '';

// Build query with filters
$sql = "SELECT DISTINCT m.*, 
        (SELECT COUNT(*) FROM showtimes s WHERE s.movie_id = m.id AND s.bookable = 1 AND s.start_time > NOW()) as available_shows
        FROM movies m 
        WHERE m.bookable = 1";
$params = [];

if ($search) {
    $sql .= " AND (m.title LIKE ? OR m.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($genre) {
    $sql .= " AND m.genre LIKE ?";
    $params[] = "%$genre%";
}

if ($language) {
    $sql .= " AND m.language = ?";
    $params[] = $language;
}

if ($rating) {
    $sql .= " AND m.rating = ?";
    $params[] = $rating;
}

$sql .= " ORDER BY m.release_date DESC, m.created_at DESC";

// Execute query
$movies = $db->fetchAll($sql, $params);

// Filter by availability if needed
if ($availability === 'available') {
    $movies = array_filter($movies, function($movie) {
        return $movie['available_shows'] > 0;
    });
}

// Get filter options for dropdowns
$genres = $db->fetchAll("SELECT DISTINCT genre FROM movies WHERE bookable = 1 AND genre IS NOT NULL ORDER BY genre");
$languages = $db->fetchAll("SELECT DISTINCT language FROM movies WHERE bookable = 1 AND language IS NOT NULL ORDER BY language");
$ratings = $db->fetchAll("SELECT DISTINCT rating FROM movies WHERE bookable = 1 AND rating IS NOT NULL ORDER BY rating");

// Get featured movie for hero section
$featuredMovie = $db->fetch("SELECT * FROM movies WHERE bookable = 1 ORDER BY release_date DESC LIMIT 1");

include '../includes/header.php';
?>

<!-- Hero Section -->
<?php if ($featuredMovie && !$search): ?>
<section class="hero-section">
    <img src="<?php echo htmlspecialchars($featuredMovie['poster_url']); ?>" 
         alt="<?php echo htmlspecialchars($featuredMovie['title']); ?>" 
         class="hero-bg">
    <div class="container">
        <div class="row align-items-center h-100">
            <div class="col-lg-6 col-md-8">
                <div class="hero-content">
                    <h1 class="hero-title"><?php echo htmlspecialchars($featuredMovie['title']); ?></h1>
                    <p class="hero-description">
                        <?php echo htmlspecialchars(substr($featuredMovie['description'], 0, 200)) . '...'; ?>
                    </p>
                    <div class="hero-actions d-flex flex-wrap gap-3">
                        <a href="movie.php?id=<?php echo $featuredMovie['id']; ?>" class="btn btn-danger btn-lg">
                            <i class="bi bi-play-fill me-2"></i>Watch Trailer
                        </a>
                        <a href="movie.php?id=<?php echo $featuredMovie['id']; ?>#showtimes" class="btn btn-outline-light btn-lg">
                            <i class="bi bi-ticket-perforated me-2"></i>Book Now
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Filter Section -->
<section class="filter-section">
    <div class="container">
        <div class="row align-items-center mb-4">
            <div class="col-lg-6 col-md-8">
                <h2 class="h4 mb-0">
                    <?php if ($search): ?>
                        Search results for "<?php echo htmlspecialchars($search); ?>"
                    <?php else: ?>
                        Now Showing
                    <?php endif ?>
                    <span class="badge bg-danger ms-2"><?php echo count($movies); ?> movies</span>
                </h2>
            </div>
            <div class="col-lg-6 col-md-4">
                <div class="d-flex flex-wrap gap-2 justify-content-lg-end">
                    <select class="form-select form-select-sm" id="genreFilter" style="min-width: 140px;">
                        <option value="all">All Genres</option>
                        <option value="Action" <?php echo $genre === 'Action' ? 'selected' : ''; ?>>Action</option>
                        <option value="Hollywood" <?php echo $genre === 'Hollywood' ? 'selected' : ''; ?>>Hollywood</option>
                        <option value="Comedy" <?php echo $genre === 'Comedy' ? 'selected' : ''; ?>>Comedy</option>
                        <option value="Horror" <?php echo $genre === 'Horror' ? 'selected' : ''; ?>>Horror</option>
                        <option value="Anime" <?php echo $genre === 'Anime' ? 'selected' : ''; ?>>Anime Movies</option>
                    </select>
                    
                    <select class="form-select form-select-sm" id="languageFilter" style="min-width: 120px;">
                        <option value="all">All Languages</option>
                        <?php foreach ($languages as $l): ?>
                            <option value="<?php echo htmlspecialchars($l['language']); ?>"
                                    <?php echo $language === $l['language'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($l['language']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select class="form-select form-select-sm" id="ratingFilter" style="min-width: 100px;">
                        <option value="all">All Ratings</option>
                        <?php foreach ($ratings as $r): ?>
                            <option value="<?php echo htmlspecialchars($r['rating']); ?>"
                                    <?php echo $rating === $r['rating'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($r['rating']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
        
        <!-- Quick Filter Tags -->
        <div class="filter-tags">
            <a href="index.php#movies-section" class="filter-tag <?php echo !$genre && !$language && !$rating ? 'active' : ''; ?>" data-filter="all" data-value="all">
                <i class="bi bi-house me-1"></i>All Movies
            </a>
            <a href="index.php?availability=available#movies-section" class="filter-tag <?php echo $availability === 'available' ? 'active' : ''; ?>" data-filter="availability" data-value="available">
                <i class="bi bi-ticket me-1"></i>Available Now
            </a>
            <a href="index.php?genre=Action#movies-section" class="filter-tag <?php echo $genre === 'Action' ? 'active' : ''; ?>" data-filter="genre" data-value="Action">
                <i class="bi bi-lightning me-1"></i>Action
            </a>
            <a href="index.php?genre=Hollywood#movies-section" class="filter-tag <?php echo $genre === 'Hollywood' ? 'active' : ''; ?>" data-filter="genre" data-value="Hollywood">
                <i class="bi bi-film me-1"></i>Hollywood
            </a>
            <a href="index.php?genre=Comedy#movies-section" class="filter-tag <?php echo $genre === 'Comedy' ? 'active' : ''; ?>" data-filter="genre" data-value="Comedy">
                <i class="bi bi-emoji-smile me-1"></i>Comedy
            </a>
            <a href="index.php?genre=Horror#movies-section" class="filter-tag <?php echo $genre === 'Horror' ? 'active' : ''; ?>" data-filter="genre" data-value="Horror">
                <i class="bi bi-ghost me-1"></i>Horror
            </a>
            <a href="index.php?genre=Anime#movies-section" class="filter-tag <?php echo $genre === 'Anime' ? 'active' : ''; ?>" data-filter="genre" data-value="Anime">
                <i class="bi bi-heart me-1"></i>Anime Movies
            </a>
        </div>
    </div>
</section>

<!-- Movies Grid -->
<section id="movies-section" class="py-5">
    <div class="container">
        <?php if (empty($movies)): ?>
            <div class="text-center py-5">
                <i class="bi bi-film text-muted" style="font-size: 4rem;"></i>
                <h3 class="mt-3 text-muted">No Movies Found</h3>
                <p class="text-muted">
                    <?php if ($search): ?>
                        No movies match your search criteria. Try different keywords.
                    <?php else: ?>
                        No movies are currently available. Check back soon!
                    <?php endif; ?>
                </p>
                <a href="index.php" class="btn btn-outline-danger">
                    <i class="bi bi-arrow-left me-2"></i>View All Movies
                </a>
            </div>
        <?php else: ?>
            <div class="movie-grid">
                <?php foreach ($movies as $movie): ?>
                    <div class="movie-card" data-movie-id="<?php echo $movie['id']; ?>">
                        <img src="<?php echo htmlspecialchars($movie['poster_url']); ?>" 
                             alt="<?php echo htmlspecialchars($movie['title']); ?>" 
                             class="movie-poster"
                             loading="lazy"
                             onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTgwIiBoZWlnaHQ9IjI4MCIgdmlld0JveD0iMCAwIDE4MCAyODAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIxODAiIGhlaWdodD0iMjgwIiBmaWxsPSIjMzMzIi8+CjxwYXRoIGQ9Ik04MCAxNDBMMTAwIDE2MEg2MEw4MCAxNDBaIiBmaWxsPSIjNjY2Ii8+Cjx0ZXh0IHg9IjkwIiB5PSIyMDAiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNCIgZmlsbD0iIzk5OSI+SW1hZ2UgTm90IEZvdW5kPC90ZXh0Pgo8L3N2Zz4K'; this.onerror=null;">
                        
                        <div class="movie-overlay">
                            <h3 class="movie-title"><?php echo htmlspecialchars($movie['title']); ?></h3>
                            
                            <div class="movie-info">
                                <span class="movie-rating"><?php echo htmlspecialchars($movie['rating']); ?></span>
                                <span class="mx-2">•</span>
                                <span><?php echo $movie['runtime']; ?> min</span>
                                <span class="mx-2">•</span>
                                <span><?php echo htmlspecialchars($movie['language']); ?></span>
                            </div>
                            
                            <div class="movie-genre mb-2">
                                <small class="text-muted"><?php echo htmlspecialchars($movie['genre']); ?></small>
                            </div>
                            
                            <div class="movie-availability mb-3">
                                <?php if ($movie['available_shows'] > 0): ?>
                                    <small class="text-success">
                                        <i class="bi bi-check-circle me-1"></i>
                                        <?php echo $movie['available_shows']; ?> shows available
                                    </small>
                                <?php else: ?>
                                    <small class="text-warning">
                                        <i class="bi bi-exclamation-triangle me-1"></i>
                                        No shows available
                                    </small>
                                <?php endif; ?>
                            </div>
                            
                            <div class="movie-actions">
                                <a href="movie.php?id=<?php echo $movie['id']; ?>" 
                                   class="btn btn-danger btn-sm me-2">
                                    <i class="bi bi-play me-1"></i>Details
                                </a>
                                <?php if ($movie['available_shows'] > 0): ?>
                                    <?php if ($auth->isLoggedIn()): ?>
                                        <a href="movie.php?id=<?php echo $movie['id']; ?>#showtimes" 
                                           class="btn btn-outline-light btn-sm">
                                            <i class="bi bi-ticket me-1"></i>Book
                                        </a>
                                    <?php else: ?>
                                        <button onclick="requireLoginForBooking()" 
                                                class="btn btn-outline-light btn-sm">
                                            <i class="bi bi-ticket me-1"></i>Book
                                        </button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Success/Error Messages -->
<?php if (isset($_GET['message'])): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($_GET['message'] === 'logged_out'): ?>
                showAlert('You have been logged out successfully.', 'success');
            <?php elseif ($_GET['message'] === 'booking_success'): ?>
                showAlert('Booking confirmed! Please pay at reception.', 'success');
            <?php elseif ($_GET['message'] === 'booking_error'): ?>
                showAlert('Booking failed. Please try again.', 'danger');
            <?php endif; ?>
        });
    </script>
<?php endif; ?>

<script>
// Initialize movie grid animations and force grid layout
document.addEventListener('DOMContentLoaded', function() {
    const movieGrid = document.querySelector('.movie-grid');
    const movieCards = document.querySelectorAll('.movie-card');
    
    // Force grid layout
    if (movieGrid) {
        movieGrid.style.display = 'grid';
        movieGrid.style.gridTemplateColumns = 'repeat(auto-fill, minmax(180px, 1fr))';
        movieGrid.style.gap = '1rem';
        movieGrid.style.width = '100%';
        movieGrid.style.margin = '0';
        movieGrid.style.padding = '1rem 0';
    }
    
    // Force card layout
    movieCards.forEach((card, index) => {
        card.style.display = 'flex';
        card.style.flexDirection = 'column';
        card.style.width = '100%';
        card.style.height = 'auto';
        card.style.minHeight = '250px';
        card.style.maxHeight = '350px';
        card.style.margin = '0';
        card.style.padding = '0';
        card.style.animationDelay = `${index * 0.1}s`;
        card.classList.add('fade-in');
    });
    
    console.log('Grid initialized with', movieCards.length, 'cards');
});

// Filter functionality
document.addEventListener('DOMContentLoaded', function() {
    // Initialize filter system
    if (typeof initializeFilters === 'function') {
        initializeFilters();
    } else {
        // Fallback filter initialization
        const filterTags = document.querySelectorAll('.filter-tag');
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
                
                if (filterType && filterValue) {
                    const url = new URL(window.location);
                    
                    // Handle "all" filter - clear all filters
                    if (filterType === 'all' || filterValue === 'all') {
                        url.searchParams.delete('genre');
                        url.searchParams.delete('language');
                        url.searchParams.delete('rating');
                        url.searchParams.delete('availability');
                        url.searchParams.delete('search');
                    } else {
                        // Clear other filters when applying a specific filter
                        if (filterType === 'genre') {
                            url.searchParams.delete('language');
                            url.searchParams.delete('rating');
                            url.searchParams.delete('availability');
                        } else if (filterType === 'availability') {
                            url.searchParams.delete('genre');
                            url.searchParams.delete('language');
                            url.searchParams.delete('rating');
                        }
                        
                        // Set the new filter
                        url.searchParams.set(filterType, filterValue);
                    }
                    
                    // Add anchor to scroll to movies section
                    window.location.href = url.toString() + '#movies-section';
                }
            });
        });
    }
    
    // Handle dropdown filters
    const genreFilter = document.getElementById('genreFilter');
    const languageFilter = document.getElementById('languageFilter');
    const ratingFilter = document.getElementById('ratingFilter');
    
    if (genreFilter) {
        genreFilter.addEventListener('change', function() {
            const genre = this.value;
            if (genre === 'all') {
                window.location.href = 'index.php#movies-section';
            } else {
                window.location.href = `index.php?genre=${genre}#movies-section`;
            }
        });
    }
    
    if (languageFilter) {
        languageFilter.addEventListener('change', function() {
            const language = this.value;
            const currentUrl = new URL(window.location);
            const currentGenre = currentUrl.searchParams.get('genre') || '';
            const currentRating = currentUrl.searchParams.get('rating') || '';
            
            let newUrl = 'index.php';
            const params = [];
            
            if (currentGenre) params.push(`genre=${currentGenre}`);
            if (language !== 'all') params.push(`language=${language}`);
            if (currentRating) params.push(`rating=${currentRating}`);
            
            if (params.length > 0) {
                newUrl += '?' + params.join('&');
            }
            
            window.location.href = newUrl + '#movies-section';
        });
    }
    
    if (ratingFilter) {
        ratingFilter.addEventListener('change', function() {
            const rating = this.value;
            const currentUrl = new URL(window.location);
            const currentGenre = currentUrl.searchParams.get('genre') || '';
            const currentLanguage = currentUrl.searchParams.get('language') || '';
            
            let newUrl = 'index.php';
            const params = [];
            
            if (currentGenre) params.push(`genre=${currentGenre}`);
            if (currentLanguage) params.push(`language=${currentLanguage}`);
            if (rating !== 'all') params.push(`rating=${rating}`);
            
            if (params.length > 0) {
                newUrl += '?' + params.join('&');
            }
            
            window.location.href = newUrl + '#movies-section';
        });
    }
});

// Pass authentication status to JavaScript
window.userLoggedIn = <?php echo $auth->isLoggedIn() ? 'true' : 'false'; ?>;
console.log('User logged in:', window.userLoggedIn);
</script>

<?php include '../includes/footer.php'; ?>
