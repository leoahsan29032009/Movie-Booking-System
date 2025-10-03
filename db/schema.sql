-- Movie Booking System Database Schema (fixed stored procedures)
-- Create database if it doesn't exist
CREATE DATABASE IF NOT EXISTS movie_booking_system;
USE movie_booking_system;

-- Drop tables if they exist (for clean reinstall)
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS showtimes;
DROP TABLE IF EXISTS seats;
DROP TABLE IF EXISTS screens;
DROP TABLE IF EXISTS movie_gallery;
DROP TABLE IF EXISTS `cast`;
DROP TABLE IF EXISTS movies;
DROP TABLE IF EXISTS users;

-- Users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('USER', 'ADMIN') DEFAULT 'USER',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Movies table
CREATE TABLE movies (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    genre VARCHAR(100),
    runtime INT COMMENT 'Runtime in minutes',
    rating VARCHAR(10),
    language VARCHAR(50),
    trailer_url VARCHAR(500),
    poster_url VARCHAR(500),
    release_date DATE,
    bookable BOOLEAN DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Cast table
CREATE TABLE `cast` (
    id INT PRIMARY KEY AUTO_INCREMENT,
    movie_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    role VARCHAR(100),
    image_url VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE
);

-- Screens table (using backticks for reserved keywords)
CREATE TABLE screens (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    `rows` INT NOT NULL COMMENT 'Number of rows in the screen',
    `cols` INT NOT NULL COMMENT 'Number of columns in the screen',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Seats table
CREATE TABLE seats (
    id INT PRIMARY KEY AUTO_INCREMENT,
    screen_id INT NOT NULL,
    row_number INT NOT NULL,
    col_number INT NOT NULL,
    seat_code VARCHAR(10) NOT NULL,
    seat_type ENUM('REGULAR', 'PREMIUM', 'VIP') DEFAULT 'REGULAR',
    price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (screen_id) REFERENCES screens(id) ON DELETE CASCADE,
    UNIQUE KEY unique_seat (screen_id, row_number, col_number)
);

-- Showtimes table
CREATE TABLE showtimes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    movie_id INT NOT NULL,
    screen_id INT NOT NULL,
    start_time DATETIME NOT NULL,
    end_time DATETIME NOT NULL,
    bookable BOOLEAN DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE,
    FOREIGN KEY (screen_id) REFERENCES screens(id) ON DELETE CASCADE
);

-- Bookings table
CREATE TABLE bookings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    showtime_id INT NOT NULL,
    seats JSON COMMENT 'JSON array of seat IDs',
    total_price DECIMAL(10,2) NOT NULL,
    status ENUM('PENDING', 'PAID', 'CANCELLED') DEFAULT 'PENDING',
    payment_method VARCHAR(50) DEFAULT 'CASH_AT_RECEPTION',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (showtime_id) REFERENCES showtimes(id) ON DELETE CASCADE
);

-- Movie gallery table (for additional movie images)
CREATE TABLE movie_gallery (
    id INT PRIMARY KEY AUTO_INCREMENT,
    movie_id INT NOT NULL,
    image_url VARCHAR(500) NOT NULL,
    image_type ENUM('POSTER', 'GALLERY', 'TRAILER_THUMBNAIL') DEFAULT 'GALLERY',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE
);

-- System settings table
CREATE TABLE system_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Performance indexes
CREATE INDEX idx_movies_genre ON movies(genre);
CREATE INDEX idx_movies_rating ON movies(rating);
CREATE INDEX idx_movies_language ON movies(language);
CREATE INDEX idx_movies_bookable ON movies(bookable);
CREATE INDEX idx_movies_release_date ON movies(release_date);
CREATE INDEX idx_movies_title ON movies(title);

CREATE INDEX idx_showtimes_start_time ON showtimes(start_time);
CREATE INDEX idx_showtimes_end_time ON showtimes(end_time);
CREATE INDEX idx_showtimes_bookable ON showtimes(bookable);
CREATE INDEX idx_showtimes_movie ON showtimes(movie_id);
CREATE INDEX idx_showtimes_screen ON showtimes(screen_id);

CREATE INDEX idx_bookings_user ON bookings(user_id);
CREATE INDEX idx_bookings_showtime ON bookings(showtime_id);
CREATE INDEX idx_bookings_status ON bookings(status);
CREATE INDEX idx_bookings_created_at ON bookings(created_at);

CREATE INDEX idx_seats_screen ON seats(screen_id);
CREATE INDEX idx_seats_type ON seats(seat_type);
CREATE INDEX idx_seats_code ON seats(seat_code);

CREATE INDEX idx_cast_movie ON `cast`(movie_id);

-- Insert default system settings
INSERT INTO system_settings (setting_key, setting_value, description) VALUES
('site_name', 'CineMax Movie Booking System', 'Name of the movie booking system'),
('currency', 'INR', 'Default currency for pricing'),
('currency_symbol', 'PKR', 'Currency symbol to display'),
('max_seats_per_booking', '8', 'Maximum number of seats a user can book at once'),
('booking_timeout_minutes', '15', 'Time in minutes to hold a booking before timeout'),
('maintenance_mode', '0', 'Enable/disable maintenance mode (1/0)'),
('email_notifications', '1', 'Enable/disable email notifications (1/0)'),
('auto_expire_showtimes', '1', 'Automatically expire showtimes after end time (1/0)');

-- Create views for easier querying
CREATE VIEW v_movie_showtimes AS
SELECT 
    m.id as movie_id,
    m.title as movie_title,
    m.poster_url,
    m.runtime,
    m.rating,
    s.id as showtime_id,
    s.start_time,
    s.end_time,
    s.bookable,
    sc.name as screen_name,
    sc.`rows` as screen_rows,
    sc.`cols` as screen_cols
FROM movies m
JOIN showtimes s ON m.id = s.movie_id
JOIN screens sc ON s.screen_id = sc.id
WHERE m.bookable = 1 AND s.bookable = 1;

CREATE VIEW v_booking_details AS
SELECT 
    b.id as booking_id,
    b.total_price,
    b.status,
    b.created_at as booking_date,
    u.name as customer_name,
    u.email as customer_email,
    m.title as movie_title,
    s.start_time,
    s.end_time,
    sc.name as screen_name
FROM bookings b
JOIN users u ON b.user_id = u.id
JOIN showtimes s ON b.showtime_id = s.id
JOIN movies m ON s.movie_id = m.id
JOIN screens sc ON s.screen_id = sc.id;

-- Note: Stored procedures removed for better MariaDB compatibility
-- JSON operations will be handled in PHP for better reliability
