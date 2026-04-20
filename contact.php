<?php
// File: contact.php

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database configuration
if (file_exists('config/db.php')) {
    require_once 'config/db.php';
}

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userRole = $_SESSION['user_role'] ?? null;
$userName = $_SESSION['user_name'] ?? '';
$userEmail = $_SESSION['user_email'] ?? '';

// Page variables
$pageTitle = "Contact Us - EcoWaste";
$currentYear = date('Y');

// Contact info data
$contactInfo = [
    [
        'icon' => 'https://cdn-icons-png.flaticon.com/512/684/684908.png',
        'title' => 'Location',
        'details' => '123 Green Street, Eco City, 12345'
    ],
    [
        'icon' => 'https://cdn-icons-png.flaticon.com/512/724/724664.png',
        'title' => 'Phone',
        'details' => '+1 234 567 8900'
    ],
    [
        'icon' => 'https://cdn-icons-png.flaticon.com/512/732/732200.png',
        'title' => 'Email',
        'details' => 'support@ecowaste.com'
    ],
    [
        'icon' => 'https://cdn-icons-png.flaticon.com/512/2088/2088617.png',
        'title' => 'Hours',
        'details' => 'Mon-Fri: 9AM - 6PM<br>Sat: 10AM - 4PM'
    ]
];

// FAQ data
$faqs = [
    [
        'question' => 'How do I schedule a pickup?',
        'answer' => 'Login to your account, go to the dashboard, and click on "Schedule Pickup". Fill in the details and submit.'
    ],
    [
        'question' => 'What waste types do you collect?',
        'answer' => 'We collect wet waste, dry waste, e-waste, and hazardous waste. Check our guide for more details.'
    ],
    [
        'question' => 'How are reward points calculated?',
        'answer' => 'You earn 10 points per kg of waste recycled. Points can be redeemed for exciting rewards.'
    ],
    [
        'question' => 'Is there a pickup fee?',
        'answer' => 'Basic pickup is free for residential users. Commercial pickups have nominal charges.'
    ],
    [
        'question' => 'How do I report an issue?',
        'answer' => 'Go to your dashboard and click on "Report Issues". Describe the problem and submit.'
    ],
    [
        'question' => 'What areas do you serve?',
        'answer' => 'We currently serve over 100 cities worldwide. Contact us to check your area.'
    ]
];

// Social links data
$socialLinks = [
    ['name' => 'Facebook', 'icon' => 'https://cdn-icons-png.flaticon.com/512/733/733547.png', 'url' => '#'],
    ['name' => 'Twitter', 'icon' => 'https://cdn-icons-png.flaticon.com/512/733/733579.png', 'url' => '#'],
    ['name' => 'Instagram', 'icon' => 'https://cdn-icons-png.flaticon.com/512/2111/2111463.png', 'url' => '#'],
    ['name' => 'LinkedIn', 'icon' => 'https://cdn-icons-png.flaticon.com/512/174/174857.png', 'url' => '#'],
    ['name' => 'YouTube', 'icon' => 'https://cdn-icons-png.flaticon.com/512/1384/1384060.png', 'url' => '#']
];

// Inquiry types
$inquiryTypes = [
    'General Inquiry',
    'Pickup Support',
    'Technical Issue',
    'Partnership Opportunity',
    'Feedback'
];

// Handle form submission
$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $inquiryType = trim($_POST['inquiry_type'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    // Validation
    if (empty($name) || empty($email) || empty($message)) {
        $errorMessage = 'Please fill in all required fields!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Please enter a valid email address!';
    } elseif (strlen($message) < 10) {
        $errorMessage = 'Message must be at least 10 characters!';
    } else {
        try {
            if (file_exists('config/db.php') && function_exists('getConnection')) {
                $conn = getConnection();
                
                // Save to database
                $stmt = $conn->prepare("
                    INSERT INTO contact_messages (name, email, subject, inquiry_type, message, status, created_at) 
                    VALUES (?, ?, ?, ?, ?, 'unread', NOW())
                ");
                $stmt->execute([$name, $email, $subject, $inquiryType, $message]);
                
                $successMessage = 'Thank you for your message! We will get back to you within 24 hours.';
            } else {
                // If database not configured, just show success
                $successMessage = 'Thank you for your message! We will get back to you within 24 hours.';
            }
            
            // Optional: Send email notification
            // mail('support@ecowaste.com', "New Contact Message: $subject", $message, "From: $email");
            
        } catch (PDOException $e) {
            $errorMessage = 'Database error. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #2d3e2d;
            background: #ffffff;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Navbar */
        .navbar {
            background: linear-gradient(135deg, #1a5c1a, #2e7d32);
            color: white;
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
        }

        .navbar .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.5rem;
            font-weight: bold;
        }

        .logo img {
            height: 45px;
            width: auto;
        }

        .logo span {
            color: white;
        }

        .nav-links {
            display: flex;
            list-style: none;
            gap: 25px;
            flex-wrap: wrap;
        }

        .nav-links li {
            list-style: none;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            transition: all 0.3s;
            font-weight: 500;
        }

        .nav-links a:hover {
            color: #c8e6c9;
            transform: translateY(-2px);
        }

        .btn-login, .btn-register {
            padding: 8px 22px;
            border-radius: 25px;
            transition: all 0.3s;
        }

        .btn-login {
            border: 2px solid white;
            background: transparent;
        }

        .btn-login:hover {
            background: white;
            color: #2e7d32 !important;
        }

        .btn-register {
            background: #ffd700;
            color: #1a5c1a !important;
            border: 2px solid #ffd700;
        }

        .btn-register:hover {
            background: transparent;
            color: white !important;
            border-color: white;
        }

        /* Page Header */
        .page-header {
            background: linear-gradient(rgba(26, 92, 26, 0.85), rgba(46, 125, 50, 0.9)), url('https://images.unsplash.com/photo-1423666639041-f56000c27a9a?w=1200');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 80px 0;
            text-align: center;
        }

        .page-header h1 {
            font-size: 3rem;
            margin-bottom: 15px;
            animation: fadeInUp 0.6s ease;
        }

        .page-header p {
            font-size: 1.2rem;
            animation: fadeInUp 0.8s ease;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Contact Content */
        .contact-content {
            padding: 80px 0;
            background: #f8faf5;
        }

        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 50px;
        }

        /* Contact Form */
        .contact-form {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            transition: transform 0.3s;
        }

        .contact-form:hover {
            transform: translateY(-5px);
        }

        .contact-form h2 {
            color: #1a5c1a;
            margin-bottom: 25px;
            font-size: 1.8rem;
            position: relative;
            display: inline-block;
        }

        .contact-form h2:after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 0;
            width: 50px;
            height: 3px;
            background: #ffd700;
        }

        .contact-form form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .contact-form input,
        .contact-form textarea,
        .contact-form select {
            padding: 14px 18px;
            border: 2px solid #e0e8e0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s;
            font-family: inherit;
        }

        .contact-form input:focus,
        .contact-form textarea:focus,
        .contact-form select:focus {
            outline: none;
            border-color: #2e7d32;
            box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.1);
        }

        .contact-form textarea {
            resize: vertical;
        }

        .btn-primary {
            background: #2e7d32;
            color: white;
            padding: 14px 30px;
            border: none;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-primary:hover {
            background: #1a5c1a;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 125, 50, 0.3);
        }

        /* Contact Info */
        .contact-info {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }

        .contact-info h2 {
            color: #1a5c1a;
            margin-bottom: 25px;
            font-size: 1.8rem;
            position: relative;
            display: inline-block;
        }

        .contact-info h2:after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 0;
            width: 50px;
            height: 3px;
            background: #ffd700;
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 18px;
            margin-bottom: 30px;
            padding: 15px;
            background: #f8faf5;
            border-radius: 15px;
            transition: all 0.3s;
        }

        .info-item:hover {
            background: #e8f0e8;
            transform: translateX(5px);
        }

        .info-item i {
            font-size: 1.5rem;
            color: #2e7d32;
            width: 35px;
            text-align: center;
        }

        .info-item p {
            color: #3a5a3a;
            font-size: 1rem;
        }

        /* Map Section */
        .map-section {
            padding: 0 0 80px 0;
            background: #f8faf5;
        }

        .map-container {
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .map-container iframe {
            width: 100%;
            height: 400px;
            border: none;
        }

        /* FAQ Section */
        .faq-section {
            padding: 80px 0;
            background: white;
        }

        .section-header {
            text-align: center;
            margin-bottom: 50px;
        }

        .section-header h2 {
            font-size: 2.2rem;
            color: #1a5c1a;
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
        }

        .section-header h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #ffd700;
        }

        .section-header p {
            color: #5a6e5a;
            font-size: 1.1rem;
        }

        .faq-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 30px;
        }

        .faq-item {
            background: #f8faf5;
            padding: 25px;
            border-radius: 15px;
            transition: all 0.3s;
        }

        .faq-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }

        .faq-item h3 {
            color: #1a5c1a;
            margin-bottom: 12px;
            font-size: 1.2rem;
        }

        .faq-item p {
            color: #5a6e5a;
        }

        /* Social Section */
        .social-section {
            padding: 60px 0;
            background: #f0f4ec;
            text-align: center;
        }

        .social-section h2 {
            color: #1a5c1a;
            margin-bottom: 30px;
        }

        .social-grid {
            display: flex;
            justify-content: center;
            gap: 30px;
            flex-wrap: wrap;
        }

        .social-card {
            background: white;
            padding: 20px 35px;
            border-radius: 50px;
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: #2d3e2d;
            transition: all 0.3s;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .social-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .social-card i {
            font-size: 1.2rem;
        }

        .social-card span {
            font-weight: 500;
        }

        /* Alert Messages */
        .alert {
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Footer */
        footer {
            background: #1a2e1a;
            color: #c8e6c9;
            padding: 40px 0 20px;
            text-align: center;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .navbar .container {
                flex-direction: column;
                gap: 15px;
            }
            
            .nav-links {
                justify-content: center;
                padding: 0;
            }
            
            .contact-grid {
                grid-template-columns: 1fr;
            }
            
            .page-header h1 {
                font-size: 2rem;
            }
            
            .faq-grid {
                grid-template-columns: 1fr;
            }
            
            .social-grid {
                flex-direction: column;
                align-items: center;
            }
            
            .social-card {
                width: 200px;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="logo">
                <img src="https://cdn-icons-png.flaticon.com/512/2942/2942700.png" alt="EcoWaste Logo">
                <span>EcoWaste</span>
            </div>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="services.php">Services</a></li>
                <li><a href="guide.php">Guide</a></li>
                <li><a href="contact.php">Contact</a></li>
                <?php if ($isLoggedIn && $userRole === 'admin'): ?>
                    <li><a href="admin/dashboard.php">Dashboard</a></li>
                    <li><a href="logout.php">Logout</a></li>
                <?php elseif ($isLoggedIn): ?>
                    <li><a href="user/dashboard.php">Dashboard</a></li>
                    <li><a href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="btn-login">Login</a></li>
                    <li><a href="register.php" class="btn-register">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>Contact Us</h1>
            <p>We're here to help! Reach out to us anytime.</p>
        </div>
    </section>

    <!-- Contact Form and Info Section -->
    <section class="contact-content">
        <div class="container">
            <?php if ($successMessage): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($successMessage); ?></div>
            <?php endif; ?>
            
            <?php if ($errorMessage): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($errorMessage); ?></div>
            <?php endif; ?>
            
            <div class="contact-grid">
                <div class="contact-form">
                    <h2>Send us a message</h2>
                    <form method="POST" action="">
                        <input type="text" name="name" placeholder="Your Name" required value="<?php echo htmlspecialchars($_POST['name'] ?? ($isLoggedIn ? $userName : '')); ?>">
                        <input type="email" name="email" placeholder="Your Email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ($isLoggedIn ? $userEmail : '')); ?>">
                        <input type="text" name="subject" placeholder="Subject" value="<?php echo htmlspecialchars($_POST['subject'] ?? ''); ?>">
                        <select name="inquiry_type">
                            <option value="">Select Inquiry Type</option>
                            <?php foreach ($inquiryTypes as $type): ?>
                            <option value="<?php echo htmlspecialchars($type); ?>" <?php echo (isset($_POST['inquiry_type']) && $_POST['inquiry_type'] === $type) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($type); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <textarea name="message" placeholder="Your Message" rows="5" required><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                        <button type="submit" class="btn-primary">Send Message</button>
                    </form>
                </div>
                <div class="contact-info">
                    <h2>Get in touch</h2>
                    <?php foreach ($contactInfo as $info): ?>
                    <div class="info-item">
                        <?php if ($info['title'] === 'Location'): ?>
                            <i class="fas fa-map-marker-alt"></i>
                        <?php elseif ($info['title'] === 'Phone'): ?>
                            <i class="fas fa-phone"></i>
                        <?php elseif ($info['title'] === 'Email'): ?>
                            <i class="fas fa-envelope"></i>
                        <?php else: ?>
                            <i class="fas fa-clock"></i>
                        <?php endif; ?>
                        <p><?php echo $info['details']; ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Map Section -->
    <section class="map-section">
        <div class="container">
            <div class="map-container">
                <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3024.2219901290355!2d-74.00369368400567!3d40.71312937933036!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x89c25a316bb1dcbb%3A0xb89d1fe6bc499443!2sDowntown%20Conference%20Center!5e0!3m2!1sen!2sus!4v1644262073000!5m2!1sen!2sus" allowfullscreen="" loading="lazy"></iframe>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="faq-section">
        <div class="container">
            <div class="section-header">
                <h2>Frequently Asked Questions</h2>
                <p>Find quick answers to common questions</p>
            </div>
            <div class="faq-grid">
                <?php foreach ($faqs as $faq): ?>
                <div class="faq-item">
                    <h3><?php echo htmlspecialchars($faq['question']); ?></h3>
                    <p><?php echo htmlspecialchars($faq['answer']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Social Media Section -->
    <section class="social-section">
        <div class="container">
            <h2>Connect With Us</h2>
            <div class="social-grid">
                <?php foreach ($socialLinks as $social): ?>
                <a href="<?php echo $social['url']; ?>" class="social-card" target="_blank">
                    <?php if ($social['name'] === 'Facebook'): ?>
                        <i class="fab fa-facebook-f"></i>
                    <?php elseif ($social['name'] === 'Twitter'): ?>
                        <i class="fab fa-twitter"></i>
                    <?php elseif ($social['name'] === 'Instagram'): ?>
                        <i class="fab fa-instagram"></i>
                    <?php elseif ($social['name'] === 'LinkedIn'): ?>
                        <i class="fab fa-linkedin-in"></i>
                    <?php else: ?>
                        <i class="fab fa-youtube"></i>
                    <?php endif; ?>
                    <span><?php echo htmlspecialchars($social['name']); ?></span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; <?php echo $currentYear; ?> EcoWaste. All rights reserved. | Together for a Greener Planet</p>
        </div>
    </footer>

    <script>
        // Add animation on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);
        
        // Observe elements
        document.querySelectorAll('.contact-form, .contact-info, .faq-item, .social-card').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(30px)';
            el.style.transition = 'all 0.6s ease';
            observer.observe(el);
        });
    </script>
</body>
</html>