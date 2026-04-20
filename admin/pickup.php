<?php
// admin/pickups.php - Manage Pickup Requests Page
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

// Handle POST actions (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? '';
    $pickup_id = intval($_POST['pickup_id'] ?? 0);
    
    if ($action == 'assign') {
        $driver = $conn->real_escape_string($_POST['driver']);
        $stmt = $conn->prepare("UPDATE pickups SET status = 'assigned', assigned_to = ? WHERE id = ?");
        $stmt->bind_param("si", $driver, $pickup_id);
        $success = $stmt->execute();
        echo json_encode(['success' => $success, 'message' => $success ? "Pickup assigned to $driver" : "Assignment failed"]);
        exit();
    } 
    elseif ($action == 'complete') {
        $stmt = $conn->prepare("UPDATE pickups SET status = 'completed', completed_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $pickup_id);
        $success = $stmt->execute();
        echo json_encode(['success' => $success, 'message' => $success ? "Pickup marked as completed!" : "Update failed"]);
        exit();
    } 
    elseif ($action == 'cancel') {
        $stmt = $conn->prepare("UPDATE pickups SET status = 'cancelled' WHERE id = ?");
        $stmt->bind_param("i", $pickup_id);
        $success = $stmt->execute();
        echo json_encode(['success' => $success, 'message' => $success ? "Pickup cancelled" : "Cancel failed"]);
        exit();
    }
    elseif ($action == 'get_details') {
        $sql = "SELECT p.*, u.name as user_name, u.phone as user_phone 
                FROM pickups p
                JOIN users u ON p.user_id = u.id
                WHERE p.id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $pickup_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $pickup = $result->fetch_assoc();
        echo json_encode(['success' => true, 'pickup' => $pickup]);
        exit();
    }
}

// Get filter parameters from GET request
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$date_filter = isset($_GET['date']) ? $_GET['date'] : '';
$type_filter = isset($_GET['type']) ? $_GET['type'] : 'all';

// Build query
$sql = "SELECT p.*, u.name as user_name, u.phone as user_phone 
        FROM pickups p
        JOIN users u ON p.user_id = u.id
        WHERE 1=1";
$params = [];
$types = "";

if ($status_filter !== 'all') {
    $sql .= " AND p.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if ($date_filter) {
    $sql .= " AND DATE(p.pickup_date) = ?";
    $params[] = $date_filter;
    $types .= "s";
}

if ($type_filter !== 'all') {
    $sql .= " AND p.waste_type = ?";
    $params[] = $type_filter;
    $types .= "s";
}

$sql .= " ORDER BY 
            CASE p.status 
                WHEN 'pending' THEN 1 
                WHEN 'assigned' THEN 2 
                WHEN 'completed' THEN 3 
                ELSE 4 
            END, 
            p.pickup_date ASC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$pickups = $result->fetch_all(MYSQLI_ASSOC);

// Get statistics
$stats_sql = "SELECT 
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN status = 'assigned' THEN 1 ELSE 0 END) as assigned_count,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count,
                COUNT(*) as total_count
              FROM pickups";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

$conn->close();

// Waste type configurations
$waste_icons = [
    'wet' => 'https://cdn-icons-png.flaticon.com/512/2948/2948036.png',
    'dry' => 'https://cdn-icons-png.flaticon.com/512/2454/2454226.png',
    'ewaste' => 'https://cdn-icons-png.flaticon.com/512/2265/2265620.png',
    'hazardous' => 'https://cdn-icons-png.flaticon.com/512/2584/2584618.png',
    'mixed' => 'https://cdn-icons-png.flaticon.com/512/2948/2948036.png'
];

$waste_names = [
    'wet' => 'Wet Waste',
    'dry' => 'Dry Waste',
    'ewaste' => 'E-Waste',
    'hazardous' => 'Hazardous Waste',
    'mixed' => 'Mixed Waste'
];

$time_slots = [
    'morning' => 'Morning (9AM - 12PM)',
    'afternoon' => 'Afternoon (12PM - 3PM)',
    'evening' => 'Evening (3PM - 6PM)'
];

$drivers = ['John Miller', 'Sarah Williams', 'Robert Brown', 'Emily Davis'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Pickups - EcoWaste Admin</title>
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
            background: linear-gradient(rgba(26, 92, 26, 0.85), rgba(46, 125, 50, 0.9)), url('https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?w=1200');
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

        /* Stats Summary */
        .stats-summary {
            display: flex;
            gap: 20px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .summary-card {
            background: white;
            padding: 20px 25px;
            border-radius: 15px;
            flex: 1;
            min-width: 150px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }

        .summary-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .summary-value {
            font-size: 2rem;
            font-weight: bold;
            color: #1a5c1a;
        }

        .summary-label {
            color: #5a6e5a;
            font-size: 0.85rem;
            margin-top: 5px;
        }

        /* Filter Section */
        .filter-section {
            display: flex;
            gap: 20px;
            margin-bottom: 35px;
            padding: 25px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            flex-wrap: wrap;
            align-items: flex-end;
        }

        .filter-group {
            flex: 1;
            min-width: 180px;
        }

        .filter-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #1a5c1a;
            font-size: 0.85rem;
        }

        .filter-group select, .filter-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e8e0;
            border-radius: 12px;
            font-size: 0.95rem;
            transition: all 0.3s;
            background: white;
            cursor: pointer;
        }

        .filter-group select:focus, .filter-group input:focus {
            outline: none;
            border-color: #2e7d32;
            box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.1);
        }

        .filter-actions {
            display: flex;
            gap: 12px;
        }

        .btn-filter {
            background: #2e7d32;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
        }

        .btn-filter:hover {
            background: #1a5c1a;
            transform: translateY(-2px);
        }

        .btn-reset {
            background: #6c757d;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            line-height: 20px;
        }

        .btn-reset:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        /* Pickup Cards */
        .pickup-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: all 0.3s;
            border-left: 5px solid;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
        }

        .pickup-card:hover {
            transform: translateX(5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .pickup-card.pending { border-left-color: #ffc107; }
        .pickup-card.assigned { border-left-color: #17a2b8; }
        .pickup-card.completed { border-left-color: #28a745; }
        .pickup-card.cancelled { border-left-color: #dc3545; }

        .pickup-info {
            flex: 1;
        }

        .pickup-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 12px;
        }

        .pickup-title {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .pickup-title img {
            width: 28px;
            height: 28px;
        }

        .pickup-title h3 {
            color: #1a5c1a;
            font-size: 1.2rem;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 0.75rem;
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

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .pickup-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 12px;
            margin: 15px 0;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.85rem;
            color: #5a6e5a;
        }

        .detail-item img {
            width: 18px;
            height: 18px;
            opacity: 0.6;
        }

        .pickup-meta {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid #e0e8e0;
        }

        .pickup-meta span {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.75rem;
            color: #8a9e8a;
        }

        .pickup-meta img {
            width: 14px;
            height: 14px;
            opacity: 0.6;
        }

        .pickup-actions {
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
        }

        .btn-assign, .btn-complete, .btn-cancel, .btn-view {
            padding: 10px 20px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .btn-assign {
            background: #2196f3;
            color: white;
        }

        .btn-assign:hover {
            background: #0b7dda;
            transform: translateY(-2px);
        }

        .btn-complete {
            background: #28a745;
            color: white;
        }

        .btn-complete:hover {
            background: #1e7e34;
            transform: translateY(-2px);
        }

        .btn-cancel {
            background: #dc3545;
            color: white;
        }

        .btn-cancel:hover {
            background: #c82333;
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

        /* Modal */
        .modal {
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(3px);
        }

        .modal-content {
            background: white;
            padding: 35px;
            border-radius: 25px;
            width: 90%;
            max-width: 550px;
            position: relative;
            animation: modalSlideIn 0.3s ease;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-content h3 {
            color: #1a5c1a;
            margin-bottom: 20px;
            font-size: 1.4rem;
        }

        .close {
            position: absolute;
            right: 20px;
            top: 15px;
            font-size: 28px;
            cursor: pointer;
            transition: all 0.3s;
            color: #5a6e5a;
        }

        .close:hover {
            color: #1a5c1a;
            transform: rotate(90deg);
        }

        .modal .form-group {
            margin-bottom: 20px;
        }

        .modal .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #1a5c1a;
        }

        .modal .form-group select, .modal .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e8e0;
            border-radius: 12px;
            font-size: 0.95rem;
        }

        .modal-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 25px;
        }

        .btn-save {
            background: #28a745;
            color: white;
            padding: 10px 25px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
        }

        .btn-cancel-modal {
            background: #6c757d;
            color: white;
            padding: 10px 25px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px;
            background: white;
            border-radius: 20px;
            color: #5a6e5a;
        }

        .empty-state img {
            width: 100px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        /* Toast Notification */
        .toast {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: #2e7d32;
            color: white;
            padding: 15px 25px;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
            z-index: 2100;
            animation: slideInRight 0.3s ease;
        }

        .toast.error {
            background: #dc3545;
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(100%);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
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
            
            .filter-section {
                flex-direction: column;
            }
            
            .filter-actions {
                width: 100%;
            }
            
            .btn-filter, .btn-reset {
                flex: 1;
            }
            
            .stats-summary {
                flex-direction: column;
            }
            
            .pickup-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .pickup-actions {
                width: 100%;
                justify-content: flex-start;
            }
            
            .pickup-details {
                grid-template-columns: 1fr;
            }
            
            .modal-content {
                margin: 20px;
                padding: 25px;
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
            <h1>Manage Pickup Requests</h1>
            <p>Assign and track waste collection requests</p>
        </div>
    </section>

    <!-- Pickup Management -->
    <section class="pickup-management">
        <div class="container">
            <!-- Stats Summary -->
            <div class="stats-summary">
                <div class="summary-card">
                    <div class="summary-value"><?php echo isset($stats['pending_count']) ? $stats['pending_count'] : 0; ?></div>
                    <div class="summary-label">Pending</div>
                </div>
                <div class="summary-card">
                    <div class="summary-value"><?php echo isset($stats['assigned_count']) ? $stats['assigned_count'] : 0; ?></div>
                    <div class="summary-label">Assigned</div>
                </div>
                <div class="summary-card">
                    <div class="summary-value"><?php echo isset($stats['completed_count']) ? $stats['completed_count'] : 0; ?></div>
                    <div class="summary-label">Completed</div>
                </div>
                <div class="summary-card">
                    <div class="summary-value"><?php echo isset($stats['total_count']) ? $stats['total_count'] : 0; ?></div>
                    <div class="summary-label">Total Pickups</div>
                </div>
            </div>

            <!-- Filter Section -->
            <form method="GET" action="" class="filter-section">
                <div class="filter-group">
                    <label>Status Filter</label>
                    <select name="status">
                        <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Requests</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="assigned" <?php echo $status_filter == 'assigned' ? 'selected' : ''; ?>>Assigned</option>
                        <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Date Filter</label>
                    <input type="date" name="date" value="<?php echo $date_filter; ?>">
                </div>
                <div class="filter-group">
                    <label>Waste Type</label>
                    <select name="type">
                        <option value="all" <?php echo $type_filter == 'all' ? 'selected' : ''; ?>>All Types</option>
                        <option value="wet" <?php echo $type_filter == 'wet' ? 'selected' : ''; ?>>Wet Waste</option>
                        <option value="dry" <?php echo $type_filter == 'dry' ? 'selected' : ''; ?>>Dry Waste</option>
                        <option value="ewaste" <?php echo $type_filter == 'ewaste' ? 'selected' : ''; ?>>E-Waste</option>
                        <option value="hazardous" <?php echo $type_filter == 'hazardous' ? 'selected' : ''; ?>>Hazardous</option>
                        <option value="mixed" <?php echo $type_filter == 'mixed' ? 'selected' : ''; ?>>Mixed Waste</option>
                    </select>
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn-filter">Apply Filter</button>
                    <a href="pickups.php" class="btn-reset">Reset</a>
                </div>
            </form>

            <!-- Pickups List -->
            <div id="pickupRequestsList">
                <?php if (empty($pickups)): ?>
                    <div class="empty-state">
                        <img src="https://cdn-icons-png.flaticon.com/512/4076/4076557.png" alt="No pickups">
                        <p>No pickup requests found</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($pickups as $pickup): ?>
                        <div class="pickup-card <?php echo $pickup['status']; ?>" data-id="<?php echo $pickup['id']; ?>">
                            <div class="pickup-info">
                                <div class="pickup-header">
                                    <div class="pickup-title">
                                        <img src="<?php echo isset($waste_icons[$pickup['waste_type']]) ? $waste_icons[$pickup['waste_type']] : $waste_icons['mixed']; ?>" alt="Waste">
                                        <h3><?php echo htmlspecialchars($pickup['user_name']); ?> - <?php echo isset($waste_names[$pickup['waste_type']]) ? $waste_names[$pickup['waste_type']] : ucfirst($pickup['waste_type']); ?></h3>
                                    </div>
                                    <span class="status-badge status-<?php echo $pickup['status']; ?>">
                                        <?php echo ucfirst($pickup['status']); ?>
                                    </span>
                                </div>
                                <div class="pickup-details">
                                    <div class="detail-item">
                                        <img src="https://cdn-icons-png.flaticon.com/512/3369/3369040.png" alt="Quantity">
                                        <span>Quantity: <?php echo $pickup['quantity']; ?> kg</span>
                                    </div>
                                    <div class="detail-item">
                                        <img src="https://cdn-icons-png.flaticon.com/512/684/684908.png" alt="Address">
                                        <span><?php echo htmlspecialchars(substr($pickup['address'], 0, 50)); ?>...</span>
                                    </div>
                                    <div class="detail-item">
                                        <img src="https://cdn-icons-png.flaticon.com/512/2088/2088617.png" alt="Time">
                                        <span><?php echo isset($time_slots[$pickup['time_slot']]) ? $time_slots[$pickup['time_slot']] : $pickup['time_slot']; ?></span>
                                    </div>
                                </div>
                                <div class="pickup-meta">
                                    <span><img src="https://cdn-icons-png.flaticon.com/512/2088/2088617.png" alt="Date"> Requested: <?php echo date('M d, Y', strtotime($pickup['created_at'])); ?></span>
                                    <span><img src="https://cdn-icons-png.flaticon.com/512/1827/1827381.png" alt="ID"> Pickup ID: <?php echo $pickup['pickup_id']; ?></span>
                                    <?php if (!empty($pickup['assigned_to'])): ?>
                                        <span><img src="https://cdn-icons-png.flaticon.com/512/891/891399.png" alt="Driver"> Driver: <?php echo htmlspecialchars($pickup['assigned_to']); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="pickup-actions">
                                <?php if ($pickup['status'] == 'pending'): ?>
                                    <button class="btn-assign" onclick="assignPickup(<?php echo $pickup['id']; ?>)">Assign Driver</button>
                                    <button class="btn-view" onclick="viewDetails(<?php echo $pickup['id']; ?>)">View Details</button>
                                <?php elseif ($pickup['status'] == 'assigned'): ?>
                                    <button class="btn-complete" onclick="completePickup(<?php echo $pickup['id']; ?>)">Mark Complete</button>
                                    <button class="btn-cancel" onclick="cancelPickup(<?php echo $pickup['id']; ?>)">Cancel</button>
                                    <button class="btn-view" onclick="viewDetails(<?php echo $pickup['id']; ?>)">View Details</button>
                                <?php elseif ($pickup['status'] == 'completed'): ?>
                                    <span class="status-badge status-completed">Completed</span>
                                <?php elseif ($pickup['status'] == 'cancelled'): ?>
                                    <span class="status-badge status-cancelled">Cancelled</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Modal for View Details -->
    <div id="pickupModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h3>Pickup Details</h3>
            <div id="modalContent"></div>
            <div class="modal-actions">
                <button class="btn-cancel-modal" onclick="closeModal()">Close</button>
            </div>
        </div>
    </div>

    <!-- Modal for Assign Driver -->
    <div id="assignModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close" onclick="closeAssignModal()">&times;</span>
            <h3>Assign Driver</h3>
            <div class="form-group">
                <label>Select Driver</label>
                <select id="driverSelect">
                    <?php foreach ($drivers as $driver): ?>
                        <option value="<?php echo $driver; ?>"><?php echo $driver; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <input type="hidden" id="currentPickupId">
            <div class="modal-actions">
                <button class="btn-save" onclick="confirmAssign()">Confirm Assignment</button>
                <button class="btn-cancel-modal" onclick="closeAssignModal()">Cancel</button>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; 2024 EcoWaste. All rights reserved. | Admin Dashboard</p>
        </div>
    </footer>

    <script>
        let currentPickupId = null;

        function showToast(message, isError) {
            const toast = document.createElement('div');
            toast.className = 'toast' + (isError ? ' error' : '');
            toast.textContent = message;
            document.body.appendChild(toast);
            setTimeout(function() { toast.remove(); }, 3000);
        }

        function assignPickup(pickupId) {
            currentPickupId = pickupId;
            document.getElementById('assignModal').style.display = 'flex';
        }

        function confirmAssign() {
            if (currentPickupId) {
                var driver = document.getElementById('driverSelect').value;
                var xhr = new XMLHttpRequest();
                xhr.open('POST', window.location.href, true);
                xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                xhr.onreadystatechange = function() {
                    if (xhr.readyState === 4 && xhr.status === 200) {
                        var response = JSON.parse(xhr.responseText);
                        showToast(response.message, !response.success);
                        if (response.success) setTimeout(function() { location.reload(); }, 1500);
                    }
                };
                xhr.send('action=assign&pickup_id=' + currentPickupId + '&driver=' + encodeURIComponent(driver));
            }
            closeAssignModal();
        }

        function completePickup(pickupId) {
            var xhr = new XMLHttpRequest();
            xhr.open('POST', window.location.href, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4 && xhr.status === 200) {
                    var response = JSON.parse(xhr.responseText);
                    showToast(response.message, !response.success);
                    if (response.success) setTimeout(function() { location.reload(); }, 1500);
                }
            };
            xhr.send('action=complete&pickup_id=' + pickupId);
        }

        function cancelPickup(pickupId) {
            if (confirm('Are you sure you want to cancel this pickup?')) {
                var xhr = new XMLHttpRequest();
                xhr.open('POST', window.location.href, true);
                xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                xhr.onreadystatechange = function() {
                    if (xhr.readyState === 4 && xhr.status === 200) {
                        var response = JSON.parse(xhr.responseText);
                        showToast(response.message, !response.success);
                        if (response.success) setTimeout(function() { location.reload(); }, 1500);
                    }
                };
                xhr.send('action=cancel&pickup_id=' + pickupId);
            }
        }

        function viewDetails(pickupId) {
            var xhr = new XMLHttpRequest();
            xhr.open('POST', window.location.href, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4 && xhr.status === 200) {
                    var response = JSON.parse(xhr.responseText);
                    if (response.success && response.pickup) {
                        var p = response.pickup;
                        var html = '<div style="margin-bottom:15px"><strong>Pickup ID:</strong> ' + p.pickup_id + '</div>';
                        html += '<div style="margin-bottom:15px"><strong>User:</strong> ' + p.user_name + '</div>';
                        html += '<div style="margin-bottom:15px"><strong>Phone:</strong> ' + p.user_phone + '</div>';
                        html += '<div style="margin-bottom:15px"><strong>Waste Type:</strong> ' + p.waste_type + '</div>';
                        html += '<div style="margin-bottom:15px"><strong>Quantity:</strong> ' + p.quantity + ' kg</div>';
                        html += '<div style="margin-bottom:15px"><strong>Address:</strong> ' + p.address + '</div>';
                        html += '<div style="margin-bottom:15px"><strong>Date:</strong> ' + p.pickup_date + '</div>';
                        html += '<div style="margin-bottom:15px"><strong>Time Slot:</strong> ' + p.time_slot + '</div>';
                        if (p.instructions) html += '<div style="margin-bottom:15px"><strong>Instructions:</strong> ' + p.instructions + '</div>';
                        html += '<div style="margin-bottom:15px"><strong>Status:</strong> ' + p.status + '</div>';
                        if (p.assigned_to) html += '<div><strong>Assigned To:</strong> ' + p.assigned_to + '</div>';
                        document.getElementById('modalContent').innerHTML = html;
                        document.getElementById('pickupModal').style.display = 'flex';
                    }
                }
            };
            xhr.send('action=get_details&pickup_id=' + pickupId);
        }

        function closeModal() { document.getElementById('pickupModal').style.display = 'none'; }
        function closeAssignModal() { document.getElementById('assignModal').style.display = 'none'; currentPickupId = null; }

        window.onclick = function(e) {
            if (e.target === document.getElementById('pickupModal')) closeModal();
            if (e.target === document.getElementById('assignModal')) closeAssignModal();
        }
    </script>
</body>
</html>