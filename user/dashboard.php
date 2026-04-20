<?php
// dashboard.php - User Dashboard Page
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Database connection
$conn = new mysqli('localhost', 'root', '', 'ecowaste_db');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'];

// Get user data
$user_sql = "SELECT name, points FROM users WHERE id = ?";
$user_stmt = $conn->prepare($user_sql);
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

// Get dashboard stats
$stats_sql = "SELECT 
                COUNT(*) as total_pickups,
                COALESCE(SUM(quantity), 0) as total_waste,
                COALESCE(SUM(points_earned), 0) as total_points
              FROM pickups 
              WHERE user_id = ? AND status = 'completed'";
$stats_stmt = $conn->prepare($stats_sql);
$stats_stmt->bind_param("i", $user_id);
$stats_stmt->execute();
$stats_result = $stats_stmt->get_result();
$stats = $stats_result->fetch_assoc();

// Calculate CO2 saved (approx 0.5kg CO2 per kg of waste recycled)
$co2_saved = round($stats['total_waste'] * 0.5);

// Get recent pickups
$pickups_sql = "SELECT waste_type, quantity, pickup_date, status, points_earned 
                FROM pickups 
                WHERE user_id = ? 
                ORDER BY pickup_date DESC 
                LIMIT 5";
$pickups_stmt = $conn->prepare($pickups_sql);
$pickups_stmt->bind_param("i", $user_id);
$pickups_stmt->execute();
$pickups_result = $pickups_stmt->get_result();
$recent_pickups = $pickups_result->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - EcoWaste</title>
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
            background: #f8faf5;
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

        /* Dashboard Header */
        .dashboard-header {
            background: linear-gradient(rgba(26, 92, 26, 0.85), rgba(46, 125, 50, 0.9)), url('https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?w=1200');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 60px 0;
            text-align: center;
        }

        .dashboard-header h1 {
            font-size: 2.5rem;
            margin-bottom: 15px;
            animation: fadeInUp 0.6s ease;
        }

        .dashboard-header p {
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

        /* Stats Section */
        .dashboard-stats {
            padding: 50px 0 30px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 25px;
        }

        .stat-card {
            background: white;
            padding: 30px 20px;
            text-align: center;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.12);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #ffd700, #ffed4a);
        }

        .stat-icon {
            margin-bottom: 15px;
        }

        .stat-icon img {
            width: 50px;
            height: 50px;
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: bold;
            color: #1a5c1a;
            margin-bottom: 8px;
        }

        .stat-label {
            color: #5a6e5a;
            font-size: 0.9rem;
        }

        /* Quick Actions Section */
        .quick-actions {
            padding: 40px 0;
        }

        .quick-actions h2 {
            text-align: center;
            font-size: 1.8rem;
            color: #1a5c1a;
            margin-bottom: 35px;
            position: relative;
        }

        .quick-actions h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #ffd700;
        }

        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
        }

        .action-card {
            background: white;
            padding: 30px 20px;
            text-align: center;
            text-decoration: none;
            color: #2d3e2d;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
            transition: all 0.3s;
            display: block;
        }

        .action-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 25px 40px rgba(0,0,0,0.15);
        }

        .action-icon img {
            width: 60px;
            height: 60px;
            margin-bottom: 15px;
        }

        .action-card h3 {
            color: #1a5c1a;
            margin-bottom: 10px;
            font-size: 1.2rem;
        }

        .action-card p {
            color: #5a6e5a;
            font-size: 0.9rem;
        }

        /* Recent Activity Section */
        .recent-activity {
            padding: 40px 0 60px;
        }

        .recent-activity h2 {
            text-align: center;
            font-size: 1.8rem;
            color: #1a5c1a;
            margin-bottom: 35px;
            position: relative;
        }

        .recent-activity h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #ffd700;
        }

        .activity-table {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #1a5c1a;
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #e0e8e0;
            color: #3a5a3a;
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr:hover td {
            background: #f8faf5;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .empty-state {
            text-align: center;
            padding: 50px;
            color: #5a6e5a;
        }

        .empty-state img {
            width: 80px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        /* Footer */
        footer {
            background: #1a2e1a;
            color: #c8e6c9;
            padding: 30px 0 20px;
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
            }
            
            .dashboard-header h1 {
                font-size: 1.8rem;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .action-grid {
                grid-template-columns: 1fr;
            }
            
            table, thead, tbody, th, td, tr {
                display: block;
            }
            
            thead {
                display: none;
            }
            
            tr {
                margin-bottom: 15px;
                border: 1px solid #e0e8e0;
                border-radius: 10px;
                padding: 10px;
            }
            
            td {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 8px 15px;
                border-bottom: 1px solid #e0e8e0;
            }
            
            td:before {
                content: attr(data-label);
                font-weight: bold;
                color: #1a5c1a;
            }
            
            td:last-child {
                border-bottom: none;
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
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="segregation.php">Segregation Guide</a></li>
                <li><a href="pickup.php">Schedule Pickup</a></li>
                <li><a href="issues.php">Report Issues</a></li>
                <li><a href="rewards.php">Rewards</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>

    <!-- Dashboard Header -->
    <section class="dashboard-header">
        <div class="container">
            <h1>Welcome back, <span id="userName"><?php echo htmlspecialchars(explode(' ', $user['name'])[0]); ?></span>!</h1>
            <p>Track your waste management activities and earn rewards</p>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="dashboard-stats">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <img src="https://cdn-icons-png.flaticon.com/512/891/891399.png" alt="Pickups">
                    </div>
                    <div class="stat-value" id="totalPickups"><?php echo $stats['total_pickups']; ?></div>
                    <div class="stat-label">Total Pickups</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <img src="https://cdn-icons-png.flaticon.com/512/2838/2838895.png" alt="Points">
                    </div>
                    <div class="stat-value" id="totalPoints"><?php echo number_format($user['points']); ?></div>
                    <div class="stat-label">Eco Points</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <img src="https://cdn-icons-png.flaticon.com/512/2454/2454226.png" alt="Recycled">
                    </div>
                    <div class="stat-value" id="wasteRecycled"><?php echo round($stats['total_waste']); ?></div>
                    <div class="stat-label">kg Recycled</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <img src="https://cdn-icons-png.flaticon.com/512/2970/2970673.png" alt="CO2 Saved">
                    </div>
                    <div class="stat-value" id="carbonSaved"><?php echo $co2_saved; ?></div>
                    <div class="stat-label">kg CO₂ Saved</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Quick Actions Section -->
    <section class="quick-actions">
        <div class="container">
            <h2>Quick Actions</h2>
            <div class="action-grid">
                <a href="pickup.php" class="action-card">
                    <div class="action-icon">
                        <img src="https://cdn-icons-png.flaticon.com/512/2948/2948036.png" alt="Schedule Pickup">
                    </div>
                    <h3>Schedule Pickup</h3>
                    <p>Request waste collection</p>
                </a>
                <a href="issues.php" class="action-card">
                    <div class="action-icon">
                        <img src="https://cdn-icons-png.flaticon.com/512/2584/2584618.png" alt="Report Issue">
                    </div>
                    <h3>Report Issue</h3>
                    <p>Report a problem</p>
                </a>
                <a href="rewards.php" class="action-card">
                    <div class="action-icon">
                        <img src="https://cdn-icons-png.flaticon.com/512/2972/2972633.png" alt="View Rewards">
                    </div>
                    <h3>View Rewards</h3>
                    <p>Check your points</p>
                </a>
                <a href="segregation.php" class="action-card">
                    <div class="action-icon">
                        <img src="https://cdn-icons-png.flaticon.com/512/2454/2454226.png" alt="Segregation Guide">
                    </div>
                    <h3>Segregation Guide</h3>
                    <p>Learn proper sorting</p>
                </a>
            </div>
        </div>
    </section>

    <!-- Recent Activity Section -->
    <section class="recent-activity">
        <div class="container">
            <h2>Recent Pickups</h2>
            <div class="activity-table">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Waste Type</th>
                            <th>Quantity</th>
                            <th>Status</th>
                            <th>Points</th>
                        </tr>
                    </thead>
                    <tbody id="pickupHistory">
                        <?php if (empty($recent_pickups)): ?>
                            <tr>
                                <td colspan="5" style="text-align: center;">No pickups yet</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recent_pickups as $pickup): ?>
                                <tr>
                                    <td data-label="Date"><?php echo date('M d, Y', strtotime($pickup['pickup_date'])); ?></td>
                                    <td data-label="Waste Type"><?php echo ucfirst($pickup['waste_type']); ?> Waste</td>
                                    <td data-label="Quantity"><?php echo $pickup['quantity']; ?> kg</td>
                                    <td data-label="Status">
                                        <span class="status-badge status-<?php echo $pickup['status']; ?>">
                                            <?php echo ucfirst($pickup['status']); ?>
                                        </span>
                                    </td>
                                    <td data-label="Points">
                                        <?php echo $pickup['status'] == 'completed' ? '+' . $pickup['points_earned'] : '-'; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; 2024 EcoWaste. All rights reserved. | Together for a Greener Planet</p>
        </div>
    </footer>

    <script>
        // Animate stats on load
        function animateValue(element, start, end, duration) {
            const range = end - start;
            const increment = range / (duration / 16);
            let current = start;
            
            const timer = setInterval(() => {
                current += increment;
                if (current >= end) {
                    current = end;
                    clearInterval(timer);
                }
                element.textContent = Math.floor(current).toLocaleString();
            }, 16);
        }
        
        // Start animations when page loads
        window.addEventListener('DOMContentLoaded', () => {
            const pointsElement = document.getElementById('totalPoints');
            const recycledElement = document.getElementById('wasteRecycled');
            const carbonElement = document.getElementById('carbonSaved');
            const pickupsElement = document.getElementById('totalPickups');
            
            const pointsValue = parseInt(pointsElement.textContent.replace(/[^0-9]/g, '')) || 0;
            const recycledValue = parseInt(recycledElement.textContent) || 0;
            const carbonValue = parseInt(carbonElement.textContent) || 0;
            const pickupsValue = parseInt(pickupsElement.textContent) || 0;
            
            pointsElement.textContent = '0';
            recycledElement.textContent = '0';
            carbonElement.textContent = '0';
            pickupsElement.textContent = '0';
            
            animateValue(pointsElement, 0, pointsValue, 1500);
            animateValue(recycledElement, 0, recycledValue, 1500);
            animateValue(carbonElement, 0, carbonValue, 1500);
            animateValue(pickupsElement, 0, pickupsValue, 1500);
        });
    </script>
</body>
</html>