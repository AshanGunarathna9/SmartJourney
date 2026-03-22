<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$searchDestination = clean_input($_GET['q'] ?? '');
$searchDate = clean_input($_GET['date'] ?? '');
$searchPerformed = $searchDestination !== '' || $searchDate !== '';
$plannedTrips = [];

if ($searchPerformed && is_logged_in()) {
    $userId = (int) current_user_id();
    $stmt = $conn->prepare('SELECT trip_name, destination, travel_date, end_date, notes FROM trip_plans WHERE user_id = ? ORDER BY travel_date ASC');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $destinationMatch = $searchDestination === '' || stripos((string) $row['destination'], $searchDestination) !== false;
        $dateMatch = $searchDate === '' || (string) $row['travel_date'] === $searchDate;
        if ($destinationMatch && $dateMatch) {
            $plannedTrips[] = $row;
        }
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartJourney - Discover Your Next Adventure</title>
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
                    <li class="nav-item"><a class="nav-link active" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="destinations.php">Destinations</a></li>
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

    <section class="hero-section py-5 text-center text-white" style="background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('images/home 3.jpeg') center/cover; min-height: 380px; display: flex; align-items: center;">
        <div class="container">
            <h1 class="display-4 fw-bold mb-3">Discover the Magic of Sri Lanka</h1>
            <p class="lead mb-4">Your gateway to tropical paradise, ancient temples, and unforgettable memories</p>
        </div>
    </section>

    <section class="py-4 bg-light">
        <div class="container">
            <form class="row g-3" method="get" action="index.php">
                <div class="col-md">
                    <label for="destination-input" class="form-label">Where are you going?</label>
                    <input type="text" class="form-control" id="destination-input" name="q" placeholder="Enter destination..." list="destinationList" value="<?php echo htmlspecialchars($searchDestination, ENT_QUOTES, 'UTF-8'); ?>">
                    <datalist id="destinationList">
                        <option value="Colombo"><option value="Galle"><option value="Kandy">
                        <option value="Nuwara Eliya"><option value="Sigiriya"><option value="Mirissa">
                        <option value="Ella"><option value="Anuradhapura">
                    </datalist>
                </div>
                <div class="col-md">
                    <label for="date-input" class="form-label">When?</label>
                    <input type="date" class="form-control" id="date-input" name="date" value="<?php echo htmlspecialchars($searchDate, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="col-md d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100" id="searchBtn">
                        <i class="fas fa-search"></i> Search
                    </button>
                </div>
            </form>

            <?php if ($searchPerformed): ?>
                <div class="mt-4">
                    <h5 class="mb-3">Planned Trip Results</h5>

                    <?php if (!is_logged_in()): ?>
                        <div class="alert alert-warning mb-0">Please login to see your planned trips.</div>
                    <?php elseif (empty($plannedTrips)): ?>
                        <div class="alert alert-secondary mb-0">No planned trips found for the selected destination/date.</div>
                    <?php else: ?>
                        <div class="row g-3">
                            <?php foreach ($plannedTrips as $trip): ?>
                                <div class="col-md-6">
                                    <div class="card p-3 shadow-sm">
                                        <h6 class="mb-1"><?php echo htmlspecialchars((string) ($trip['trip_name'] ?: 'Trip Plan'), ENT_QUOTES, 'UTF-8'); ?></h6>
                                        <p class="mb-1"><strong>Destination:</strong> <?php echo htmlspecialchars($trip['destination'], ENT_QUOTES, 'UTF-8'); ?></p>
                                        <p class="mb-1"><strong>Date:</strong> <?php echo htmlspecialchars($trip['travel_date'], ENT_QUOTES, 'UTF-8'); ?> to <?php echo htmlspecialchars((string) ($trip['end_date'] ?? $trip['travel_date']), ENT_QUOTES, 'UTF-8'); ?></p>
                                        <p class="mb-0 text-muted"><?php echo htmlspecialchars((string) ($trip['notes'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <h2 class="text-center mb-4 fw-bold">Sri Lanka Holiday Calendar</h2>
            <div class="row g-3">
                <div class="col-md-4"><div class="card text-center p-3"><strong>Feb 4</strong><p class="mb-0">Independence Day</p></div></div>
                <div class="col-md-4"><div class="card text-center p-3"><strong>May 1</strong><p class="mb-0">Labour Day</p></div></div>
                <div class="col-md-4"><div class="card text-center p-3"><strong>Jul 20</strong><p class="mb-0">Poson Poya</p></div></div>
                <div class="col-md-4"><div class="card text-center p-3"><strong>Aug 15</strong><p class="mb-0">Kandy Perahera</p></div></div>
                <div class="col-md-4"><div class="card text-center p-3"><strong>Dec 25</strong><p class="mb-0">Christmas</p></div></div>
                <div class="col-md-4"><div class="card text-center p-3"><strong>Dec 31</strong><p class="mb-0">New Year Eve</p></div></div>
            </div>
        </div>
    </section>

    <section class="py-5 bg-primary text-white text-center">
        <div class="container">
            <h2 class="mb-3">Ready to Plan Your Adventure?</h2>
            <p class="lead mb-4">Start creating your personalized itinerary today</p>
            <a href="planner.php" class="btn btn-light btn-lg">Start Planning</a>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <h2 class="text-center mb-4 fw-bold">Explore by Category</h2>
            <div class="row g-4">
                <div class="col-md-4"><div class="card text-center p-4 category-card" data-category="beach"><div class="fs-1 mb-2"><i class="fas fa-umbrella-beach text-primary"></i></div><h5>Beach</h5><p class="text-muted">Pristine sandy shores</p></div></div>
                <div class="col-md-4"><div class="card text-center p-4 category-card" data-category="mountains"><div class="fs-1 mb-2"><i class="fas fa-mountain text-success"></i></div><h5>Mountains</h5><p class="text-muted">Scenic highlands</p></div></div>
                <div class="col-md-4"><div class="card text-center p-4 category-card" data-category="cultural"><div class="fs-1 mb-2"><i class="fas fa-gopuram text-warning"></i></div><h5>Cultural</h5><p class="text-muted">Ancient temples &amp; heritage</p></div></div>
                <div class="col-md-4"><div class="card text-center p-4 category-card" data-category="city"><div class="fs-1 mb-2"><i class="fas fa-building text-info"></i></div><h5>City</h5><p class="text-muted">Urban exploration</p></div></div>
                <div class="col-md-4"><div class="card text-center p-4 category-card" data-category="adventure"><div class="fs-1 mb-2"><i class="fas fa-person-hiking text-danger"></i></div><h5>Adventure</h5><p class="text-muted">Thrilling experiences</p></div></div>
                <div class="col-md-4"><div class="card text-center p-4 category-card" data-category="nature"><div class="fs-1 mb-2"><i class="fas fa-leaf text-success"></i></div><h5>Nature</h5><p class="text-muted">Wildlife &amp; reserves</p></div></div>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>
