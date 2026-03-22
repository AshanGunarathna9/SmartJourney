<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$errors = [];
$success = '';
$name = '';
$email = '';
$message = '';
$phone = '';
$subject = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = clean_input($_POST['name'] ?? '');
    $email = clean_input($_POST['email'] ?? '');
    $phone = clean_input($_POST['phone'] ?? '');
    $subject = clean_input($_POST['subject'] ?? 'general');
    $message = clean_input($_POST['message'] ?? '');

    if ($name === '' || strlen($name) < 2) {
        $errors[] = 'Please enter your name.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($message === '' || strlen($message) < 10) {
        $errors[] = 'Message must be at least 10 characters.';
    }

    if ($subject === '') {
        $errors[] = 'Please select a subject.';
    }

    if (empty($errors)) {
        $fullMessage = 'Subject: ' . $subject . PHP_EOL . 'Phone: ' . ($phone !== '' ? $phone : 'Not provided') . PHP_EOL . PHP_EOL . $message;
        $stmt = $conn->prepare('INSERT INTO messages (name, email, message) VALUES (?, ?, ?)');
        $stmt->bind_param('sss', $name, $email, $fullMessage);

        if ($stmt->execute()) {
            $success = 'Your message has been sent successfully.';
            if (is_logged_in()) {
                add_notification_for_user((int) current_user_id(), 'Contact Message', 'Your contact message has been submitted successfully.', 'general');
            }
            $name = '';
            $email = '';
            $phone = '';
            $subject = '';
            $message = '';
        } else {
            $errors[] = 'Failed to send message. Please try again.';
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact - SmartJourney</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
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
                    <li class="nav-item"><a class="nav-link" href="destinations.php">Destinations</a></li>
                    <li class="nav-item"><a class="nav-link" href="planner.php">Trip Planner</a></li>
                    <li class="nav-item"><a class="nav-link active" href="contact.php">Contact</a></li>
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

    <section class="page-header">
        <h1>Contact Us</h1>
        <p>Get in touch with our travel experts</p>
    </section>

    <section class="contact-section">
        <div class="section-container">
            <div class="contact-grid">
                <div class="contact-info">
                    <h2>Get In Touch</h2>
                    <p>Have any questions about SmartJourney? We're here to help!</p>
                    <div class="contact-details">
                        <div class="contact-item"><div class="contact-icon"><i class="fas fa-map-marker-alt"></i></div><div class="contact-text"><h3>Address</h3><p>83/b, poson mawatha<br>mihintale</p></div></div>
                        <div class="contact-item"><div class="contact-icon"><i class="fas fa-phone"></i></div><div class="contact-text"><h3>Phone</h3><p>0112003987<br>0786543456</p></div></div>
                        <div class="contact-item"><div class="contact-icon"><i class="fas fa-envelope"></i></div><div class="contact-text"><h3>Email</h3><p>smartjourney@gmail.com<br>smartjourney@gmail.com</p></div></div>
                        <div class="contact-item"><div class="contact-icon"><i class="fas fa-clock"></i></div><div class="contact-text"><h3>Business Hours</h3><p>Monday - Friday: 9:00 AM - 6:00 PM<br>Saturday - Sunday: 10:00 AM - 4:00 PM</p></div></div>
                    </div>
                </div>

                <div class="contact-form-container">
                    <h2>Send us a Message</h2>

                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?php echo $error; ?></li><?php endforeach; ?></ul></div>
                    <?php endif; ?>

                    <form method="post" id="contactDbForm" class="contact-form" novalidate>
                        <div class="form-group">
                            <label for="name">Full Name</label>
                            <input type="text" id="name" name="name" placeholder="Your Name" required value="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" placeholder="your.email@example.com" required value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone Number (Optional)</label>
                            <input type="tel" id="phone" name="phone" placeholder="+94 xxx xxxx xxxx" value="<?php echo htmlspecialchars($phone, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="form-group">
                            <label for="subject">Subject</label>
                            <select id="subject" name="subject" required>
                                <option value="">Select a subject...</option>
                                <option value="general" <?php echo $subject === 'general' ? 'selected' : ''; ?>>General Inquiry</option>
                                <option value="booking" <?php echo $subject === 'booking' ? 'selected' : ''; ?>>Booking Question</option>
                                <option value="support" <?php echo $subject === 'support' ? 'selected' : ''; ?>>Support</option>
                                <option value="feedback" <?php echo $subject === 'feedback' ? 'selected' : ''; ?>>Feedback</option>
                                <option value="business" <?php echo $subject === 'business' ? 'selected' : ''; ?>>Business Inquiry</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="message">Message</label>
                            <textarea id="message" name="message" placeholder="Your message here..." rows="6" required><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></textarea>
                        </div>
                        <button type="submit" class="btn-primary">Send Message</button>
                    </form>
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
