<?php
// index.php - User Homepage
session_start();

// Database connection
$conn = new mysqli('localhost', 'root', '', 'ecowaste_db');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get statistics for display
$stats_sql = "SELECT 
                (SELECT COUNT(*) FROM users) as total_users,
                (SELECT COUNT(*) FROM pickups WHERE status = 'completed') as total_pickups,
                (SELECT COALESCE(SUM(quantity), 0) FROM pickups WHERE status = 'completed') as waste_recycled,
                (SELECT COALESCE(SUM(points_earned), 0) FROM pickups WHERE status = 'completed') as total_points
              FROM DUAL";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

// Get recent pickups for display (last 5)
$recent_pickups_sql = "SELECT p.*, u.name as user_name 
                        FROM pickups p
                        JOIN users u ON p.user_id = u.id
                        WHERE p.status = 'completed'
                        ORDER BY p.created_at DESC 
                        LIMIT 5";
$recent_pickups_result = $conn->query($recent_pickups_sql);
$recent_pickups = $recent_pickups_result->fetch_all(MYSQLI_ASSOC);

// Get waste type distribution
$waste_distribution_sql = "SELECT 
                            waste_type, 
                            COUNT(*) as count 
                            FROM pickups 
                            WHERE status = 'completed' 
                            GROUP BY waste_type";
$waste_distribution_result = $conn->query($waste_distribution_sql);
$waste_distribution = $waste_distribution_result->fetch_all(MYSQLI_ASSOC);

$conn->close();

// Check if user is logged in for navbar display
$is_logged_in = isset($_SESSION['user_id']);
$user_role = $_SESSION['user_role'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EcoWaste - Smart Waste Management</title>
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

        .nav-links {
            display: flex;
            list-style: none;
            gap: 25px;
            flex-wrap: wrap;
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

        .btn-login, .btn-register, .btn-dashboard {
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

        .btn-register, .btn-dashboard {
            background: #ffd700;
            color: #1a5c1a !important;
            border: 2px solid #ffd700;
        }

        .btn-register:hover, .btn-dashboard:hover {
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
            color: #d4a000;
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

        /* Partner Section */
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
            height: 50px;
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
                <?php if ($is_logged_in): ?>
                    <?php if ($user_role == 'admin'): ?>
                        <li><a href="admin/dashboard.php" class="btn-dashboard">Dashboard</a></li>
                    <?php else: ?>
                        <li><a href="user/dashboard.php" class="btn-dashboard">Dashboard</a></li>
                    <?php endif; ?>
                    <li><a href="logout.php" class="btn-login">Logout</a></li>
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
                    <?php if ($is_logged_in): ?>
                        <a href="<?php echo $user_role == 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php'; ?>" class="btn-primary">Go to Dashboard</a>
                    <?php else: ?>
                        <a href="register.php" class="btn-primary">Get Started</a>
                    <?php endif; ?>
                    <a href="services.php" class="btn-secondary">Learn More</a>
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
                <div class="feature-card">
                    <img src="https://cdn-icons-png.flaticon.com/512/2948/2948036.png" alt="Easy Pickup">
                    <h3>Easy Pickup</h3>
                    <p>Schedule waste pickup from your doorstep with just a few clicks.</p>
                </div>
                <div class="feature-card">
                    <img src="https://cdn-icons-png.flaticon.com/512/2838/2838895.png" alt="Earn Rewards">
                    <h3>Earn Rewards</h3>
                    <p>Get points for proper waste segregation and redeem exciting rewards.</p>
                </div>
                <div class="feature-card">
                    <img src="https://cdn-icons-png.flaticon.com/512/2991/2991113.png" alt="Track Impact">
                    <h3>Track Impact</h3>
                    <p>Monitor your environmental contribution with detailed reports.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-card">
                    <h3><?php echo number_format($stats['total_users']); ?>+</h3>
                    <p>Active Users</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo number_format($stats['total_pickups']); ?>+</h3>
                    <p>Pickups Completed</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo number_format($stats['waste_recycled']); ?>+</h3>
                    <p>kg Recycled</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo number_format($stats['total_points']); ?>+</h3>
                    <p>Points Awarded</p>
                </div>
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
                <div class="step-card">
                    <div class="step-number">1</div>
                    <img src="https://cdn-icons-png.flaticon.com/512/1907/1907569.png" alt="Register">
                    <h3>Register</h3>
                    <p>Create your free account in minutes</p>
                </div>
                <div class="step-card">
                    <div class="step-number">2</div>
                    <img src="https://cdn-icons-png.flaticon.com/512/3050/3050235.png" alt="Schedule">
                    <h3>Schedule Pickup</h3>
                    <p>Choose date and waste type for collection</p>
                </div>
                <div class="step-card">
                    <div class="step-number">3</div>
                    <img src="https://cdn-icons-png.flaticon.com/512/891/891399.png" alt="Collection">
                    <h3>Waste Collection</h3>
                    <p>Our team collects from your doorstep</p>
                </div>
                <div class="step-card">
                    <div class="step-number">4</div>
                    <img src="https://cdn-icons-png.flaticon.com/512/3179/3179586.png" alt="Rewards">
                    <h3>Earn Rewards</h3>
                    <p>Get points and redeem exciting offers</p>
                </div>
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
                <div class="waste-card">
                    <img src="https://images.unsplash.com/photo-1605600659873-d8085a29fca7?w=400" alt="Wet Waste">
                    <div class="waste-info">
                        <h3>Wet Waste</h3>
                        <p>Kitchen waste, food scraps, vegetable peels - perfect for composting</p>
                    </div>
                </div>
                <div class="waste-card">
                    <img src="https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?w=400" alt="Dry Waste">
                    <div class="waste-info">
                        <h3>Dry Waste</h3>
                        <p>Plastic, paper, glass, metal - recyclable materials</p>
                    </div>
                </div>
                <div class="waste-card">
                    <img src="https://images.unsplash.com/photo-1587831990711-23ca6441447b?w=400" alt="E-Waste">
                    <div class="waste-info">
                        <h3>E-Waste</h3>
                        <p>Electronics, batteries, chargers - responsible disposal</p>
                    </div>
                </div>
                <div class="waste-card">
                    <img src="https://images.unsplash.com/photo-1581091226033-d5c48150dbaa?w=400" alt="Hazardous">
                    <div class="waste-info">
                        <h3>Hazardous Waste</h3>
                        <p>Chemicals, paints, medical waste - special handling</p>
                    </div>
                </div>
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
                <div class="testimonial-card">
                    <img src="https://randomuser.me/api/portraits/women/68.jpg" alt="User">
                    <p>"EcoWaste has transformed how we manage waste at home. The pickup service is punctual and the rewards system is great!"</p>
                    <h4>- Sarah Johnson</h4>
                </div>
                <div class="testimonial-card">
                    <img src="https://randomuser.me/api/portraits/men/32.jpg" alt="User">
                    <p>"Professional service and excellent customer support. The segregation guide helped us understand proper waste disposal."</p>
                    <h4>- Michael Chen</h4>
                </div>
                <div class="testimonial-card">
                    <img src="https://randomuser.me/api/portraits/women/45.jpg" alt="User">
                    <p>"I love earning points for doing something good for the environment. Highly recommended for every household!"</p>
                    <h4>- Priya Sharma</h4>
                </div>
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
                <div class="blog-card">
                    <img src="https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?w=400" alt="Recycling Tips">
                    <div class="blog-content">
                        <span class="blog-date">March 15, 2024</span>
                        <h3>10 Easy Recycling Tips for Home</h3>
                        <p>Learn how to maximize recycling at home with these simple tips that make a big difference.</p>
                        <a href="#" class="read-more">Read More →</a>
                    </div>
                </div>
                <div class="blog-card">
                    <img src="https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?w=400" alt="Composting">
                    <div class="blog-content">
                        <span class="blog-date">March 10, 2024</span>
                        <h3>Beginner's Guide to Composting</h3>
                        <p>Turn your kitchen waste into nutrient-rich compost for your garden.</p>
                        <a href="#" class="read-more">Read More →</a>
                    </div>
                </div>
                <div class="blog-card">
                    <img src="https://images.unsplash.com/photo-1587831990711-23ca6441447b?w=400" alt="E-Waste">
                    <div class="blog-content">
                        <span class="blog-date">March 5, 2024</span>
                        <h3>Why Proper E-Waste Disposal Matters</h3>
                        <p>Understanding the importance of responsible electronic waste management.</p>
                        <a href="#" class="read-more">Read More →</a>
                    </div>
                </div>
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
                <img src="https://upload.wikimedia.org/wikipedia/commons/2/2f/Google_2015_logo.svg" alt="Google">
                <img src="https://upload.wikimedia.org/wikipedia/commons/4/44/Microsoft_logo.svg" alt="Microsoft">
                <img src="https://upload.wikimedia.org/wikipedia/commons/a/a9/Amazon_logo.svg" alt="Amazon">
                <img src="https://upload.wikimedia.org/wikipedia/commons/5/51/IBM_logo.svg" alt="IBM">
                <img src="https://upload.wikimedia.org/wikipedia/commons/6/6c/Patagonia_Logo.svg" alt="Patagonia">
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container">
            <h2>Ready to Make a Difference?</h2>
            <p>Join EcoWaste today and start your journey towards sustainable waste management</p>
            <?php if ($is_logged_in): ?>
                <a href="<?php echo $user_role == 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php'; ?>" class="btn-primary">Go to Dashboard</a>
            <?php else: ?>
                <a href="register.php" class="btn-primary">Sign Up Now - It's Free!</a>
            <?php endif; ?>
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
                <p>&copy; 2024 EcoWaste. All rights reserved. | Together for a Greener Planet</p>
            </div>
        </div>
    </footer>
</body>
</html>