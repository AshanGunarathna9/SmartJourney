<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$activeCategory = clean_input($_GET['category'] ?? 'all');
$searchTerm = clean_input($_GET['q'] ?? '');
$allowedCategories = ['all', 'beach', 'mountains', 'cultural', 'city', 'adventure', 'nature'];
if (!in_array($activeCategory, $allowedCategories, true)) {
    $activeCategory = 'all';
}

$success = '';
$errors = [];

$destinations = get_all_destinations($activeCategory, $searchTerm);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Destinations - SmartJourney</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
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
                    <li class="nav-item"><a class="nav-link active" href="destinations.php">Destinations</a></li>
                    <li class="nav-item"><a class="nav-link" href="planner.php">Trip Planner</a></li>
                    <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                    <li class="nav-item">
                        <button class="btn btn-sm btn-outline-primary" id="themeToggle" title="Toggle Dark Mode">
                            <i class="fas fa-moon"></i>
                        </button>
                    </li>
                    <li class="nav-item">
                        <a href="notifications.php" class="btn btn-sm btn-outline-primary position-relative">
                            <i class="fas fa-bell"></i>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notificationCount"><?php echo is_logged_in() ? unread_notifications_count(current_user_id()) : 0; ?></span>
                        </a>
                    </li>
                    <?php if (is_logged_in()): ?>
                        <li class="nav-item"><a class="btn btn-sm btn-outline-danger" href="auth/logout.php">Logout</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="btn btn-sm btn-outline-primary" href="auth/login.php">Login</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <section class="py-5 text-center text-white" style="background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('images/home 2.jpeg') center/cover; min-height: 250px; display: flex; align-items: center;">
        <div class="container">
            <h1 class="display-4 fw-bold mb-2">Explore Destinations</h1>
            <p class="lead">Discover the most beautiful places in Sri Lanka</p>
        </div>
    </section>

    <section class="py-4 bg-light">
        <div class="container">
            <h5 class="mb-3">Filter by Category</h5>
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($allowedCategories as $category): ?>
                    <a href="destinations.php?category=<?php echo urlencode($category); ?>&q=<?php echo urlencode($searchTerm); ?>" class="btn btn-sm <?php echo $activeCategory === $category ? 'btn-primary' : 'btn-outline-primary'; ?> filter-btn">
                        <?php echo $category === 'all' ? 'All Destinations' : ucfirst($category); ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <form method="get" action="destinations.php" class="row g-2 mt-3">
                <div class="col-md-4">
                    <input type="text" class="form-control" name="q" value="<?php echo htmlspecialchars($searchTerm, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Search destination by name...">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100">Search</button>
                </div>
            </form>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <div class="row g-4">
                <?php if (empty($destinations)): ?>
                    <div class="col-12"><div class="alert alert-secondary">No destinations found for this category.</div></div>
                <?php else: ?>
                    <?php foreach ($destinations as $destination): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100 shadow-sm destination-card">
                                <img src="<?php echo htmlspecialchars($destination['image_path'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($destination['name'], ENT_QUOTES, 'UTF-8'); ?>" class="card-img-top" style="height: 220px; object-fit: cover;">
                                <div class="card-body d-flex flex-column">
                                    <h5 class="card-title"><?php echo htmlspecialchars($destination['name'], ENT_QUOTES, 'UTF-8'); ?></h5>
                                    <span class="badge bg-primary mb-2" style="width: fit-content;"><?php echo htmlspecialchars(ucfirst($destination['category']), ENT_QUOTES, 'UTF-8'); ?></span>
                                    <p class="card-text flex-grow-1"><?php echo htmlspecialchars($destination['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <footer class="bg-dark text-white py-5">
        <div class="container">
            <div class="row g-4 mb-4">
                <div class="col-md"><h6>About Us</h6><p class="small">SmartJourney is your ultimate travel companion for discovering the beauty and culture of this tropical paradise.</p></div>
                <div class="col-md"><h6>Quick Links</h6><ul class="list-unstyled small"><li><a href="index.php" class="text-white-50">Home</a></li><li><a href="destinations.php" class="text-white-50">Destinations</a></li><li><a href="planner.php" class="text-white-50">Trip Planner</a></li><li><a href="contact.php" class="text-white-50">Contact</a></li></ul></div>
                <div class="col-md"><h6>Follow Us</h6><div class="gap-2"><a href="#" class="text-white-50"><i class="fab fa-facebook"></i></a> <a href="#" class="text-white-50"><i class="fab fa-twitter"></i></a> <a href="#" class="text-white-50"><i class="fab fa-instagram"></i></a> <a href="#" class="text-white-50"><i class="fab fa-youtube"></i></a></div></div>
                <div class="col-md"><h6>Contact Info</h6><p class="small text-white-50">Email: smartjourney@gmail.com<br>Phone: 0112003987, 0786543456</p></div>
            </div>
            <hr class="bg-white-50">
            <p class="text-center text-white-50 small mb-0">&copy; 2026 SmartJourney. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>
