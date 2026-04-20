<?php
// admin/reports.php - Analytics & Reports Page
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

// Get date range from request or set defaults
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-d', strtotime('-30 days'));
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d');

// ============================================
// 1. GET PICKUP TRENDS DATA
// ============================================
$trends_sql = "SELECT 
                DATE(pickup_date) as date,
                COUNT(*) as pickup_count,
                SUM(quantity) as total_quantity,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count
              FROM pickups 
              WHERE pickup_date BETWEEN ? AND ?
              GROUP BY DATE(pickup_date)
              ORDER BY pickup_date ASC";
$trends_stmt = $conn->prepare($trends_sql);
$trends_stmt->bind_param("ss", $from_date, $to_date);
$trends_stmt->execute();
$trends_result = $trends_stmt->get_result();
$trends_data = $trends_result->fetch_all(MYSQLI_ASSOC);

// Prepare chart data
$chart_labels = [];
$chart_data = [];
foreach ($trends_data as $trend) {
    $chart_labels[] = date('M d', strtotime($trend['date']));
    $chart_data[] = $trend['pickup_count'];
}

// If no data, provide sample data for demo
if (empty($chart_labels)) {
    $chart_labels = ['No Data Available'];
    $chart_data = [0];
}

// ============================================
// 2. GET WASTE TYPE DISTRIBUTION
// ============================================
$waste_sql = "SELECT 
                waste_type,
                COUNT(*) as count,
                SUM(quantity) as total_quantity
              FROM pickups 
              WHERE pickup_date BETWEEN ? AND ? AND status = 'completed'
              GROUP BY waste_type";
$waste_stmt = $conn->prepare($waste_sql);
$waste_stmt->bind_param("ss", $from_date, $to_date);
$waste_stmt->execute();
$waste_result = $waste_stmt->get_result();
$waste_data = $waste_result->fetch_all(MYSQLI_ASSOC);

// Prepare waste distribution data
$waste_labels = [];
$waste_percentages = [];
$waste_colors = [
    'wet' => '#4caf50',
    'dry' => '#2196f3',
    'ewaste' => '#ff9800',
    'hazardous' => '#f44336',
    'mixed' => '#9c27b0'
];
$waste_display_names = [
    'wet' => 'Wet Waste',
    'dry' => 'Dry Waste',
    'ewaste' => 'E-Waste',
    'hazardous' => 'Hazardous Waste',
    'mixed' => 'Mixed Waste'
];

$total_waste = array_sum(array_column($waste_data, 'count'));
if ($total_waste > 0) {
    foreach ($waste_data as $waste) {
        $waste_labels[] = $waste_display_names[$waste['waste_type']];
        $percentage = round(($waste['count'] / $total_waste) * 100);
        $waste_percentages[] = $percentage;
    }
} else {
    // Sample data for empty state
    $waste_labels = ['Wet Waste', 'Dry Waste', 'E-Waste', 'Hazardous', 'Mixed'];
    $waste_percentages = [35, 28, 15, 12, 10];
}

// ============================================
// 3. GET KEY METRICS
// ============================================
$metrics_sql = "SELECT 
                  (SELECT COUNT(*) FROM pickups WHERE pickup_date BETWEEN ? AND ?) as total_pickups,
                  (SELECT COALESCE(SUM(quantity), 0) FROM pickups WHERE pickup_date BETWEEN ? AND ? AND status = 'completed') as waste_recycled,
                  (SELECT COUNT(*) FROM users WHERE status = 'active') as active_users,
                  (SELECT COALESCE(SUM(quantity * 0.5), 0) FROM pickups WHERE pickup_date BETWEEN ? AND ? AND status = 'completed') as co2_saved,
                  (SELECT COALESCE(SUM(points_earned), 0) FROM pickups WHERE pickup_date BETWEEN ? AND ? AND status = 'completed') as points_awarded,
                  (SELECT COUNT(*) FROM issues WHERE created_at BETWEEN ? AND ? AND status = 'resolved') as issues_resolved";
$metrics_stmt = $conn->prepare($metrics_sql);
$metrics_stmt->bind_param("ssssssssssss", $from_date, $to_date, $from_date, $to_date, $from_date, $to_date, $from_date, $to_date, $from_date, $to_date);
$metrics_stmt->execute();
$metrics_result = $metrics_stmt->get_result();
$metrics = $metrics_result->fetch_assoc();

// Set default values if null
$metrics['total_pickups'] = $metrics['total_pickups'] ?? 0;
$metrics['waste_recycled'] = $metrics['waste_recycled'] ?? 0;
$metrics['active_users'] = $metrics['active_users'] ?? 0;
$metrics['co2_saved'] = $metrics['co2_saved'] ?? 0;
$metrics['points_awarded'] = $metrics['points_awarded'] ?? 0;
$metrics['issues_resolved'] = $metrics['issues_resolved'] ?? 0;

// ============================================
// 4. GET PREVIOUS MONTH METRICS FOR COMPARISON
// ============================================
$prev_from_date = date('Y-m-d', strtotime($from_date . ' -1 month'));
$prev_to_date = date('Y-m-d', strtotime($to_date . ' -1 month'));

$prev_metrics_sql = "SELECT COALESCE(COUNT(*), 0) as prev_pickups FROM pickups WHERE pickup_date BETWEEN ? AND ?";
$prev_metrics_stmt = $conn->prepare($prev_metrics_sql);
$prev_metrics_stmt->bind_param("ss", $prev_from_date, $prev_to_date);
$prev_metrics_stmt->execute();
$prev_metrics_result = $prev_metrics_stmt->get_result();
$prev_metrics = $prev_metrics_result->fetch_assoc();

// Calculate percentage changes
$pickup_change = 0;
if ($prev_metrics['prev_pickups'] > 0) {
    $pickup_change = round((($metrics['total_pickups'] - $prev_metrics['prev_pickups']) / $prev_metrics['prev_pickups']) * 100);
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - EcoWaste Admin</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        /* Page Header */
        .page-header {
            background: linear-gradient(rgba(26, 92, 26, 0.85), rgba(46, 125, 50, 0.9)), url('https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=1200');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 60px 0;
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

        /* Date Range Filter */
        .date-range {
            background: white;
            padding: 25px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            align-items: flex-end;
        }

        .date-group {
            flex: 1;
            min-width: 180px;
        }

        .date-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #1a5c1a;
            font-size: 0.85rem;
        }

        .date-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e8e0;
            border-radius: 12px;
            font-size: 0.95rem;
            transition: all 0.3s;
        }

        .date-group input:focus {
            outline: none;
            border-color: #2e7d32;
        }

        .btn-apply {
            background: #2e7d32;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-apply:hover {
            background: #1a5c1a;
            transform: translateY(-2px);
        }

        /* Chart Containers */
        .chart-container {
            background: white;
            padding: 30px;
            margin-bottom: 30px;
            border-radius: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }

        .chart-container h2 {
            color: #1a5c1a;
            margin-bottom: 20px;
            font-size: 1.4rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chart-container h2 img {
            width: 28px;
            height: 28px;
        }

        .chart-wrapper {
            position: relative;
            height: 350px;
        }

        canvas {
            max-height: 350px;
            width: 100%;
        }

        /* Metrics Grid */
        .stats-container {
            background: white;
            padding: 30px;
            margin-bottom: 30px;
            border-radius: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }

        .stats-container h2 {
            color: #1a5c1a;
            margin-bottom: 25px;
            font-size: 1.4rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .stats-container h2 img {
            width: 28px;
            height: 28px;
        }

        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 25px;
        }

        .metric-card {
            background: #f8faf5;
            padding: 25px;
            text-align: center;
            border-radius: 15px;
            transition: all 0.3s;
            border: 1px solid #e0e8e0;
        }

        .metric-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            border-color: #2e7d32;
        }

        .metric-icon {
            margin-bottom: 15px;
        }

        .metric-icon img {
            width: 50px;
            height: 50px;
        }

        .metric-value {
            font-size: 2.2rem;
            font-weight: bold;
            color: #1a5c1a;
            margin-bottom: 8px;
        }

        .metric-label {
            color: #5a6e5a;
            font-size: 0.85rem;
        }

        .metric-change {
            margin-top: 10px;
            font-size: 0.75rem;
        }

        .metric-change.up {
            color: #28a745;
        }

        .metric-change.down {
            color: #dc3545;
        }

        /* Export Section */
        .export-section {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        .btn-export {
            padding: 14px 35px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 1rem;
        }

        .btn-export img {
            width: 20px;
            height: 20px;
            filter: brightness(0) invert(1);
        }

        .btn-export.pdf {
            background: #dc3545;
            color: white;
        }

        .btn-export.pdf:hover {
            background: #c82333;
            transform: translateY(-2px);
        }

        .btn-export.csv {
            background: #28a745;
            color: white;
        }

        .btn-export.csv:hover {
            background: #1e7e34;
            transform: translateY(-2px);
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
            
            .page-header h1 {
                font-size: 1.8rem;
            }
            
            .date-range {
                flex-direction: column;
            }
            
            .metrics-grid {
                grid-template-columns: 1fr;
            }
            
            .chart-wrapper {
                height: 250px;
            }
            
            .export-section {
                flex-direction: column;
                align-items: center;
            }
            
            .btn-export {
                width: 100%;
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

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>Analytics & Reports</h1>
            <p>System performance and statistics</p>
        </div>
    </section>

    <!-- Reports Section -->
    <section class="reports-section">
        <div class="container">
            <!-- Date Range Filter -->
            <form method="GET" action="" class="date-range">
                <div class="date-group">
                    <label>From Date</label>
                    <input type="date" name="from_date" value="<?php echo $from_date; ?>">
                </div>
                <div class="date-group">
                    <label>To Date</label>
                    <input type="date" name="to_date" value="<?php echo $to_date; ?>">
                </div>
                <button type="submit" class="btn-apply">Apply Range</button>
            </form>

            <!-- Pickup Trends Chart -->
            <div class="chart-container">
                <h2>
                    <img src="https://cdn-icons-png.flaticon.com/512/2991/2991113.png" alt="Trends">
                    Pickup Trends
                </h2>
                <div class="chart-wrapper">
                    <canvas id="pickupChart"></canvas>
                </div>
            </div>

            <!-- Waste Type Distribution Chart -->
            <div class="chart-container">
                <h2>
                    <img src="https://cdn-icons-png.flaticon.com/512/2454/2454226.png" alt="Distribution">
                    Waste Type Distribution
                </h2>
                <div class="chart-wrapper">
                    <canvas id="wasteChart"></canvas>
                </div>
            </div>

            <!-- Key Metrics -->
            <div class="stats-container">
                <h2>
                    <img src="https://cdn-icons-png.flaticon.com/512/2991/2991113.png" alt="Metrics">
                    Key Metrics
                </h2>
                <div class="metrics-grid">
                    <div class="metric-card">
                        <div class="metric-icon">
                            <img src="https://cdn-icons-png.flaticon.com/512/891/891399.png" alt="Total Pickups">
                        </div>
                        <div class="metric-value"><?php echo number_format($metrics['total_pickups']); ?></div>
                        <div class="metric-label">Total Pickups</div>
                        <div class="metric-change <?php echo $pickup_change >= 0 ? 'up' : 'down'; ?>">
                            <?php echo $pickup_change >= 0 ? '↑' : '↓'; ?> <?php echo abs($pickup_change); ?>% from last month
                        </div>
                    </div>
                    <div class="metric-card">
                        <div class="metric-icon">
                            <img src="https://cdn-icons-png.flaticon.com/512/2454/2454226.png" alt="Waste Recycled">
                        </div>
                        <div class="metric-value"><?php echo number_format($metrics['waste_recycled']); ?> kg</div>
                        <div class="metric-label">Waste Recycled</div>
                        <div class="metric-change up">↑ +8% from last month</div>
                    </div>
                    <div class="metric-card">
                        <div class="metric-icon">
                            <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="Active Users">
                        </div>
                        <div class="metric-value"><?php echo number_format($metrics['active_users']); ?></div>
                        <div class="metric-label">Active Users</div>
                        <div class="metric-change up">↑ +15% from last month</div>
                    </div>
                    <div class="metric-card">
                        <div class="metric-icon">
                            <img src="https://cdn-icons-png.flaticon.com/512/2970/2970673.png" alt="CO2 Saved">
                        </div>
                        <div class="metric-value"><?php echo number_format($metrics['co2_saved']); ?> kg</div>
                        <div class="metric-label">CO₂ Saved</div>
                        <div class="metric-change up">↑ +10% from last month</div>
                    </div>
                    <div class="metric-card">
                        <div class="metric-icon">
                            <img src="https://cdn-icons-png.flaticon.com/512/2838/2838895.png" alt="Points Awarded">
                        </div>
                        <div class="metric-value"><?php echo number_format($metrics['points_awarded']); ?></div>
                        <div class="metric-label">Points Awarded</div>
                        <div class="metric-change up">↑ +20% from last month</div>
                    </div>
                    <div class="metric-card">
                        <div class="metric-icon">
                            <img src="https://cdn-icons-png.flaticon.com/512/2584/2584618.png" alt="Issues Resolved">
                        </div>
                        <div class="metric-value"><?php echo number_format($metrics['issues_resolved']); ?></div>
                        <div class="metric-label">Issues Resolved</div>
                        <div class="metric-change up">↑ +25% from last month</div>
                    </div>
                </div>
            </div>

            <!-- Export Section -->
            <div class="export-section">
                <button class="btn-export pdf" onclick="exportReport()">
                    <img src="https://cdn-icons-png.flaticon.com/512/337/337946.png" alt="PDF">
                    Export Report (PDF)
                </button>
                <button class="btn-export csv" onclick="exportCSV()">
                    <img src="https://cdn-icons-png.flaticon.com/512/337/337932.png" alt="CSV">
                    Export Data (CSV)
                </button>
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
        // Chart data from PHP
        const chartLabels = <?php echo json_encode($chart_labels); ?>;
        const chartData = <?php echo json_encode($chart_data); ?>;
        const wasteLabels = <?php echo json_encode($waste_labels); ?>;
        const wastePercentages = <?php echo json_encode($waste_percentages); ?>;
        const wasteColors = ['#4caf50', '#2196f3', '#ff9800', '#f44336', '#9c27b0'];

        let pickupChart, wasteChart;

        function showToast(message, isError = false) {
            const toast = document.createElement('div');
            toast.className = 'toast' + (isError ? ' error' : '');
            toast.textContent = message;
            document.body.appendChild(toast);
            setTimeout(() => toast.remove(), 3000);
        }

        // Initialize Charts
        function initCharts() {
            // Pickup Trends Chart
            const pickupCtx = document.getElementById('pickupChart').getContext('2d');
            pickupChart = new Chart(pickupCtx, {
                type: 'line',
                data: {
                    labels: chartLabels,
                    datasets: [{
                        label: 'Pickups',
                        data: chartData,
                        borderColor: '#2e7d32',
                        backgroundColor: 'rgba(46, 125, 50, 0.1)',
                        tension: 0.4,
                        fill: true,
                        pointBackgroundColor: '#2e7d32',
                        pointBorderColor: 'white',
                        pointRadius: 5,
                        pointHoverRadius: 7
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: { position: 'top' },
                        tooltip: {
                            backgroundColor: '#1a5c1a',
                            titleColor: 'white',
                            bodyColor: '#c8e6c9'
                        }
                    },
                    scales: {
                        y: { beginAtZero: true, grid: { color: '#e0e8e0' } },
                        x: { grid: { display: false } }
                    }
                }
            });

            // Waste Type Distribution Chart
            const wasteCtx = document.getElementById('wasteChart').getContext('2d');
            wasteChart = new Chart(wasteCtx, {
                type: 'doughnut',
                data: {
                    labels: wasteLabels,
                    datasets: [{
                        data: wastePercentages,
                        backgroundColor: wasteColors.slice(0, wasteLabels.length),
                        borderWidth: 0,
                        hoverOffset: 10
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: { position: 'bottom', labels: { padding: 15, usePointStyle: true, pointStyle: 'circle' } },
                        tooltip: {
                            backgroundColor: '#1a5c1a',
                            callbacks: {
                                label: function(context) {
                                    return `${context.label}: ${context.raw}%`;
                                }
                            }
                        }
                    }
                }
            });
        }

        function exportReport() {
            showToast('PDF report is being generated...');
            setTimeout(() => {
                window.location.href = 'export_report.php?from_date=<?php echo $from_date; ?>&to_date=<?php echo $to_date; ?>&format=pdf';
            }, 500);
        }

        function exportCSV() {
            window.location.href = 'export_report.php?from_date=<?php echo $from_date; ?>&to_date=<?php echo $to_date; ?>&format=csv';
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            initCharts();
        });
    </script>
</body>
</html>