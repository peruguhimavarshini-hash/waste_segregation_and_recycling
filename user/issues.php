<?php
// issues.php - Report Issues Page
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

// Get user's reported issues
$issues_sql = "SELECT * FROM issues WHERE user_id = ? ORDER BY created_at DESC LIMIT 10";
$issues_stmt = $conn->prepare($issues_sql);
$issues_stmt->bind_param("i", $user_id);
$issues_stmt->execute();
$issues_result = $issues_stmt->get_result();
$user_issues = $issues_result->fetch_all(MYSQLI_ASSOC);

// Get user's pickups for dropdown - FIXED: removed pickup_id column
$pickups_sql = "SELECT id, waste_type, pickup_date FROM pickups WHERE user_id = ? AND status IN ('pending', 'assigned', 'completed') ORDER BY pickup_date DESC";
$pickups_stmt = $conn->prepare($pickups_sql);
$pickups_stmt->bind_param("i", $user_id);
$pickups_stmt->execute();
$pickups_result = $pickups_stmt->get_result();
$user_pickups = $pickups_result->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Issues - EcoWaste</title>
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

        /* Issue Form Section */
        .issue-form-section {
            padding: 60px 0;
        }

        .form-container {
            background: white;
            border-radius: 25px;
            padding: 40px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            margin-bottom: 50px;
        }

        .form-container h2 {
            color: #1a5c1a;
            margin-bottom: 25px;
            font-size: 1.8rem;
            position: relative;
            display: inline-block;
        }

        .form-container h2:after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 0;
            width: 50px;
            height: 3px;
            background: #ffd700;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #1a5c1a;
        }

        .input-with-icon {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-with-icon img {
            position: absolute;
            left: 15px;
            width: 20px;
            height: 20px;
            opacity: 0.6;
            z-index: 1;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px 12px 48px;
            border: 2px solid #e0e8e0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s;
            font-family: inherit;
        }

        .form-group textarea {
            padding: 12px 15px;
            resize: vertical;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #2e7d32;
            box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.1);
        }

        .file-upload {
            position: relative;
            display: inline-block;
            width: 100%;
        }

        .file-upload input {
            padding: 12px 15px;
            cursor: pointer;
        }

        .btn-primary {
            background: linear-gradient(135deg, #2e7d32, #1a5c1a);
            color: white;
            padding: 14px 30px;
            border: none;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            width: 100%;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(46, 125, 50, 0.3);
        }

        /* Issue History Section */
        .issue-history {
            background: white;
            border-radius: 25px;
            padding: 40px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }

        .issue-history h2 {
            color: #1a5c1a;
            margin-bottom: 25px;
            font-size: 1.5rem;
            position: relative;
            display: inline-block;
        }

        .issue-history h2:after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 0;
            width: 50px;
            height: 3px;
            background: #ffd700;
        }

        .issue-card {
            background: #f8faf5;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            transition: all 0.3s;
            border-left: 4px solid;
        }

        .issue-card:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .issue-card.missed { border-left-color: #f44336; }
        .issue-card.wrong { border-left-color: #ff9800; }
        .issue-card.damage { border-left-color: #2196f3; }
        .issue-card.staff { border-left-color: #9c27b0; }
        .issue-card.other { border-left-color: #607d8b; }
        .issue-card.resolved { border-left-color: #4caf50; }

        .issue-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 12px;
        }

        .issue-type {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .issue-type img {
            width: 24px;
            height: 24px;
        }

        .issue-type h4 {
            color: #1a5c1a;
        }

        .issue-status {
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .status-open {
            background: #fff3cd;
            color: #856404;
        }

        .status-in-progress {
            background: #cce5ff;
            color: #004085;
        }

        .status-resolved {
            background: #d4edda;
            color: #155724;
        }

        .issue-description {
            color: #5a6e5a;
            margin: 10px 0;
            padding-left: 34px;
        }

        .issue-meta {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            margin-top: 10px;
            padding-left: 34px;
            font-size: 0.85rem;
            color: #8a9e8a;
        }

        .issue-meta span {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .issue-meta img {
            width: 16px;
            height: 16px;
            opacity: 0.6;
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
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .form-container, .issue-history {
                padding: 25px;
            }
            
            .issue-header {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }
            
            .issue-description, .issue-meta {
                padding-left: 0;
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

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>Report an Issue</h1>
            <p>Let us know about any problems you're experiencing</p>
        </div>
    </section>

    <!-- Issue Form Section -->
    <section class="issue-form-section">
        <div class="container">
            <!-- Report Form -->
            <div class="form-container">
                <h2>Report New Issue</h2>
                
                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($_GET['success']); ?></div>
                <?php endif; ?>
                
                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($_GET['error']); ?></div>
                <?php endif; ?>

                <form method="POST" action="process_issue.php" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Issue Type</label>
                            <div class="input-with-icon">
                                <img src="https://cdn-icons-png.flaticon.com/512/2584/2584618.png" alt="Issue Type">
                                <select name="issue_type" required>
                                    <option value="">Select issue type</option>
                                    <option value="missed">Missed Pickup</option>
                                    <option value="wrong">Wrong Collection</option>
                                    <option value="damage">Damaged Bin</option>
                                    <option value="staff">Staff Behavior</option>
                                    <option value="other">Other Issue</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Related Pickup (if applicable)</label>
                            <div class="input-with-icon">
                                <img src="https://cdn-icons-png.flaticon.com/512/1827/1827381.png" alt="ID">
                                <select name="pickup_id">
                                    <option value="">Select a pickup</option>
                                    <?php foreach ($user_pickups as $pickup): ?>
                                        <option value="<?php echo $pickup['id']; ?>">
                                            Pickup #<?php echo $pickup['id']; ?> - <?php echo ucfirst($pickup['waste_type']); ?> (<?php echo date('M d, Y', strtotime($pickup['pickup_date'])); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Issue Description</label>
                        <textarea name="description" rows="4" placeholder="Please describe the issue in detail. Include relevant information like date, time, and location." required></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Upload Photo (Optional)</label>
                            <div class="file-upload">
                                <input type="file" name="photo" accept="image/*">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Contact Number</label>
                            <div class="input-with-icon">
                                <img src="https://cdn-icons-png.flaticon.com/512/724/724664.png" alt="Phone">
                                <input type="tel" name="contact_number" placeholder="Your phone number for follow-up">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn-primary">Submit Issue</button>
                </form>
            </div>

            <!-- Issue History -->
            <div class="issue-history">
                <h2>Your Reported Issues</h2>
                <div id="issueHistory">
                    <?php if (empty($user_issues)): ?>
                        <div class="empty-state">
                            <img src="https://cdn-icons-png.flaticon.com/512/4076/4076557.png" alt="No issues">
                            <p>No issues reported yet</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($user_issues as $issue): ?>
                            <?php
                            $type_class = $issue['type'];
                            $status_class = $issue['status'];
                            $type_name = ucfirst(str_replace('_', ' ', $issue['type']));
                            ?>
                            <div class="issue-card <?php echo $type_class; ?>">
                                <div class="issue-header">
                                    <div class="issue-type">
                                        <img src="https://cdn-icons-png.flaticon.com/512/2584/2584618.png" alt="<?php echo $type_name; ?>">
                                        <h4><?php echo $type_name; ?></h4>
                                    </div>
                                    <div class="issue-status status-<?php echo $status_class; ?>">
                                        <?php echo ucfirst($status_class); ?>
                                    </div>
                                </div>
                                <div class="issue-description">
                                    <?php echo htmlspecialchars($issue['description']); ?>
                                </div>
                                <div class="issue-meta">
                                    <span><img src="https://cdn-icons-png.flaticon.com/512/1827/1827381.png" alt="Ticket"> Ticket: <?php echo $issue['ticket_id']; ?></span>
                                    <span><img src="https://cdn-icons-png.flaticon.com/512/2088/2088617.png" alt="Date"> Reported: <?php echo date('M d, Y', strtotime($issue['created_at'])); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; 2024 EcoWaste. All rights reserved. | Together for a Greener Planet</p>
        </div>
    </footer>
</body>
</html>