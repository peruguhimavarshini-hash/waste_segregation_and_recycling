<?php
// admin/users.php - User Management Page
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

// Get all users
$users_sql = "SELECT id, name, email, phone, role, status, points, created_at FROM users ORDER BY created_at DESC";
$users_result = $conn->query($users_sql);
$users = $users_result->fetch_all(MYSQLI_ASSOC);

// Get statistics
$stats_sql = "SELECT 
                COUNT(*) as total_users,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_users,
                SUM(CASE WHEN status = 'blocked' THEN 1 ELSE 0 END) as blocked_users,
                SUM(CASE WHEN MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE()) THEN 1 ELSE 0 END) as new_users
              FROM users";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - EcoWaste Admin</title>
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
            min-width: 160px;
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

        /* Search Section */
        .search-section {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            padding: 25px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            flex-wrap: wrap;
            align-items: center;
        }

        .search-wrapper {
            flex: 1;
            position: relative;
        }

        .search-wrapper img {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            width: 20px;
            height: 20px;
            opacity: 0.6;
        }

        .search-wrapper input {
            width: 100%;
            padding: 14px 15px 14px 48px;
            border: 2px solid #e0e8e0;
            border-radius: 12px;
            font-size: 0.95rem;
            transition: all 0.3s;
        }

        .search-wrapper input:focus {
            outline: none;
            border-color: #2e7d32;
            box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.1);
        }

        .btn-search {
            background: #2e7d32;
            color: white;
            padding: 14px 30px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
        }

        .btn-search:hover {
            background: #1a5c1a;
            transform: translateY(-2px);
        }

        .btn-add {
            background: linear-gradient(135deg, #28a745, #1e7e34);
            color: white;
            padding: 14px 30px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(40, 167, 69, 0.3);
        }

        .btn-add img {
            width: 18px;
            height: 18px;
            filter: brightness(0) invert(1);
        }

        /* Filter Section */
        .filter-section {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .filter-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filter-group label {
            font-weight: 500;
            color: #1a5c1a;
        }

        .filter-group select {
            padding: 8px 15px;
            border: 2px solid #e0e8e0;
            border-radius: 10px;
            background: white;
            cursor: pointer;
        }

        /* Users Grid */
        .users-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }

        .user-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: all 0.3s;
            position: relative;
        }

        .user-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.12);
        }

        .user-header {
            background: linear-gradient(135deg, #f8faf5, #e8f0e8);
            padding: 25px;
            text-align: center;
            position: relative;
        }

        .user-avatar {
            margin-bottom: 15px;
        }

        .user-avatar img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #ffd700;
        }

        .user-header h3 {
            color: #1a5c1a;
            font-size: 1.2rem;
        }

        .user-role {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 4px 10px;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: bold;
        }

        .role-admin {
            background: #ffc107;
            color: #856404;
        }

        .role-user {
            background: #17a2b8;
            color: white;
        }

        .user-body {
            padding: 20px;
        }

        .user-info {
            margin-bottom: 15px;
        }

        .info-row {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
            padding: 8px 0;
            border-bottom: 1px solid #e0e8e0;
        }

        .info-row img {
            width: 20px;
            height: 20px;
            opacity: 0.6;
        }

        .info-row span {
            color: #5a6e5a;
            font-size: 0.9rem;
        }

        .info-row strong {
            color: #1a5c1a;
            min-width: 70px;
        }

        .user-stats {
            display: flex;
            justify-content: space-around;
            margin: 15px 0;
            padding: 12px;
            background: #f8faf5;
            border-radius: 12px;
        }

        .stat-item {
            text-align: center;
        }

        .stat-number {
            font-size: 1.2rem;
            font-weight: bold;
            color: #1a5c1a;
        }

        .stat-label {
            font-size: 0.7rem;
            color: #8a9e8a;
        }

        .user-status {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: bold;
            margin-top: 10px;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-blocked {
            background: #f8d7da;
            color: #721c24;
        }

        .user-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .btn-edit, .btn-block {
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

        .btn-block {
            background: #dc3545;
            color: white;
        }

        .btn-block:hover {
            background: #c82333;
            transform: translateY(-2px);
        }

        .btn-block.active {
            background: #28a745;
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

        .form-group input, .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e8e0;
            border-radius: 12px;
            font-size: 0.95rem;
            transition: all 0.3s;
        }

        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #2e7d32;
            box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.1);
        }

        .modal-actions {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }

        .btn-save {
            flex: 1;
            background: #28a745;
            color: white;
            padding: 12px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-delete {
            flex: 1;
            background: #dc3545;
            color: white;
            padding: 12px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-weight: 600;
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
            
            .search-section {
                flex-direction: column;
            }
            
            .btn-search, .btn-add {
                width: 100%;
                justify-content: center;
            }
            
            .filter-section {
                flex-direction: column;
            }
            
            .users-grid {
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
            <h1>User Management</h1>
            <p>View, edit, and manage user accounts</p>
        </div>
    </section>

    <!-- User Management -->
    <section class="user-management">
        <div class="container">
            <!-- Stats Summary -->
            <div class="stats-summary">
                <div class="summary-card">
                    <div class="summary-value" id="totalUsers"><?php echo number_format($stats['total_users']); ?></div>
                    <div class="summary-label">Total Users</div>
                </div>
                <div class="summary-card">
                    <div class="summary-value" id="activeUsers"><?php echo number_format($stats['active_users']); ?></div>
                    <div class="summary-label">Active Users</div>
                </div>
                <div class="summary-card">
                    <div class="summary-value" id="blockedUsers"><?php echo number_format($stats['blocked_users']); ?></div>
                    <div class="summary-label">Blocked Users</div>
                </div>
                <div class="summary-card">
                    <div class="summary-value" id="newUsers"><?php echo number_format($stats['new_users']); ?></div>
                    <div class="summary-label">New This Month</div>
                </div>
            </div>

            <!-- Search and Add Section -->
            <div class="search-section">
                <div class="search-wrapper">
                    <img src="https://cdn-icons-png.flaticon.com/512/622/622669.png" alt="Search">
                    <input type="text" id="searchUser" placeholder="Search by name or email...">
                </div>
                <button class="btn-search" onclick="searchUsers()">Search</button>
                <button class="btn-add" onclick="addUser()">
                    <img src="https://cdn-icons-png.flaticon.com/512/1827/1827396.png" alt="Add">
                    Add New User
                </button>
            </div>

            <!-- Filter Section -->
            <div class="filter-section">
                <div class="filter-group">
                    <label>Role:</label>
                    <select id="roleFilter" onchange="filterUsers()">
                        <option value="all">All Roles</option>
                        <option value="user">Users</option>
                        <option value="admin">Admins</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Status:</label>
                    <select id="statusFilter" onchange="filterUsers()">
                        <option value="all">All Status</option>
                        <option value="active">Active</option>
                        <option value="blocked">Blocked</option>
                    </select>
                </div>
            </div>

            <!-- Users Grid -->
            <div id="usersList" class="users-grid">
                <?php foreach ($users as $user): ?>
                    <div class="user-card" data-id="<?php echo $user['id']; ?>" data-role="<?php echo $user['role']; ?>" data-status="<?php echo $user['status']; ?>">
                        <div class="user-header">
                            <div class="user-avatar">
                                <img src="https://randomuser.me/api/portraits/<?php echo $user['role'] == 'admin' ? 'men/1' : (rand(0,1) ? 'women/68' : 'men/32'); ?>.jpg" alt="<?php echo htmlspecialchars($user['name']); ?>">
                            </div>
                            <h3><?php echo htmlspecialchars($user['name']); ?></h3>
                            <div class="user-role role-<?php echo $user['role']; ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </div>
                        </div>
                        <div class="user-body">
                            <div class="user-info">
                                <div class="info-row">
                                    <img src="https://cdn-icons-png.flaticon.com/512/542/542638.png" alt="Email">
                                    <strong>Email:</strong>
                                    <span><?php echo htmlspecialchars($user['email']); ?></span>
                                </div>
                                <div class="info-row">
                                    <img src="https://cdn-icons-png.flaticon.com/512/724/724664.png" alt="Phone">
                                    <strong>Phone:</strong>
                                    <span><?php echo htmlspecialchars($user['phone']); ?></span>
                                </div>
                                <div class="info-row">
                                    <img src="https://cdn-icons-png.flaticon.com/512/2088/2088617.png" alt="Joined">
                                    <strong>Joined:</strong>
                                    <span><?php echo date('M d, Y', strtotime($user['created_at'])); ?></span>
                                </div>
                            </div>
                            <div class="user-stats">
                                <div class="stat-item">
                                    <div class="stat-number"><?php echo number_format($user['points']); ?></div>
                                    <div class="stat-label">Points</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-number">0</div>
                                    <div class="stat-label">Pickups</div>
                                </div>
                            </div>
                            <div class="user-status status-<?php echo $user['status']; ?>">
                                <?php echo ucfirst($user['status']); ?>
                            </div>
                            <div class="user-actions">
                                <button class="btn-edit" onclick="editUser(this, <?php echo $user['id']; ?>)">
                                    <img src="https://cdn-icons-png.flaticon.com/512/1159/1159633.png" alt="Edit">
                                    Edit
                                </button>
                                <button class="btn-block <?php echo $user['status'] == 'blocked' ? 'active' : ''; ?>" onclick="toggleBlock(this, <?php echo $user['id']; ?>)">
                                    <img src="https://cdn-icons-png.flaticon.com/512/<?php echo $user['status'] == 'blocked' ? '1827/1827396' : '1214/1214428'; ?>.png" alt="<?php echo $user['status'] == 'blocked' ? 'Unblock' : 'Block'; ?>">
                                    <?php echo $user['status'] == 'blocked' ? 'Unblock' : 'Block'; ?>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- User Modal -->
    <div id="userModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2 id="modalTitle">User Details</h2>
            <form id="userForm" onsubmit="saveUser(event)">
                <input type="hidden" id="userId">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" id="userName" required>
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" id="userEmail" required>
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel" id="userPhone" required>
                </div>
                <div class="form-group">
                    <label>Password (leave blank to keep current)</label>
                    <input type="password" id="userPassword" placeholder="Enter new password">
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select id="userRole">
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select id="userStatus">
                        <option value="active">Active</option>
                        <option value="blocked">Blocked</option>
                    </select>
                </div>
                <div class="modal-actions">
                    <button type="submit" class="btn-save">Save Changes</button>
                    <button type="button" class="btn-delete" onclick="deleteUser()">Delete User</button>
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

        function searchUsers() {
            const searchTerm = document.getElementById('searchUser').value.toLowerCase();
            const cards = document.querySelectorAll('.user-card');
            let count = 0;
            
            cards.forEach(card => {
                const name = card.querySelector('h3').textContent.toLowerCase();
                const email = card.querySelector('.info-row:first-child span').textContent.toLowerCase();
                
                if (name.includes(searchTerm) || email.includes(searchTerm)) {
                    card.style.display = '';
                    count++;
                } else {
                    card.style.display = 'none';
                }
            });
            
            showToast(`Found ${count} users`);
        }

        function filterUsers() {
            const roleFilter = document.getElementById('roleFilter').value;
            const statusFilter = document.getElementById('statusFilter').value;
            const cards = document.querySelectorAll('.user-card');
            
            cards.forEach(card => {
                const role = card.getAttribute('data-role');
                const status = card.getAttribute('data-status');
                
                let show = true;
                if (roleFilter !== 'all' && role !== roleFilter) show = false;
                if (statusFilter !== 'all' && status !== statusFilter) show = false;
                
                card.style.display = show ? '' : 'none';
            });
        }

        function addUser() {
            document.getElementById('modalTitle').textContent = 'Add New User';
            document.getElementById('userForm').reset();
            document.getElementById('userId').value = '';
            document.getElementById('userModal').style.display = 'flex';
        }

        function editUser(button, userId) {
            const card = button.closest('.user-card');
            currentEditId = userId;
            
            const name = card.querySelector('h3').textContent;
            const email = card.querySelector('.info-row:first-child span').textContent;
            const phone = card.querySelectorAll('.info-row')[1].querySelector('span').textContent;
            const role = card.querySelector('.user-role').textContent.toLowerCase();
            const status = card.querySelector('.user-status').textContent.toLowerCase();
            
            document.getElementById('modalTitle').textContent = 'Edit User';
            document.getElementById('userName').value = name;
            document.getElementById('userEmail').value = email;
            document.getElementById('userPhone').value = phone;
            document.getElementById('userRole').value = role;
            document.getElementById('userStatus').value = status;
            document.getElementById('userPassword').value = '';
            document.getElementById('userId').value = userId;
            document.getElementById('userModal').style.display = 'flex';
        }

        function saveUser(event) {
            event.preventDefault();
            
            const userId = document.getElementById('userId').value;
            const name = document.getElementById('userName').value;
            const email = document.getElementById('userEmail').value;
            const phone = document.getElementById('userPhone').value;
            const role = document.getElementById('userRole').value;
            const status = document.getElementById('userStatus').value;
            const password = document.getElementById('userPassword').value;
            
            // AJAX call to update user
            fetch('ajax_update_user.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ userId, name, email, phone, role, status, password })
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
                showToast('Error saving user', true);
            });
        }

        function toggleBlock(button, userId) {
            const card = button.closest('.user-card');
            const currentStatus = card.getAttribute('data-status');
            const newStatus = currentStatus === 'active' ? 'blocked' : 'active';
            
            fetch('ajax_toggle_block.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ userId, status: newStatus })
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

        function deleteUser() {
            if (!confirm('Are you sure you want to delete this user? This action cannot be undone.')) return;
            
            const userId = document.getElementById('userId').value;
            
            fetch('ajax_delete_user.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ userId })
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

        function closeModal() {
            document.getElementById('userModal').style.display = 'none';
            currentEditId = null;
        }

        window.onclick = function(event) {
            const modal = document.getElementById('userModal');
            if (event.target === modal) closeModal();
        }
    </script>
</body>
</html>