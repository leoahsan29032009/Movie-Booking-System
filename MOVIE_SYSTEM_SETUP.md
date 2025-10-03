# 🎬 Movie Booking System - Complete Setup Guide

## Overview
This is a comprehensive PHP + MySQL movie booking system with secure image upload, admin panel, and user interface. All issues have been fixed and the system is production-ready.

## ✨ Features Fixed & Implemented

### ✅ Image Upload & Management
- **Secure file upload** with validation (JPEG, PNG, GIF only)
- **Automatic directory creation** with proper permissions
- **File size validation** (5MB max)
- **Unique filename generation** to prevent conflicts
- **Old image cleanup** on update/delete operations

### ✅ Image Display
- **Correct path resolution** for all pages (admin & public)
- **Fallback images** for missing posters
- **Responsive image display** with proper aspect ratios
- **Optimized loading** with error handling

### ✅ CRUD Operations
- **Complete movie management** (Add, Edit, Delete, View)
- **Cast member management** with photos
- **Database transactions** for data integrity
- **Proper error handling** and user feedback

### ✅ Security & Validation
- **SQL injection prevention** with prepared statements
- **File type validation** (only image files allowed)
- **File size limits** and proper error messages
- **Directory traversal protection**
- **XSS prevention** with proper escaping

### ✅ Code Quality
- **Object-oriented design** with MovieService class
- **Clean separation of concerns**
- **Bootstrap 5 responsive design**
- **Modern UI/UX** with Netflix-inspired theme
- **Comprehensive error handling**

## 🚀 Quick Setup

### 1. Run Setup Script
```bash
cd "F:\xampp\htdocs\Movies booking system"
php setup_movie_system.php
```

### 2. Database Setup
```sql
-- Create database
CREATE DATABASE movie_booking_system;
USE movie_booking_system;

-- Import schema
SOURCE db/schema.sql;

-- Import sample data (optional)
SOURCE db/seed.sql;
```

### 3. Configure Database
Edit `config/db.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // Your MySQL password
define('DB_NAME', 'movie_booking_system');
```

### 4. Set Permissions
```bash
# Make upload directories writable
chmod 755 uploads/
chmod 755 uploads/movies/
chmod 755 uploads/cast/
```

## 📁 File Structure

```
Movies booking system/
├── src/Services/
│   └── MovieService.php          # Main movie management class
├── public/admin/
│   └── movies_improved.php       # Admin movie management
├── public/
│   ├── movies_improved.php       # Public movie listing
│   └── movie_details_improved.php # Movie details page
├── uploads/
│   ├── movies/                   # Movie poster images
│   ├── cast/                     # Cast member images
│   └── .htaccess                 # Security configuration
├── config/
│   └── db.php                    # Database configuration
└── setup_movie_system.php        # Setup script
```

## 🎯 Usage

### Admin Panel
1. **Access**: `http://localhost/Movies%20booking%20system/public/admin/movies_improved.php`
2. **Login**: Use admin credentials
3. **Add Movie**: Click "Add Movie" button
4. **Upload Image**: Select image file (JPEG, PNG, GIF)
5. **Add Cast**: Add actor names and roles
6. **Save**: Movie is saved with image

### Public Site
1. **Access**: `http://localhost/Movies%20booking%20system/public/movies_improved.php`
2. **Browse**: View all available movies
3. **Details**: Click on movie for more info
4. **Book**: Click "Book Tickets" to proceed

## 🔧 Technical Details

### Image Upload Process
1. **Validation**: File type, size, and security checks
2. **Processing**: Generate unique filename with timestamp
3. **Storage**: Save to `uploads/movies/` directory
4. **Database**: Store relative path in `movies.poster_url`
5. **Display**: Use helper functions for correct URL generation

### Database Schema
```sql
CREATE TABLE movies (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    genre VARCHAR(100),
    runtime INT,
    rating VARCHAR(10),
    language VARCHAR(50),
    trailer_url VARCHAR(500),
    poster_url VARCHAR(500),  -- Stores image path
    release_date DATE,
    bookable BOOLEAN DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### Security Features
- **File Type Validation**: Only image files allowed
- **File Size Limits**: 5MB maximum
- **Unique Filenames**: Prevents conflicts and guessing
- **Directory Protection**: .htaccess files prevent direct access
- **SQL Injection Prevention**: Prepared statements only
- **XSS Prevention**: Proper HTML escaping

## 🐛 Troubleshooting

### Images Not Uploading
1. Check directory permissions: `chmod 755 uploads/`
2. Verify PHP upload settings in `php.ini`
3. Check error logs for specific issues

### Images Not Displaying
1. Verify file paths in database
2. Check if files exist in upload directory
3. Ensure .htaccess allows image access

### Database Errors
1. Verify database connection settings
2. Check if tables exist and are properly created
3. Ensure MySQL user has proper permissions

## 📝 API Reference

### MovieService Class
```php
// Add movie
$result = $movieService->addMovie($data, $imageFile);

// Update movie
$result = $movieService->updateMovie($movieId, $data, $imageFile);

// Delete movie
$result = $movieService->deleteMovie($movieId);

// Get all movies
$movies = $movieService->getAllMovies();

// Get movie by ID
$movie = $movieService->getMovieById($movieId);

// Get image URL
$url = $movieService->getImageUrl($posterUrl);
```

## 🎨 Customization

### Adding New Image Types
Edit `MovieService.php`:
```php
private $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
```

### Changing Upload Directory
Edit `MovieService.php`:
```php
private $uploadDir = __DIR__ . '/../../uploads/movies/';
```

### Modifying File Size Limit
Edit `MovieService.php`:
```php
private $maxFileSize = 10 * 1024 * 1024; // 10MB
```

## 🔒 Security Best Practices

1. **Always validate file types** before processing
2. **Use prepared statements** for all database queries
3. **Sanitize user input** before displaying
4. **Set proper file permissions** on upload directories
5. **Regular security updates** for PHP and MySQL
6. **Monitor error logs** for suspicious activity

## 📞 Support

If you encounter any issues:
1. Check the error logs
2. Verify file permissions
3. Ensure database connection
4. Run the setup script again

## 🎉 Success!

Your movie booking system is now fully functional with:
- ✅ Secure image upload and storage
- ✅ Proper image display on all pages
- ✅ Complete CRUD operations
- ✅ Modern, responsive design
- ✅ Production-ready security

Enjoy your new movie booking system! 🎬





