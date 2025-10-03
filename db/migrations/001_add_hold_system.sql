-- Migration 001: Add hold system and ticket generation support
-- This migration adds necessary columns to bookings and creates new tables for the advanced booking system

USE movie_booking_system;

-- Add new columns to bookings table for ticket generation and hold management
ALTER TABLE bookings 
ADD COLUMN ticket_id VARCHAR(36) UNIQUE NULL COMMENT 'Unique ticket identifier (UUID)',
ADD COLUMN ticket_path VARCHAR(500) NULL COMMENT 'Path to generated ticket PDF',
ADD COLUMN hold_token VARCHAR(36) NULL COMMENT 'Token for seat hold validation',
ADD COLUMN hold_expires_at TIMESTAMP NULL COMMENT 'When the hold expires',
ADD COLUMN payment_metadata JSON NULL COMMENT 'Payment gateway response data',
ADD COLUMN scanned_at TIMESTAMP NULL COMMENT 'When ticket was scanned for entry',
ADD COLUMN pricing_multiplier DECIMAL(5,2) DEFAULT 1.00 COMMENT 'Applied pricing multiplier',
ADD COLUMN pricing_rule_id INT NULL COMMENT 'ID of applied pricing rule',
ADD COLUMN base_price DECIMAL(10,2) NULL COMMENT 'Base price before multipliers',
ADD COLUMN final_price DECIMAL(10,2) NULL COMMENT 'Final price after all calculations';

-- Create seat_holds table for managing temporary seat holds
CREATE TABLE seat_holds (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    showtime_id INT NOT NULL,
    seat_ids JSON NOT NULL COMMENT 'JSON array of seat IDs being held',
    hold_token VARCHAR(36) UNIQUE NOT NULL COMMENT 'Unique token for this hold',
    expires_at TIMESTAMP NOT NULL COMMENT 'When this hold expires',
    status ENUM('ACTIVE', 'CONFIRMED', 'EXPIRED', 'RELEASED') DEFAULT 'ACTIVE',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (showtime_id) REFERENCES showtimes(id) ON DELETE CASCADE,
    INDEX idx_hold_token (hold_token),
    INDEX idx_expires_at (expires_at),
    INDEX idx_status (status),
    INDEX idx_user_showtime (user_id, showtime_id)
);

-- Create waitlists table for managing waitlist entries
CREATE TABLE waitlists (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    showtime_id INT NOT NULL,
    seats_requested INT NOT NULL DEFAULT 1 COMMENT 'Number of seats requested',
    status ENUM('WAITING', 'NOTIFIED', 'CONFIRMED', 'EXPIRED', 'CANCELLED') DEFAULT 'WAITING',
    notified_at TIMESTAMP NULL COMMENT 'When user was notified of available seats',
    notification_expires_at TIMESTAMP NULL COMMENT 'When notification expires',
    hold_token VARCHAR(36) NULL COMMENT 'Hold token if promoted to hold',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (showtime_id) REFERENCES showtimes(id) ON DELETE CASCADE,
    INDEX idx_user_showtime (user_id, showtime_id),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at),
    INDEX idx_notification_expires (notification_expires_at)
);

-- Create pricing_rules table for dynamic pricing
CREATE TABLE pricing_rules (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL COMMENT 'Human-readable rule name',
    rule_type ENUM('OCCUPANCY', 'TIME_BEFORE_SHOW', 'SEAT_TYPE', 'GLOBAL') NOT NULL,
    conditions JSON NOT NULL COMMENT 'Rule conditions (e.g., {"occupancy_threshold": 80, "multiplier": 1.2})',
    multiplier DECIMAL(5,2) NOT NULL COMMENT 'Price multiplier to apply',
    is_active BOOLEAN DEFAULT 1,
    priority INT DEFAULT 0 COMMENT 'Higher priority rules are applied first',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_rule_type (rule_type),
    INDEX idx_is_active (is_active),
    INDEX idx_priority (priority)
);

-- Create translations table for i18n support
CREATE TABLE translations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    locale VARCHAR(10) NOT NULL COMMENT 'Language code (e.g., en, ur)',
    translation_key VARCHAR(100) NOT NULL COMMENT 'Translation key',
    translation_value TEXT NOT NULL COMMENT 'Translated text',
    context VARCHAR(50) NULL COMMENT 'Context for the translation (e.g., UI, EMAIL)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_translation (locale, translation_key, context),
    INDEX idx_locale (locale),
    INDEX idx_key (translation_key)
);

-- Create admin_exports table for tracking generated exports
CREATE TABLE admin_exports (
    id INT PRIMARY KEY AUTO_INCREMENT,
    admin_user_id INT NOT NULL,
    export_type ENUM('OCCUPANCY', 'REVENUE', 'BOOKINGS', 'CUSTOM') NOT NULL,
    file_path VARCHAR(500) NOT NULL COMMENT 'Path to generated export file',
    file_name VARCHAR(200) NOT NULL COMMENT 'Original filename for download',
    parameters JSON NULL COMMENT 'Export parameters used',
    status ENUM('GENERATING', 'COMPLETED', 'FAILED') DEFAULT 'GENERATING',
    generated_at TIMESTAMP NULL COMMENT 'When export was completed',
    expires_at TIMESTAMP NOT NULL COMMENT 'When download link expires',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_admin_user (admin_user_id),
    INDEX idx_export_type (export_type),
    INDEX idx_status (status),
    INDEX idx_expires_at (expires_at)
);

-- Add indexes for performance
CREATE INDEX idx_bookings_ticket_id ON bookings(ticket_id);
CREATE INDEX idx_bookings_hold_token ON bookings(hold_token);
CREATE INDEX idx_bookings_scanned_at ON bookings(scanned_at);
CREATE INDEX idx_bookings_pricing_rule ON bookings(pricing_rule_id);

-- Insert default pricing rules
INSERT INTO pricing_rules (name, rule_type, conditions, multiplier, priority) VALUES
('High Demand Pricing', 'OCCUPANCY', '{"occupancy_threshold": 80, "multiplier": 1.2}', 1.20, 10),
('Last Minute Booking', 'TIME_BEFORE_SHOW', '{"minutes_before_show": 30, "multiplier": 1.15}', 1.15, 5),
('Premium Seat Pricing', 'SEAT_TYPE', '{"seat_types": ["PREMIUM", "VIP"], "multiplier": 1.5}', 1.50, 15);

-- Insert default English translations
INSERT INTO translations (locale, translation_key, translation_value, context) VALUES
('en', 'hold_confirm_title', 'Hold seats — confirm within {minutes} minutes', 'UI'),
('en', 'hold_expired_message', 'Your hold expired. Seats were released.', 'UI'),
('en', 'waitlist_join_confirmation', 'You\'ve joined the waitlist. We\'ll notify you if a seat opens.', 'UI'),
('en', 'waitlist_promotion_notification', 'Good news — a seat is available for you. Confirm within {minutes} minutes.', 'UI'),
('en', 'pricing_explanation', 'Dynamic pricing applied: +{percentage}% ({reason})', 'UI'),
('en', 'ticket_download_label', 'Download e-Ticket (PDF)', 'UI'),
('en', 'seat_hold_button', 'Hold for {minutes} minutes', 'UI'),
('en', 'confirm_booking', 'Confirm Booking', 'UI'),
('en', 'release_hold', 'Release Hold', 'UI'),
('en', 'join_waitlist', 'Join Waitlist', 'UI'),
('en', 'ticket_scanned', 'Ticket Scanned', 'UI'),
('en', 'ticket_not_scanned', 'Not Scanned', 'UI');

-- Insert default Urdu translations
INSERT INTO translations (locale, translation_key, translation_value, context) VALUES
('ur', 'hold_confirm_title', 'سیٹیں ہولڈ کریں — {minutes} منٹ میں تصدیق کریں', 'UI'),
('ur', 'hold_expired_message', 'آپ کا ہولڈ ختم ہو گیا۔ سیٹیں جاری کر دی گئیں۔', 'UI'),
('ur', 'waitlist_join_confirmation', 'آپ نے ویٹ لسٹ میں شمولیت اختیار کر لی ہے۔ اگر کوئی سیٹ خالی ہو تو ہم آپ کو مطلع کریں گے۔', 'UI'),
('ur', 'waitlist_promotion_notification', 'خوشخبری — آپ کے لیے ایک سیٹ دستیاب ہے۔ {minutes} منٹ میں تصدیق کریں۔', 'UI'),
('ur', 'pricing_explanation', 'ڈائنامک قیمت سازی لاگو: +{percentage}% ({reason})', 'UI'),
('ur', 'ticket_download_label', 'ای-ٹکٹ ڈاؤن لوڈ کریں (PDF)', 'UI'),
('ur', 'seat_hold_button', '{minutes} منٹ کے لیے ہولڈ کریں', 'UI'),
('ur', 'confirm_booking', 'بکنگ کی تصدیق کریں', 'UI'),
('ur', 'release_hold', 'ہولڈ جاری کریں', 'UI'),
('ur', 'join_waitlist', 'ویٹ لسٹ میں شامل ہوں', 'UI'),
('ur', 'ticket_scanned', 'ٹکٹ اسکین ہو گیا', 'UI'),
('ur', 'ticket_not_scanned', 'اسکین نہیں ہوا', 'UI');
