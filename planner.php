<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_login();

$userId = current_user_id();
$errors = [];
$success = '';

$tripName = '';
$startDate = '';
$endDate = '';
$destination = '';
$notes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? 'create') === 'create') {
    $tripName = clean_input($_POST['trip_name'] ?? '');
    $startDate = clean_input($_POST['start_date'] ?? '');
    $endDate = clean_input($_POST['end_date'] ?? '');
    $destination = clean_input($_POST['destination'] ?? '');
    $notes = clean_input($_POST['notes'] ?? '');

    if ($tripName === '' || strlen($tripName) < 3) {
        $errors[] = 'Trip name is required.';
    }
    if ($destination === '') {
        $errors[] = 'Destination is required.';
    }

    if ($startDate === '' || $endDate === '') {
        $errors[] = 'Start and end dates are required.';
    }

    if ($startDate !== '' && $endDate !== '' && strtotime($endDate) <= strtotime($startDate)) {
        $errors[] = 'End date must be after start date.';
    }

    if (empty($errors)) {
        $budgetValue = null;
        $stmt = $conn->prepare('INSERT INTO trip_plans (user_id, trip_name, destination, travel_date, end_date, budget, notes) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('issssds', $userId, $tripName, $destination, $startDate, $endDate, $budgetValue, $notes);

        if ($stmt->execute()) {
            $success = 'Trip plan saved successfully.';
            add_notification_for_user($userId, 'Trip Plan Created', 'A new trip plan to ' . $destination . ' was saved.', 'trips');
            $tripName = '';
            $startDate = '';
            $endDate = '';
            $destination = '';
            $notes = '';
        } else {
            $errors[] = 'Failed to save trip plan.';
        }

        $stmt->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $planId = (int) ($_POST['plan_id'] ?? 0);
    if ($planId > 0) {
        $deleteStmt = $conn->prepare('DELETE FROM trip_plans WHERE id = ? AND user_id = ?');
        $deleteStmt->bind_param('ii', $planId, $userId);
        $deleteStmt->execute();
        $deleteStmt->close();
        $success = 'Trip deleted successfully.';
    }
}

$plans = [];
$listStmt = $conn->prepare('SELECT id, trip_name, destination, travel_date, end_date, notes, created_at FROM trip_plans WHERE user_id = ? ORDER BY travel_date ASC');
$listStmt->bind_param('i', $userId);
$listStmt->execute();
$result = $listStmt->get_result();
while ($row = $result->fetch_assoc()) {
    $plans[] = $row;
}
$listStmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trip Planner - SmartJourney</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-light sticky-top shadow-sm">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-bold" href="index.php"><i class="fas fa-globe text-primary"></i> SmartJourney</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center gap-2">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="destinations.php">Destinations</a></li>
                    <li class="nav-item"><a class="nav-link active" href="planner.php">Trip Planner</a></li>
                    <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                    <li class="nav-item"><button class="btn btn-sm btn-outline-primary" id="themeToggle" title="Toggle Dark Mode"><i class="fas fa-moon"></i></button></li>
                    <li class="nav-item"><a href="notifications.php" class="btn btn-sm btn-outline-primary position-relative"><i class="fas fa-bell"></i><span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notificationCount"><?php echo unread_notifications_count($userId); ?></span></a></li>
                    <li class="nav-item"><a class="btn btn-sm btn-outline-danger" href="auth/logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <section class="page-header">
        <h1>Trip Planner</h1>
        <p>Create and organize your perfect Sri Lanka itinerary</p>
    </section>

    <section class="planner-section">
        <div class="section-container">
            <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
            <?php if (!empty($errors)): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?php echo $error; ?></li><?php endforeach; ?></ul></div><?php endif; ?>

            <div class="planner-grid">
                <div class="trip-form-container">
                    <h2><i class="fas fa-plus-circle"></i> Create New Trip</h2>
                    <form method="post" id="tripDbForm" class="trip-form" novalidate>
                        <input type="hidden" name="action" value="create">
                        <div class="form-group"><label for="tripName">Trip Name</label><input type="text" id="tripName" name="trip_name" required value="<?php echo htmlspecialchars($tripName, ENT_QUOTES, 'UTF-8'); ?>"></div>
                        <div class="form-group"><label for="startDate">Start Date</label><input type="date" id="startDate" name="start_date" required value="<?php echo htmlspecialchars($startDate, ENT_QUOTES, 'UTF-8'); ?>"></div>
                        <div class="form-group"><label for="endDate">End Date</label><input type="date" id="endDate" name="end_date" required value="<?php echo htmlspecialchars($endDate, ENT_QUOTES, 'UTF-8'); ?>"></div>
                        <div class="form-group">
                            <label for="destination">Destination</label>
                            <select id="destination" name="destination" required>
                                <option value="">Select a destination...</option>
                                <option value="Colombo" <?php echo $destination === 'Colombo' ? 'selected' : ''; ?>>Colombo - City Hub</option>
                                <option value="Galle" <?php echo $destination === 'Galle' ? 'selected' : ''; ?>>Galle - Historic Fort</option>
                                <option value="Kandy" <?php echo $destination === 'Kandy' ? 'selected' : ''; ?>>Kandy - Cultural Heart</option>
                                <option value="Nuwara Eliya" <?php echo $destination === 'Nuwara Eliya' ? 'selected' : ''; ?>>Nuwara Eliya - Mountain Town</option>
                                <option value="Sigiriya" <?php echo $destination === 'Sigiriya' ? 'selected' : ''; ?>>Sigiriya - Rock Fortress</option>
                                <option value="Mirissa" <?php echo $destination === 'Mirissa' ? 'selected' : ''; ?>>Mirissa - Beach Paradise</option>
                                <option value="Ella" <?php echo $destination === 'Ella' ? 'selected' : ''; ?>>Ella - Scenic Village</option>
                                <option value="Anuradhapura" <?php echo $destination === 'Anuradhapura' ? 'selected' : ''; ?>>Anuradhapura - Ancient City</option>
                                <option value="Yala" <?php echo $destination === 'Yala' ? 'selected' : ''; ?>>Yala - Safari Adventure</option>
                                <option value="Matara" <?php echo $destination === 'Matara' ? 'selected' : ''; ?>>Matara - Coastal Town</option>
                            </select>
                        </div>
                        <div class="form-group"><label for="notes">Trip Notes</label><textarea id="notes" name="notes" rows="4"><?php echo htmlspecialchars($notes, ENT_QUOTES, 'UTF-8'); ?></textarea></div>
                        <button type="submit" class="btn-primary">Create Trip</button>
                    </form>
                </div>

                <div class="itinerary-container">
                    <h2><i class="fas fa-wallet"></i> Budget Calculator</h2>
                    <div class="card border-0 shadow-sm mb-4 budget-card">
                        <div class="card-body">
                            <p class="budget-help mb-3">Add estimated costs by category to calculate your total trip budget.</p>
                            <form id="budgetForm" class="row g-3 mb-3 budget-form-row" novalidate>
                                <div class="col-12 col-lg-3">
                                    <label for="budgetCategory" class="form-label">Category</label>
                                    <select id="budgetCategory" class="form-select" required>
                                        <option value="Transportation">Transportation</option>
                                        <option value="Accommodation">Accommodation</option>
                                        <option value="Food">Food</option>
                                        <option value="Activities">Activities</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                                <div class="col-12 col-lg-4">
                                    <label for="budgetItemName" class="form-label">Item</label>
                                    <input type="text" id="budgetItemName" class="form-control" placeholder="e.g. Hotel booking" required>
                                </div>
                                <div class="col-12 col-sm-8 col-lg-3">
                                    <label for="budgetItemCost" class="form-label">Estimated Cost (LKR)</label>
                                    <input type="number" id="budgetItemCost" class="form-control" min="0" step="0.01" placeholder="0.00" required>
                                </div>
                                <div class="col-12 col-sm-4 col-lg-2 d-flex align-items-end">
                                    <button type="submit" id="addBudgetItemBtn" class="btn btn-primary w-100 budget-add-btn">Add</button>
                                </div>
                            </form>

                            <div id="budgetFeedback" class="budget-feedback" role="status" aria-live="polite"></div>

                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-2 budget-table">
                                    <thead>
                                        <tr>
                                            <th>Category</th>
                                            <th>Item</th>
                                            <th class="text-end">Cost (LKR)</th>
                                            <th class="text-end">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="budgetItemsBody">
                                        <tr id="noBudgetItemsRow">
                                            <td colspan="4" class="text-muted py-3">No budget items added yet.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="budget-total-wrap d-flex justify-content-end">
                                <h5 class="mb-0">Total Budget: <span id="budgetTotal">0.00</span> LKR</h5>
                            </div>
                        </div>
                    </div>

                    <h2><i class="fas fa-calendar-check"></i> Your Itineraries</h2>
                    <div id="itinerariesList" class="itineraries-list">
                        <?php if (empty($plans)): ?>
                            <p class="no-trips">No trips created yet. Create one to get started!</p>
                        <?php else: ?>
                            <?php foreach ($plans as $plan): ?>
                                <div class="itinerary-item mb-3 p-3 border rounded">
                                    <div class="itinerary-header"><strong><?php echo htmlspecialchars((string) ($plan['trip_name'] ?: 'Trip Plan'), ENT_QUOTES, 'UTF-8'); ?></strong></div>
                                    <div class="itinerary-destination"><i class="fas fa-map-pin"></i> <?php echo htmlspecialchars($plan['destination'], ENT_QUOTES, 'UTF-8'); ?></div>
                                    <div class="itinerary-dates"><i class="fas fa-calendar"></i> <?php echo htmlspecialchars($plan['travel_date'], ENT_QUOTES, 'UTF-8'); ?> to <?php echo htmlspecialchars((string) ($plan['end_date'] ?? $plan['travel_date']), ENT_QUOTES, 'UTF-8'); ?></div>
                                    <div class="itinerary-notes"><?php echo htmlspecialchars((string) ($plan['notes'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
                                    <div class="itinerary-actions mt-2">
                                        <form method="post" style="display:inline;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="plan_id" value="<?php echo (int) $plan['id']; ?>">
                                            <button class="btn-small btn-delete" type="submit" onclick="return confirm('Delete this trip?');">Delete</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>
