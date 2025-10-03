<?php
require_once __DIR__ . '/../../config/db.php';

class MovieService {
    private $db;
    private $uploadDir;
    private $allowedTypes;
    private $maxFileSize;

    public function __construct() {
        global $db;
        $this->db = $db;
        // Store images inside the public webroot so they are accessible by the browser
        $this->uploadDir = __DIR__ . '/../../public/uploads/movies/';
        $this->allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $this->maxFileSize = 5 * 1024 * 1024; // 5MB
    }

    /**
     * Add a new movie
     */
    public function addMovie($data, $imageFile = null) {
        try {
            $this->db->getConnection()->beginTransaction();

            // Handle image upload
            $imagePath = '';
            if ($imageFile && $imageFile['error'] === UPLOAD_ERR_OK) {
                $imagePath = $this->uploadImage($imageFile);
                if (!$imagePath) {
                    throw new Exception('Failed to upload image');
                }
            }

            // Insert movie
            $sql = "INSERT INTO movies (title, description, genre, runtime, rating, language, trailer_url, poster_url, release_date, bookable) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $params = [
                $data['title'],
                $data['description'],
                $data['genre'],
                $data['runtime'],
                $data['rating'],
                $data['language'],
                $data['trailer_url'],
                $imagePath,
                $data['release_date'],
                $data['bookable']
            ];

            $this->db->query($sql, $params);
            $movieId = $this->db->lastInsertId();

            // Handle cast members
            if (isset($data['cast']) && is_array($data['cast'])) {
                $this->addCastMembers($movieId, $data['cast']);
            }

            $this->db->getConnection()->commit();
            return ['success' => true, 'movie_id' => $movieId, 'message' => 'Movie added successfully!'];

        } catch (Exception $e) {
            $this->db->getConnection()->rollBack();
            return ['success' => false, 'message' => 'Error adding movie: ' . $e->getMessage()];
        }
    }

    /**
     * Update an existing movie
     */
    public function updateMovie($movieId, $data, $imageFile = null) {
        try {
            $this->db->getConnection()->beginTransaction();

            // Get current movie data
            $currentMovie = $this->db->fetch("SELECT * FROM movies WHERE id = ?", [$movieId]);
            if (!$currentMovie) {
                throw new Exception('Movie not found');
            }

            // Handle image upload
            $imagePath = $currentMovie['poster_url']; // Keep existing image by default
            if ($imageFile && $imageFile['error'] === UPLOAD_ERR_OK) {
                // Delete old image if exists
                if (!empty($currentMovie['poster_url'])) {
                    $this->deleteImage($currentMovie['poster_url']);
                }
                
                $imagePath = $this->uploadImage($imageFile);
                if (!$imagePath) {
                    throw new Exception('Failed to upload image');
                }
            }

            // Update movie
            $sql = "UPDATE movies SET title=?, description=?, genre=?, runtime=?, rating=?, language=?, trailer_url=?, poster_url=?, release_date=?, bookable=? 
                    WHERE id=?";
            
            $params = [
                $data['title'],
                $data['description'],
                $data['genre'],
                $data['runtime'],
                $data['rating'],
                $data['language'],
                $data['trailer_url'],
                $imagePath,
                $data['release_date'],
                $data['bookable'],
                $movieId
            ];

            $result = $this->db->query($sql, $params);
            
            if ($result->rowCount() === 0) {
                throw new Exception('No changes made to the movie');
            }

            // Handle cast members
            if (isset($data['cast']) && is_array($data['cast'])) {
                $this->updateCastMembers($movieId, $data['cast']);
            }

            $this->db->getConnection()->commit();
            return ['success' => true, 'message' => 'Movie updated successfully!'];

        } catch (Exception $e) {
            $this->db->getConnection()->rollBack();
            return ['success' => false, 'message' => 'Error updating movie: ' . $e->getMessage()];
        }
    }

    /**
     * Delete a movie
     */
    public function deleteMovie($movieId) {
        try {
            $this->db->getConnection()->beginTransaction();

            // Get movie data
            $movie = $this->db->fetch("SELECT * FROM movies WHERE id = ?", [$movieId]);
            if (!$movie) {
                throw new Exception('Movie not found');
            }

            // Delete image file
            if (!empty($movie['poster_url'])) {
                $this->deleteImage($movie['poster_url']);
            }

            // Delete cast members (cascade should handle this, but being explicit)
            $this->db->query("DELETE FROM `cast` WHERE movie_id = ?", [$movieId]);

            // Delete movie
            $this->db->query("DELETE FROM movies WHERE id = ?", [$movieId]);

            $this->db->getConnection()->commit();
            return ['success' => true, 'message' => 'Movie deleted successfully!'];

        } catch (Exception $e) {
            $this->db->getConnection()->rollBack();
            return ['success' => false, 'message' => 'Error deleting movie: ' . $e->getMessage()];
        }
    }

    /**
     * Get all movies
     */
    public function getAllMovies() {
        $sql = "SELECT m.*, 
                (SELECT COUNT(*) FROM showtimes s WHERE s.movie_id = m.id AND s.start_time > NOW()) as upcoming_shows,
                (SELECT COUNT(*) FROM bookings b JOIN showtimes s ON b.showtime_id = s.id WHERE s.movie_id = m.id AND b.status = 'PAID') as total_bookings
                FROM movies m 
                ORDER BY m.created_at DESC";
        
        return $this->db->fetchAll($sql);
    }

    /**
     * Get movie by ID
     */
    public function getMovieById($movieId) {
        $movie = $this->db->fetch("SELECT * FROM movies WHERE id = ?", [$movieId]);
        if ($movie) {
            $movie['cast'] = $this->getCastMembers($movieId);
        }
        return $movie;
    }

    /**
     * Upload image file
     */
    private function uploadImage($imageFile) {
        // Validate file type
        if (!in_array($imageFile['type'], $this->allowedTypes)) {
            throw new Exception('Invalid file type. Only JPEG, PNG, and GIF are allowed.');
        }

        // Validate file size
        if ($imageFile['size'] > $this->maxFileSize) {
            throw new Exception('File size too large. Maximum 5MB allowed.');
        }

        // Create upload directory if it doesn't exist
        if (!is_dir($this->uploadDir)) {
            if (!mkdir($this->uploadDir, 0755, true)) {
                throw new Exception('Failed to create upload directory');
            }
        }

        // Generate unique filename
        $extension = pathinfo($imageFile['name'], PATHINFO_EXTENSION);
        $filename = 'movie_' . time() . '_' . uniqid() . '.' . $extension;
        $filepath = $this->uploadDir . $filename;

        // Move uploaded file
        if (!move_uploaded_file($imageFile['tmp_name'], $filepath)) {
            throw new Exception('Failed to move uploaded file');
        }

        // Return web-accessible relative URL from public/
        // Return web path relative to public/
        return 'uploads/movies/' . $filename;
    }

    /**
     * Delete image file
     */
    private function deleteImage($imagePath) {
        if (empty($imagePath)) return;
        
        // Map web path back to filesystem path under public/
        $fullPath = __DIR__ . '/../../public/' . ltrim($imagePath, '/');
        if (file_exists($fullPath)) {
            unlink($fullPath);
        }
    }

    /**
     * Add cast members
     */
    private function addCastMembers($movieId, $castData) {
        foreach ($castData as $member) {
            if (!empty($member['name']) && !empty($member['role'])) {
                $this->db->query(
                    "INSERT INTO `cast` (movie_id, name, role, image_url) VALUES (?, ?, ?, ?)",
                    [$movieId, $member['name'], $member['role'], $member['image_url'] ?? '']
                );
            }
        }
    }

    /**
     * Update cast members
     */
    private function updateCastMembers($movieId, $castData) {
        // Delete existing cast
        $this->db->query("DELETE FROM `cast` WHERE movie_id = ?", [$movieId]);
        
        // Add new cast
        $this->addCastMembers($movieId, $castData);
    }

    /**
     * Get cast members for a movie
     */
    private function getCastMembers($movieId) {
        return $this->db->fetchAll("SELECT * FROM `cast` WHERE movie_id = ? ORDER BY id", [$movieId]);
    }

    /**
     * Get image URL for display
     */
    public function getImageUrl($posterUrl) {
        if (empty($posterUrl)) {
            return '';
        }
        
        // If it's already a full URL, return as is
        if (strpos($posterUrl, 'http') === 0) {
            return $posterUrl;
        }
        
        // If saved as 'uploads/...', public pages can use it directly
        if (strpos($posterUrl, 'uploads/') === 0) {
            return $posterUrl;
        }
        return $posterUrl;
    }

    /**
     * Get image URL for admin pages
     */
    public function getAdminImageUrl($posterUrl) {
        if (empty($posterUrl)) {
            return '';
        }
        
        // If it's already a full URL, return as is
        if (strpos($posterUrl, 'http') === 0) {
            return $posterUrl;
        }
        
        // For admin pages (one level deeper), prefix '../' when path begins with 'uploads/'
        if (strpos($posterUrl, 'uploads/') === 0) {
            return '../' . $posterUrl;
        }
        return $posterUrl;
    }
}
?>


