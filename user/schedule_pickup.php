<?php
// pickup.php - Schedule Pickup Page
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

// Get user address for pre-filling
$user_sql = "SELECT name, address, phone FROM users WHERE id = ?";
$user_stmt = $conn->prepare($user_sql);
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

// Get upcoming pickups
$pickups_sql = "SELECT * FROM pickups WHERE user_id = ? AND status IN ('pending', 'assigned') ORDER BY pickup_date ASC LIMIT 5";
$pickups_stmt = $conn->prepare($pickups_sql);
$pickups_stmt->bind_param("i", $user_id);
$pickups_stmt->execute();
$pickups_result = $pickups_stmt->get_result();
$upcoming_pickups = $pickups_result->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Pickup - EcoWaste</title>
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

        /* Pickup Form Section */
        .pickup-form-section {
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

        /* Points Preview */
        .points-preview {
            background: linear-gradient(135deg, #ffd700, #ffed4a);
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
        }

        .points-preview span {
            color: #1a5c1a;
            font-weight: bold;
        }

        .points-value {
            font-size: 1.5rem;
            font-weight: bold;
            color: #1a5c1a;
        }

        /* Upcoming Pickups Section */
        .upcoming-pickups {
            background: white;
            border-radius: 25px;
            padding: 40px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }

        .upcoming-pickups h2 {
            color: #1a5c1a;
            margin-bottom: 25px;
            font-size: 1.5rem;
            position: relative;
            display: inline-block;
        }

        .upcoming-pickups h2:after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 0;
            width: 50px;
            height: 3px;
            background: #ffd700;
        }

        .pickup-card {
            background: #f8faf5;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            transition: all 0.3s;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .pickup-card:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .pickup-info {
            flex: 1;
        }

        .pickup-info h4 {
            color: #1a5c1a;
            margin-bottom: 8px;
        }

        .pickup-info p {
            color: #5a6e5a;
            font-size: 0.9rem;
            margin: 4px 0;
        }

        .pickup-status {
            padding: 6px 15px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: bold;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-confirmed {
            background: #d4edda;
            color: #155724;
        }

        .status-assigned {
            background: #cce5ff;
            color: #004085;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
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
            
            .form-container, .upcoming-pickups {
                padding: 25px;
            }
            
            .pickup-card {
                flex-direction: column;
                text-align: center;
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
            <h1>Schedule a Pickup</h1>
            <p>Request waste collection from your doorstep</p>
        </div>
    </section>

    <!-- Pickup Form Section -->
    <section class="pickup-form-section">
        <div class="container">
            <!-- Schedule Form -->
            <div class="form-container">
                <h2>Schedule New Pickup</h2>
                
                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($_GET['success']); ?></div>
                <?php endif; ?>
                
                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($_GET['error']); ?></div>
                <?php endif; ?>

                <form method="POST" action="process_pickup.php">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Waste Type</label>
                            <div class="input-with-icon">
                                <img src="https://cdn-icons-png.flaticon.com/512/2948/2948036.png" alt="Waste Type">
                                <select name="waste_type" id="wasteType" required onchange="updatePointsPreview()">
                                    <option value="">Select waste type</option>
                                    <option value="wet">Wet Waste (Organic)</option>
                                    <option value="dry">Dry Waste (Recyclable)</option>
                                    <option value="ewaste">E-Waste</option>
                                    <option value="hazardous">Hazardous Waste</option>
                                    <option value="mixed">Mixed Waste</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Estimated Quantity (kg)</label>
                            <div class="input-with-icon">
                                <img src="https://cdn-icons-png.flaticon.com/512/3369/3369040.png" alt="Weight">
                                <input type="number" name="quantity" id="quantity" step="0.5" min="0.5" required oninput="updatePointsPreview()">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Pickup Address</label>
                        <div class="input-with-icon">
                            <img src="https://cdn-icons-png.flaticon.com/512/684/684908.png" alt="Address">
                            <textarea name="address" rows="3" required placeholder="Enter your complete address"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Preferred Date</label>
                            <div class="input-with-icon">
                                <img src="https://cdn-icons-png.flaticon.com/512/2910/2910776.png" alt="Date">
                                <input type="date" name="pickup_date" id="pickupDate" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Preferred Time Slot</label>
                            <div class="input-with-icon">
                                <img src="https://cdn-icons-png.flaticon.com/512/2088/2088617.png" alt="Time">
                                <select name="time_slot" id="timeSlot" required>
                                    <option value="">Select time slot</option>
                                    <option value="morning">Morning (9AM - 12PM)</option>
                                    <option value="afternoon">Afternoon (12PM - 3PM)</option>
                                    <option value="evening">Evening (3PM - 6PM)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Special Instructions (Optional)</label>
                        <textarea name="instructions" rows="2" placeholder="Gate code, floor number, landmark, etc."></textarea>
                    </div>

                    <!-- Points Preview -->
                    <div class="points-preview" id="pointsPreview" style="display: none;">
                        <span>You will earn:</span>
                        <span class="points-value" id="pointsToEarn">0</span>
                        <span>Eco Points</span>
                    </div>

                    <button type="submit" class="btn-primary">Schedule Pickup</button>
                </form>
            </div>

            <!-- Upcoming Pickups -->
            <div class="upcoming-pickups">
                <h2>Upcoming Pickups</h2>
                <div id="upcomingList">
                    <?php if (empty($upcoming_pickups)): ?>
                        <div class="empty-state">
                            <img src="https://cdn-icons-png.flaticon.com/512/4076/4076557.png" alt="No pickups">
                            <p>No upcoming pickups scheduled</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($upcoming_pickups as $pickup): ?>
                            <div class="pickup-card">
                                <div class="pickup-info">
                                    <h4><?php echo ucfirst($pickup['waste_type']); ?> Waste - <?php echo $pickup['quantity']; ?> kg</h4>
                                    <p>📍 <?php echo htmlspecialchars(substr($pickup['address'], 0, 50)); ?>...</p>
                                    <p>📅 <?php echo date('F j, Y', strtotime($pickup['pickup_date'])); ?> | 
                                    🕐 <?php echo ucfirst($pickup['time_slot']); ?> (<?php echo $pickup['time_slot'] == 'morning' ? '9AM-12PM' : ($pickup['time_slot'] == 'afternoon' ? '12PM-3PM' : '3PM-6PM'); ?>)</p>
                                    <?php if (!empty($pickup['instructions'])): ?>
                                        <p>📝 <?php echo htmlspecialchars($pickup['instructions']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="pickup-status status-<?php echo $pickup['status']; ?>">
                                    <?php echo ucfirst($pickup['status']); ?>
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

    <script>
        // Set minimum date to today
        const dateInput = document.getElementById('pickupDate');
        const today = new Date().toISOString().split('T')[0];
        dateInput.min = today;
        
        // Points calculation
        function updatePointsPreview() {
            const wasteType = document.getElementById('wasteType').value;
            const quantity = parseFloat(document.getElementById('quantity').value);
            const pointsPreview = document.getElementById('pointsPreview');
            
            if (wasteType && quantity && quantity > 0) {
                let pointsPerKg = 10;
                if (wasteType === 'ewaste') pointsPerKg = 15;
                if (wasteType === 'hazardous') pointsPerKg = 20;
                if (wasteType === 'mixed') pointsPerKg = 8;
                
                const points = Math.floor(quantity * pointsPerKg);
                document.getElementById('pointsToEarn').textContent = points;
                pointsPreview.style.display = 'flex';
            } else {
                pointsPreview.style.display = 'none';
            }
        }
    </script>
</body>
</html>