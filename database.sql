-- SmartJourney Phase 03 Database Export
-- Import this file in phpMyAdmin

CREATE DATABASE IF NOT EXISTS smartjourney_db;
USE smartjourney_db;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS trip_plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    trip_name VARCHAR(150) NULL,
    destination VARCHAR(150) NOT NULL,
    travel_date DATE NOT NULL,
    end_date DATE NULL,
    budget DECIMAL(10,2) NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_trip_plans_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS destinations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    category VARCHAR(50) NOT NULL,
    description TEXT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(50) NOT NULL DEFAULT 'general',
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

INSERT INTO destinations (name, category, description, image_path) VALUES
('Mirissa Beach', 'beach', 'Beautiful beach for relaxing sea views and whale watching.', 'images/beach/mirissa.jpg'),
('Unawatuna Beach', 'beach', 'Scenic beach with coral reefs and tropical atmosphere.', 'images/beach/unawatuna.jpg'),
('Adam''s Peak', 'mountains', 'Sacred mountain with famous pilgrimage hiking trail.', 'images/mountains/Adams-Peak-Sri-Lanka.webp'),
('Narangala Mountain', 'mountains', 'Popular hiking destination with sunrise views.', 'images/mountains/narangala.jpg'),
('Sigiriya', 'cultural', 'Ancient rock fortress with rich Sri Lankan heritage.', 'images/cultural/sigiriya.jpg'),
('Temple of the Sacred Tooth', 'cultural', 'Important Buddhist temple in Kandy.', 'images/cultural/dalada maligawa.jpg'),
('Colombo', 'city', 'Commercial capital with urban attractions.', 'images/city/colombo.jpg'),
('Kandy', 'city', 'Cultural hill city known for history and temples.', 'images/city/kandy.jpg'),
('Kithulgala', 'adventure', 'Adventure destination for rafting and nature trails.', 'images/adventure/kithulgala rafting.avif'),
('Arugambay', 'adventure', 'World-renowned surfing destination.', 'images/adventure/arugambay surf.jpg'),
('Yala National Park', 'nature', 'Famous wildlife park for safari experiences.', 'images/nature/yala.jpg'),
('Sinharaja Forest Reserve', 'nature', 'UNESCO rainforest with rich biodiversity.', 'images/nature/sinharaja.jpg');

INSERT INTO messages (name, email, message) VALUES
('Demo User', 'demo@smartjourney.lk', 'This is a sample message inserted by database.sql for viva demonstration.');
