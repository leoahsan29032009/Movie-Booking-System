<?php
$page_title = 'Manage Movies';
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
$movieId = (int)($_GET['id'] ?? 0);
$message = '';
$error = '';

// Handle success messages
if (isset($_GET['message'])) {
    switch ($_GET['message']) {
        case 'updated':
            $message = 'Movie updated successfully!';
            break;
        case 'added':
            $message = 'Movie added successfully!';
            break;
        case 'deleted':
            $message = 'Movie deleted successfully!';
            break;
    }
}

// Handle form submissions
if ($_POST) {
    // Debug form submission
    error_log("Form submitted - Action: $action, Movie ID: $movieId");
    error_log("POST data: " . print_r($_POST, true));
    error_log("FILES data: " . print_r($_FILES, true));
    
    if ($action === 'add' || $action === 'edit') {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $genre = trim($_POST['genre'] ?? '');
        $runtime = (int)($_POST['runtime'] ?? 0);
        $rating = trim($_POST['rating'] ?? '');
        $language = trim($_POST['language'] ?? '');
        // Trailer URL field removed from form
        $trailerUrl = '';
        $posterUrl = ''; // Removed poster URL field
        $releaseDate = $_POST['release_date'] ?? '';
        $bookable = isset($_POST['bookable']) ? 1 : 0;
        
        // Handle image upload
        $uploadedImagePath = '';
        if (isset($_FILES['poster_image']) && $_FILES['poster_image']['error'] === UPLOAD_ERR_OK) {
            // Save under public/uploads/movies using an absolute filesystem path
            $uploadDir = __DIR__ . '/../uploads/movies/';
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            $minSize = 0; // No minimum size
            $maxSize = 0; // No maximum size limit
            
            // Debug info
            error_log("Upload directory: " . realpath($uploadDir));
            
            // Create upload directory if it doesn't exist
            if (!is_dir($uploadDir)) {
                if (!mkdir($uploadDir, 0755, true)) {
                    $error = 'Failed to create upload directory.';
                    error_log("Failed to create directory: $uploadDir");
                } else {
                    error_log("Created directory: $uploadDir");
                }
            }
            
            if (!isset($error)) {
                $fileType = $_FILES['poster_image']['type'];
                $fileSize = $_FILES['poster_image']['size'];
                $fileName = $_FILES['poster_image']['name'];
                
                // Debug info
                error_log("Upload attempt - File: $fileName, Type: $fileType, Size: $fileSize");
                
                if (in_array($fileType, $allowedTypes)) {
                    $extension = pathinfo($fileName, PATHINFO_EXTENSION);
                    $newFileName = 'movie_' . time() . '_' . uniqid() . '.' . $extension;
                    $uploadPath = $uploadDir . $newFileName;
                    
                    if (move_uploaded_file($_FILES['poster_image']['tmp_name'], $uploadPath)) {
                        // Store web path relative to public/
                        $uploadedImagePath = 'uploads/movies/' . $newFileName;
                        $message = 'Image uploaded successfully!';
                        error_log("Image uploaded: $uploadedImagePath");
                        error_log("File exists after upload: " . (file_exists($uploadPath) ? 'Yes' : 'No'));
                        if (file_exists($uploadPath)) {
                            error_log("File size after upload: " . filesize($uploadPath) . " bytes");
                        }
                    } else {
                        $error = 'Failed to upload image. Please check directory permissions.';
                        error_log("Failed to move uploaded file to: $uploadPath");
                        error_log("Upload error details: " . print_r(error_get_last(), true));
                        error_log('is_uploaded_file? ' . (is_uploaded_file($_FILES['poster_image']['tmp_name']) ? 'yes' : 'no'));
                    }
                } else {
                    $error = 'Invalid image file. Please upload a valid image (JPEG, PNG, GIF, WebP).';
                    error_log("Invalid file - Type: $fileType, Size: $fileSize");
                }
            }
        } elseif (isset($_FILES['poster_image']) && $_FILES['poster_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $error = 'File upload error: ' . $_FILES['poster_image']['error'];
            error_log("Upload error: " . $_FILES['poster_image']['error']);
        }
        
        // Basic validation
        if (empty($title) || empty($description) || empty($genre) || $runtime <= 0) {
            $error = 'Please fill in all required fields.';
        } else {
            try {
                // Use uploaded image if available, otherwise keep existing image for edit
                if (!empty($uploadedImagePath)) {
                    $finalPosterUrl = $uploadedImagePath;
                } else {
                    // For edit mode, keep existing image if no new image uploaded
                    if ($action === 'edit') {
                        $finalPosterUrl = $movie['poster_url'] ?? '';
                    } else {
                        // For add mode, set empty if no image uploaded
                        $finalPosterUrl = '';
                    }
                }
                
                if ($action === 'add') {
                    // Debug info
                    error_log("Adding movie - Title: $title, Image: $finalPosterUrl");
                    error_log("Uploaded image path: " . ($uploadedImagePath ?? 'NULL'));
                    error_log("Final poster URL: " . $finalPosterUrl);
                    
                    $db->query(
                        "INSERT INTO movies (title, description, genre, runtime, rating, language, trailer_url, poster_url, release_date, bookable) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                        [$title, $description, $genre, $runtime, $rating, $language, $trailerUrl, $finalPosterUrl, $releaseDate, $bookable]
                    );
                    $movieId = $db->lastInsertId();
                    
                    error_log("Movie added successfully with ID: $movieId, Image: $finalPosterUrl");
                    
                    // Verify the insert
                    $verifyMovie = $db->fetch("SELECT id, title, poster_url FROM movies WHERE id = ?", [$movieId]);
                    error_log("Verification - Movie ID: " . $verifyMovie['id'] . ", Title: " . $verifyMovie['title'] . ", Poster: " . $verifyMovie['poster_url']);
                    
                    // Handle cast members for add mode
                    if (isset($_POST['cast_names'])) {
                        $castNames = $_POST['cast_names'];
                        $castRoles = $_POST['cast_roles'];
                        $castImages = $_POST['cast_images'];
                        
                        for ($i = 0; $i < count($castNames); $i++) {
                            if (!empty($castNames[$i]) && !empty($castRoles[$i])) {
                                $db->query(
                                    "INSERT INTO `cast` (movie_id, name, role, image_url) VALUES (?, ?, ?, ?)",
                                    [$movieId, $castNames[$i], $castRoles[$i], $castImages[$i] ?? '']
                                );
                            }
                        }
                    }
                    
                    // Redirect to prevent form resubmission
                    header('Location: movies.php?message=added&id=' . $movieId);
                    exit;
                } else {
                    // Debug info for update
                    error_log("Updating movie - ID: $movieId, Title: $title, Image: $finalPosterUrl");
                    error_log("Uploaded image path: " . ($uploadedImagePath ?? 'NULL'));
                    
                    $result = $db->query(
                        "UPDATE movies SET title=?, description=?, genre=?, runtime=?, rating=?, language=?, trailer_url=?, poster_url=?, release_date=?, bookable=? 
                         WHERE id=?",
                        [$title, $description, $genre, $runtime, $rating, $language, $trailerUrl, $finalPosterUrl, $releaseDate, $bookable, $movieId]
                    );
                    
                    // Debug update result
                    error_log("Update result: " . ($result ? 'Success' : 'Failed'));
                    if ($result) {
                        error_log("Rows affected: " . $result->rowCount());
                    }
                    
                    if ($result) {
                        $message = 'Movie updated successfully!';
                        // Redirect to prevent form resubmission
                        header('Location: movies.php?message=updated&id=' . $movieId);
                        exit;
                    } else {
                        $error = 'Failed to update movie. Database error occurred.';
                    }
                }
                
                // Handle cast members (only for edit mode, as add mode redirects)
                if ($action === 'edit' && isset($_POST['cast_names'])) {
                    // Delete existing cast
                    $db->query("DELETE FROM `cast` WHERE movie_id = ?", [$movieId]);
                    
                    // Add new cast members
                    $castNames = $_POST['cast_names'];
                    $castRoles = $_POST['cast_roles'];
                    $castImages = $_POST['cast_images'];
                    
                    for ($i = 0; $i < count($castNames); $i++) {
                        if (!empty($castNames[$i]) && !empty($castRoles[$i])) {
                            $db->query(
                                "INSERT INTO `cast` (movie_id, name, role, image_url) VALUES (?, ?, ?, ?)",
                                [$movieId, $castNames[$i], $castRoles[$i], $castImages[$i] ?? '']
                            );
                        }
                    }
                }
            } catch (Exception $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Handle delete action
if ($action === 'delete' && $movieId) {
    try {
        $db->query("DELETE FROM movies WHERE id = ?", [$movieId]);
        header('Location: movies.php?message=deleted');
        exit;
    } catch (Exception $e) {
        $error = 'Cannot delete movie: ' . $e->getMessage();
    }
}

// Get movie data for editing
$movie = null;
$cast = [];
if ($action === 'edit' && $movieId) {
    $movie = $db->fetch("SELECT * FROM movies WHERE id = ?", [$movieId]);
    if (!$movie) {
        header('Location: movies.php');
        exit;
    }
    $cast = $db->fetchAll("SELECT * FROM `cast` WHERE movie_id = ? ORDER BY id", [$movieId]);
}

// Get all movies for listing
if ($action === 'list') {
    $movies = $db->fetchAll("
        SELECT m.*, 
               (SELECT COUNT(*) FROM showtimes s WHERE s.movie_id = m.id AND s.start_time > NOW()) as upcoming_shows,
               (SELECT COUNT(*) FROM bookings b JOIN showtimes s ON b.showtime_id = s.id WHERE s.movie_id = m.id AND b.status = 'PAID') as total_bookings
        FROM movies m 
        ORDER BY m.created_at DESC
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
                        <i class="bi bi-film me-2"></i>
                        <?php echo $action === 'add' ? 'Add New Movie' : ($action === 'edit' ? 'Edit Movie' : 'Manage Movies'); ?>
                    </h2>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Dashboard</a></li>
                            <li class="breadcrumb-item active">Movies</li>
                        </ol>
                    </nav>
                </div>
                <div>
                    <?php if ($action === 'list'): ?>
                        <a href="movies.php?action=add" class="btn btn-danger">
                            <i class="bi bi-plus-circle me-2"></i>Add Movie
                        </a>
                    <?php else: ?>
                        <a href="movies.php" class="btn btn-outline-light">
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
            <i class="bi bi-check-circle me-2"></i>Movie deleted successfully!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($action === 'list'): ?>
        <!-- Movies List -->
        <div class="row">
            <div class="col-12">
                <div class="card bg-netflix-card">
                    <div class="card-header">
                        <h5 class="text-light mb-0">All Movies (<?php echo count($movies); ?>)</h5>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($movies)): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-film text-muted" style="font-size: 4rem;"></i>
                                <h4 class="mt-3 text-muted">No Movies Found</h4>
                                <p class="text-muted">Start by adding your first movie.</p>
                                <a href="movies.php?action=add" class="btn btn-danger">
                                    <i class="bi bi-plus-circle me-2"></i>Add Movie
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-dark table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Movie</th>
                                            <th>Details</th>
                                            <th>Status</th>
                                            <th>Shows</th>
                                            <th>Bookings</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($movies as $movie): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?php echo htmlspecialchars('../' . ltrim($movie['poster_url'], '/')); ?>" 
                                                             alt="<?php echo htmlspecialchars($movie['title']); ?>"
                                                             class="rounded me-3" 
                                                             style="width: 50px; height: 75px; object-fit: cover;">
                                                        <div>
                                                            <h6 class="text-light mb-1"><?php echo htmlspecialchars($movie['title']); ?></h6>
                                                            <small class="text-muted"><?php echo htmlspecialchars($movie['genre']); ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <small class="text-muted d-block"><?php echo $movie['runtime']; ?> min</small>
                                                    <small class="text-muted d-block"><?php echo htmlspecialchars($movie['rating']); ?></small>
                                                    <small class="text-muted d-block"><?php echo htmlspecialchars($movie['language']); ?></small>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?php echo $movie['bookable'] ? 'success' : 'secondary'; ?>">
                                                        <?php echo $movie['bookable'] ? 'Active' : 'Inactive'; ?>
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-info"><?php echo $movie['upcoming_shows']; ?></span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-warning"><?php echo $movie['total_bookings']; ?></span>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="../movie.php?id=<?php echo $movie['id']; ?>" 
                                                           class="btn btn-outline-info" 
                                                           target="_blank"
                                                           title="View">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                        <a href="movies.php?action=edit&id=<?php echo $movie['id']; ?>" 
                                                           class="btn btn-outline-warning"
                                                           title="Edit">
                                                            <i class="bi bi-pencil"></i>
                                                        </a>
                                                        <button class="btn btn-outline-danger" 
                                                                onclick="deleteMovie(<?php echo $movie['id']; ?>)"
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
        <!-- Add/Edit Movie Form -->
        <form method="POST" enctype="multipart/form-data">
            <div class="row">
                <div class="col-12">
                    <div class="card bg-netflix-card">
                        <div class="card-header">
                            <h5 class="text-light mb-0">Movie Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-8 mb-3">
                                    <label for="title" class="form-label text-light">Title *</label>
                                    <input type="text" class="form-control" id="title" name="title" 
                                           value="<?php echo htmlspecialchars($movie['title'] ?? ''); ?>">
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label for="runtime" class="form-label text-light">Runtime (minutes) *</label>
                                    <input type="number" class="form-control" id="runtime" name="runtime" 
                                           value="<?php echo $movie['runtime'] ?? ''; ?>" min="1">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="description" class="form-label text-light">Description *</label>
                                <textarea class="form-control" id="description" name="description" rows="4"><?php echo htmlspecialchars($movie['description'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="genre" class="form-label text-light">Genre *</label>
                                    <select class="form-select" id="genre" name="genre" required>
                                        <option value="">Select Genre</option>
                                        <option value="Action" <?php echo ($movie['genre'] ?? '') === 'Action' ? 'selected' : ''; ?>>Action</option>
                                        <option value="Hollywood" <?php echo ($movie['genre'] ?? '') === 'Hollywood' ? 'selected' : ''; ?>>Hollywood</option>
                                        <option value="Comedy" <?php echo ($movie['genre'] ?? '') === 'Comedy' ? 'selected' : ''; ?>>Comedy</option>
                                        <option value="Horror" <?php echo ($movie['genre'] ?? '') === 'Horror' ? 'selected' : ''; ?>>Horror</option>
                                        <option value="Anime" <?php echo ($movie['genre'] ?? '') === 'Anime' ? 'selected' : ''; ?>>Anime Movies</option>
                                        <option value="Drama" <?php echo ($movie['genre'] ?? '') === 'Drama' ? 'selected' : ''; ?>>Drama</option>
                                        <option value="Fantasy" <?php echo ($movie['genre'] ?? '') === 'Fantasy' ? 'selected' : ''; ?>>Fantasy</option>
                                        <option value="Sci-Fi" <?php echo ($movie['genre'] ?? '') === 'Sci-Fi' ? 'selected' : ''; ?>>Sci-Fi</option>
                                        <option value="Romance" <?php echo ($movie['genre'] ?? '') === 'Romance' ? 'selected' : ''; ?>>Romance</option>
                                        <option value="Thriller" <?php echo ($movie['genre'] ?? '') === 'Thriller' ? 'selected' : ''; ?>>Thriller</option>
                                    </select>
                                    <div class="invalid-feedback">Please select a movie genre.</div>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label for="rating" class="form-label text-light">Rating</label>
                                    <select class="form-select" id="rating" name="rating">
                                        <option value="">Select Rating</option>
                                        <?php 
                                        $ratings = ['G', 'PG', 'PG-13', 'R', 'NC-17'];
                                        foreach ($ratings as $r): 
                                        ?>
                                            <option value="<?php echo $r; ?>" <?php echo ($movie['rating'] ?? '') === $r ? 'selected' : ''; ?>>
                                                <?php echo $r; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label for="language" class="form-label text-light">Language</label>
                                    <input type="text" class="form-control" id="language" name="language" 
                                           value="<?php echo htmlspecialchars($movie['language'] ?? ''); ?>" 
                                           placeholder="e.g., English, Hindi">
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="release_date" class="form-label text-light">Release Date</label>
                                    <input type="date" class="form-control" id="release_date" name="release_date" 
                                           value="<?php echo $movie['release_date'] ?? ''; ?>">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="poster_image" class="form-label text-light">
                                    <i class="bi bi-image me-2"></i>Movie Poster Image
                                </label>
                                <input type="file" class="form-control" id="poster_image" name="poster_image" 
                                       accept="image/jpeg,image/jpg,image/png,image/gif,image/webp">
                                <div class="form-text text-muted">
                                    Upload an image from your computer or Google. No size limit! Supported formats: JPEG, PNG, GIF, WebP
                                    <br><small class="text-info">Image is optional - you can add it later.</small>
                                    <?php if ($action === 'edit'): ?>
                                        <br><small class="text-warning">Leave empty to keep current image.</small>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Image Preview -->
                                <div id="posterPreview" class="bg-secondary rounded d-flex align-items-center justify-content-center mb-3" style="height: 300px; margin-top: 10px;">
                                    <?php if ($action === 'edit' && !empty($movie['poster_url'])): ?>
                                        <img src="<?php echo htmlspecialchars('../' . ltrim($movie['poster_url'], '/')); ?>" 
                                             alt="Current Poster" 
                                             class="img-fluid rounded" 
                                             style="max-height: 300px; width: auto; object-fit: contain;">
                                    <?php else: ?>
                                        <i class="bi bi-image text-muted" style="font-size: 3rem;"></i>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="bookable" name="bookable" 
                                       <?php echo ($movie['bookable'] ?? 1) ? 'checked' : ''; ?>>
                                <label class="form-check-label text-light" for="bookable">
                                    Movie is bookable (active)
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Cast Section -->
                    <div class="card bg-netflix-card mt-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="text-light mb-0">Cast Members</h5>
                            <button type="button" class="btn btn-sm btn-outline-light" onclick="addCastMember()">
                                <i class="bi bi-plus me-1"></i>Add Cast
                            </button>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info mb-3">
                                <i class="bi bi-info-circle me-2"></i>
                                <strong>Cast Members:</strong> Add actor names and their character roles. Image URLs are optional but recommended for better display.
                                <br><small>You can add multiple cast members by clicking the "Add Cast" button.</small>
                            </div>
                            <div id="castContainer">
                                <?php if (!empty($cast)): ?>
                                    <?php foreach ($cast as $index => $member): ?>
                                        <div class="cast-member mb-3 p-3 border border-secondary rounded">
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <label class="form-label text-light">Actor Name *</label>
                                                    <input type="text" class="form-control" name="cast_names[]" 
                                                           value="<?php echo htmlspecialchars($member['name']); ?>" 
                                                           placeholder="e.g., Tom Hanks" required>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label text-light">Role/Character *</label>
                                                    <input type="text" class="form-control" name="cast_roles[]" 
                                                           value="<?php echo htmlspecialchars($member['role']); ?>" 
                                                           placeholder="e.g., Forrest Gump" required>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label text-light">Image URL</label>
                                                    <input type="url" class="form-control" name="cast_images[]" 
                                                           value="<?php echo htmlspecialchars($member['image_url']); ?>"
                                                           placeholder="https://example.com/actor.jpg">
                                                </div>
                                                <div class="col-md-1 d-flex align-items-end">
                                                    <button type="button" class="btn btn-outline-danger" onclick="removeCastMember(this)">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <!-- Default empty cast member for new movies -->
                                    <div class="cast-member mb-3 p-3 border border-secondary rounded">
                                        <div class="row">
                                            <div class="col-md-4">
                                                <label class="form-label text-light">Actor Name *</label>
                                                <input type="text" class="form-control" name="cast_names[]" placeholder="e.g., Tom Hanks" required>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label text-light">Role/Character *</label>
                                                <input type="text" class="form-control" name="cast_roles[]" placeholder="e.g., Forrest Gump" required>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label text-light">Image URL</label>
                                                <input type="url" class="form-control" name="cast_images[]" placeholder="https://example.com/actor.jpg">
                                            </div>
                                            <div class="col-md-1 d-flex align-items-end">
                                                <button type="button" class="btn btn-outline-danger" onclick="removeCastMember(this)">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Submit Button -->
                <div class="col-12 mt-4">
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-danger btn-lg px-5">
                            <i class="bi bi-save me-2"></i>
                            <?php echo $action === 'add' ? 'Add Movie' : 'Update Movie'; ?>
                        </button>
                    </div>
                </div>
            </div>
        </form>
    <?php endif; ?>
</div>

<script>
// Add cast member
function addCastMember() {
    const container = document.getElementById('castContainer');
    const castMember = document.createElement('div');
    castMember.className = 'cast-member mb-3 p-3 border border-secondary rounded';
    castMember.innerHTML = `
        <div class="row">
            <div class="col-md-4">
                <label class="form-label text-light">Actor Name *</label>
                <input type="text" class="form-control" name="cast_names[]" placeholder="e.g., Tom Hanks" required>
            </div>
            <div class="col-md-4">
                <label class="form-label text-light">Role/Character *</label>
                <input type="text" class="form-control" name="cast_roles[]" placeholder="e.g., Forrest Gump" required>
            </div>
            <div class="col-md-3">
                <label class="form-label text-light">Image URL</label>
                <input type="url" class="form-control" name="cast_images[]" placeholder="https://example.com/actor.jpg">
            </div>
            <div class="col-md-1 d-flex align-items-end">
                <button type="button" class="btn btn-outline-danger" onclick="removeCastMember(this)">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        </div>
    `;
    container.appendChild(castMember);
}

// Remove cast member
function removeCastMember(button) {
    button.closest('.cast-member').remove();
}

// Live preview updates
document.addEventListener('DOMContentLoaded', function() {
    const titleInput = document.getElementById('title');
    const genreInput = document.getElementById('genre');
    const posterInput = document.getElementById('poster_url');
    const imageInput = document.getElementById('poster_image');
    
    if (titleInput) {
        titleInput.addEventListener('input', function() {
            document.getElementById('titlePreview').textContent = this.value || 'Movie Title';
        });
    }
    
    if (genreInput) {
        genreInput.addEventListener('input', function() {
            document.getElementById('genrePreview').textContent = this.value || 'Genre';
        });
    }
    
    if (posterInput) {
        posterInput.addEventListener('input', function() {
            const preview = document.getElementById('posterPreview');
            if (this.value) {
                preview.innerHTML = `<img src="${this.value}" alt="Movie Poster" class="img-fluid rounded">`;
            } else {
                preview.innerHTML = '<i class="bi bi-image text-muted" style="font-size: 3rem;"></i>';
                preview.className = 'bg-secondary rounded d-flex align-items-center justify-content-center mb-3';
                preview.style.height = '400px';
            }
        });
    }
    
    // Handle image upload preview
    if (imageInput) {
        imageInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            const preview = document.getElementById('posterPreview');
            
            if (file && preview) {
                // Validate file type
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                if (!allowedTypes.includes(file.type)) {
                    alert('Please select a valid image file (JPEG, PNG, GIF, WebP)');
                    this.value = '';
                    preview.innerHTML = '<i class="bi bi-image text-muted" style="font-size: 3rem;"></i>';
                    return;
                }
                
                // No size validation - any size is allowed
                
                // Create preview
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" alt="Movie Poster" class="img-fluid rounded" style="max-height: 300px; width: auto; object-fit: contain;">`;
                };
                reader.readAsDataURL(file);
            } else if (preview) {
                // Reset preview when no file selected
                preview.innerHTML = '<i class="bi bi-image text-muted" style="font-size: 3rem;"></i>';
            }
        });
    }
});

// Form validation removed to allow submission
</script>

<?php include '../../includes/footer.php'; ?>
