-- ============================================================================
-- Smart Travel & Trip Planner - Relational Database Schema
-- Compatible with MySQL 8.0+ / MariaDB 10.4+
-- ============================================================================

CREATE DATABASE IF NOT EXISTS smart_travel_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE smart_travel_db;

-- ============================================================================
-- 1. SHARED FOUNDATION: Users & Roles
-- ============================================================================
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('Admin', 'Traveler') NOT NULL DEFAULT 'Traveler',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. MEMBER 3 (Issue #3): Flight/Place Discovery & Reviews Module
--    Relational Tables: users (1) <-> (N) saved_places (1) <-> (N) reviews
-- ============================================================================
CREATE TABLE IF NOT EXISTS saved_places (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    external_place_id VARCHAR(120) DEFAULT NULL,
    name VARCHAR(150) NOT NULL,
    category VARCHAR(80) NOT NULL DEFAULT 'destination',
    country_name VARCHAR(100) NOT NULL,
    country_code CHAR(2) DEFAULT NULL,
    city VARCHAR(100) DEFAULT NULL,
    address VARCHAR(255) DEFAULT NULL,
    latitude DECIMAL(10, 7) DEFAULT NULL,
    longitude DECIMAL(10, 7) DEFAULT NULL,
    currency_code VARCHAR(10) DEFAULT NULL,
    travel_notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_saved_places_user (user_id),
    INDEX idx_saved_places_country (country_code),
    CONSTRAINT fk_saved_places_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    saved_place_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    title VARCHAR(120) NOT NULL,
    comment TEXT NOT NULL,
    visit_date DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_reviews_place (saved_place_id),
    INDEX idx_reviews_user (user_id),
    CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5),
    CONSTRAINT fk_reviews_place
        FOREIGN KEY (saved_place_id) REFERENCES saved_places(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_reviews_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. MEMBER 1 (Issue #1): Itinerary & Destination Module
--    Relational Tables: users (1) <-> (N) trips (1) <-> (N) itinerary_items
-- ============================================================================
CREATE TABLE IF NOT EXISTS trips (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT DEFAULT NULL,
    destination_city VARCHAR(100) NOT NULL,
    destination_country VARCHAR(100) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    cover_image VARCHAR(255) DEFAULT NULL,
    cover_color VARCHAR(20) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_trips_user (user_id),
    INDEX idx_trips_dates (start_date, end_date),
    CONSTRAINT fk_trips_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS itinerary_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    trip_id INT UNSIGNED NOT NULL,
    saved_place_id INT UNSIGNED DEFAULT NULL,
    day_date DATE DEFAULT NULL,
    start_time TIME DEFAULT NULL,
    activity_title VARCHAR(150) NOT NULL,
    location_name VARCHAR(150) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_itinerary_trip (trip_id),
    INDEX idx_itinerary_day (trip_id, day_date, start_time),
    CONSTRAINT fk_itinerary_trip
        FOREIGN KEY (trip_id) REFERENCES trips(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_itinerary_saved_place
        FOREIGN KEY (saved_place_id) REFERENCES saved_places(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Sample Seed Data (Password for both accounts: "password")
-- ============================================================================
INSERT IGNORE INTO users (id, name, email, password_hash, role) VALUES
(1, 'Admin User', 'admin@smarttravel.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin'),
(2, 'Demo Traveler', 'traveler@smarttravel.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Traveler');

INSERT IGNORE INTO saved_places (id, user_id, external_place_id, name, category, country_name, country_code, city, address, latitude, longitude, currency_code, travel_notes) VALUES
(1, 2, 'osm-bali-uluwatu', 'Uluwatu Temple', 'tourism', 'Indonesia', 'ID', 'Badung', 'Pecatu, South Kuta, Badung Regency, Bali, Indonesia', -8.8291130, 115.0848980, 'IDR', 'Visit before 5 PM to watch the sunset and Kecak dance.'),
(2, 2, 'osm-kyoto-fushimi', 'Fushimi Inari Taisha', 'historic', 'Japan', 'JP', 'Kyoto', '68 Fukakusa Yabunouchicho, Fushimi Ward, Kyoto, Japan', 34.9671400, 135.7726720, 'JPY', 'Arrive early morning to avoid crowds at the torii gates.');

INSERT IGNORE INTO reviews (id, saved_place_id, user_id, rating, title, comment, visit_date) VALUES
(1, 1, 2, 5, 'Unforgettable cliffside sunset', 'Stunning ocean views and well-organized walkways. Watch your sunglasses around the monkeys!', '2026-11-15'),
(2, 2, 2, 5, 'Iconic Kyoto hike', 'Walking through thousands of vermilion gates up Mount Inari was peaceful and scenic.', '2026-10-20');

INSERT IGNORE INTO trips (id, user_id, title, description, destination_city, destination_country, start_date, end_date, cover_color) VALUES
(1, 2, 'Bali Weekend Getaway', 'Beach, temples, and seafood dinner.', 'Badung', 'Indonesia', '2026-11-14', '2026-11-17', '#E0F2FE'),
(2, 2, 'Autumn in Kyoto', 'Temples, matcha cafes, and rail pass.', 'Kyoto', 'Japan', '2026-10-18', '2026-10-25', '#DCFCE7');

INSERT IGNORE INTO itinerary_items (id, trip_id, saved_place_id, day_date, start_time, activity_title, location_name, notes) VALUES
(1, 1, 1, '2026-11-14', '16:30:00', 'Uluwatu Cliff Sunset & Kecak Dance', 'Uluwatu Temple, Bali', 'Buy tickets at entrance counter before 5 PM.'),
(2, 2, 2, '2026-10-18', '07:30:00', 'Morning Walk at Fushimi Inari', 'Fushimi Inari Taisha, Kyoto', 'Arrive early to avoid tour bus crowds.');