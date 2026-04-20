<?php
// File: index.php

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database configuration (optional - for dynamic data)
if (file_exists('config/db.php')) {
    require_once 'config/db.php';
}

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userRole = $_SESSION['user_role'] ?? null;
$userName = $_SESSION['user_name'] ?? '';

// Page variables
$pageTitle = "EcoWaste - Smart Waste Management";
$currentYear = date('Y');

// Dynamic statistics (can be fetched from database)
$stats = [
    ['number' => '10,000+', 'label' => 'Active Users'],
    ['number' => '50,000+', 'label' => 'Pickups Completed'],
    ['number' => '100+', 'label' => 'Cities Covered'],
    ['number' => '5,000+', 'label' => 'Trees Saved']
];

// Features data
$features = [
    [
        'icon' => 'https://cdn-icons-png.flaticon.com/512/2948/2948036.png',
        'title' => 'Easy Pickup',
        'description' => 'Schedule waste pickup from your doorstep with just a few clicks.'
    ],
    [
        'icon' => 'https://cdn-icons-png.flaticon.com/512/2838/2838895.png',
        'title' => 'Earn Rewards',
        'description' => 'Get points for proper waste segregation and redeem exciting rewards.'
    ],
    [
        'icon' => 'https://cdn-icons-png.flaticon.com/512/2991/2991113.png',
        'title' => 'Track Impact',
        'description' => 'Monitor your environmental contribution with detailed reports.'
    ]
];

// Steps data
$steps = [
    ['number' => '1', 'icon' => 'https://cdn-icons-png.flaticon.com/512/1907/1907569.png', 'title' => 'Register', 'description' => 'Create your free account in minutes'],
    ['number' => '2', 'icon' => 'https://cdn-icons-png.flaticon.com/512/3050/3050235.png', 'title' => 'Schedule Pickup', 'description' => 'Choose date and waste type for collection'],
    ['number' => '3', 'icon' => 'https://cdn-icons-png.flaticon.com/512/891/891399.png', 'title' => 'Waste Collection', 'description' => 'Our team collects from your doorstep'],
    ['number' => '4', 'icon' => 'https://cdn-icons-png.flaticon.com/512/3179/3179586.png', 'title' => 'Earn Rewards', 'description' => 'Get points and redeem exciting offers']
];

// Waste types data
$wasteTypes = [
    ['icon' => '🗑️', 'title' => 'Wet Waste', 'description' => 'Kitchen waste, food scraps, vegetable peels - perfect for composting', 'image' => 'https://images.unsplash.com/photo-1605600659873-d8085a29fca7?w=400'],
    ['icon' => '📦', 'title' => 'Dry Waste', 'description' => 'Plastic, paper, glass, metal - recyclable materials', 'image' => 'https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?w=400'],
    ['icon' => '💻', 'title' => 'E-Waste', 'description' => 'Electronics, batteries, chargers - responsible disposal', 'image' => 'https://images.unsplash.com/photo-1587831990711-23ca6441447b?w=400'],
    ['icon' => '⚠️', 'title' => 'Hazardous Waste', 'description' => 'Chemicals, paints, medical waste - special handling', 'image' => 'https://images.unsplash.com/photo-1581091226033-d5c48150dbaa?w=400']
];

// Testimonials data
$testimonials = [
    ['name' => 'Sarah Johnson', 'image' => 'https://randomuser.me/api/portraits/women/68.jpg', 'text' => '"EcoWaste has transformed how we manage waste at home. The pickup service is punctual and the rewards system is great!"'],
    ['name' => 'Michael Chen', 'image' => 'https://randomuser.me/api/portraits/men/32.jpg', 'text' => '"Professional service and excellent customer support. The segregation guide helped us understand proper waste disposal."'],
    ['name' => 'Priya Sharma', 'image' => 'https://randomuser.me/api/portraits/women/45.jpg', 'text' => '"I love earning points for doing something good for the environment. Highly recommended for every household!"']
];

// Blog posts data
$blogPosts = [
    ['date' => 'March 15, 2024', 'title' => '10 Easy Recycling Tips for Home', 'description' => 'Learn how to maximize recycling at home with these simple tips that make a big difference.', 'image' => 'https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?w=400'],
    ['date' => 'March 10, 2024', 'title' => 'Beginner\'s Guide to Composting', 'description' => 'Turn your kitchen waste into nutrient-rich compost for your garden.', 'image' => 'https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?w=400'],
    ['date' => 'March 5, 2024', 'title' => 'Why Proper E-Waste Disposal Matters', 'description' => 'Understanding the importance of responsible electronic waste management.', 'image' => 'https://images.unsplash.com/photo-1587831990711-23ca6441447b?w=400']
];

// Partners data
$partners = [
    'https://upload.wikimedia.org/wikipedia/commons/2/2f/Google_2015_logo.svg',
    'https://upload.wikimedia.org/wikipedia/commons/4/44/Microsoft_logo.svg',
    'https://upload.wikimedia.org/wikipedia/commons/a/a9/Amazon_logo.svg',
    'https://upload.wikimedia.org/wikipedia/commons/5/51/IBM_logo.svg',
    'https://upload.wikimedia.org/wikipedia/commons/6/6c/Patagonia_Logo.svg'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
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

        /* Container */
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

        /* Hero Section */
        .hero {
            background: linear-gradient(rgba(26, 92, 26, 0.85), rgba(46, 125, 50, 0.9)), url('https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?w=1200');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            color: white;
            padding: 120px 0;
            text-align: center;
        }

        .hero h1 {
            font-size: 3rem;
            margin-bottom: 20px;
            animation: fadeInUp 0.8s ease;
        }

        .hero p {
            font-size: 1.3rem;
            margin-bottom: 35px;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
            animation: fadeInUp 1s ease;
        }

        .hero-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            animation: fadeInUp 1.2s ease;
        }

        .btn-primary, .btn-secondary {
            padding: 14px 35px;
            border: none;
            border-radius: 50px;
            text-decoration: none;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 1rem;
            display: inline-block;
        }

        .btn-primary {
            background: #ffd700;
            color: #1a5c1a;
        }

        .btn-primary:hover {
            background: #ffed4a;
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
        }

        .btn-secondary {
            background: transparent;
            border: 2px solid white;
            color: white;
        }

        .btn-secondary:hover {
            background: white;
            color: #2e7d32;
            transform: translateY(-3px);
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

        /* Section Headers */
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

        /* Features Section */
        .features {
            padding: 80px 0;
            background: #f8faf5;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }

        .feature-card {
            background: white;
            padding: 40px 30px;
            text-align: center;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            transition: all 0.3s;
            border-bottom: 3px solid transparent;
        }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.12);
            border-bottom-color: #ffd700;
        }

        .feature-card img {
            width: 70px;
            height: 70px;
            margin-bottom: 20px;
        }

        .feature-card h3 {
            margin-bottom: 15px;
            color: #1a5c1a;
        }

        .feature-card p {
            color: #5a6e5a;
        }

        /* Stats Section */
        .stats-section {
            padding: 70px 0;
            background: linear-gradient(135deg, #1a5c1a, #2e7d32);
            color: white;
            background-image: url('https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?w=1200');
            background-size: cover;
            background-blend-mode: overlay;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
            text-align: center;
        }

        .stat-card h3 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            color: #ffd700;
        }

        .stat-card p {
            font-size: 1.1rem;
        }

        /* How It Works Section */
        .how-it-works {
            padding: 80px 0;
            background: white;
        }

        .steps-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
        }

        .step-card {
            text-align: center;
            padding: 30px;
            position: relative;
        }

        .step-number {
            width: 50px;
            height: 50px;
            background: #2e7d32;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: bold;
            margin: 0 auto 20px;
        }

        .step-card img {
            width: 80px;
            height: 80px;
            margin: 20px auto;
        }

        .step-card h3 {
            margin: 15px 0;
            color: #1a5c1a;
        }

        /* Waste Types Section */
        .waste-types {
            padding: 80px 0;
            background: #f0f4ec;
        }

        .waste-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
        }

        .waste-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            transition: transform 0.3s;
        }

        .waste-card:hover {
            transform: translateY(-5px);
        }

        .waste-card img {
            width: 100%;
            height: 180px;
            object-fit: cover;
        }

        .waste-info {
            padding: 20px;
        }

        .waste-info h3 {
            color: #1a5c1a;
            margin-bottom: 10px;
        }

        .waste-info p {
            color: #5a6e5a;
        }

        /* Testimonials Section */
        .testimonials {
            padding: 80px 0;
            background: white;
        }

        .testimonial-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }

        .testimonial-card {
            background: #f8faf5;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            transition: all 0.3s;
        }

        .testimonial-card:hover {
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .testimonial-card img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            margin-bottom: 15px;
            object-fit: cover;
        }

        .testimonial-card p {
            font-style: italic;
            color: #5a6e5a;
            margin: 15px 0;
        }

        .testimonial-card h4 {
            color: #1a5c1a;
        }

        /* Blog Section */
        .blog-section {
            padding: 80px 0;
            background: #f0f4ec;
        }

        .blog-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }

        .blog-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }

        .blog-card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }

        .blog-content {
            padding: 20px;
        }

        .blog-date {
            color: #ffd700;
            font-size: 0.85rem;
            font-weight: bold;
        }

        .blog-content h3 {
            margin: 10px 0;
            color: #1a5c1a;
        }

        .read-more {
            color: #2e7d32;
            text-decoration: none;
            font-weight: bold;
            display: inline-block;
            margin-top: 10px;
        }

        /* Partners Section */
        .partners {
            padding: 60px 0;
            background: white;
            text-align: center;
        }

        .partner-grid {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 40px;
            margin-top: 40px;
        }

        .partner-grid img {
            height: 60px;
            opacity: 0.6;
            transition: opacity 0.3s;
        }

        .partner-grid img:hover {
            opacity: 1;
        }

        /* CTA Section */
        .cta-section {
            padding: 80px 0;
            background: linear-gradient(135deg, #1a5c1a, #2e7d32);
            color: white;
            text-align: center;
            background-image: url('https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?w=1200');
            background-size: cover;
            background-blend-mode: overlay;
        }

        .cta-section h2 {
            font-size: 2rem;
            margin-bottom: 20px;
        }

        .cta-section .btn-primary {
            background: #ffd700;
            color: #1a5c1a;
            display: inline-block;
            margin-top: 20px;
        }

        /* Footer */
        footer {
            background: #1a2e1a;
            color: #c8e6c9;
            padding: 50px 0 20px;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 40px;
            margin-bottom: 40px;
        }

        .footer-col h4 {
            color: #ffd700;
            margin-bottom: 20px;
        }

        .footer-col ul {
            list-style: none;
        }

        .footer-col ul li {
            margin-bottom: 10px;
        }

        .footer-col ul li a {
            color: #c8e6c9;
            text-decoration: none;
        }

        .footer-col ul li a:hover {
            color: #ffd700;
        }

        .footer-bottom {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid #2e4a2e;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .navbar .container {
                flex-direction: column;
                gap: 15px;
            }
            
            .nav-links {
                justify-content: center;
            }
            
            .hero h1 {
                font-size: 2rem;
            }
            
            .hero p {
                font-size: 1rem;
            }
            
            .hero-buttons {
                flex-direction: column;
                align-items: center;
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

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h1>Smart Waste Management for a Greener Future</h1>
                <p>Join us in making our planet cleaner and healthier. Schedule pickups, earn rewards, and track your environmental impact.</p>
                <div class="hero-buttons">
                    <a href="<?php echo $isLoggedIn ? 'user/dashboard.php' : 'register.php'; ?>" class="btn-primary">Get Started</a>
                    <a href="about.php" class="btn-secondary">Learn More</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features">
        <div class="container">
            <div class="section-header">
                <h2>Why Choose EcoWaste?</h2>
                <p>Making waste management simple, rewarding, and effective</p>
            </div>
            <div class="feature-grid">
                <?php foreach ($features as $feature): ?>
                <div class="feature-card">
                    <img src="<?php echo $feature['icon']; ?>" alt="<?php echo $feature['title']; ?>">
                    <h3><?php echo htmlspecialchars($feature['title']); ?></h3>
                    <p><?php echo htmlspecialchars($feature['description']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="stats-grid">
                <?php foreach ($stats as $stat): ?>
                <div class="stat-card">
                    <h3><?php echo $stat['number']; ?></h3>
                    <p><?php echo htmlspecialchars($stat['label']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section class="how-it-works">
        <div class="container">
            <div class="section-header">
                <h2>How It Works</h2>
                <p>Simple 4-step process to manage your waste efficiently</p>
            </div>
            <div class="steps-grid">
                <?php foreach ($steps as $step): ?>
                <div class="step-card">
                    <div class="step-number"><?php echo $step['number']; ?></div>
                    <img src="<?php echo $step['icon']; ?>" alt="<?php echo $step['title']; ?>">
                    <h3><?php echo htmlspecialchars($step['title']); ?></h3>
                    <p><?php echo htmlspecialchars($step['description']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Waste Types Section -->
    <section class="waste-types">
        <div class="container">
            <div class="section-header">
                <h2>Types of Waste We Manage</h2>
                <p>Proper segregation for better recycling</p>
            </div>
            <div class="waste-grid">
                <?php foreach ($wasteTypes as $waste): ?>
                <div class="waste-card">
                    <img src="<?php echo $waste['image']; ?>" alt="<?php echo $waste['title']; ?>">
                    <div class="waste-info">
                        <h3><?php echo $waste['icon']; ?> <?php echo htmlspecialchars($waste['title']); ?></h3>
                        <p><?php echo htmlspecialchars($waste['description']); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="testimonials">
        <div class="container">
            <div class="section-header">
                <h2>What Our Users Say</h2>
                <p>Join thousands of satisfied customers</p>
            </div>
            <div class="testimonial-grid">
                <?php foreach ($testimonials as $testimonial): ?>
                <div class="testimonial-card">
                    <img src="<?php echo $testimonial['image']; ?>" alt="<?php echo $testimonial['name']; ?>">
                    <p><?php echo htmlspecialchars($testimonial['text']); ?></p>
                    <h4>- <?php echo htmlspecialchars($testimonial['name']); ?></h4>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Blog Section -->
    <section class="blog-section">
        <div class="container">
            <div class="section-header">
                <h2>Latest Updates & Tips</h2>
                <p>Stay informed about waste management and sustainability</p>
            </div>
            <div class="blog-grid">
                <?php foreach ($blogPosts as $post): ?>
                <div class="blog-card">
                    <img src="<?php echo $post['image']; ?>" alt="<?php echo $post['title']; ?>">
                    <div class="blog-content">
                        <span class="blog-date"><?php echo $post['date']; ?></span>
                        <h3><?php echo htmlspecialchars($post['title']); ?></h3>
                        <p><?php echo htmlspecialchars($post['description']); ?></p>
                        <a href="#" class="read-more">Read More →</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Partners Section -->
    <section class="partners">
        <div class="container">
            <div class="section-header">
                <h2>Our Trusted Partners</h2>
                <p>Collaborating for a sustainable future</p>
            </div>
            <div class="partner-grid">
                <?php foreach ($partners as $partner): ?>
                <img src="<?php echo $partner; ?>" alt="Partner Logo">
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container">
            <h2>Ready to Make a Difference?</h2>
            <p>Join EcoWaste today and start your journey towards sustainable waste management</p>
            <a href="<?php echo $isLoggedIn ? 'user/dashboard.php' : 'register.php'; ?>" class="btn-primary">Sign Up Now - It's Free!</a>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <h4>EcoWaste</h4>
                    <p>Making waste management simple, rewarding, and sustainable for everyone.</p>
                </div>
                <div class="footer-col">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="services.php">Services</a></li>
                        <li><a href="guide.php">Guide</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Support</h4>
                    <ul>
                        <li><a href="#">Help Center</a></li>
                        <li><a href="#">FAQs</a></li>
                        <li><a href="#">Privacy Policy</a></li>
                        <li><a href="#">Terms of Service</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Contact Us</h4>
                    <ul>
                        <li>📞 +1 234 567 8900</li>
                        <li>✉️ support@ecowaste.com</li>
                        <li>📍 123 Green Street, Eco City</li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo $currentYear; ?> EcoWaste. All rights reserved. | Together for a Greener Planet</p>
            </div>
        </div>
    </footer>

    <script>
        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });
        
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
        document.querySelectorAll('.feature-card, .step-card, .waste-card, .testimonial-card, .blog-card').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(30px)';
            el.style.transition = 'all 0.6s ease';
            observer.observe(el);
        });
    </script>
</body>
</html>