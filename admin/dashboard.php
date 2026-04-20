<?php
// admin/dashboard.php - Admin Dashboard Page
session_start();

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// Database connection
$conn = new mysqli('localhost', 'root', '', 'ecowaste_db');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get admin statistics
$stats_sql = "SELECT 
                (SELECT COUNT(*) FROM users) as total_users,
                (SELECT COUNT(*) FROM pickups WHERE status = 'pending') as pending_pickups,
                (SELECT COUNT(*) FROM issues WHERE status = 'open') as open_issues,
                (SELECT COALESCE(SUM(points_earned), 0) FROM pickups WHERE status = 'completed') as total_points
              FROM DUAL";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

// Get recent pickups (last 5)
$recent_pickups_sql = "SELECT p.*, u.name as user_name 
                        FROM pickups p
                        JOIN users u ON p.user_id = u.id
                        ORDER BY p.created_at DESC 
                        LIMIT 5";
$recent_pickups_result = $conn->query($recent_pickups_sql);
$recent_pickups = $recent_pickups_result->fetch_all(MYSQLI_ASSOC);

// Get recent issues (last 5)
$recent_issues_sql = "SELECT i.*, u.name as user_name 
                       FROM issues i
                       JOIN users u ON i.user_id = u.id
                       ORDER BY i.created_at DESC 
                       LIMIT 5";
$recent_issues_result = $conn->query($recent_issues_sql);
$recent_issues = $recent_issues_result->fetch_all(MYSQLI_ASSOC);

$conn->close();

// Time slot display mapping
$time_slots = [
    'morning' => 'Morning (9AM-12PM)',
    'afternoon' => 'Afternoon (12PM-3PM)',
    'evening' => 'Evening (3PM-6PM)'
];

// Issue type names
$issue_names = [
    'missed' => 'Missed Pickup',
    'wrong' => 'Wrong Collection',
    'damage' => 'Damaged Bin',
    'staff' => 'Staff Behavior',
    'other' => 'Other Issue'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - EcoWaste</title>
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
            max-width: 1400px;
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

        /* Admin Stats */
        .admin-stats {
            padding: 50px 0;
            background: #f8faf5;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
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
            background: linear-gradient(90deg, #ffd700, #4caf50);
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
            font-weight: 500;
        }

        /* Admin Actions */
        .admin-actions {
            padding: 60px 0;
            background: white;
        }

        .admin-actions h2 {
            text-align: center;
            font-size: 1.8rem;
            color: #1a5c1a;
            margin-bottom: 35px;
            position: relative;
        }

        .admin-actions h2:after {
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
            background: #f8faf5;
            padding: 35px 25px;
            text-align: center;
            text-decoration: none;
            color: #2d3e2d;
            border-radius: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: all 0.3s;
            display: block;
            border: 1px solid #e0e8e0;
        }

        .action-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 35px rgba(0,0,0,0.1);
            border-color: #2e7d32;
        }

        .action-icon {
            margin-bottom: 20px;
        }

        .action-icon img {
            width: 60px;
            height: 60px;
            transition: transform 0.3s;
        }

        .action-card:hover .action-icon img {
            transform: scale(1.1);
        }

        .action-card h3 {
            color: #1a5c1a;
            margin-bottom: 10px;
            font-size: 1.2rem;
        }

        .action-card p {
            color: #5a6e5a;
            font-size: 0.85rem;
        }

        /* Recent Data Section */
        .recent-data {
            padding: 60px 0;
            background: #f8faf5;
        }

        .recent-data h2 {
            font-size: 1.5rem;
            color: #1a5c1a;
            margin: 30px 0 20px;
            position: relative;
            display: inline-block;
        }

        .recent-data h2:first-of-type {
            margin-top: 0;
        }

        .recent-data h2:after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 0;
            width: 50px;
            height: 3px;
            background: #ffd700;
        }

        /* Pickup Card */
        .pickup-card, .issue-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: all 0.3s;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            border-left: 4px solid transparent;
        }

        .pickup-card:hover, .issue-card:hover {
            transform: translateX(5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .pickup-card.pending { border-left-color: #ffc107; }
        .pickup-card.assigned { border-left-color: #17a2b8; }
        .pickup-card.completed { border-left-color: #28a745; }
        .issue-card.open { border-left-color: #dc3545; }
        .issue-card.in-progress { border-left-color: #ffc107; }
        .issue-card.resolved { border-left-color: #28a745; }

        .pickup-info, .issue-info {
            flex: 1;
        }

        .pickup-info h4, .issue-info h4 {
            color: #1a5c1a;
            margin-bottom: 8px;
            font-size: 1rem;
        }

        .pickup-info p, .issue-info p {
            color: #5a6e5a;
            font-size: 0.85rem;
            margin: 4px 0;
        }

        .info-meta {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 8px;
        }

        .info-meta span {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.75rem;
            color: #8a9e8a;
        }

        .info-meta img {
            width: 14px;
            height: 14px;
            opacity: 0.6;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: bold;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-assigned {
            background: #cce5ff;
            color: #004085;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-open {
            background: #f8d7da;
            color: #721c24;
        }

        .status-in-progress {
            background: #cce5ff;
            color: #004085;
        }

        .status-resolved {
            background: #d4edda;
            color: #155724;
        }

        .pickup-actions, .issue-actions {
            display: flex;
            gap: 10px;
        }

        .btn-assign, .btn-complete, .btn-resolve, .btn-view {
            padding: 8px 16px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .btn-assign {
            background: #2196f3;
            color: white;
        }

        .btn-assign:hover {
            background: #0b7dda;
            transform: translateY(-2px);
        }

        .btn-complete, .btn-resolve {
            background: #4caf50;
            color: white;
        }

        .btn-complete:hover, .btn-resolve:hover {
            background: #3d8b40;
            transform: translateY(-2px);
        }

        .btn-view {
            background: #17a2b8;
            color: white;
        }

        .btn-view:hover {
            background: #138496;
            transform: translateY(-2px);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 50px;
            background: white;
            border-radius: 15px;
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
            margin-top: 60px;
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
            
            .pickup-card, .issue-card {
                flex-direction: column;
                text-align: center;
            }
            
            .pickup-actions, .issue-actions {
                justify-content: center;
            }
            
            .info-meta {
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .stat-value {
                font-size: 1.8rem;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="logo">
                <img src="https://cdn-icons-png.flaticon.com/512/2942/2942700.png" alt="EcoWaste Logo">
                <span>EcoWaste Admin</span>
            </div>
            <ul class="nav-links">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="pickups.php">Pickup Requests</a></li>
                <li><a href="issues.php">Reported Issues</a></li>
                <li><a href="users.php">User Management</a></li>
                <li><a href="rewards.php">Reward Management</a></li>
                <li><a href="reports.php">Reports</a></li>
                <li><a href="../logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>

    <!-- Dashboard Header -->
    <section class="dashboard-header">
        <div class="container">
            <h1>Admin Dashboard</h1>
            <p>System overview and management</p>
        </div>
    </section>

    <!-- Admin Stats -->
    <section class="admin-stats">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="Users">
                    </div>
                    <div class="stat-value" id="totalUsers"><?php echo number_format($stats['total_users']); ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <img src="https://cdn-icons-png.flaticon.com/512/891/891399.png" alt="Pickups">
                    </div>
                    <div class="stat-value" id="pendingPickups"><?php echo $stats['pending_pickups']; ?></div>
                    <div class="stat-label">Pending Pickups</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <img src="https://cdn-icons-png.flaticon.com/512/2584/2584618.png" alt="Issues">
                    </div>
                    <div class="stat-value" id="openIssues"><?php echo $stats['open_issues']; ?></div>
                    <div class="stat-label">Open Issues</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <img src="https://cdn-icons-png.flaticon.com/512/2838/2838895.png" alt="Points">
                    </div>
                    <div class="stat-value" id="totalPoints"><?php echo number_format($stats['total_points']); ?></div>
                    <div class="stat-label">Points Given</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Admin Actions -->
    <section class="admin-actions">
        <div class="container">
            <h2>Quick Actions</h2>
            <div class="action-grid">
                <a href="pickups.php" class="action-card">
                    <div class="action-icon">
                        <img src="https://cdn-icons-png.flaticon.com/512/2948/2948036.png" alt="Manage Pickups">
                    </div>
                    <h3>Manage Pickups</h3>
                    <p>Assign and track collections</p>
                </a>
                <a href="issues.php" class="action-card">
                    <div class="action-icon">
                        <img src="https://cdn-icons-png.flaticon.com/512/2584/2584618.png" alt="Resolve Issues">
                    </div>
                    <h3>Resolve Issues</h3>
                    <p>Address user complaints</p>
                </a>
                <a href="users.php" class="action-card">
                    <div class="action-icon">
                        <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="Manage Users">
                    </div>
                    <h3>Manage Users</h3>
                    <p>View and manage accounts</p>
                </a>
                <a href="reports.php" class="action-card">
                    <div class="action-icon">
                        <img src="https://cdn-icons-png.flaticon.com/512/2991/2991113.png" alt="View Reports">
                    </div>
                    <h3>View Reports</h3>
                    <p>Analytics and insights</p>
                </a>
            </div>
        </div>
    </section>

    <!-- Recent Data Section -->
    <section class="recent-data">
        <div class="container">
            <h2>Recent Pickup Requests</h2>
            <div id="recentPickups">
                <?php if (empty($recent_pickups)): ?>
                    <div class="empty-state">
                        <img src="https://cdn-icons-png.flaticon.com/512/4076/4076557.png" alt="No pickups">
                        <p>No recent pickup requests</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($recent_pickups as $pickup): ?>
                        <div class="pickup-card <?php echo $pickup['status']; ?>">
                            <div class="pickup-info">
                                <h4><?php echo htmlspecialchars($pickup['user_name']); ?></h4>
                                <p><?php echo ucfirst($pickup['waste_type']); ?> Waste - <?php echo $pickup['quantity']; ?> kg</p>
                                <div class="info-meta">
                                    <span><img src="https://cdn-icons-png.flaticon.com/512/684/684908.png" alt="Location"> <?php echo htmlspecialchars(substr($pickup['address'], 0, 30)); ?>...</span>
                                    <span><img src="https://cdn-icons-png.flaticon.com/512/2088/2088617.png" alt="Date"> <?php echo date('M d, Y', strtotime($pickup['pickup_date'])); ?></span>
                                    <span><img src="https://cdn-icons-png.flaticon.com/512/2088/2088617.png" alt="Time"> <?php echo isset($time_slots[$pickup['time_slot']]) ? $time_slots[$pickup['time_slot']] : $pickup['time_slot']; ?></span>
                                </div>
                            </div>
                            <div class="pickup-actions">
                                <?php if ($pickup['status'] == 'pending'): ?>
                                    <button class="btn-assign" onclick="location.href='pickups.php?status=pending'">Assign Driver</button>
                                <?php elseif ($pickup['status'] == 'assigned'): ?>
                                    <button class="btn-complete" onclick="location.href='pickups.php?status=assigned'">Mark Complete</button>
                                <?php elseif ($pickup['status'] == 'completed'): ?>
                                    <span class="status-badge status-completed">Completed</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <h2>Recent Issues</h2>
            <div id="recentIssues">
                <?php if (empty($recent_issues)): ?>
                    <div class="empty-state">
                        <img src="https://cdn-icons-png.flaticon.com/512/4076/4076557.png" alt="No issues">
                        <p>No recent issues reported</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($recent_issues as $issue): ?>
                        <div class="issue-card <?php echo $issue['status']; ?>">
                            <div class="issue-info">
                                <h4><?php echo isset($issue_names[$issue['type']]) ? $issue_names[$issue['type']] : ucfirst($issue['type']); ?> - <?php echo htmlspecialchars($issue['user_name']); ?></h4>
                                <p><?php echo htmlspecialchars(substr($issue['description'], 0, 80)); ?>...</p>
                                <div class="info-meta">
                                    <span><img src="https://cdn-icons-png.flaticon.com/512/2088/2088617.png" alt="Date"> Reported: <?php echo date('M d, Y', strtotime($issue['created_at'])); ?></span>
                                </div>
                            </div>
                            <div class="issue-actions">
                                <?php if ($issue['status'] == 'open'): ?>
                                    <button class="btn-resolve" onclick="location.href='issues.php?status=open'">Mark Resolved</button>
                                <?php elseif ($issue['status'] == 'in-progress'): ?>
                                    <button class="btn-resolve" onclick="location.href='issues.php?status=in-progress'">Mark Resolved</button>
                                <?php elseif ($issue['status'] == 'resolved'): ?>
                                    <span class="status-badge status-resolved">Resolved</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; 2024 EcoWaste. All rights reserved. | Admin Dashboard</p>
        </div>
    </footer>

    <script>
        // Animate stats on load
        function animateValue(element, start, end, duration = 1500) {
            if (!element) return;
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
            const usersElement = document.getElementById('totalUsers');
            const pickupsElement = document.getElementById('pendingPickups');
            const issuesElement = document.getElementById('openIssues');
            const pointsElement = document.getElementById('totalPoints');
            
            const usersValue = parseInt(usersElement.textContent.replace(/[^0-9]/g, '')) || 0;
            const pickupsValue = parseInt(pickupsElement.textContent) || 0;
            const issuesValue = parseInt(issuesElement.textContent) || 0;
            const pointsValue = parseInt(pointsElement.textContent.replace(/[^0-9]/g, '')) || 0;
            
            usersElement.textContent = '0';
            pickupsElement.textContent = '0';
            issuesElement.textContent = '0';
            pointsElement.textContent = '0';
            
            animateValue(usersElement, 0, usersValue, 1500);
            animateValue(pickupsElement, 0, pickupsValue, 1500);
            animateValue(issuesElement, 0, issuesValue, 1500);
            animateValue(pointsElement, 0, pointsValue, 1500);
        });
    </script>
</body>
</html>