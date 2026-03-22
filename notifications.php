<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_login();

$userId = current_user_id();

$today = new DateTimeImmutable('today');
$tripStmt = $conn->prepare('SELECT destination, travel_date FROM trip_plans WHERE user_id = ? AND travel_date >= CURDATE() ORDER BY travel_date ASC');
$tripStmt->bind_param('i', $userId);
$tripStmt->execute();
$tripResult = $tripStmt->get_result();

while ($trip = $tripResult->fetch_assoc()) {
    $travelDate = DateTimeImmutable::createFromFormat('Y-m-d', (string) $trip['travel_date']);
    if (!$travelDate) {
        continue;
    }

    $daysLeft = (int) $today->diff($travelDate)->format('%r%a');
    $message = '';

    if ($daysLeft === 7) {
        $message = 'Your trip to ' . $trip['destination'] . ' starts in 7 days (' . $trip['travel_date'] . ').';
    } elseif ($daysLeft === 1) {
        $message = 'Your trip to ' . $trip['destination'] . ' starts tomorrow (' . $trip['travel_date'] . ').';
    } elseif ($daysLeft === 0) {
        $message = 'Your trip to ' . $trip['destination'] . ' starts today.';
    }

    if ($message !== '') {
        $checkStmt = $conn->prepare('SELECT id FROM notifications WHERE user_id = ? AND type = ? AND message = ? LIMIT 1');
        $type = 'alerts';
        $checkStmt->bind_param('iss', $userId, $type, $message);
        $checkStmt->execute();
        $exists = $checkStmt->get_result()->fetch_assoc();
        $checkStmt->close();

        if (!$exists) {
            add_notification_for_user($userId, 'Trip Reminder', $message, 'alerts');
        }
    }
}

$tripStmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = clean_input($_POST['action'] ?? '');

    if ($action === 'mark_all_read') {
        $stmt = $conn->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $stmt->close();
    }

    if ($action === 'clear_all') {
        $stmt = $conn->prepare('DELETE FROM notifications WHERE user_id = ?');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $stmt->close();
    }

    redirect('notifications.php');
}

$tab = clean_input($_GET['tab'] ?? 'all');
$allowedTabs = ['all', 'trips', 'alerts', 'offers', 'general'];
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'all';
}

if ($tab === 'all') {
    $stmt = $conn->prepare('SELECT id, title, message, type, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC');
    $stmt->bind_param('i', $userId);
} else {
    $stmt = $conn->prepare('SELECT id, title, message, type, is_read, created_at FROM notifications WHERE user_id = ? AND type = ? ORDER BY created_at DESC');
    $stmt->bind_param('is', $userId, $tab);
}
$stmt->execute();
$notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$unreadCount = unread_notifications_count($userId);

function tab_label(string $value): string
{
    if ($value === 'trips') return 'Upcoming Trips';
    if ($value === 'alerts') return 'Travel Alerts';
    if ($value === 'offers') return 'Special Offers';
    return ucfirst($value);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - SmartJourney</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-light sticky-top shadow-sm">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="fas fa-globe text-primary"></i> SmartJourney
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center gap-2">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="destinations.php">Destinations</a></li>
                    <li class="nav-item"><a class="nav-link" href="planner.php">Trip Planner</a></li>
                    <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                    <li class="nav-item">
                        <button class="btn btn-sm btn-outline-primary" id="themeToggle" title="Toggle Dark Mode">
                            <i class="fas fa-moon"></i>
                        </button>
                    </li>
                    <li class="nav-item active">
                        <a href="notifications.php" class="btn btn-sm btn-outline-primary position-relative">
                            <i class="fas fa-bell"></i>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notificationCount"><?php echo $unreadCount; ?></span>
                        </a>
                    </li>
                    <li class="nav-item"><a class="btn btn-sm btn-outline-danger" href="auth/logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <section class="page-header">
        <h1>Notifications</h1>
        <p>Stay updated with your upcoming trips and travel alerts</p>
    </section>

    <section class="notifications-section">
        <div class="section-container">
            <div class="notifications-container">
                <div class="notification-controls">
                    <h2>Notification Center</h2>
                    <div class="control-buttons">
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="action" value="mark_all_read">
                            <button id="markAllRead" class="control-btn" type="submit"><i class="fas fa-check-double"></i> Mark All as Read</button>
                        </form>
                        <form method="post" style="display:inline;" onsubmit="return confirm('Clear all notifications?');">
                            <input type="hidden" name="action" value="clear_all">
                            <button id="clearAll" class="control-btn delete-btn" type="submit"><i class="fas fa-trash"></i> Clear All</button>
                        </form>
                    </div>
                </div>

                <div class="notification-tabs">
                    <?php foreach ($allowedTabs as $tabOption): ?>
                        <a class="tab-btn <?php echo $tab === $tabOption ? 'active' : ''; ?>" href="notifications.php?tab=<?php echo urlencode($tabOption); ?>"><?php echo htmlspecialchars(tab_label($tabOption), ENT_QUOTES, 'UTF-8'); ?></a>
                    <?php endforeach; ?>
                </div>

                <div class="notifications-list" id="notificationsList">
                    <?php if (empty($notifications)): ?>
                        <div class="empty-notifications"><i class="fas fa-bell"></i><p>No notifications yet!</p></div>
                    <?php else: ?>
                        <?php foreach ($notifications as $notification): ?>
                            <div class="notification-item <?php echo (int) $notification['is_read'] === 0 ? 'unread' : ''; ?>">
                                <div class="notification-content">
                                    <div class="notification-title"><?php echo htmlspecialchars($notification['title'], ENT_QUOTES, 'UTF-8'); ?></div>
                                    <div class="notification-body"><?php echo htmlspecialchars($notification['message'], ENT_QUOTES, 'UTF-8'); ?></div>
                                    <div class="notification-time"><?php echo htmlspecialchars($notification['created_at'], ENT_QUOTES, 'UTF-8'); ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="footer-container">
            <div class="footer-section"><h4>About Us</h4><p>SmartJourney is your ultimate travel companion for discovering the beauty and culture of this tropical paradise.</p></div>
            <div class="footer-section"><h4>Quick Links</h4><ul><li><a href="index.php">Home</a></li><li><a href="destinations.php">Destinations</a></li><li><a href="planner.php">Trip Planner</a></li><li><a href="contact.php">Contact</a></li></ul></div>
            <div class="footer-section"><h4>Follow Us</h4><div class="social-links"><a href="#" target="_blank"><i class="fab fa-facebook"></i></a><a href="#" target="_blank"><i class="fab fa-twitter"></i></a><a href="#" target="_blank"><i class="fab fa-instagram"></i></a><a href="#" target="_blank"><i class="fab fa-youtube"></i></a></div></div>
            <div class="footer-section"><h4>Contact Info</h4><p>Email: smartjourney@gmail.com</p><p>Phone: 0112003987, 0786543456</p></div>
        </div>
        <div class="footer-bottom"><p>&copy; 2026 SmartJourney. All rights reserved.</p></div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>
