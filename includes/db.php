<?php
declare(strict_types=1);

$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'smartjourney_db';

$conn = new mysqli($dbHost, $dbUser, $dbPass);

if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

$conn->query("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$conn->select_db($dbName);
$conn->set_charset('utf8mb4');

$conn->query('CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)');

$conn->query('CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)');

$conn->query('CREATE TABLE IF NOT EXISTS trip_plans (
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
)');

function column_exists(mysqli $conn, string $table, string $column): bool
{
    $stmt = $conn->prepare('SELECT COUNT(*) AS total FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $stmt->bind_param('ss', $table, $column);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return (int) ($row['total'] ?? 0) > 0;
}

if (!column_exists($conn, 'trip_plans', 'trip_name')) {
    $conn->query('ALTER TABLE trip_plans ADD COLUMN trip_name VARCHAR(150) NULL AFTER user_id');
}

if (!column_exists($conn, 'trip_plans', 'end_date')) {
    $conn->query('ALTER TABLE trip_plans ADD COLUMN end_date DATE NULL AFTER travel_date');
}

$conn->query('CREATE TABLE IF NOT EXISTS destinations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    category VARCHAR(50) NOT NULL,
    description TEXT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)');

$conn->query('CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(50) NOT NULL DEFAULT "general",
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)');

$seedCheck = $conn->query('SELECT COUNT(*) AS total FROM destinations');
$seedRow = $seedCheck ? $seedCheck->fetch_assoc() : ['total' => 0];

if ((int) ($seedRow['total'] ?? 0) === 0) {
    $conn->query("INSERT INTO destinations (name, category, description, image_path) VALUES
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
    ('Sinharaja Forest Reserve', 'nature', 'UNESCO rainforest with rich biodiversity.', 'images/nature/sinharaja.jpg')");
}
