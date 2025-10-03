-- Movie Booking System Seed Data (fixed showtime expressions and minor identifier fixes)
USE movie_booking_system;

-- Clear existing data (in correct order due to foreign keys)
DELETE FROM bookings;
DELETE FROM showtimes;
DELETE FROM seats;
DELETE FROM screens;
DELETE FROM movie_gallery;
DELETE FROM `cast`;
DELETE FROM movies;
DELETE FROM users;

-- Reset auto increment counters
ALTER TABLE users AUTO_INCREMENT = 1;
ALTER TABLE movies AUTO_INCREMENT = 1;
ALTER TABLE `cast` AUTO_INCREMENT = 1;
ALTER TABLE screens AUTO_INCREMENT = 1;
ALTER TABLE seats AUTO_INCREMENT = 1;
ALTER TABLE showtimes AUTO_INCREMENT = 1;
ALTER TABLE bookings AUTO_INCREMENT = 1;
ALTER TABLE movie_gallery AUTO_INCREMENT = 1;

-- Insert admin user (password: admin123)
INSERT INTO users (name, email, password, role) VALUES 
('Admin User', 'admin@moviebooking.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ADMIN'),
('John Doe', 'john@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'USER'),
('Jane Smith', 'jane@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'USER'),
('Mike Johnson', 'mike@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'USER');

-- Insert sample movies
INSERT INTO movies (title, description, genre, runtime, rating, language, trailer_url, poster_url, release_date, bookable) VALUES 
('Avengers: Endgame', 'After the devastating events of Avengers: Infinity War, the universe is in ruins. With the help of remaining allies, the Avengers assemble once more in order to reverse Thanos actions and restore balance to the universe.', 'Action, Adventure, Drama', 181, 'PG-13', 'English', 'https://www.youtube.com/embed/TcMBFSGVi1c', 'https://image.tmdb.org/t/p/w500/or06FN3Dka5tukK1e9sl16pB3iy.jpg', '2019-04-26', 1),
('Spider-Man: No Way Home', 'With Spider-Mans identity now revealed, Peter asks Doctor Strange for help. When a spell goes wrong, dangerous foes from other worlds start to appear, forcing Peter to discover what it truly means to be Spider-Man.', 'Action, Adventure, Sci-Fi', 148, 'PG-13', 'English', 'https://www.youtube.com/embed/JfVOs4VSpmA', 'https://image.tmdb.org/t/p/w500/1g0dhYtq4irTY1GPXvft6k4YLjm.jpg', '2021-12-17', 1),
('The Batman', 'When the Riddler, a sadistic serial killer, begins murdering key political figures in Gotham, Batman is forced to investigate the citys hidden corruption and question his familys involvement.', 'Action, Crime, Drama', 176, 'PG-13', 'English', 'https://www.youtube.com/embed/mqqft2x_Aa4', 'https://image.tmdb.org/t/p/w500/b0PlSFdDwbyK0cf5RxwDpaOJQvQ.jpg', '2022-03-04', 1),
('Top Gun: Maverick', 'After thirty years, Maverick is still pushing the envelope as a top naval aviator, but must confront ghosts of his past when he leads TOP GUNs elite graduates on a mission that demands the ultimate sacrifice.', 'Action, Drama', 130, 'PG-13', 'English', 'https://www.youtube.com/embed/giXco2jaZ_4', 'https://image.tmdb.org/t/p/w500/62HCnUTziyWcpDaBO2i1DX17ljH.jpg', '2022-05-27', 1),
('Black Panther: Wakanda Forever', 'Queen Ramonda, Shuri, MBaku, Okoye and the Dora Milaje fight to protect their nation from intervening world powers in the wake of King TChallas death.', 'Action, Adventure, Drama', 161, 'PG-13', 'English', 'https://www.youtube.com/embed/_Z3QKkl1WyM', 'https://image.tmdb.org/t/p/w500/sv1xJUazXeYqALzczSZ3O6nkH75.jpg', '2022-11-11', 1),
('Avatar: The Way of Water', 'Jake Sully lives with his newfound family formed on the extrasolar moon Pandora. Once a familiar threat returns to finish what was previously started, Jake must work with Neytiri and the army of the Navi race to protect their home.', 'Action, Adventure, Family', 192, 'PG-13', 'English', 'https://www.youtube.com/embed/d9MyW72ELq0', 'https://image.tmdb.org/t/p/w500/t6HIqrRAclMCA60NsSmeqe9RmNV.jpg', '2022-12-16', 1);

-- Insert cast members
INSERT INTO `cast` (movie_id, name, role, image_url) VALUES 
(1, 'Robert Downey Jr.', 'Tony Stark / Iron Man', 'https://image.tmdb.org/t/p/w500/5qHNjhtjMD4YWH3UP0rm4tKwxCL.jpg'),
(1, 'Chris Evans', 'Steve Rogers / Captain America', 'https://image.tmdb.org/t/p/w500/3bOGNsHlrswhyW79uvIHH1V43JI.jpg'),
(2, 'Tom Holland', 'Peter Parker / Spider-Man', 'https://image.tmdb.org/t/p/w500/bqRlWnJQuWnOqtpgYkha8ZgDEXf.jpg'),
(2, 'Zendaya', 'MJ', 'https://image.tmdb.org/t/p/w500/kjisbTMhSUYeGkhU3blmEZsZzHD.jpg'),
(3, 'Robert Pattinson', 'Bruce Wayne / Batman', 'https://image.tmdb.org/t/p/w500/kI1OluWhLJk3pnR19VjOfABpnTY.jpg'),
(3, 'Zoë Kravitz', 'Selina Kyle / Catwoman', 'https://image.tmdb.org/t/p/w500/afS6eHjSims7dGtaIjOX7udFeaN.jpg'),
(4, 'Tom Cruise', 'Pete "Maverick" Mitchell', 'https://image.tmdb.org/t/p/w500/8qBylBsQf4llkGrWR3qAsOtOU8O.jpg'),
(4, 'Miles Teller', 'Bradley "Rooster" Bradshaw', 'https://image.tmdb.org/t/p/w500/yRMKaY1Dw1hoJ8sKJnYqKhpGBgB.jpg');

-- Insert screens
INSERT INTO screens (name, `rows`, `cols`) VALUES 
('Screen 1 - Main Hall', 10, 15),
('Screen 2 - Premium', 8, 12),
('Screen 3 - Multiplex', 12, 18),
('IMAX Screen', 15, 20),
('VIP Screen', 6, 10);

-- Insert seats for Screen 1 (10x15)
INSERT INTO seats (screen_id, row_number, col_number, seat_code, seat_type, price)
SELECT 1, r.row_num, c.col_num, 
       CONCAT(CHAR(64 + r.row_num), c.col_num),
       CASE 
           WHEN r.row_num <= 3 THEN 'VIP'
           WHEN r.row_num <= 6 THEN 'PREMIUM'
           ELSE 'REGULAR'
       END,
       CASE 
           WHEN r.row_num <= 3 THEN 500.00
           WHEN r.row_num <= 6 THEN 350.00
           ELSE 250.00
       END
FROM (SELECT 1 as row_num UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 
      UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10) r
CROSS JOIN (SELECT 1 as col_num UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 
           UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10
           UNION SELECT 11 UNION SELECT 12 UNION SELECT 13 UNION SELECT 14 UNION SELECT 15) c;

-- Insert seats for Screen 2 (8x12)
INSERT INTO seats (screen_id, row_number, col_number, seat_code, seat_type, price)
SELECT 2, r.row_num, c.col_num, 
       CONCAT(CHAR(64 + r.row_num), c.col_num),
       CASE 
           WHEN r.row_num <= 2 THEN 'VIP'
           WHEN r.row_num <= 5 THEN 'PREMIUM'
           ELSE 'REGULAR'
       END,
       CASE 
           WHEN r.row_num <= 2 THEN 450.00
           WHEN r.row_num <= 5 THEN 300.00
           ELSE 200.00
       END
FROM (SELECT 1 as row_num UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 
      UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8) r
CROSS JOIN (SELECT 1 as col_num UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 
           UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10
           UNION SELECT 11 UNION SELECT 12) c;

-- Insert sample showtimes
INSERT INTO showtimes (movie_id, screen_id, start_time, end_time, bookable) VALUES 
(1, 1, DATE_ADD(CURDATE(), INTERVAL 10 HOUR), DATE_ADD(CURDATE(), INTERVAL 13 HOUR), 1),
(1, 1, DATE_ADD(CURDATE(), INTERVAL 16 HOUR), DATE_ADD(CURDATE(), INTERVAL 19 HOUR), 1),
(2, 2, DATE_ADD(CURDATE(), INTERVAL 11 HOUR), DATE_ADD(CURDATE(), INTERVAL 13 HOUR 30 MINUTE), 1),
(2, 2, DATE_ADD(CURDATE(), INTERVAL 15 HOUR), DATE_ADD(CURDATE(), INTERVAL 17 HOUR 30 MINUTE), 1),
(3, 3, DATE_ADD(CURDATE(), INTERVAL 12 HOUR), DATE_ADD(CURDATE(), INTERVAL 15 HOUR), 1),
(3, 3, DATE_ADD(CURDATE(), INTERVAL 18 HOUR), DATE_ADD(CURDATE(), INTERVAL 21 HOUR), 1),
(4, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY 9 HOUR), DATE_ADD(CURDATE(), INTERVAL 1 DAY 11 HOUR 10 MINUTE), 1),
(4, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY 14 HOUR), DATE_ADD(CURDATE(), INTERVAL 1 DAY 16 HOUR 10 MINUTE), 1),
(5, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY 10 HOUR), DATE_ADD(CURDATE(), INTERVAL 1 DAY 12 HOUR 41 MINUTE), 1),
(5, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY 16 HOUR), DATE_ADD(CURDATE(), INTERVAL 1 DAY 18 HOUR 41 MINUTE), 1);

-- Insert sample bookings
INSERT INTO bookings (user_id, showtime_id, seats, total_price, status) VALUES 
(2, 1, '[1, 2, 3]', 750.00, 'PAID'),
(3, 2, '[16, 17]', 500.00, 'PENDING'),
(2, 5, '[25, 26, 27, 28]', 1000.00, 'PENDING'),
(4, 7, '[45, 46]', 800.00, 'PAID');

-- Insert movie gallery images
INSERT INTO movie_gallery (movie_id, image_url, image_type) VALUES
(1, 'https://image.tmdb.org/t/p/w500/or06FN3Dka5tukK1e9sl16pB3iy.jpg', 'POSTER'),
(1, 'https://image.tmdb.org/t/p/w500/7RyHsO4yDXtBv1z4O3yZ0oJA8Pk.jpg', 'GALLERY'),
(2, 'https://image.tmdb.org/t/p/w500/1g0dhYtq4irTY1GPXvft6k4YLjm.jpg', 'POSTER'),
(3, 'https://image.tmdb.org/t/p/w500/b0PlSFdDwbyK0cf5RxwDpaOJQvQ.jpg', 'POSTER');

-- Update system settings
UPDATE system_settings 
SET setting_value = CURDATE() 
WHERE setting_key = 'last_updated';
