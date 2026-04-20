<?php
// admin/rewards.php - Reward Management Page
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

// Get all rewards
$rewards_sql = "SELECT * FROM rewards ORDER BY points_required ASC";
$rewards_result = $conn->query($rewards_sql);
$rewards = $rewards_result->fetch_all(MYSQLI_ASSOC);

// Get statistics
$stats_sql = "SELECT 
                COUNT(*) as total_rewards,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_rewards,
                COALESCE(SUM(quantity_redeemed), 0) as total_redeemed,
                COALESCE(SUM(points_used), 0) as points_given
              FROM rewards r
              LEFT JOIN (SELECT reward_id, COUNT(*) as quantity_redeemed, SUM(points_used) as points_used FROM user_rewards GROUP BY reward_id) ur ON r.id = ur.reward_id";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reward Management - EcoWaste Admin</title>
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
            min-width: 180px;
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

        /* Add Button */
        .add-button-container {
            margin-bottom: 30px;
            text-align: right;
        }

        .btn-add {
            background: linear-gradient(135deg, #2e7d32, #1a5c1a);
            color: white;
            padding: 14px 30px;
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

        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(46, 125, 50, 0.3);
        }

        .btn-add img {
            width: 20px;
            height: 20px;
            filter: brightness(0) invert(1);
        }

        /* Rewards Grid */
        .rewards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
        }

        .reward-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: all 0.3s;
            position: relative;
        }

        .reward-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.12);
        }

        .reward-header {
            background: linear-gradient(135deg, #f8faf5, #e8f0e8);
            padding: 25px;
            text-align: center;
            position: relative;
        }

        .reward-icon {
            margin-bottom: 15px;
        }

        .reward-icon img {
            width: 70px;
            height: 70px;
        }

        .reward-header h3 {
            color: #1a5c1a;
            font-size: 1.3rem;
        }

        .reward-points {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #ffd700;
            color: #1a5c1a;
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .reward-body {
            padding: 20px;
        }

        .reward-description {
            color: #5a6e5a;
            margin-bottom: 15px;
            line-height: 1.5;
        }

        .reward-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e0e8e0;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.85rem;
            color: #8a9e8a;
        }

        .meta-item img {
            width: 18px;
            height: 18px;
            opacity: 0.6;
        }

        .reward-status {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: bold;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-low-stock {
            background: #fff3cd;
            color: #856404;
        }

        .status-out-of-stock {
            background: #f8d7da;
            color: #721c24;
        }

        .reward-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .btn-edit, .btn-delete {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-edit {
            background: #ffc107;
            color: #856404;
        }

        .btn-edit:hover {
            background: #e0a800;
            transform: translateY(-2px);
        }

        .btn-delete {
            background: #dc3545;
            color: white;
        }

        .btn-delete:hover {
            background: #c82333;
            transform: translateY(-2px);
        }

        .btn-edit img, .btn-delete img {
            width: 16px;
            height: 16px;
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

        .modal-content h2 {
            color: #1a5c1a;
            margin-bottom: 25px;
            font-size: 1.5rem;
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

        .form-group input, .form-group textarea, .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e8e0;
            border-radius: 12px;
            font-size: 0.95rem;
            transition: all 0.3s;
            font-family: inherit;
        }

        .form-group input:focus, .form-group textarea:focus, .form-group select:focus {
            outline: none;
            border-color: #2e7d32;
            box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.1);
        }

        .form-group textarea {
            resize: vertical;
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
            padding: 12px 25px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-cancel-modal {
            background: #6c757d;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-weight: 600;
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
            
            .stats-summary {
                flex-direction: column;
            }
            
            .add-button-container {
                text-align: center;
            }
            
            .rewards-grid {
                grid-template-columns: 1fr;
            }
            
            .reward-meta {
                flex-direction: column;
                align-items: flex-start;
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
            <h1>Reward Management</h1>
            <p>Add and manage rewards for users</p>
        </div>
    </section>

    <!-- Reward Management -->
    <section class="reward-management">
        <div class="container">
            <!-- Stats Summary -->
            <div class="stats-summary">
                <div class="summary-card">
                    <div class="summary-value" id="totalRewards"><?php echo $stats['total_rewards']; ?></div>
                    <div class="summary-label">Total Rewards</div>
                </div>
                <div class="summary-card">
                    <div class="summary-value" id="activeRewards"><?php echo $stats['active_rewards']; ?></div>
                    <div class="summary-label">Active Rewards</div>
                </div>
                <div class="summary-card">
                    <div class="summary-value" id="totalRedeemed"><?php echo number_format($stats['total_redeemed']); ?></div>
                    <div class="summary-label">Total Redeemed</div>
                </div>
                <div class="summary-card">
                    <div class="summary-value" id="pointsGiven"><?php echo number_format($stats['points_given']); ?></div>
                    <div class="summary-label">Points Given</div>
                </div>
            </div>

            <!-- Add Button -->
            <div class="add-button-container">
                <button class="btn-add" onclick="addReward()">
                    <img src="https://cdn-icons-png.flaticon.com/512/1827/1827396.png" alt="Add">
                    Add New Reward
                </button>
            </div>

            <!-- Rewards Grid -->
            <div id="rewardsList" class="rewards-grid">
                <?php foreach ($rewards as $reward): 
                    $stock_status = '';
                    if ($reward['quantity_available'] <= 0) {
                        $stock_status = 'out-of-stock';
                        $status_text = 'Out of Stock';
                        $status_class = 'status-out-of-stock';
                    } elseif ($reward['quantity_available'] <= 10) {
                        $stock_status = 'low-stock';
                        $status_text = 'Low Stock';
                        $status_class = 'status-low-stock';
                    } else {
                        $stock_status = 'active';
                        $status_text = 'Active';
                        $status_class = 'status-active';
                    }
                ?>
                    <div class="reward-card" data-id="<?php echo $reward['id']; ?>">
                        <div class="reward-header">
                            <div class="reward-icon">
                                <img src="<?php echo $reward['icon_url'] ?: 'https://cdn-icons-png.flaticon.com/512/2972/2972633.png'; ?>" alt="<?php echo htmlspecialchars($reward['name']); ?>">
                            </div>
                            <h3><?php echo htmlspecialchars($reward['name']); ?></h3>
                            <div class="reward-points"><?php echo number_format($reward['points_required']); ?> Points</div>
                        </div>
                        <div class="reward-body">
                            <div class="reward-description">
                                <?php echo htmlspecialchars($reward['description']); ?>
                            </div>
                            <div class="reward-meta">
                                <div class="meta-item">
                                    <img src="https://cdn-icons-png.flaticon.com/512/3369/3369040.png" alt="Stock">
                                    <span>Stock: <?php echo $reward['quantity_available']; ?> units</span>
                                </div>
                                <div class="meta-item">
                                    <img src="https://cdn-icons-png.flaticon.com/512/2838/2838895.png" alt="Redeemed">
                                    <span>Redeemed: <?php echo $reward['redeemed_count'] ?? 0; ?></span>
                                </div>
                            </div>
                            <div class="reward-status <?php echo $status_class; ?>"><?php echo $status_text; ?></div>
                            <div class="reward-actions">
                                <button class="btn-edit" onclick="editReward(this, <?php echo $reward['id']; ?>)">
                                    <img src="https://cdn-icons-png.flaticon.com/512/1159/1159633.png" alt="Edit">
                                    Edit
                                </button>
                                <button class="btn-delete" onclick="deleteReward(this, <?php echo $reward['id']; ?>)">
                                    <img src="https://cdn-icons-png.flaticon.com/512/1214/1214428.png" alt="Delete">
                                    Delete
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Reward Modal -->
    <div id="rewardModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close" onclick="closeRewardModal()">&times;</span>
            <h2 id="modalTitle">Add New Reward</h2>
            <form id="rewardForm" onsubmit="saveReward(event)">
                <input type="hidden" id="rewardId">
                <div class="form-group">
                    <label>Reward Name</label>
                    <input type="text" id="rewardName" required placeholder="Enter reward name">
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea id="rewardDesc" rows="3" required placeholder="Describe the reward"></textarea>
                </div>
                <div class="form-group">
                    <label>Points Required</label>
                    <input type="number" id="rewardPoints" required placeholder="Points needed to redeem">
                </div>
                <div class="form-group">
                    <label>Icon URL</label>
                    <input type="text" id="rewardIcon" placeholder="https://cdn-icons-png.flaticon.com/...">
                </div>
                <div class="form-group">
                    <label>Quantity Available</label>
                    <input type="number" id="rewardQuantity" required placeholder="Number of units available">
                </div>
                <div class="modal-actions">
                    <button type="submit" class="btn-save">Save Reward</button>
                    <button type="button" class="btn-cancel-modal" onclick="closeRewardModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; 2024 EcoWaste. All rights reserved. | Admin Dashboard</p>
        </div>
    </footer>

    <script>
        let currentEditId = null;

        function showToast(message, isError = false) {
            const toast = document.createElement('div');
            toast.className = 'toast' + (isError ? ' error' : '');
            toast.textContent = message;
            document.body.appendChild(toast);
            setTimeout(() => toast.remove(), 3000);
        }

        function addReward() {
            document.getElementById('modalTitle').textContent = 'Add New Reward';
            document.getElementById('rewardForm').reset();
            document.getElementById('rewardId').value = '';
            document.getElementById('rewardModal').style.display = 'flex';
        }

        function editReward(button, rewardId) {
            const card = button.closest('.reward-card');
            currentEditId = rewardId;
            
            const name = card.querySelector('h3').textContent;
            const points = card.querySelector('.reward-points').textContent.replace(' Points', '');
            const description = card.querySelector('.reward-description').textContent;
            const stockText = card.querySelector('.meta-item:first-child span').textContent;
            const stock = stockText.replace('Stock: ', '').replace(' units', '');
            const iconUrl = card.querySelector('.reward-icon img').src;
            
            document.getElementById('modalTitle').textContent = 'Edit Reward';
            document.getElementById('rewardName').value = name;
            document.getElementById('rewardDesc').value = description;
            document.getElementById('rewardPoints').value = points;
            document.getElementById('rewardQuantity').value = stock;
            document.getElementById('rewardIcon').value = iconUrl;
            document.getElementById('rewardId').value = rewardId;
            document.getElementById('rewardModal').style.display = 'flex';
        }

        function saveReward(event) {
            event.preventDefault();
            
            const rewardId = document.getElementById('rewardId').value;
            const name = document.getElementById('rewardName').value;
            const description = document.getElementById('rewardDesc').value;
            const points = document.getElementById('rewardPoints').value;
            const quantity = document.getElementById('rewardQuantity').value;
            const iconUrl = document.getElementById('rewardIcon').value;
            
            fetch('ajax_save_reward.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ rewardId, name, description, points, quantity, iconUrl })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message);
                    location.reload();
                } else {
                    showToast(data.message, true);
                }
            })
            .catch(error => {
                showToast('Error saving reward', true);
            });
        }

        function deleteReward(button, rewardId) {
            if (!confirm('Are you sure you want to delete this reward?')) return;
            
            fetch('ajax_delete_reward.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ rewardId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message);
                    location.reload();
                } else {
                    showToast(data.message, true);
                }
            });
        }

        function closeRewardModal() {
            document.getElementById('rewardModal').style.display = 'none';
            currentEditId = null;
        }

        window.onclick = function(event) {
            const modal = document.getElementById('rewardModal');
            if (event.target === modal) closeRewardModal();
        }
    </script>
</body>
</html>