<?php
// profile.php - User Profile Page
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

// Get user data
$user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Get user stats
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

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - EcoWaste</title>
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

        /* Profile Section */
        .profile-section {
            padding: 60px 0;
        }

        .profile-container {
            display: grid;
            grid-template-columns: 320px 1fr;
            gap: 50px;
            background: white;
            border-radius: 25px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }

        /* Profile Image Side */
        .profile-image-side {
            background: linear-gradient(135deg, #1a5c1a, #2e7d32);
            padding: 40px 30px;
            text-align: center;
            color: white;
        }

        .profile-avatar {
            position: relative;
            display: inline-block;
            margin-bottom: 20px;
        }

        .profile-avatar img {
            width: 180px;
            height: 180px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #ffd700;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }

        .upload-btn {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: #ffd700;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }

        .upload-btn:hover {
            transform: scale(1.1);
        }

        .upload-btn img {
            width: 20px;
            height: 20px;
        }

        .profile-name {
            font-size: 1.5rem;
            margin: 15px 0 5px;
        }

        .profile-email {
            font-size: 0.85rem;
            opacity: 0.9;
        }

        .profile-stats {
            display: flex;
            justify-content: center;
            gap: 25px;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.2);
        }

        .stat {
            text-align: center;
        }

        .stat-value {
            font-size: 1.3rem;
            font-weight: bold;
            color: #ffd700;
        }

        .stat-label {
            font-size: 0.7rem;
            opacity: 0.9;
        }

        /* Profile Form Side */
        .profile-form-side {
            padding: 40px;
        }

        .profile-form-side h2 {
            color: #1a5c1a;
            margin-bottom: 25px;
            font-size: 1.5rem;
            position: relative;
            display: inline-block;
        }

        .profile-form-side h2:after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 0;
            width: 50px;
            height: 3px;
            background: #ffd700;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #1a5c1a;
            font-size: 0.85rem;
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
        .form-group textarea {
            width: 100%;
            padding: 12px 15px 12px 48px;
            border: 2px solid #e0e8e0;
            border-radius: 12px;
            font-size: 0.95rem;
            transition: all 0.3s;
            font-family: inherit;
        }

        .form-group textarea {
            padding: 12px 15px;
            resize: vertical;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #2e7d32;
            box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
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
        @media (max-width: 992px) {
            .profile-container {
                grid-template-columns: 1fr;
            }
        }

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
            
            .profile-stats {
                flex-wrap: wrap;
                gap: 15px;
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
            <h1>My Profile</h1>
            <p>Manage your account information</p>
        </div>
    </section>

    <!-- Profile Section -->
    <section class="profile-section">
        <div class="container">
            <div class="profile-container">
                <!-- Left Side - Profile Image & Stats -->
                <div class="profile-image-side">
                    <div class="profile-avatar">
                        <img src="<?php echo $user['avatar'] ?: 'https://randomuser.me/api/portraits/default.jpg'; ?>" alt="Profile Picture" id="profileImg">
                        <button class="upload-btn" onclick="changePhoto()">
                            <img src="https://cdn-icons-png.flaticon.com/512/1250/1250615.png" alt="Upload">
                        </button>
                    </div>
                    <h2 class="profile-name"><?php echo htmlspecialchars($user['name']); ?></h2>
                    <p class="profile-email"><?php echo htmlspecialchars($user['email']); ?></p>
                    <div class="profile-stats">
                        <div class="stat">
                            <div class="stat-value"><?php echo number_format($stats['total_points']); ?></div>
                            <div class="stat-label">Eco Points</div>
                        </div>
                        <div class="stat">
                            <div class="stat-value"><?php echo $stats['total_pickups']; ?></div>
                            <div class="stat-label">Pickups</div>
                        </div>
                        <div class="stat">
                            <div class="stat-value"><?php echo round($stats['total_waste']); ?></div>
                            <div class="stat-label">kg Recycled</div>
                        </div>
                    </div>
                </div>

                <!-- Right Side - Edit Form -->
                <div class="profile-form-side">
                    <h2>Edit Profile</h2>
                    
                    <?php if (isset($_GET['success'])): ?>
                        <div class="alert alert-success">Profile updated successfully!</div>
                    <?php endif; ?>
                    
                    <?php if (isset($_GET['error'])): ?>
                        <div class="alert alert-error"><?php echo htmlspecialchars($_GET['error']); ?></div>
                    <?php endif; ?>

                    <form method="POST" action="update_profile.php">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Full Name</label>
                                <div class="input-with-icon">
                                    <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="User">
                                    <input type="text" name="fullname" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Email Address</label>
                                <div class="input-with-icon">
                                    <img src="https://cdn-icons-png.flaticon.com/512/542/542638.png" alt="Email">
                                    <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                </div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Phone Number</label>
                                <div class="input-with-icon">
                                    <img src="https://cdn-icons-png.flaticon.com/512/724/724664.png" alt="Phone">
                                    <input type="tel" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Date of Birth</label>
                                <div class="input-with-icon">
                                    <img src="https://cdn-icons-png.flaticon.com/512/2910/2910776.png" alt="Calendar">
                                    <input type="date" name="dob" value="<?php echo htmlspecialchars($user['dob'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Address</label>
                            <textarea name="address" rows="3"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>City</label>
                                <input type="text" name="city" value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label>Postal Code</label>
                                <input type="text" name="postal_code" value="<?php echo htmlspecialchars($user['postal_code'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>New Password (leave blank to keep current)</label>
                            <div class="input-with-icon">
                                <img src="https://cdn-icons-png.flaticon.com/512/1040/1040249.png" alt="Password">
                                <input type="password" name="new_password" placeholder="Enter new password">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Confirm New Password</label>
                            <div class="input-with-icon">
                                <img src="https://cdn-icons-png.flaticon.com/512/1040/1040249.png" alt="Confirm Password">
                                <input type="password" name="confirm_password" placeholder="Confirm new password">
                            </div>
                        </div>

                        <button type="submit" class="btn-primary">Update Profile</button>
                    </form>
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
        // Change profile photo
        function changePhoto() {
            const input = document.createElement('input');
            input.type = 'file';
            input.accept = 'image/*';
            input.onchange = function(e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(event) {
                        document.getElementById('profileImg').src = event.target.result;
                        // Here you would upload to server via AJAX
                        alert('Photo updated! (Would save to server in production)');
                    };
                    reader.readAsDataURL(file);
                }
            };
            input.click();
        }
    </script>
</body>
</html>