<?php
// File: about.php

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database configuration (optional)
if (file_exists('config/db.php')) {
    require_once 'config/db.php';
}

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userRole = $_SESSION['user_role'] ?? null;
$userName = $_SESSION['user_name'] ?? '';

// Page variables
$pageTitle = "About Us - EcoWaste";
$currentYear = date('Y');

// Team members data
$teamMembers = [
    [
        'name' => 'John Anderson',
        'position' => 'Founder & CEO',
        'image' => 'https://randomuser.me/api/portraits/men/1.jpg',
        'linkedin' => '#',
        'twitter' => '#'
    ],
    [
        'name' => 'Sarah Johnson',
        'position' => 'Chief Operating Officer',
        'image' => 'https://randomuser.me/api/portraits/women/68.jpg',
        'linkedin' => '#',
        'twitter' => '#'
    ],
    [
        'name' => 'Michael Chen',
        'position' => 'Chief Technology Officer',
        'image' => 'https://randomuser.me/api/portraits/men/32.jpg',
        'linkedin' => '#',
        'twitter' => '#'
    ],
    [
        'name' => 'Priya Sharma',
        'position' => 'Head of Sustainability',
        'image' => 'https://randomuser.me/api/portraits/women/45.jpg',
        'linkedin' => '#',
        'twitter' => '#'
    ]
];

// Statistics data (can be fetched from database)
$stats = [
    ['number' => '10,000+', 'label' => 'Active Users'],
    ['number' => '50,000+', 'label' => 'Pickups Completed'],
    ['number' => '100+', 'label' => 'Cities Covered'],
    ['number' => '5,000+', 'label' => 'Trees Saved'],
    ['number' => '2,500+', 'label' => 'Tons Recycled'],
    ['number' => '98%', 'label' => 'Customer Satisfaction']
];

// Mission, Vision, Values data
$mvCards = [
    [
        'icon' => 'https://cdn-icons-png.flaticon.com/512/1907/1907569.png',
        'title' => 'Our Mission',
        'description' => 'To create a sustainable ecosystem where waste is seen as a resource, not a problem. We strive to make waste management simple, efficient, and rewarding for every household and business.'
    ],
    [
        'icon' => 'https://cdn-icons-png.flaticon.com/512/2970/2970673.png',
        'title' => 'Our Vision',
        'description' => 'To become the leading waste management platform that inspires and enables communities to adopt sustainable practices, reducing landfill waste and promoting circular economy principles.'
    ],
    [
        'icon' => 'https://cdn-icons-png.flaticon.com/512/2991/2991113.png',
        'title' => 'Our Values',
        'description' => 'We are committed to environmental stewardship, continuous innovation, transparent operations, and building strong community partnerships for lasting impact.'
    ]
];

// Feature items for about section
$featureItems = [
    [
        'icon' => 'https://cdn-icons-png.flaticon.com/512/1907/1907569.png',
        'title' => 'Our Mission',
        'description' => 'To make waste management easy, rewarding, and accessible for everyone.'
    ],
    [
        'icon' => 'https://cdn-icons-png.flaticon.com/512/2970/2970673.png',
        'title' => 'Our Vision',
        'description' => 'A world where waste is properly managed, recycled, and repurposed.'
    ],
    [
        'icon' => 'https://cdn-icons-png.flaticon.com/512/2838/2838895.png',
        'title' => 'Our Values',
        'description' => 'Sustainability, Innovation, Community, and Transparency.'
    ]
];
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
            background: linear-gradient(rgba(26, 92, 26, 0.85), rgba(46, 125, 50, 0.9)), url('https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?w=1200');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 80px 0;
            text-align: center;
        }

        .page-header h1 {
            font-size: 2.5rem;
            margin-bottom: 15px;
            animation: fadeInUp 0.6s ease;
        }

        .page-header p {
            font-size: 1.1rem;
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

        /* Section Header */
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

        /* About Content */
        .about-content {
            padding: 80px 0;
            background: #f8faf5;
        }

        .about-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 50px;
            align-items: center;
        }

        .about-text h2 {
            color: #1a5c1a;
            margin-bottom: 20px;
            font-size: 1.8rem;
        }

        .about-text p {
            color: #5a6e5a;
            margin-bottom: 20px;
            line-height: 1.8;
        }

        .about-features {
            margin-top: 30px;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .feature-item i {
            font-size: 1.8rem;
            color: #2e7d32;
            width: 40px;
            text-align: center;
        }

        .feature-item h4 {
            color: #1a5c1a;
            margin-bottom: 5px;
        }

        .feature-item p {
            margin-bottom: 0;
            font-size: 0.9rem;
            color: #5a6e5a;
        }

        .about-image {
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .about-image img {
            width: 100%;
            height: auto;
            transition: transform 0.3s;
        }

        .about-image:hover img {
            transform: scale(1.05);
        }

        /* Mission Vision Section */
        .mission-vision {
            padding: 80px 0;
            background: white;
        }

        .mv-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 40px;
        }

        .mv-card {
            text-align: center;
            padding: 40px 30px;
            background: #f8faf5;
            border-radius: 20px;
            transition: all 0.3s;
        }

        .mv-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }

        .mv-card img {
            width: 70px;
            height: 70px;
            margin-bottom: 20px;
        }

        .mv-card h3 {
            color: #1a5c1a;
            margin-bottom: 15px;
            font-size: 1.5rem;
        }

        .mv-card p {
            color: #5a6e5a;
        }

        /* Stats Section */
        .stats-about {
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

        /* Team Section */
        .team-section {
            padding: 80px 0;
            background: #f8faf5;
        }

        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
        }

        .team-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            text-align: center;
            transition: all 0.3s;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }

        .team-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.12);
        }

        .team-card img {
            width: 100%;
            height: 250px;
            object-fit: cover;
        }

        .team-info {
            padding: 20px;
        }

        .team-info h3 {
            color: #1a5c1a;
            margin-bottom: 5px;
        }

        .team-info p {
            color: #5a6e5a;
            margin-bottom: 15px;
        }

        .team-social {
            display: flex;
            justify-content: center;
            gap: 15px;
        }

        .team-social a {
            display: inline-block;
            transition: transform 0.3s;
        }

        .team-social a:hover {
            transform: translateY(-3px);
        }

        .team-social i {
            font-size: 1.2rem;
            opacity: 0.6;
            transition: opacity 0.3s;
        }

        .team-social i:hover {
            opacity: 1;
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
        @media (max-width: 992px) {
            .about-grid {
                grid-template-columns: 1fr;
            }
            
            .about-image {
                order: -1;
            }
        }

        @media (max-width: 768px) {
            .navbar .container {
                flex-direction: column;
                gap: 15px;
            }
            
            .nav-links {
                justify-content: center;
                padding: 0;
            }
            
            .page-header h1 {
                font-size: 1.8rem;
            }
            
            .mv-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .team-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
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
            <h1>About Us</h1>
            <p>Learn more about EcoWaste and our mission</p>
        </div>
    </section>

    <!-- About Content -->
    <section class="about-content">
        <div class="container">
            <div class="about-grid">
                <div class="about-text">
                    <h2>Our Story</h2>
                    <p>EcoWaste was founded in <?php echo date('Y'); ?> with a simple yet powerful vision: to revolutionize waste management through technology, education, and community engagement. What started as a small initiative has grown into a comprehensive waste management platform serving thousands of users across the country.</p>
                    <p>We believe that proper waste management is not just a responsibility but an opportunity to create a cleaner, greener, and more sustainable future for generations to come.</p>
                    
                    <div class="about-features">
                        <?php foreach ($featureItems as $feature): ?>
                        <div class="feature-item">
                            <i class="fas <?php echo $feature['icon'] === 'https://cdn-icons-png.flaticon.com/512/1907/1907569.png' ? 'fa-bullseye' : ($feature['icon'] === 'https://cdn-icons-png.flaticon.com/512/2970/2970673.png' ? 'fa-eye' : 'fa-heart'); ?>"></i>
                            <div>
                                <h4><?php echo htmlspecialchars($feature['title']); ?></h4>
                                <p><?php echo htmlspecialchars($feature['description']); ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="about-image">
                    <img src="https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?w=600" alt="About EcoWaste">
                </div>
            </div>
        </div>
    </section>

    <!-- Mission & Vision Section -->
    <section class="mission-vision">
        <div class="container">
            <div class="section-header">
                <h2>What Drives Us</h2>
                <p>Our core principles and goals</p>
            </div>
            <div class="mv-grid">
                <?php foreach ($mvCards as $card): ?>
                <div class="mv-card">
                    <img src="<?php echo $card['icon']; ?>" alt="<?php echo $card['title']; ?>">
                    <h3><?php echo htmlspecialchars($card['title']); ?></h3>
                    <p><?php echo htmlspecialchars($card['description']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-about">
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

    <!-- Team Section -->
    <section class="team-section">
        <div class="container">
            <div class="section-header">
                <h2>Meet Our Leadership</h2>
                <p>The passionate team behind EcoWaste</p>
            </div>
            <div class="team-grid">
                <?php foreach ($teamMembers as $member): ?>
                <div class="team-card">
                    <img src="<?php echo $member['image']; ?>" alt="<?php echo $member['name']; ?>">
                    <div class="team-info">
                        <h3><?php echo htmlspecialchars($member['name']); ?></h3>
                        <p><?php echo htmlspecialchars($member['position']); ?></p>
                        <div class="team-social">
                            <a href="<?php echo $member['linkedin']; ?>"><i class="fab fa-linkedin-in"></i></a>
                            <a href="<?php echo $member['twitter']; ?>"><i class="fab fa-twitter"></i></a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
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
                        <li><i class="fas fa-phone"></i> +1 234 567 8900</li>
                        <li><i class="fas fa-envelope"></i> support@ecowaste.com</li>
                        <li><i class="fas fa-map-marker-alt"></i> 123 Green Street, Eco City</li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo $currentYear; ?> EcoWaste. All rights reserved. | Together for a Greener Planet</p>
            </div>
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
        document.querySelectorAll('.mv-card, .stat-card, .team-card, .feature-item').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(30px)';
            el.style.transition = 'all 0.6s ease';
            observer.observe(el);
        });
    </script>
</body>
</html>