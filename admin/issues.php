<?php
// admin/issues.php - Manage User Issues Page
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
    $issue_id = intval($_POST['issue_id'] ?? 0);
    
    if ($action == 'start') {
        $stmt = $conn->prepare("UPDATE issues SET status = 'in-progress' WHERE id = ?");
        $stmt->bind_param("i", $issue_id);
        $success = $stmt->execute();
        echo json_encode(['success' => $success, 'message' => $success ? "Issue marked as In Progress" : "Update failed"]);
        exit();
    } 
    elseif ($action == 'resolve') {
        $stmt = $conn->prepare("UPDATE issues SET status = 'resolved', resolved_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $issue_id);
        $success = $stmt->execute();
        echo json_encode(['success' => $success, 'message' => $success ? "Issue marked as Resolved" : "Update failed"]);
        exit();
    } 
    elseif ($action == 'get_details') {
        $sql = "SELECT i.*, u.name as user_name, u.email as user_email, u.phone as user_phone 
                FROM issues i
                JOIN users u ON i.user_id = u.id
                WHERE i.id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $issue_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $issue = $result->fetch_assoc();
        echo json_encode(['success' => true, 'issue' => $issue]);
        exit();
    }
}

// Get filter parameters from GET request
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$type_filter = isset($_GET['type']) ? $_GET['type'] : 'all';

// Build query
$sql = "SELECT i.*, u.name as user_name, u.email as user_email 
        FROM issues i
        JOIN users u ON i.user_id = u.id
        WHERE 1=1";
$params = [];
$types = "";

if ($status_filter !== 'all') {
    $sql .= " AND i.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if ($type_filter !== 'all') {
    $sql .= " AND i.type = ?";
    $params[] = $type_filter;
    $types .= "s";
}

$sql .= " ORDER BY 
            CASE i.status 
                WHEN 'open' THEN 1 
                WHEN 'in-progress' THEN 2 
                WHEN 'resolved' THEN 3 
                ELSE 4 
            END, 
            i.created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$issues = $result->fetch_all(MYSQLI_ASSOC);

// Get statistics
$stats_sql = "SELECT 
                SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) as open_count,
                SUM(CASE WHEN status = 'in-progress' THEN 1 ELSE 0 END) as progress_count,
                SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved_count,
                COUNT(*) as total_count
              FROM issues";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

$conn->close();

// Issue type configurations
$issue_icons = [
    'missed' => 'https://cdn-icons-png.flaticon.com/512/2584/2584618.png',
    'wrong' => 'https://cdn-icons-png.flaticon.com/512/2584/2584618.png',
    'damage' => 'https://cdn-icons-png.flaticon.com/512/2584/2584618.png',
    'staff' => 'https://cdn-icons-png.flaticon.com/512/2584/2584618.png',
    'other' => 'https://cdn-icons-png.flaticon.com/512/2584/2584618.png'
];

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
    <title>Manage Issues - EcoWaste Admin</title>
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

        .filter-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e8e0;
            border-radius: 12px;
            font-size: 0.95rem;
            transition: all 0.3s;
            background: white;
            cursor: pointer;
        }

        .filter-group select:focus {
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

        /* Issue Cards */
        .issue-card {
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

        .issue-card:hover {
            transform: translateX(5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .issue-card.open { border-left-color: #dc3545; }
        .issue-card.in-progress { border-left-color: #ffc107; }
        .issue-card.resolved { border-left-color: #28a745; }

        .issue-info {
            flex: 1;
        }

        .issue-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 12px;
        }

        .issue-title {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .issue-title img {
            width: 28px;
            height: 28px;
        }

        .issue-title h3 {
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

        .status-open {
            background: #f8d7da;
            color: #721c24;
        }

        .status-in-progress {
            background: #fff3cd;
            color: #856404;
        }

        .status-resolved {
            background: #d4edda;
            color: #155724;
        }

        .issue-description {
            color: #5a6e5a;
            margin: 12px 0;
            line-height: 1.5;
        }

        .issue-meta {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            margin-top: 12px;
        }

        .issue-meta span {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.8rem;
            color: #8a9e8a;
        }

        .issue-meta img {
            width: 16px;
            height: 16px;
            opacity: 0.6;
        }

        .issue-actions {
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
        }

        .btn-start, .btn-resolve, .btn-view {
            padding: 10px 20px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .btn-start {
            background: #ffc107;
            color: #856404;
        }

        .btn-start:hover {
            background: #e0a800;
            transform: translateY(-2px);
        }

        .btn-resolve {
            background: #28a745;
            color: white;
        }

        .btn-resolve:hover {
            background: #1e7e34;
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

        .modal .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e8e0;
            border-radius: 12px;
            font-size: 0.95rem;
            resize: vertical;
            font-family: inherit;
        }

        .modal .form-group textarea:focus {
            outline: none;
            border-color: #2e7d32;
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
            
            .issue-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .issue-actions {
                width: 100%;
                justify-content: flex-start;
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
            <h1>Manage User Issues</h1>
            <p>Address and resolve user complaints</p>
        </div>
    </section>

    <!-- Issue Management -->
    <section class="issue-management">
        <div class="container">
            <!-- Stats Summary -->
            <div class="stats-summary">
                <div class="summary-card">
                    <div class="summary-value"><?php echo isset($stats['open_count']) ? $stats['open_count'] : 0; ?></div>
                    <div class="summary-label">Open Issues</div>
                </div>
                <div class="summary-card">
                    <div class="summary-value"><?php echo isset($stats['progress_count']) ? $stats['progress_count'] : 0; ?></div>
                    <div class="summary-label">In Progress</div>
                </div>
                <div class="summary-card">
                    <div class="summary-value"><?php echo isset($stats['resolved_count']) ? $stats['resolved_count'] : 0; ?></div>
                    <div class="summary-label">Resolved</div>
                </div>
                <div class="summary-card">
                    <div class="summary-value"><?php echo isset($stats['total_count']) ? $stats['total_count'] : 0; ?></div>
                    <div class="summary-label">Total Issues</div>
                </div>
            </div>

            <!-- Filter Section -->
            <form method="GET" action="" class="filter-section">
                <div class="filter-group">
                    <label>Status Filter</label>
                    <select name="status">
                        <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Issues</option>
                        <option value="open" <?php echo $status_filter == 'open' ? 'selected' : ''; ?>>Open</option>
                        <option value="in-progress" <?php echo $status_filter == 'in-progress' ? 'selected' : ''; ?>>In Progress</option>
                        <option value="resolved" <?php echo $status_filter == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Type Filter</label>
                    <select name="type">
                        <option value="all" <?php echo $type_filter == 'all' ? 'selected' : ''; ?>>All Types</option>
                        <option value="missed" <?php echo $type_filter == 'missed' ? 'selected' : ''; ?>>Missed Pickup</option>
                        <option value="wrong" <?php echo $type_filter == 'wrong' ? 'selected' : ''; ?>>Wrong Collection</option>
                        <option value="damage" <?php echo $type_filter == 'damage' ? 'selected' : ''; ?>>Damaged Bin</option>
                        <option value="staff" <?php echo $type_filter == 'staff' ? 'selected' : ''; ?>>Staff Behavior</option>
                        <option value="other" <?php echo $type_filter == 'other' ? 'selected' : ''; ?>>Other Issue</option>
                    </select>
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn-filter">Apply Filter</button>
                    <a href="issues.php" class="btn-reset">Reset</a>
                </div>
            </form>

            <!-- Issues List -->
            <div id="issuesList">
                <?php if (empty($issues)): ?>
                    <div class="empty-state">
                        <img src="https://cdn-icons-png.flaticon.com/512/4076/4076557.png" alt="No issues">
                        <p>No issues reported</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($issues as $issue): ?>
                        <div class="issue-card <?php echo $issue['status']; ?>" data-id="<?php echo $issue['id']; ?>" data-type="<?php echo $issue['type']; ?>" data-status="<?php echo $issue['status']; ?>">
                            <div class="issue-info">
                                <div class="issue-header">
                                    <div class="issue-title">
                                        <img src="<?php echo $issue_icons[$issue['type']]; ?>" alt="<?php echo $issue_names[$issue['type']]; ?>">
                                        <h3><?php echo $issue_names[$issue['type']]; ?> - <?php echo htmlspecialchars($issue['user_name']); ?></h3>
                                    </div>
                                    <span class="status-badge status-<?php echo $issue['status']; ?>">
                                        <?php echo ucfirst($issue['status']); ?>
                                    </span>
                                </div>
                                <div class="issue-description">
                                    <?php echo htmlspecialchars(substr($issue['description'], 0, 150)); ?>...
                                </div>
                                <div class="issue-meta">
                                    <span><img src="https://cdn-icons-png.flaticon.com/512/2088/2088617.png" alt="Date"> Reported: <?php echo date('M d, Y', strtotime($issue['created_at'])); ?></span>
                                    <span><img src="https://cdn-icons-png.flaticon.com/512/1827/1827381.png" alt="Ticket"> Ticket: <?php echo $issue['ticket_id']; ?></span>
                                </div>
                            </div>
                            <div class="issue-actions">
                                <?php if ($issue['status'] == 'open'): ?>
                                    <button class="btn-start" onclick="startIssue(<?php echo $issue['id']; ?>)">Start Progress</button>
                                    <button class="btn-view" onclick="viewDetails(<?php echo $issue['id']; ?>)">View Details</button>
                                <?php elseif ($issue['status'] == 'in-progress'): ?>
                                    <button class="btn-resolve" onclick="resolveIssue(<?php echo $issue['id']; ?>)">Mark Resolved</button>
                                    <button class="btn-view" onclick="viewDetails(<?php echo $issue['id']; ?>)">View Details</button>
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

    <!-- Modal for View Details -->
    <div id="issueModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h3>Issue Details</h3>
            <div id="modalContent"></div>
            <div class="modal-actions">
                <button class="btn-cancel-modal" onclick="closeModal()">Close</button>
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
        let currentIssueId = null;

        function showToast(message, isError) {
            var toast = document.createElement('div');
            toast.className = 'toast' + (isError ? ' error' : '');
            toast.textContent = message;
            document.body.appendChild(toast);
            setTimeout(function() { toast.remove(); }, 3000);
        }

        function startIssue(issueId) {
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
            xhr.send('action=start&issue_id=' + issueId);
        }

        function resolveIssue(issueId) {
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
            xhr.send('action=resolve&issue_id=' + issueId);
        }

        function viewDetails(issueId) {
            var xhr = new XMLHttpRequest();
            xhr.open('POST', window.location.href, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4 && xhr.status === 200) {
                    var response = JSON.parse(xhr.responseText);
                    if (response.success && response.issue) {
                        var i = response.issue;
                        var typeNames = {
                            'missed': 'Missed Pickup', 'wrong': 'Wrong Collection',
                            'damage': 'Damaged Bin', 'staff': 'Staff Behavior', 'other': 'Other Issue'
                        };
                        var html = '<div style="margin-bottom:15px"><strong>Ticket ID:</strong> ' + i.ticket_id + '</div>';
                        html += '<div style="margin-bottom:15px"><strong>User:</strong> ' + i.user_name + '</div>';
                        html += '<div style="margin-bottom:15px"><strong>Email:</strong> ' + i.user_email + '</div>';
                        html += '<div style="margin-bottom:15px"><strong>Phone:</strong> ' + i.user_phone + '</div>';
                        html += '<div style="margin-bottom:15px"><strong>Type:</strong> ' + (typeNames[i.type] || i.type) + '</div>';
                        html += '<div style="margin-bottom:15px"><strong>Description:</strong><br>' + i.description + '</div>';
                        html += '<div style="margin-bottom:15px"><strong>Status:</strong> ' + i.status + '</div>';
                        html += '<div style="margin-bottom:15px"><strong>Reported:</strong> ' + i.created_at + '</div>';
                        if (i.resolved_at) html += '<div><strong>Resolved:</strong> ' + i.resolved_at + '</div>';
                        document.getElementById('modalContent').innerHTML = html;
                        document.getElementById('issueModal').style.display = 'flex';
                    }
                }
            };
            xhr.send('action=get_details&issue_id=' + issueId);
        }

        function closeModal() {
            document.getElementById('issueModal').style.display = 'none';
        }

        window.onclick = function(e) {
            if (e.target === document.getElementById('issueModal')) closeModal();
        }
    </script>
</body>
</html>