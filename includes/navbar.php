<?php
declare(strict_types=1);

$basePath = $basePath ?? '';
$activePage = $activePage ?? '';
$unreadCount = is_logged_in() ? unread_notifications_count(current_user_id()) : 0;
$homeHref = $basePath . 'index.php';
$homeActive = $activePage === 'home' ? 'active' : '';
?>
<nav class="navbar navbar-expand-lg navbar-light bg-light sticky-top shadow-sm">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold" href="<?php echo $homeHref; ?>">
            <i class="fas fa-globe text-primary"></i> SmartJourney
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNavMain" aria-controls="navbarNavMain" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNavMain">
            <ul class="navbar-nav ms-auto align-items-center gap-2">
                <li class="nav-item"><a class="nav-link <?php echo $homeActive; ?>" href="<?php echo $homeHref; ?>">Home</a></li>
                <li class="nav-item"><a class="nav-link <?php echo $activePage === 'destinations' ? 'active' : ''; ?>" href="<?php echo $basePath; ?>destinations.php">Destinations</a></li>
                <li class="nav-item"><a class="nav-link <?php echo $activePage === 'planner' ? 'active' : ''; ?>" href="<?php echo $basePath; ?>planner.php">Trip Planner</a></li>
                <li class="nav-item"><a class="nav-link <?php echo $activePage === 'contact' ? 'active' : ''; ?>" href="<?php echo $basePath; ?>contact.php">Contact</a></li>
                <li class="nav-item"><a class="nav-link <?php echo $activePage === 'notifications' ? 'active' : ''; ?>" href="<?php echo $basePath; ?>notifications.php">Notifications</a></li>
                <li class="nav-item">
                    <button class="btn btn-sm btn-outline-primary" id="themeToggle" title="Toggle Dark Mode">
                        <i class="fas fa-moon"></i>
                    </button>
                </li>
                <li class="nav-item">
                    <a href="<?php echo $basePath; ?>notifications.php" class="btn btn-sm btn-outline-primary position-relative" title="Notification Center">
                        <i class="fas fa-bell"></i>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notificationCount"><?php echo $unreadCount; ?></span>
                    </a>
                </li>

                <?php if (is_logged_in()): ?>
                    <li class="nav-item"><a class="btn btn-sm btn-outline-danger" href="<?php echo $basePath; ?>auth/logout.php">Logout</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="btn btn-sm btn-outline-primary" href="<?php echo $basePath; ?>auth/login.php">Login</a></li>
                    <li class="nav-item"><a class="btn btn-sm btn-primary" href="<?php echo $basePath; ?>auth/register.php">Sign Up</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
