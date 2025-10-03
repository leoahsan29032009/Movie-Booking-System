# Movie Booking System - Advanced Features Setup

This guide will walk you through setting up the advanced features of the movie booking system.

## 🚀 Quick Start

### 1. Install Composer Dependencies

```bash
# Navigate to your project directory
cd "F:\xampp\htdocs\Movies booking system"

# Install dependencies
composer install
```

This will automatically:
- Install QR code generation library
- Install PDF generation library
- Install PHPMailer for notifications
- Create necessary storage directories

### 2. Run Database Migration

```sql
-- Connect to your MySQL database
mysql -u root -p

-- Select the database
USE movie_booking_system;

-- Run the migration
SOURCE db/migrations/001_add_hold_system.sql;
```

### 3. Set File Permissions

```bash
# Windows (if using XAMPP)
# Right-click on the project folder → Properties → Security
# Give "Full control" to "IIS_IUSRS" or "Everyone"

# Linux/Mac
chmod -R 755 storage/
chmod -R 755 scripts/
chown -R www-data:www-data storage/
```

### 4. Setup Cron Job

#### Windows (XAMPP)
1. Open Task Scheduler
2. Create Basic Task
3. Set trigger to "Daily" and repeat every 1 minute
4. Set action to start program: `php.exe`
5. Add arguments: `"F:\xampp\htdocs\Movies booking system\scripts\cron_worker.php"`

#### Linux/Mac
```bash
# Edit crontab
crontab -e

# Add this line
* * * * * /usr/bin/php /path/to/your/project/scripts/cron_worker.php
```

## 🔧 Configuration

### Database Configuration

The system uses your existing database configuration from `config/db.php`. No changes needed.

### Hold System Settings

Default settings (can be modified in `src/Services/HoldService.php`):
- Hold duration: 10 minutes
- Max holds per user: 3
- Waitlist notification: 5 minutes

### Pricing Rules

Default rules are automatically created:
- High demand: +20% when occupancy > 80%
- Last minute: +15% when booking within 30 minutes
- Premium seats: +50% for PREMIUM/VIP seats

## 🧪 Testing the Installation

### 1. Run Test Scripts

```bash
# Test concurrency (seat holds)
php tests/concurrency_test.php

# Test ticket generation
php tests/ticket_generation_test.php

# Test export functionality
php tests/export_generation_test.php
```

### 2. Manual Testing

#### Test Hold System
1. Go to a movie showtime
2. Select seats
3. Click "Hold for 10 minutes"
4. Verify hold modal appears
5. Test confirm/release functionality

#### Test Waitlist
1. Book all seats for a showtime
2. Try to book more seats
3. Verify waitlist option appears
4. Join waitlist
5. Cancel a booking
6. Run cron worker
7. Verify waitlist promotion

#### Test Dynamic Pricing
1. Select seats for a showtime
2. Verify pricing calculation appears
3. Check for dynamic pricing explanations

#### Test Ticket Generation
1. Complete a booking
2. Verify ticket PDF is generated
3. Test QR code scanning
4. Test ticket download

## 📁 File Structure After Setup

```
Movies booking system/
├── src/Services/              # Core service classes
├── public/api/               # API endpoints
├── scripts/                  # Background workers
├── tests/                    # Test scripts
├── storage/                  # Generated files
│   ├── tickets/             # PDF tickets and QR codes
│   ├── exports/             # CSV exports
│   └── logs/                # System logs
├── assets/js/               # Frontend JavaScript
└── db/migrations/           # Database migrations
```

## 🔌 API Integration

### Frontend Integration

Add this to your seat selection page:

```html
<!-- Include the hold system script -->
<script src="assets/js/hold-system.js"></script>

<!-- Add pricing display -->
<div id="pricing-display" class="pricing-breakdown"></div>

<!-- Add hold button -->
<button class="btn btn-danger hold-seat-btn" data-showtime-id="123">
    Hold for 10 minutes
</button>
```

### CSS Styling

Add these styles to your CSS file:

```css
.pricing-breakdown {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 5px;
    margin: 10px 0;
}

.pricing-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 5px;
}

.pricing-row.total {
    font-weight: bold;
    border-top: 1px solid #ddd;
    padding-top: 5px;
}

.hold-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px;
    border: 1px solid #333;
    margin-bottom: 10px;
}
```

## 🎯 Admin Features

### Reports Dashboard

Access the new reports page at: `/public/admin/reports.php`

Features:
- Real-time occupancy statistics
- Revenue analytics
- Export functionality
- Date range filtering

### Pricing Rules Management

You can manage pricing rules through the database or create an admin interface:

```sql
-- View current rules
SELECT * FROM pricing_rules;

-- Add new rule
INSERT INTO pricing_rules (name, rule_type, conditions, multiplier, priority) 
VALUES ('Weekend Premium', 'GLOBAL', '{"weekend": true}', 1.25, 5);
```

## 🔍 Monitoring

### Check Cron Job Status

```bash
# Check if cron worker is running
ps aux | grep cron_worker.php

# View cron logs
tail -f logs/cron_worker.log
```

### Monitor System Health

```sql
-- Check active holds
SELECT COUNT(*) FROM seat_holds WHERE status = 'ACTIVE';

-- Check waitlist entries
SELECT COUNT(*) FROM waitlists WHERE status = 'WAITING';

-- Check recent bookings
SELECT COUNT(*) FROM bookings WHERE created_at > NOW() - INTERVAL 1 HOUR;
```

## 🐛 Troubleshooting

### Common Issues

1. **Composer install fails**
   ```bash
   # Update composer
   composer self-update
   
   # Clear cache
   composer clear-cache
   
   # Try again
   composer install
   ```

2. **Database migration fails**
   ```sql
   -- Check if tables exist
   SHOW TABLES LIKE 'seat_holds';
   
   -- If they exist, drop and recreate
   DROP TABLE IF EXISTS seat_holds;
   -- Then run migration again
   ```

3. **Cron job not working**
   ```bash
   # Test manually
   php scripts/cron_worker.php
   
   # Check file permissions
   ls -la scripts/cron_worker.php
   
   # Check PHP path
   which php
   ```

4. **Storage permissions**
   ```bash
   # Fix permissions
   chmod -R 755 storage/
   chown -R www-data:www-data storage/
   ```

### Debug Mode

Enable debug logging:

```php
// Add to config/db.php
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', 'logs/php_errors.log');
```

## 📊 Performance Tips

1. **Database Optimization**
   - Ensure indexes are created (included in migration)
   - Regular cleanup of expired data
   - Monitor query performance

2. **File Storage**
   - Regular cleanup of old files
   - Consider cloud storage for production
   - Monitor disk space

3. **Cron Job Optimization**
   - Run cleanup tasks less frequently
   - Monitor execution time
   - Add logging for performance tracking

## 🔒 Security Considerations

1. **File Access**
   - Ensure storage directories are not web-accessible
   - Use .htaccess to protect sensitive files
   - Regular security updates

2. **Database Security**
   - Use prepared statements (already implemented)
   - Regular backups
   - Monitor for suspicious activity

3. **API Security**
   - Rate limiting (consider implementing)
   - Input validation (already implemented)
   - Authentication checks (already implemented)

## 📈 Scaling Considerations

For high-traffic scenarios:

1. **Database**
   - Consider read replicas
   - Implement connection pooling
   - Use Redis for caching

2. **File Storage**
   - Move to cloud storage (AWS S3, etc.)
   - Implement CDN for static files
   - Use queue system for file generation

3. **Background Processing**
   - Use proper queue system (Redis, RabbitMQ)
   - Implement job retry mechanisms
   - Monitor queue health

## 🎉 Success!

If all tests pass and manual testing works correctly, your advanced movie booking system is ready! 

The system now includes:
- ✅ Seat holds with race condition prevention
- ✅ Waitlist with automatic promotion
- ✅ Dynamic pricing engine
- ✅ QR code and PDF ticket generation
- ✅ Internationalization support
- ✅ Comprehensive admin reporting
- ✅ Automated background processing

Enjoy your enhanced movie booking system! 🎬
