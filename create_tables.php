<?php
/**
 * Complete Database Setup Script
 * This will create all the required tables with the improved schema
 */

// Database connection details
$host = 'localhost';
$username = 'root';
$password = ''; // Change this if you have a MySQL password
$database = 'movie_booking_system';

try {
    echo "🔄 Connecting to MySQL...\n";
    
    // Connect to MySQL server
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✅ Connected to MySQL server\n";
    
    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$database`");
    echo "✅ Database '$database' created/verified\n";
    
    // Use the database
    $pdo->exec("USE `$database`");
    
    // Drop existing tables if they exist (for clean reinstall)
    echo "🔄 Cleaning existing tables...\n";
    $pdo->exec("DROP TABLE IF EXISTS bookings");
    $pdo->exec("DROP TABLE IF EXISTS showtimes");
    $pdo->exec("DROP TABLE IF EXISTS seats");
    $pdo->exec("DROP TABLE IF EXISTS screens");
    $pdo->exec("DROP TABLE IF EXISTS movie_gallery");
    $pdo->exec("DROP TABLE IF EXISTS `cast`");
    $pdo->exec("DROP TABLE IF EXISTS movies");
    $pdo->exec("DROP TABLE IF EXISTS users");
    $pdo->exec("DROP TABLE IF EXISTS system_settings");
    echo "✅ Existing tables cleaned\n";
    
    // Create tables using the improved schema
    echo "🔄 Creating tables with improved schema...\n";
    
    // Users table
    $pdo->exec("
        CREATE TABLE users (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('USER', 'ADMIN') DEFAULT 'USER',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    echo "✅ Users table created\n";
    
    // Movies table
    $pdo->exec("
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
        )
    ");
    echo "✅ Movies table created\n";
    
    // Cast table
    $pdo->exec("
        CREATE TABLE `cast` (
            id INT PRIMARY KEY AUTO_INCREMENT,
            movie_id INT NOT NULL,
            name VARCHAR(100) NOT NULL,
            role VARCHAR(100),
            image_url VARCHAR(500),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE
        )
    ");
    echo "✅ Cast table created\n";
    
    // Screens table (using backticks for reserved keywords)
    $pdo->exec("
        CREATE TABLE screens (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            `rows` INT NOT NULL COMMENT 'Number of rows in the screen',
            `cols` INT NOT NULL COMMENT 'Number of columns in the screen',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    echo "✅ Screens table created\n";
    
    // Seats table
    $pdo->exec("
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
        )
    ");
    echo "✅ Seats table created\n";
    
    // Showtimes table
    $pdo->exec("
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
        )
    ");
    echo "✅ Showtimes table created\n";
    
    // Bookings table
    $pdo->exec("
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
        )
    ");
    echo "✅ Bookings table created\n";
    
    // Movie gallery table
    $pdo->exec("
        CREATE TABLE movie_gallery (
            id INT PRIMARY KEY AUTO_INCREMENT,
            movie_id INT NOT NULL,
            image_url VARCHAR(500) NOT NULL,
            image_type ENUM('POSTER', 'GALLERY', 'TRAILER_THUMBNAIL') DEFAULT 'GALLERY',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE
        )
    ");
    echo "✅ Movie gallery table created\n";
    
    // System settings table
    $pdo->exec("
        CREATE TABLE system_settings (
            id INT PRIMARY KEY AUTO_INCREMENT,
            setting_key VARCHAR(100) UNIQUE NOT NULL,
            setting_value TEXT,
            description TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    echo "✅ System settings table created\n";
    
    // Create indexes for better performance
    echo "🔄 Creating performance indexes...\n";
    $pdo->exec("CREATE INDEX idx_movies_genre ON movies(genre)");
    $pdo->exec("CREATE INDEX idx_movies_rating ON movies(rating)");
    $pdo->exec("CREATE INDEX idx_movies_language ON movies(language)");
    $pdo->exec("CREATE INDEX idx_movies_bookable ON movies(bookable)");
    $pdo->exec("CREATE INDEX idx_showtimes_start_time ON showtimes(start_time)");
    $pdo->exec("CREATE INDEX idx_showtimes_bookable ON showtimes(bookable)");
    $pdo->exec("CREATE INDEX idx_bookings_user ON bookings(user_id)");
    $pdo->exec("CREATE INDEX idx_bookings_status ON bookings(status)");
    echo "✅ Performance indexes created\n";
    
    // Insert system settings
    echo "🔄 Inserting system settings...\n";
    $pdo->exec("
        INSERT INTO system_settings (setting_key, setting_value, description) VALUES
        ('site_name', 'CineMax Movie Booking System', 'Name of the movie booking system'),
        ('currency', 'INR', 'Default currency for pricing'),
        ('currency_symbol', 'PKR', 'Currency symbol to display'),
        ('max_seats_per_booking', '8', 'Maximum number of seats a user can book at once'),
        ('booking_timeout_minutes', '15', 'Time in minutes to hold a booking before timeout'),
        ('maintenance_mode', '0', 'Enable/disable maintenance mode (1/0)'),
        ('email_notifications', '1', 'Enable/disable email notifications (1/0)'),
        ('auto_expire_showtimes', '1', 'Automatically expire showtimes after end time (1/0)')
    ");
    echo "✅ System settings inserted\n";
    
    // Insert sample data
    echo "🔄 Inserting sample data...\n";
    
    // Insert admin user
    $pdo->exec("
        INSERT INTO users (name, email, password, role) VALUES 
        ('Admin User', 'admin@moviebooking.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ADMIN'),
        ('John Doe', 'john@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'USER'),
        ('Jane Smith', 'jane@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'USER')
    ");
    echo "✅ Sample users added\n";
    
    // Insert sample movies
    $pdo->exec("
        INSERT INTO movies (title, description, genre, runtime, rating, language, trailer_url, poster_url, release_date, bookable) VALUES 
        ('Avengers: Endgame', 'After the devastating events of Avengers: Infinity War, the universe is in ruins.', 'Action, Adventure, Drama', 181, 'PG-13', 'English', 'https://www.youtube.com/embed/TcMBFSGVi1c', 'https://image.tmdb.org/t/p/w500/or06FN3Dka5tukK1e9sl16pB3iy.jpg', '2019-04-26', 1),
        ('Spider-Man: No Way Home', 'With Spider-Mans identity now revealed, Peter asks Doctor Strange for help.', 'Action, Adventure, Sci-Fi', 148, 'PG-13', 'English', 'https://www.youtube.com/embed/JfVOs4VSpmA', 'https://image.tmdb.org/t/p/w500/1g0dhYtq4irTY1GPXvft6k4YLjm.jpg', '2021-12-17', 1),
        ('The Batman', 'When the Riddler, a sadistic serial killer, begins murdering key political figures in Gotham.', 'Action, Crime, Drama', 176, 'PG-13', 'English', 'https://www.youtube.com/embed/mqqft2x_Aa4', 'https://image.tmdb.org/t/p/w500/b0PlSFdDwbyK0cf5RxwDpaOJQvQ.jpg', '2022-03-04', 1),
        ('Top Gun: Maverick', 'After thirty years, Maverick is still pushing the envelope as a top naval aviator.', 'Action, Drama', 130, 'PG-13', 'English', 'https://www.youtube.com/embed/giXco2jaZ_4', 'https://image.tmdb.org/t/p/w500/62HCnUTziyWcpDaBO2i1DX17ljH.jpg', '2022-05-27', 1)
    ");
    echo "✅ Sample movies added\n";
    
    // Insert sample screens
    $pdo->exec("
        INSERT INTO screens (name, `rows`, `cols`) VALUES 
        ('Screen 1 - Main Hall', 10, 15),
        ('Screen 2 - Premium', 8, 12),
        ('Screen 3 - Multiplex', 12, 18)
    ");
    echo "✅ Sample screens added\n";
    
    // Generate seats for screens
    $screens = $pdo->query("SELECT id, `rows`, `cols` FROM screens")->fetchAll();
    foreach ($screens as $screen) {
        for ($row = 1; $row <= $screen['rows']; $row++) {
            for ($col = 1; $col <= $screen['cols']; $col++) {
                $seatCode = chr(64 + $row) . $col;
                $seatType = $row <= 3 ? 'VIP' : ($row <= 6 ? 'PREMIUM' : 'REGULAR');
                $price = $row <= 3 ? 500 : ($row <= 6 ? 300 : 200);
                
                $pdo->exec("
                    INSERT INTO seats (screen_id, row_number, col_number, seat_code, seat_type, price) 
                    VALUES ({$screen['id']}, $row, $col, '$seatCode', '$seatType', $price)
                ");
            }
        }
    }
    echo "✅ Seats generated for all screens\n";
    
    // Insert sample showtimes
    $pdo->exec("
        INSERT INTO showtimes (movie_id, screen_id, start_time, end_time, bookable) VALUES 
        (1, 1, DATE_ADD(NOW(), INTERVAL 2 HOUR), DATE_ADD(NOW(), INTERVAL 5 HOUR), 1),
        (2, 2, DATE_ADD(NOW(), INTERVAL 4 HOUR), DATE_ADD(NOW(), INTERVAL 6 HOUR + 30 MINUTE), 1),
        (3, 1, DATE_ADD(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 1 DAY + 3 HOUR), 1),
        (4, 3, DATE_ADD(NOW(), INTERVAL 1 DAY + 2 HOUR), DATE_ADD(NOW(), INTERVAL 1 DAY + 4 HOUR + 10 MINUTE), 1)
    ");
    echo "✅ Sample showtimes added\n";
    
    // Test the connection
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM movies");
    $result = $stmt->fetch();
    echo "✅ Test query successful - Found {$result['count']} movies\n";
    
    // Test showtimes
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM showtimes");
    $result = $stmt->fetch();
    echo "✅ Found {$result['count']} showtimes\n";
    
    // Test seats
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM seats");
    $result = $stmt->fetch();
    echo "✅ Found {$result['count']} seats\n";
    
    echo "\n🎉 Database setup completed successfully!\n";
    echo "✅ All tables created with improved schema\n";
    echo "✅ Sample data inserted\n";
    echo "✅ Performance indexes created\n";
    echo "✅ System settings configured\n\n";
    
    echo "🔗 Access URLs:\n";
    echo "• Homepage: http://localhost/Movies%20booking%20system/public/\n";
    echo "• Admin Panel: http://localhost/Movies%20booking%20system/public/admin/\n\n";
    
    echo "🔑 Login Credentials:\n";
    echo "• Admin: admin@moviebooking.com / admin123\n";
    echo "• User: john@example.com / password\n";
    echo "• User: jane@example.com / password\n\n";
    
    echo "📊 Database Statistics:\n";
    $tables = ['users', 'movies', 'screens', 'seats', 'showtimes', 'bookings'];
    foreach ($tables as $table) {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
        $result = $stmt->fetch();
        echo "• $table: {$result['count']} records\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "\nPlease check:\n";
    echo "1. MySQL server is running\n";
    echo "2. Username and password are correct\n";
    echo "3. You have permission to create databases\n";
    echo "4. No other applications are using the database\n";
}
?>