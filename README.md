# 🎬 CineMax - Movie Booking System

A complete Netflix-inspired movie booking system built with PHP, MySQL, and Bootstrap 5. Features a modern dark theme, responsive design, and comprehensive admin panel.

![CineMax Movie Booking System](https://img.shields.io/badge/PHP-7.4+-blue) ![MySQL](https://img.shields.io/badge/MySQL-8.0+-orange) ![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-purple) ![License](https://img.shields.io/badge/License-MIT-green)

## ✨ Features

### 🎭 User Features
- **Modern Netflix-inspired UI** with dark theme and responsive design
- **Movie browsing** with search, filters, and categories
- **Interactive seat selection** with real-time availability
- **Trailer integration** with YouTube embeds
- **User authentication** (registration/login)
- **Booking management** with status tracking
- **Responsive design** for all devices

### 🎬 Movie Management
- **Complete movie CRUD** with posters, trailers, and descriptions
- **Cast management** with photos and roles
- **Genre and rating** categorization
- **Release date** and runtime tracking
- **Bookable status** control

### 🎪 Screen & Showtime Management
- **Flexible screen configuration** (rows × columns)
- **Automatic seat generation** with VIP/Premium/Regular pricing
- **Showtime scheduling** with conflict detection
- **Real-time availability** updates

### 💳 Booking System
- **Cash at reception** payment model
- **Pending/Paid/Cancelled** status tracking
- **Admin payment confirmation**
- **Automatic expiry** for past showtimes

### 🔧 Admin Panel
- **Comprehensive dashboard** with statistics
- **Movie management** with cast and gallery
- **Screen and seat** configuration
- **Showtime scheduling** and management
- **Booking oversight** and payment confirmation
- **Real-time updates** and notifications

## 🚀 Quick Start

### Prerequisites
- **PHP 7.4+** with PDO MySQL extension
- **MySQL 8.0+** or MariaDB 10.3+
- **Apache/Nginx** web server
- **XAMPP/WAMP** (recommended for local development)

### Installation

1. **Clone or download** the project to your web server directory:
   ```bash
   # For XAMPP
   cd C:\xampp\htdocs\
   # Extract the project here
   ```

2. **Create database** and import schema:
   ```sql
   -- Create database
   CREATE DATABASE movie_booking_system;
   
   -- Import schema
   mysql -u root -p movie_booking_system < db/schema.sql
   
   -- Import sample data
   mysql -u root -p movie_booking_system < db/seed.sql
   ```

3. **Configure database** connection:
   ```php
   // Edit config/db.php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', ''); // Your MySQL password
   define('DB_NAME', 'movie_booking_system');
   ```

4. **Set permissions** for uploads directory:
   ```bash
   chmod 755 assets/uploads/
   ```

5. **Start your web server** and visit:
   ```
   http://localhost/Movies%20booking%20system/public/
   ```

### Default Login Credentials

**Admin Account:**
- Email: `admin@moviebooking.com`
- Password: `admin123`

**User Account:**
- Email: `john@example.com`
- Password: `password`

## 📁 Project Structure

```
movie-booking-system/
├── 📁 public/                 # Public web files
│   ├── index.php             # Home page
│   ├── movie.php             # Movie details
│   ├── booking.php           # Seat selection
│   ├── login.php             # User login
│   ├── register.php          # User registration
│   ├── dashboard.php         # User dashboard
│   └── 📁 admin/             # Admin panel
│       ├── index.php         # Admin dashboard
│       ├── movies.php        # Movie management
│       ├── screens.php       # Screen management
│       ├── showtimes.php     # Showtime management
│       └── bookings.php      # Booking management
├── 📁 includes/              # Shared components
│   ├── header.php           # HTML head & navigation
│   ├── footer.php           # Footer & scripts
│   ├── navbar.php           # Navigation bar
│   └── auth.php             # Authentication system
├── 📁 config/               # Configuration
│   └── db.php               # Database configuration
├── 📁 assets/               # Static assets
│   ├── 📁 css/              # Stylesheets
│   │   └── styles.css       # Main CSS file
│   ├── 📁 js/               # JavaScript
│   │   └── main.js          # Main JS file
│   ├── 📁 images/           # Static images
│   └── 📁 uploads/          # User uploads
├── 📁 db/                   # Database files
│   ├── schema.sql           # Database schema
│   └── seed.sql             # Sample data
├── 📁 scripts/              # Utility scripts
│   └── expire_showtimes.php # Cron job script
└── README.md                # This file
```

## ⚙️ Configuration

### Database Setup
1. Create MySQL database: `movie_booking_system`
2. Import `db/schema.sql` to create tables
3. Import `db/seed.sql` for sample data
4. Update `config/db.php` with your credentials

### Web Server Configuration

**For Apache (.htaccess):**
```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ public/$1 [L]
```

**For Nginx:**
```nginx
location / {
    try_files $uri $uri/ /public/index.php?$query_string;
}
```

### Cron Job Setup

**Linux/Mac:**
```bash
# Add to crontab (crontab -e)
0 0 * * * /usr/bin/php /path/to/scripts/expire_showtimes.php
```

**Windows Task Scheduler:**
- Create new task
- Trigger: Daily at midnight
- Action: Start a program
- Program: `php.exe`
- Arguments: `"F:\xampp\htdocs\Movies booking system\scripts\expire_showtimes.php"`

## 🎨 Customization

### Theme Colors
Edit `assets/css/styles.css`:
```css
:root {
    --netflix-red: #e50914;        /* Primary red */
    --netflix-dark-red: #b20710;   /* Darker red */
    --netflix-black: #141414;      /* Background */
    --netflix-dark-gray: #222;     /* Cards */
    --netflix-gray: #333;          /* Borders */
}
```

### Seat Pricing
Modify seat generation in `public/admin/screens.php`:
```php
// VIP seats (rows 1-3): PKR500
// Premium seats (rows 4-6): PKR300  
// Regular seats (rows 7+): PKR200
```

### Movie Categories
Add new genres in the admin panel or update the database directly.

## 🔧 API Endpoints

### Public Endpoints
- `GET /public/index.php` - Home page
- `GET /public/movie.php?id={id}` - Movie details
- `GET /public/booking.php?showtime={id}` - Seat selection
- `POST /public/login.php` - User login
- `POST /public/register.php` - User registration

### Admin Endpoints
- `GET /public/admin/` - Admin dashboard
- `GET /public/admin/movies.php` - Movie management
- `GET /public/admin/screens.php` - Screen management
- `GET /public/admin/showtimes.php` - Showtime management
- `GET /public/admin/bookings.php` - Booking management

## 🛡️ Security Features

- **SQL Injection Protection** with PDO prepared statements
- **XSS Prevention** with htmlspecialchars()
- **Password Hashing** with PHP password_hash()
- **Session Management** with secure sessions
- **Input Validation** on all forms
- **CSRF Protection** (can be added)

## 📱 Mobile Responsiveness

- **Bootstrap 5** responsive grid system
- **Mobile-first** design approach
- **Touch-friendly** interface elements
- **Optimized** for all screen sizes
- **Progressive Web App** ready

## 🚀 Performance Features

- **Optimized database** queries with indexes
- **Lazy loading** for images
- **Minified assets** (recommended for production)
- **Caching headers** (can be added)
- **CDN ready** for static assets

## 🐛 Troubleshooting

### Common Issues

**1. Database Connection Error:**
- Check MySQL service is running
- Verify credentials in `config/db.php`
- Ensure database exists

**2. Permission Denied:**
- Set proper permissions on `assets/uploads/`
- Check web server user permissions

**3. Images Not Loading:**
- Verify image URLs in database
- Check file permissions
- Ensure correct path configuration

**4. Booking Not Working:**
- Check JavaScript console for errors
- Verify seat selection logic
- Ensure showtime is bookable

### Debug Mode
Enable error reporting in `config/db.php`:
```php
ini_set('display_errors', 1);
error_reporting(E_ALL);
```

## 📊 Database Schema

### Key Tables
- **users** - User accounts and authentication
- **movies** - Movie information and metadata
- **screens** - Screen configuration and layout
- **seats** - Individual seat details and pricing
- **showtimes** - Movie screening schedules
- **bookings** - User booking records
- **cast** - Movie cast and crew information

### Relationships
- Movies → Showtimes (1:many)
- Screens → Seats (1:many)
- Showtimes → Bookings (1:many)
- Users → Bookings (1:many)
- Movies → Cast (1:many)

## 🔄 Updates & Maintenance

### Regular Tasks
1. **Run cron job** daily for showtime expiry
2. **Monitor logs** in `scripts/logs/`
3. **Backup database** regularly
4. **Update movie posters** and information
5. **Check for expired bookings**

### Backup Script
```bash
#!/bin/bash
# backup.sh
mysqldump -u root -p movie_booking_system > backup_$(date +%Y%m%d).sql
```

## 🤝 Contributing

1. Fork the repository
2. Create feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit changes (`git commit -m 'Add AmazingFeature'`)
4. Push to branch (`git push origin feature/AmazingFeature`)
5. Open Pull Request

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 🙏 Acknowledgments

- **Bootstrap 5** for responsive framework
- **Bootstrap Icons** for beautiful icons
- **Google Fonts** for typography
- **YouTube** for trailer integration
- **Netflix** for design inspiration

## 📞 Support

For support and questions:
- 📧 Email: support@moviebooking.com
- 🐛 Issues: [GitHub Issues](https://github.com/your-repo/issues)
- 📖 Documentation: [Wiki](https://github.com/your-repo/wiki)

---

**Made with ❤️ for movie lovers everywhere!** 🎬✨
