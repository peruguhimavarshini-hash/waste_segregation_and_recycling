<?php
// File: services.php

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database configuration (if exists, otherwise use fallback)
if (file_exists('config/db.php')) {
    require_once 'config/db.php';
}

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userRole = $_SESSION['user_role'] ?? null;
$userName = $_SESSION['user_name'] ?? '';

// Page variables
$pageTitle = "Services - EcoWaste";
$currentYear = date('Y');

// Service data (can be moved to database)
$services = [
    [
        'icon' => 'https://cdn-icons-png.flaticon.com/512/2440/2440441.png',
        'title' => 'Home Waste Collection',
        'description' => 'Regular pickup of household waste including wet, dry, and recyclable materials. Our team ensures timely and efficient collection from your doorstep.',
        'features' => ['Weekly Pickup', 'Segregated Collection', 'Doorstep Service'],
        'link' => 'schedule_pickup.php'
    ],
    [
        'icon' => 'https://cdn-icons-png.flaticon.com/512/3106/3106787.png',
        'title' => 'Commercial Waste Management',
        'description' => 'Customized solutions for businesses, offices, and commercial establishments. We handle large volumes with professional efficiency.',
        'features' => ['Custom Schedules', 'Bulk Collection', 'Compliance Reporting'],
        'link' => 'contact.php'
    ],
    [
        'icon' => 'https://cdn-icons-png.flaticon.com/512/2265/2265620.png',
        'title' => 'E-Waste Recycling',
        'description' => 'Safe and responsible disposal of electronic waste. We ensure data destruction and environmentally friendly recycling of all e-waste.',
        'features' => ['Data Destruction', 'Certified Recycling', 'Free Pickup'],
        'link' => 'about.php'
    ],
    [
        'icon' => 'https://cdn-icons-png.flaticon.com/512/3037/3037574.png',
        'title' => 'Composting Services',
        'description' => 'Convert organic waste into nutrient-rich compost. Perfect for gardens, farms, and landscaping needs.',
        'features' => ['Organic Processing', 'Compost Return', 'Zero Waste Option'],
        'link' => 'services.php'
    ]
];

// Pricing plans
$pricingPlans = [
    [
        'name' => 'Basic',
        'price' => 'Free',
        'period' => '/month',
        'features' => [
            '✓ 2 Pickups per month',
            '✓ Wet & Dry Waste',
            '✓ Basic Support',
            '✗ E-Waste Collection',
            '✗ Priority Support'
        ],
        'featured' => false,
        'badge' => null,
        'link' => 'register.php'
    ],
    [
        'name' => 'Pro',
        'price' => '$19',
        'period' => '/month',
        'features' => [
            '✓ Unlimited Pickups',
            '✓ All Waste Types',
            '✓ Priority Support',
            '✓ E-Waste Collection',
            '✓ Rewards Points'
        ],
        'featured' => true,
        'badge' => 'Most Popular',
        'link' => 'register.php'
    ],
    [
        'name' => 'Enterprise',
        'price' => 'Custom',
        'period' => '/month',
        'features' => [
            '✓ Custom Solutions',
            '✓ Dedicated Manager',
            '✓ 24/7 Support',
            '✓ Analytics Dashboard',
            '✓ API Access'
        ],
        'featured' => false,
        'badge' => null,
        'link' => 'contact.php'
    ]
];

// Benefits data
$benefits = [
    [
        'icon' => 'https://cdn-icons-png.flaticon.com/512/1907/1907569.png',
        'title' => 'Eco-Friendly',
        'description' => '100% environmentally responsible waste processing'
    ],
    [
        'icon' => 'https://cdn-icons-png.flaticon.com/512/3106/3106795.png',
        'title' => 'Professional Team',
        'description' => 'Trained and certified waste management experts'
    ],
    [
        'icon' => 'https://cdn-icons-png.flaticon.com/512/2454/2454249.png',
        'title' => '24/7 Support',
        'description' => 'Round-the-clock customer service assistance'
    ],
    [
        'icon' => 'https://cdn-icons-png.flaticon.com/512/4209/4209660.png',
        'title' => 'Affordable Rates',
        'description' => 'Competitive pricing with no hidden fees'
    ]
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
            padding: 5px 0;
        }

        .nav-links a:hover {
            color: #c8e6c9;
            transform: translateY(-2px);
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

        /* Services Section */
        .services-list {
            padding: 80px 0;
            background: #f8faf5;
        }

        .service-item {
            display: flex;
            gap: 30px;
            padding: 35px;
            margin-bottom: 30px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: all 0.3s;
            align-items: center;
        }

        .service-item:hover {
            transform: translateX(10px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }

        .service-icon {
            flex-shrink: 0;
        }

        .service-icon img {
            width: 70px;
            height: 70px;
        }

        .service-details {
            flex: 1;
        }

        .service-details h3 {
            color: #1a5c1a;
            margin-bottom: 12px;
            font-size: 1.5rem;
        }

        .service-details p {
            color: #5a6e5a;
            margin-bottom: 15px;
        }

        .service-features {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            margin-top: 15px;
        }

        .feature-tag {
            background: #e8f5e9;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            color: #2e7d32;
        }

        .btn-service {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 25px;
            background: transparent;
            border: 2px solid #2e7d32;
            color: #2e7d32;
            border-radius: 50px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s;
        }

        .btn-service:hover {
            background: #2e7d32;
            color: white;
        }

        /* Pricing Section */
        .pricing-section {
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

        .pricing-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
        }

        .pricing-card {
            background: #f8faf5;
            padding: 40px 30px;
            border-radius: 20px;
            text-align: center;
            transition: all 0.3s;
            position: relative;
        }

        .pricing-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }

        .pricing-card.featured {
            background: linear-gradient(135deg, #2e7d32, #1a5c1a);
            color: white;
        }

        .pricing-card.featured h3,
        .pricing-card.featured .price,
        .pricing-card.featured .price span,
        .pricing-card.featured ul li {
            color: white;
        }

        .pricing-card.featured .btn-pricing {
            background: #ffd700;
            color: #1a5c1a;
            border-color: #ffd700;
        }

        .popular-badge {
            position: absolute;
            top: -12px;
            left: 50%;
            transform: translateX(-50%);
            background: #ffd700;
            color: #1a5c1a;
            padding: 5px 20px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: bold;
        }

        .pricing-card h3 {
            font-size: 1.5rem;
            margin-bottom: 20px;
        }

        .price {
            font-size: 3rem;
            font-weight: bold;
            margin-bottom: 20px;
        }

        .price span {
            font-size: 1rem;
            font-weight: normal;
            color: #5a6e5a;
        }

        .pricing-card ul {
            list-style: none;
            margin: 25px 0;
            padding: 0;
        }

        .pricing-card ul li {
            padding: 8px 0;
            color: #5a6e5a;
        }

        .btn-pricing {
            display: inline-block;
            padding: 12px 30px;
            background: transparent;
            border: 2px solid #2e7d32;
            color: #2e7d32;
            border-radius: 50px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s;
            cursor: pointer;
        }

        .btn-pricing:hover {
            background: #2e7d32;
            color: white;
        }

        .pricing-card.featured .btn-pricing:hover {
            background: #ffc107;
            border-color: #ffc107;
        }

        /* Why Choose Us Section */
        .why-choose-us {
            padding: 80px 0;
            background: #f0f4ec;
        }

        .benefits-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
        }

        .benefit-card {
            text-align: center;
            padding: 30px;
            background: white;
            border-radius: 15px;
            transition: all 0.3s;
        }

        .benefit-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .benefit-card img {
            width: 60px;
            height: 60px;
            margin-bottom: 20px;
        }

        .benefit-card h3 {
            color: #1a5c1a;
            margin-bottom: 12px;
        }

        .benefit-card p {
            color: #5a6e5a;
        }

        /* CTA Section */
        .cta-section {
            padding: 60px 0;
            background: linear-gradient(135deg, #1a5c1a, #2e7d32);
            color: white;
            text-align: center;
        }

        .cta-section h2 {
            font-size: 2rem;
            margin-bottom: 20px;
        }

        .cta-section p {
            font-size: 1.1rem;
            margin-bottom: 30px;
            opacity: 0.9;
        }

        .btn-cta {
            display: inline-block;
            padding: 15px 40px;
            background: #ffd700;
            color: #1a5c1a;
            text-decoration: none;
            border-radius: 50px;
            font-weight: bold;
            font-size: 1.1rem;
            transition: all 0.3s;
        }

        .btn-cta:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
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
            
            .page-header h1 {
                font-size: 2rem;
            }
            
            .service-item {
                flex-direction: column;
                text-align: center;
            }
            
            .service-features {
                justify-content: center;
            }
            
            .pricing-grid {
                grid-template-columns: 1fr;
            }
            
            .benefits-grid {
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
                    <li><a href="login.php">Login</a></li>
                    <li><a href="register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>Our Services</h1>
            <p>Comprehensive waste management solutions for homes and businesses</p>
        </div>
    </section>

    <!-- Services List Section -->
    <section class="services-list">
        <div class="container">
            <?php foreach ($services as $service): ?>
            <div class="service-item">
                <div class="service-icon">
                    <img src="<?php echo $service['icon']; ?>" alt="<?php echo htmlspecialchars($service['title']); ?>">
                </div>
                <div class="service-details">
                    <h3><?php echo htmlspecialchars($service['title']); ?></h3>
                    <p><?php echo htmlspecialchars($service['description']); ?></p>
                    <div class="service-features">
                        <?php foreach ($service['features'] as $feature): ?>
                        <span class="feature-tag"><?php echo htmlspecialchars($feature); ?></span>
                        <?php endforeach; ?>
                    </div>
                    <a href="<?php echo $service['link']; ?>" class="btn-service">Learn More →</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Pricing Section -->
    <section class="pricing-section">
        <div class="container">
            <div class="section-header">
                <h2>Simple, Transparent Pricing</h2>
                <p>Choose the plan that works best for you</p>
            </div>
            <div class="pricing-grid">
                <?php foreach ($pricingPlans as $plan): ?>
                <div class="pricing-card <?php echo $plan['featured'] ? 'featured' : ''; ?>">
                    <?php if ($plan['badge']): ?>
                    <div class="popular-badge"><?php echo $plan['badge']; ?></div>
                    <?php endif; ?>
                    <h3><?php echo $plan['name']; ?></h3>
                    <div class="price"><?php echo $plan['price']; ?><span><?php echo $plan['period']; ?></span></div>
                    <ul>
                        <?php foreach ($plan['features'] as $feature): ?>
                        <li><?php echo htmlspecialchars($feature); ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <a href="<?php echo $plan['link']; ?>" class="btn-pricing"><?php echo $plan['button_text']; ?></a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Why Choose Us Section -->
    <section class="why-choose-us">
        <div class="container">
            <div class="section-header">
                <h2>Why Choose EcoWaste?</h2>
                <p>What makes us different from the rest</p>
            </div>
            <div class="benefits-grid">
                <?php foreach ($benefits as $benefit): ?>
                <div class="benefit-card">
                    <img src="<?php echo $benefit['icon']; ?>" alt="<?php echo $benefit['title']; ?>">
                    <h3><?php echo htmlspecialchars($benefit['title']); ?></h3>
                    <p><?php echo htmlspecialchars($benefit['description']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Call to Action Section -->
    <section class="cta-section">
        <div class="container">
            <h2>Ready to Start Your Green Journey?</h2>
            <p>Join thousands of satisfied customers who are making a difference with EcoWaste</p>
            <a href="register.php" class="btn-cta">Sign Up Today →</a>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; <?php echo $currentYear; ?> EcoWaste. All rights reserved. | Together for a Greener Planet</p>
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
        
        // Observe service items
        document.querySelectorAll('.service-item, .pricing-card, .benefit-card').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(30px)';
            el.style.transition = 'all 0.6s ease';
            observer.observe(el);
        });
    </script>
</body>
</html>