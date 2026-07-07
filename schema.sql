-- Appointment System Database Schema
-- Import this file into MySQL before using the app:
--   mysql -u root -p appointment_system < schema.sql

CREATE DATABASE IF NOT EXISTS appointment_system CHARACTER SET utf8mb4;
USE appointment_system;

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default admin: username "admin" / password "changeme123"
-- Password is stored as an MD5 hash to match admin/login.php.
-- Change this password immediately after first login!
INSERT INTO admins (username, password_hash) VALUES
('admin', 'c9cdcb06301f9c79e2d20c2fdeda0a02')
ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash);

CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(100) NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    customer_email VARCHAR(100),
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    status ENUM('confirmed', 'cancelled', 'completed') DEFAULT 'confirmed',
    reminder_sent TINYINT(1) DEFAULT 0,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_slot (appointment_date, appointment_time, status)
);

CREATE TABLE IF NOT EXISTS business_hours (
    id INT AUTO_INCREMENT PRIMARY KEY,
    day_of_week TINYINT NOT NULL, -- 0 = Sunday ... 6 = Saturday
    open_time TIME NOT NULL,
    close_time TIME NOT NULL,
    slot_minutes INT DEFAULT 30,
    is_closed TINYINT(1) DEFAULT 0
);

INSERT INTO business_hours (day_of_week, open_time, close_time, slot_minutes, is_closed) VALUES
(0, '09:00:00', '17:00:00', 30, 1), -- Sunday closed by default
(1, '09:00:00', '17:00:00', 30, 0),
(2, '09:00:00', '17:00:00', 30, 0),
(3, '09:00:00', '17:00:00', 30, 0),
(4, '09:00:00', '17:00:00', 30, 0),
(5, '09:00:00', '17:00:00', 30, 0),
(6, '10:00:00', '14:00:00', 30, 0)
ON DUPLICATE KEY UPDATE day_of_week = day_of_week;
