# Advanced Movie Booking System Features

This document describes the advanced features implemented in the movie booking system, including seat holds, waitlists, dynamic pricing, ticket generation, and comprehensive reporting.

## 🚀 Features Overview

### 1. Seat Hold System
- **Transactional holds** with row-level locking to prevent race conditions
- **10-minute hold duration** (configurable)
- **Automatic expiry** and release of expired holds
- **Hold confirmation** flow with countdown timer
- **Abuse prevention** (max 3 active holds per user)

### 2. Waitlist System
- **Automatic waitlist** when showtimes are sold out
- **Smart promotion** when seats become available
- **Notification system** with 5-minute confirmation window
- **Position tracking** for waitlist entries

### 3. Dynamic Pricing Engine
- **Multiple rule types**: occupancy-based, time-based, seat-type-based
- **Real-time calculation** with visible multipliers
- **Configurable rules** through admin interface
- **Pricing transparency** at checkout

### 4. Ticket Generation
- **Unique ticket IDs** with UUID format
- **QR code generation** for entry scanning
- **PDF ticket creation** with booking details
- **Secure download** with time-limited access
- **Scan tracking** to prevent duplicate entries

### 5. Internationalization (i18n)
- **English and Urdu** translations included
- **Pluggable system** for easy locale addition
- **Context-aware translations** (UI, email, etc.)
- **Fallback to English** for missing translations

### 6. Admin Reporting & Exports
- **Real-time dashboards** with key metrics
- **CSV exports** for occupancy, revenue, and bookings
- **Automated cleanup** of expired exports
- **Comprehensive analytics** and insights

## 📋 Installation & Setup

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or MariaDB 10.3+
- Composer
- Web server (Apache/Nginx)

### Step 1: Install Dependencies

```bash
# Install Composer dependencies
composer install

# This will automatically run the storage setup script
```

### Step 2: Database Migration

```sql
-- Run the migration script
SOURCE db/migrations/001_add_hold_system.sql;
```

### Step 3: Configure Storage Directories

```bash
# Set proper permissions for storage directories
chmod 755 storage/tickets
chmod 755 storage/exports
chmod 755 storage/logs

# Ensure web server can write to these directories
chown -R www-data:www-data storage/
```

### Step 4: Setup Cron Job

Add this to your crontab to run the background worker every minute:

```bash
# Edit crontab
crontab -e

# Add this line
* * * * * /usr/bin/php /path/to/your/project/scripts/cron_worker.php
```

### Step 5: Update Admin Navigation

Add the reports link to your admin navigation:

```php
// In includes/admin_navbar.php, add:
<li class="nav-item">
    <a class="nav-link" href="reports.php">
        <i class="bi bi-graph-up me-2"></i>Reports
    </a>
</li>
```

## 🔧 Configuration

### Hold System Configuration

```php
// In src/Services/HoldService.php
private $holdExpiryMinutes = 10; // Default hold duration
```

### Pricing Rules

Default pricing rules are automatically inserted:
- **High Demand**: +20% when occupancy > 80%
- **Last Minute**: +15% when booking within 30 minutes
- **Premium Seats**: +50% for PREMIUM/VIP seats

### Translation Management

```php
// Add new translations
$i18n = new I18nService($db);
$i18n->setTranslation('new_key', 'New Value', 'en', 'UI');
```

## 🧪 Testing

### Run Test Scripts

```bash
# Concurrency test (seat hold race conditions)
php tests/concurrency_test.php

# Ticket generation test
php tests/ticket_generation_test.php

# Export generation test
php tests/export_generation_test.php
```

### Manual Testing Checklist

#### Hold System Testing
- [ ] Create hold for available seats
- [ ] Verify only one hold succeeds for same seats
- [ ] Test hold expiry after 10 minutes
- [ ] Confirm hold converts to booking
- [ ] Test hold release functionality

#### Waitlist Testing
- [ ] Join waitlist when showtime is sold out
- [ ] Verify waitlist position tracking
- [ ] Test automatic promotion when seat frees up
- [ ] Test notification expiry (5 minutes)

#### Dynamic Pricing Testing
- [ ] Verify base pricing calculation
- [ ] Test occupancy-based pricing
- [ ] Test time-based pricing
- [ ] Verify pricing display at checkout

#### Ticket Generation Testing
- [ ] Generate ticket after booking confirmation
- [ ] Verify QR code creation and scanning
- [ ] Test PDF generation with all details
- [ ] Test ticket download functionality

#### Admin Features Testing
- [ ] View occupancy reports
- [ ] Generate revenue reports
- [ ] Export data to CSV
- [ ] Test report filtering by date range

## 📁 File Structure

```
Movies booking system/
├── src/
│   └── Services/
│       ├── HoldService.php          # Seat hold management
│       ├── WaitlistService.php      # Waitlist functionality
│       ├── PricingService.php       # Dynamic pricing engine
│       ├── TicketService.php        # Ticket generation
│       ├── I18nService.php          # Internationalization
│       └── ReportService.php        # Reporting & exports
├── public/
│   └── api/
│       ├── hold/                    # Hold API endpoints
│       ├── waitlist/                # Waitlist API endpoints
│       ├── ticket/                  # Ticket API endpoints
│       └── pricing/                 # Pricing API endpoints
├── scripts/
│   ├── cron_worker.php              # Background worker
│   └── setup_storage.php            # Storage setup
├── tests/
│   ├── concurrency_test.php         # Concurrency tests
│   ├── ticket_generation_test.php   # Ticket tests
│   └── export_generation_test.php   # Export tests
├── storage/
│   ├── tickets/                     # Generated tickets
│   ├── exports/                     # CSV exports
│   └── logs/                        # System logs
└── db/
    └── migrations/
        └── 001_add_hold_system.sql  # Database migration
```

## 🔌 API Endpoints

### Hold Management
- `POST /public/api/hold/create.php` - Create seat hold
- `POST /public/api/hold/confirm.php` - Confirm hold
- `POST /public/api/hold/release.php` - Release hold

### Waitlist Management
- `POST /public/api/waitlist/join.php` - Join waitlist

### Ticket Operations
- `GET /public/api/ticket/scan.php?ticket_id={id}` - Scan ticket

### Pricing
- `GET /public/api/pricing/calculate.php?showtime_id={id}&seat_ids={ids}` - Calculate pricing

## 🎨 Frontend Integration

### JavaScript Integration

```html
<!-- Include the hold system script -->
<script src="assets/js/hold-system.js"></script>

<!-- Add to your seat selection page -->
<div id="pricing-display"></div>
<button class="btn btn-danger hold-seat-btn" data-showtime-id="123">
    Hold for 10 minutes
</button>
```

### CSS Classes

```css
/* Add these styles to your CSS */
.hold-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px;
    border: 1px solid #333;
    margin-bottom: 10px;
}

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
```

## 🔒 Security Features

- **Row-level locking** prevents race conditions
- **Input validation** on all API endpoints
- **Authentication checks** for protected operations
- **Secure file storage** with proper permissions
- **Time-limited exports** with automatic cleanup

## 📊 Monitoring & Maintenance

### Cron Job Monitoring

Check cron job execution:
```bash
# View cron logs
tail -f /var/log/cron

# Check if worker is running
ps aux | grep cron_worker.php
```

### Database Maintenance

```sql
-- Clean up expired holds (run daily)
DELETE FROM seat_holds WHERE status = 'EXPIRED' AND expires_at < NOW() - INTERVAL 1 DAY;

-- Clean up old waitlist entries (run weekly)
DELETE FROM waitlists WHERE status = 'EXPIRED' AND created_at < NOW() - INTERVAL 7 DAY;
```

### Storage Cleanup

```bash
# Clean up old export files (run daily)
find storage/exports -name "*.csv" -mtime +1 -delete

# Clean up old ticket files (run weekly)
find storage/tickets -name "*.pdf" -mtime +7 -delete
```

## 🐛 Troubleshooting

### Common Issues

1. **Holds not expiring**
   - Check cron job is running
   - Verify file permissions on cron_worker.php
   - Check database connection in cron context

2. **QR codes not generating**
   - Verify composer dependencies installed
   - Check storage/tickets directory permissions
   - Ensure GD extension is enabled

3. **Pricing not calculating**
   - Check pricing_rules table has data
   - Verify showtime_id and seat_ids are valid
   - Check database indexes are created

4. **Exports failing**
   - Verify storage/exports directory exists
   - Check file permissions
   - Ensure sufficient disk space

### Debug Mode

Enable debug logging by adding to your PHP configuration:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', 'logs/php_errors.log');
```

## 📈 Performance Optimization

### Database Indexes

The migration includes optimized indexes for:
- Seat holds by expiry time
- Waitlist entries by showtime and status
- Bookings by user and showtime
- Pricing rules by type and priority

### Caching Recommendations

Consider implementing:
- Redis for session storage
- Memcached for pricing calculations
- File-based caching for translations

## 🔄 Backup & Recovery

### Database Backup

```bash
# Daily backup
mysqldump -u username -p movie_booking_system > backup_$(date +%Y%m%d).sql
```

### File Backup

```bash
# Backup generated files
tar -czf storage_backup_$(date +%Y%m%d).tar.gz storage/
```

## 📞 Support

For issues or questions:
1. Check the troubleshooting section
2. Review the test scripts for expected behavior
3. Check the cron worker logs
4. Verify all dependencies are installed correctly

## 🎯 Future Enhancements

Potential improvements:
- Email notifications for waitlist promotions
- Mobile app integration
- Real-time seat availability updates
- Advanced analytics dashboard
- Multi-language support expansion
- Payment gateway integration
- SMS notifications

---

**Note**: This system is designed to handle high concurrency and provides enterprise-level features for movie booking. Ensure proper testing in your environment before production deployment.
