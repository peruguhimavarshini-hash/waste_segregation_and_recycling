<?php
// File: rewards.php

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database configuration
if (file_exists('config/db.php')) {
    require_once 'config/db.php';
}

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userRole = $_SESSION['user_role'] ?? null;
$userName = $_SESSION['user_name'] ?? '';
$userEmail = $_SESSION['user_email'] ?? '';
$userPoints = $_SESSION['user_points'] ?? 0;

// If not logged in, redirect to login page
if (!$isLoggedIn) {
    header('Location: login.php');
    exit();
}

// Page variables
$pageTitle = "Rewards - EcoWaste";
$currentYear = date('Y');

// Rewards data (can be fetched from database)
$rewards = [
    [
        'id' => 1,
        'name' => 'Eco-Friendly Pen',
        'points' => 100,
        'icon' => 'https://cdn-icons-png.flaticon.com/512/2972/2972633.png',
        'description' => 'A pen made from recycled materials. Eco-friendly and sustainable.'
    ],
    [
        'id' => 2,
        'name' => 'Reusable Shopping Bag',
        'points' => 250,
        'icon' => 'https://cdn-icons-png.flaticon.com/512/4101/4101907.png',
        'description' => 'Eco-friendly jute shopping bag. Durable and washable.'
    ],
    [
        'id' => 3,
        'name' => 'Plant a Tree',
        'points' => 500,
        'icon' => 'https://cdn-icons-png.flaticon.com/512/2324/2324465.png',
        'description' => 'We will plant a tree in your name and send you a certificate.'
    ],
    [
        'id' => 4,
        'name' => '₹500 Gift Voucher',
        'points' => 1000,
        'icon' => 'https://cdn-icons-png.flaticon.com/512/3132/3132699.png',
        'description' => 'Shopping voucher for partner stores. Valid for 6 months.'
    ],
    [
        'id' => 5,
        'name' => 'Stainless Steel Water Bottle',
        'points' => 750,
        'icon' => 'https://cdn-icons-png.flaticon.com/512/4246/4246966.png',
        'description' => 'Eco-friendly reusable water bottle. Keeps drinks hot or cold.'
    ],
    [
        'id' => 6,
        'name' => 'Compost Bin',
        'points' => 1500,
        'icon' => 'https://cdn-icons-png.flaticon.com/512/2948/2948036.png',
        'description' => 'Home composting kit. Turn kitchen waste into nutrient-rich compost.'
    ]
];

// Points history data (can be fetched from database)
$pointsHistory = [
    [
        'description' => 'Waste Pickup - 5kg Dry Waste',
        'points' => 50,
        'type' => 'earned',
        'date' => date('M d, Y', strtotime('-5 days'))
    ],
    [
        'description' => 'Waste Pickup - 3kg Wet Waste',
        'points' => 30,
        'type' => 'earned',
        'date' => date('M d, Y', strtotime('-10 days'))
    ],
    [
        'description' => 'Segregation Quiz Completed',
        'points' => 10,
        'type' => 'earned',
        'date' => date('M d, Y', strtotime('-12 days'))
    ],
    [
        'description' => 'Waste Pickup - 2kg E-Waste',
        'points' => 20,
        'type' => 'earned',
        'date' => date('M d, Y', strtotime('-15 days'))
    ],
    [
        'description' => 'Referral Bonus - John D.',
        'points' => 100,
        'type' => 'earned',
        'date' => date('M d, Y', strtotime('-19 days'))
    ]
];

// Calculate next reward threshold
$nextRewardThreshold = ceil($userPoints / 500) * 500;
if ($nextRewardThreshold <= $userPoints) {
    $nextRewardThreshold = $userPoints + 500;
}
$pointsNeeded = $nextRewardThreshold - $userPoints;
$progressPercentage = ($userPoints % 500) / 500 * 100;

// Handle reward redemption via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');
    
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
    $rewardId = $input['reward_id'] ?? 0;
    $rewardName = $input['reward_name'] ?? '';
    $rewardPoints = $input['reward_points'] ?? 0;
    
    if ($action === 'redeem') {
        if ($userPoints >= $rewardPoints) {
            // Update points in database
            if (file_exists('config/db.php') && function_exists('getConnection')) {
                try {
                    $conn = getConnection();
                    $updateStmt = $conn->prepare("UPDATE users SET points = points - ? WHERE id = ?");
                    $updateStmt->execute([$rewardPoints, $_SESSION['user_id']]);
                    
                    // Insert redemption record
                    $insertStmt = $conn->prepare("
                        INSERT INTO reward_redemptions (user_id, reward_name, points_spent, status, redeemed_at) 
                        VALUES (?, ?, ?, 'completed', NOW())
                    ");
                    $insertStmt->execute([$_SESSION['user_id'], $rewardName, $rewardPoints]);
                    
                    // Insert into points history
                    $historyStmt = $conn->prepare("
                        INSERT INTO points_history (user_id, points, type, source, description, created_at) 
                        VALUES (?, ?, 'redeemed', 'reward', ?, NOW())
                    ");
                    $historyStmt->execute([$_SESSION['user_id'], $rewardPoints, "Redeemed: $rewardName"]);
                    
                } catch (PDOException $e) {
                    // Log error but continue
                }
            }
            
            // Update session points
            $_SESSION['user_points'] -= $rewardPoints;
            
            echo json_encode([
                'success' => true,
                'message' => "Successfully redeemed $rewardName!",
                'new_points' => $_SESSION['user_points'],
                'points_needed' => $pointsNeeded
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => "Insufficient points! Need " . ($rewardPoints - $userPoints) . " more points."
            ]);
        }
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
        }

        .nav-links a:hover {
            color: #c8e6c9;
            transform: translateY(-2px);
        }

        .points-badge {
            background: #ffd700;
            color: #1a5c1a;
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: bold;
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

        /* Points Section */
        .points-section {
            padding: 60px 0 30px;
        }

        .points-card {
            background: linear-gradient(135deg, #ffd700, #ffed4a);
            text-align: center;
            padding: 40px;
            border-radius: 25px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            max-width: 500px;
            margin: 0 auto;
        }

        .points-card h2 {
            color: #1a5c1a;
            margin-bottom: 20px;
        }

        .points-display {
            font-size: 4rem;
            font-weight: bold;
            color: #1a5c1a;
            margin: 20px 0;
        }

        .points-progress {
            width: 100%;
            height: 12px;
            background: #ddd;
            border-radius: 10px;
            overflow: hidden;
            margin: 20px 0;
        }

        .progress-bar {
            height: 100%;
            background: linear-gradient(90deg, #2e7d32, #4caf50);
            transition: width 0.5s ease;
            border-radius: 10px;
        }

        .points-card p {
            color: #1a5c1a;
            font-weight: 500;
        }

        /* Rewards Section */
        .rewards-list {
            padding: 30px 0 60px;
        }

        .rewards-list h2 {
            text-align: center;
            font-size: 2rem;
            color: #1a5c1a;
            margin-bottom: 40px;
            position: relative;
        }

        .rewards-list h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #ffd700;
        }

        .rewards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
        }

        .reward-card {
            background: white;
            padding: 35px 25px;
            text-align: center;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .reward-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.12);
        }

        .reward-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #ffd700, #ffed4a);
        }

        .reward-icon img {
            width: 70px;
            height: 70px;
            margin-bottom: 20px;
        }

        .reward-card h3 {
            color: #1a5c1a;
            margin-bottom: 10px;
            font-size: 1.3rem;
        }

        .reward-card p {
            color: #5a6e5a;
            margin-bottom: 20px;
            font-weight: bold;
        }

        .btn-redeem {
            background: linear-gradient(135deg, #2e7d32, #1a5c1a);
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-redeem:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 125, 50, 0.3);
        }

        .btn-redeem:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }

        /* Points History Section */
        .points-history {
            padding: 40px 0 60px;
            background: white;
        }

        .points-history h2 {
            text-align: center;
            font-size: 1.8rem;
            color: #1a5c1a;
            margin-bottom: 30px;
            position: relative;
        }

        .points-history h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #ffd700;
        }

        .history-table {
            max-width: 700px;
            margin: 0 auto;
            background: #f8faf5;
            border-radius: 15px;
            overflow: hidden;
        }

        .history-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 25px;
            border-bottom: 1px solid #e0e8e0;
            transition: background 0.3s;
        }

        .history-item:hover {
            background: #e8f0e8;
        }

        .history-item:last-child {
            border-bottom: none;
        }

        .history-desc {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .history-desc i {
            font-size: 1.2rem;
            width: 24px;
            color: #2e7d32;
        }

        .history-points {
            font-weight: bold;
        }

        .history-points.earned {
            color: #2e7d32;
        }

        .history-points.redeemed {
            color: #f44336;
        }

        .history-date {
            color: #5a6e5a;
            font-size: 0.85rem;
        }

        /* Toast Notification */
        .toast {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: #2e7d32;
            color: white;
            padding: 15px 25px;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
            z-index: 1100;
            animation: slideIn 0.3s ease;
        }

        .toast.error {
            background: #f44336;
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        /* Loading Spinner */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid #fff;
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 0.6s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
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
                padding: 0;
            }
            
            .page-header h1 {
                font-size: 1.8rem;
            }
            
            .points-card {
                margin: 0 20px;
                padding: 30px 20px;
            }
            
            .points-display {
                font-size: 3rem;
            }
            
            .rewards-grid {
                grid-template-columns: 1fr;
            }
            
            .history-item {
                flex-direction: column;
                text-align: center;
                gap: 10px;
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
                <li><a href="schedule_pickup.php">Schedule Pickup</a></li>
                <li><a href="report_issues.php">Report Issues</a></li>
                <li><a href="rewards.php">Rewards</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li><span class="points-badge">⭐ <?php echo number_format($userPoints); ?> pts</span></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>Your Rewards</h1>
            <p>Earn points and redeem exciting rewards</p>
        </div>
    </section>

    <!-- Points Section -->
    <section class="points-section">
        <div class="container">
            <div class="points-card">
                <h2>Your Eco Points</h2>
                <div class="points-display" id="userPoints"><?php echo number_format($userPoints); ?></div>
                <div class="points-progress">
                    <div class="progress-bar" id="pointsProgress" style="width: <?php echo $progressPercentage; ?>%"></div>
                </div>
                <p>Next reward at <?php echo number_format($nextRewardThreshold); ?> points (<?php echo number_format($pointsNeeded); ?> more points needed)</p>
            </div>
        </div>
    </section>

    <!-- Rewards List Section -->
    <section class="rewards-list">
        <div class="container">
            <h2>Available Rewards</h2>
            <div class="rewards-grid" id="rewardsGrid">
                <?php foreach ($rewards as $reward): ?>
                <div class="reward-card" data-points="<?php echo $reward['points']; ?>">
                    <div class="reward-icon">
                        <img src="<?php echo $reward['icon']; ?>" alt="<?php echo htmlspecialchars($reward['name']); ?>">
                    </div>
                    <h3><?php echo htmlspecialchars($reward['name']); ?></h3>
                    <p><?php echo number_format($reward['points']); ?> Points</p>
                    <button class="btn-redeem" 
                            data-reward-id="<?php echo $reward['id']; ?>"
                            data-reward-name="<?php echo htmlspecialchars($reward['name']); ?>"
                            data-reward-points="<?php echo $reward['points']; ?>"
                            onclick="redeemReward(this)">
                        Redeem
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Points History Section -->
    <section class="points-history">
        <div class="container">
            <h2>Points History</h2>
            <div class="history-table" id="pointsHistory">
                <?php foreach ($pointsHistory as $history): ?>
                <div class="history-item">
                    <div class="history-desc">
                        <i class="fas <?php echo $history['type'] === 'earned' ? 'fa-arrow-up' : 'fa-arrow-down'; ?>"></i>
                        <span><?php echo htmlspecialchars($history['description']); ?></span>
                    </div>
                    <div class="history-points <?php echo $history['type']; ?>">
                        <?php echo $history['type'] === 'earned' ? '+' : '-'; ?><?php echo number_format($history['points']); ?> points
                    </div>
                    <div class="history-date"><?php echo $history['date']; ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; <?php echo $currentYear; ?> EcoWaste. All rights reserved. | Together for a Greener Planet</p>
        </div>
    </footer>

    <script>
        let currentPoints = <?php echo $userPoints; ?>;
        
        // Update points display
        function updatePointsDisplay(newPoints) {
            currentPoints = newPoints;
            document.getElementById('userPoints').textContent = currentPoints.toLocaleString();
            
            const pointsPerReward = 500;
            const progress = (currentPoints % pointsPerReward) / pointsPerReward * 100;
            document.getElementById('pointsProgress').style.width = progress + '%';
            
            const nextReward = Math.ceil(currentPoints / pointsPerReward) * pointsPerReward;
            const pointsNeeded = nextReward - currentPoints;
            const pointsCard = document.querySelector('.points-card p');
            if (pointsCard) {
                pointsCard.textContent = `Next reward at ${nextReward.toLocaleString()} points (${pointsNeeded.toLocaleString()} more points needed)`;
            }
        }
        
        // Show toast notification
        function showToast(message, isError = false) {
            const toast = document.createElement('div');
            toast.className = 'toast' + (isError ? ' error' : '');
            toast.innerHTML = '<i class="fas ' + (isError ? 'fa-exclamation-circle' : 'fa-check-circle') + '"></i> ' + message;
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.style.opacity = '0';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }
        
        // Add to history
        function addToHistory(description, points, type) {
            const historyTable = document.getElementById('pointsHistory');
            const newItem = document.createElement('div');
            newItem.className = 'history-item';
            
            const iconClass = type === 'earned' ? 'fa-arrow-up' : 'fa-arrow-down';
            const pointClass = type === 'earned' ? 'earned' : 'redeemed';
            const pointsText = type === 'earned' ? '+' : '-';
            
            const today = new Date();
            const dateStr = today.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            
            newItem.innerHTML = `
                <div class="history-desc">
                    <i class="fas ${iconClass}"></i>
                    <span>${escapeHtml(description)}</span>
                </div>
                <div class="history-points ${pointClass}">${pointsText}${points.toLocaleString()} points</div>
                <div class="history-date">${dateStr}</div>
            `;
            
            historyTable.insertBefore(newItem, historyTable.firstChild);
        }
        
        // Escape HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Redeem reward function with AJAX
        async function redeemReward(button) {
            const rewardId = button.getAttribute('data-reward-id');
            const rewardName = button.getAttribute('data-reward-name');
            const rewardPoints = parseInt(button.getAttribute('data-reward-points'));
            
            // Disable button and show loading
            const originalText = button.textContent;
            button.disabled = true;
            button.innerHTML = '<span class="loading"></span> Processing...';
            
            try {
                const response = await fetch('rewards.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        action: 'redeem',
                        reward_id: rewardId,
                        reward_name: rewardName,
                        reward_points: rewardPoints
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    // Update points display
                    updatePointsDisplay(data.new_points);
                    
                    // Add to history
                    addToHistory(`Redeemed: ${rewardName}`, rewardPoints, 'redeemed');
                    
                    // Show success message
                    showToast(`🎉 Success! You redeemed ${rewardName} for ${rewardPoints.toLocaleString()} points!`);
                    
                    // Update the button to show redeemed state
                    button.textContent = 'Redeemed ✓';
                    button.disabled = true;
                    button.style.opacity = '0.6';
                    
                    // Update points badge in navbar
                    const pointsBadge = document.querySelector('.points-badge');
                    if (pointsBadge) {
                        pointsBadge.textContent = `⭐ ${data.new_points.toLocaleString()} pts`;
                    }
                } else {
                    showToast(`❌ ${data.message}`, true);
                    button.disabled = false;
                    button.textContent = originalText;
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('❌ An error occurred. Please try again.', true);
                button.disabled = false;
                button.textContent = originalText;
            }
        }
        
        // Initialize
        updatePointsDisplay(currentPoints);
        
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
        
        // Observe reward cards
        document.querySelectorAll('.reward-card, .points-card').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(30px)';
            el.style.transition = 'all 0.6s ease';
            observer.observe(el);
        });
    </script>
</body>
</html>