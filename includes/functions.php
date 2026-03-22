<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

function clean_input(string $value): string
{
    return trim($value);
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        redirect('auth/login.php');
    }
}

function current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

function set_flash(string $key, string $message): void
{
    $_SESSION['flash'][$key] = $message;
}

function get_flash(string $key): ?string
{
    if (!isset($_SESSION['flash'][$key])) {
        return null;
    }

    $message = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);

    return $message;
}

function unread_notifications_count(?int $userId = null): int
{
    if (!$userId) {
        return 0;
    }

    $conn = $GLOBALS['conn'];
    $stmt = $conn->prepare('SELECT COUNT(*) AS total FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return (int) ($row['total'] ?? 0);
}

function add_notification_for_user(int $userId, string $title, string $message, string $type = 'general'): void
{
    $conn = $GLOBALS['conn'];
    $stmt = $conn->prepare('INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('isss', $userId, $title, $message, $type);
    $stmt->execute();
    $stmt->close();
}

function get_all_destinations(?string $category = null, ?string $search = null): array
{
    $conn = $GLOBALS['conn'];
    $search = trim((string) $search);

    if ($category && $category !== 'all' && $search !== '') {
        $term = '%' . $search . '%';
        $stmt = $conn->prepare('SELECT id, name, category, description, image_path FROM destinations WHERE category = ? AND name LIKE ? ORDER BY name ASC');
        $stmt->bind_param('ss', $category, $term);
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows;
    }

    if ($category && $category !== 'all') {
        $stmt = $conn->prepare('SELECT id, name, category, description, image_path FROM destinations WHERE category = ? ORDER BY name ASC');
        $stmt->bind_param('s', $category);
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows;
    }

    if ($search !== '') {
        $term = '%' . $search . '%';
        $stmt = $conn->prepare('SELECT id, name, category, description, image_path FROM destinations WHERE name LIKE ? ORDER BY name ASC');
        $stmt->bind_param('s', $term);
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows;
    }

    $result = $conn->query('SELECT id, name, category, description, image_path FROM destinations ORDER BY name ASC');
    if (!$result) {
        return [];
    }

    return $result->fetch_all(MYSQLI_ASSOC);
}
