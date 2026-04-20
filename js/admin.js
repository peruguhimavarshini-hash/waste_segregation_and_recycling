// Admin Dashboard JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // Check if admin is logged in
    const currentUser = JSON.parse(localStorage.getItem('currentUser'));
    if (!currentUser || currentUser.role !== 'admin') {
        window.location.href = '../login.html';
        return;
    }
    
    // Load admin data
    loadAdminStats();
    loadRecentPickups();
    loadRecentIssues();
    loadAllPickups();
    loadAllIssues();
    loadAllUsers();
    loadAllRewards();
    loadReports();
    
    // Setup event listeners
    const pickupFilter = document.getElementById('statusFilter');
    if (pickupFilter) {
        pickupFilter.addEventListener('change', filterPickups);
    }
    
    const issueStatusFilter = document.getElementById('statusFilter');
    if (issueStatusFilter) {
        issueStatusFilter.addEventListener('change', filterIssues);
    }
    
    const issueTypeFilter = document.getElementById('typeFilter');
    if (issueTypeFilter) {
        issueTypeFilter.addEventListener('change', filterIssues);
    }
});

// Load admin statistics
function loadAdminStats() {
    const users = JSON.parse(localStorage.getItem('users')) || [];
    const pickups = JSON.parse(localStorage.getItem('userPickups')) || [];
    const issues = JSON.parse(localStorage.getItem('userIssues')) || [];
    
    const totalUsers = users.length;
    const pendingPickups = pickups.filter(p => p.status === 'pending').length;
    const openIssues = issues.filter(i => i.status === 'open').length;
    const totalPoints = users.reduce((sum, u) => sum + (u.points || 0), 0);
    
    document.getElementById('totalUsers').textContent = totalUsers;
    document.getElementById('pendingPickups').textContent = pendingPickups;
    document.getElementById('openIssues').textContent = openIssues;
    document.getElementById('totalPoints').textContent = totalPoints;
}

// Load recent pickups for admin dashboard
function loadRecentPickups() {
    const pickups = JSON.parse(localStorage.getItem('userPickups')) || [];
    const recentPickups = pickups.sort((a, b) => new Date(b.createdAt) - new Date(a.createdAt)).slice(0, 5);
    
    const container = document.getElementById('recentPickups');
    if (container) {
        if (recentPickups.length === 0) {
            container.innerHTML = '<p>No pickups yet</p>';
        } else {
            container.innerHTML = `
                <table class="data-table">
                    <thead>
                        <tr><th>User</th><th>Waste Type</th><th>Date</th><th>Status</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        ${recentPickups.map(pickup => `
                            <tr>
                                <td>${pickup.userName}</td>
                                <td>${pickup.wasteType}</td>
                                <td>${new Date(pickup.date).toLocaleDateString()}</td>
                                <td><span class="status status-${pickup.status}">${pickup.status}</span></td>
                                <td><button onclick="updatePickupStatus('${pickup.id}', 'assigned')" class="btn-small">Assign</button></td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            `;
        }
    }
}

// Load recent issues for admin dashboard
function loadRecentIssues() {
    const issues = JSON.parse(localStorage.getItem('userIssues')) || [];
    const recentIssues = issues.sort((a, b) => new Date(b.createdAt) - new Date(a.createdAt)).slice(0, 5);
    
    const container = document.getElementById('recentIssues');
    if (container) {
        if (recentIssues.length === 0) {
            container.innerHTML = '<p>No issues reported</p>';
        } else {
            container.innerHTML = `
                <table class="data-table">
                    <thead>
                        <tr><th>User</th><th>Type</th><th>Description</th><th>Status</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        ${recentIssues.map(issue => `
                            <tr>
                                <td>${issue.userName}</td>
                                <td>${issue.type}</td>
                                <td>${issue.description.substring(0, 50)}...</td>
                                <td><span class="status status-${issue.status}">${issue.status}</span></td>
                                <td><button onclick="updateIssueStatus('${issue.id}', 'in-progress')" class="btn-small">Review</button></td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            `;
        }
    }
}

// Load all pickups for management page
function loadAllPickups() {
    const pickups = JSON.parse(localStorage.getItem('userPickups')) || [];
    const container = document.getElementById('pickupRequestsList');
    
    if (container) {
        if (pickups.length === 0) {
            container.innerHTML = '<p>No pickup requests</p>';
        } else {
            container.innerHTML = pickups.sort((a, b) => new Date(b.createdAt) - new Date(a.createdAt)).map(pickup => `
                <div class="pickup-card">
                    <div class="pickup-info">
                        <h3>${pickup.userName}</h3>
                        <p>Waste: ${pickup.wasteType} (${pickup.quantity} kg)</p>
                        <p>Address: ${pickup.address}</p>
                        <p>Date: ${new Date(pickup.date).toLocaleDateString()} - ${pickup.timeSlot}</p>
                        ${pickup.instructions ? `<p>Instructions: ${pickup.instructions}</p>` : ''}
                    </div>
                    <div class="pickup-status">
                        <span class="status status-${pickup.status}">${pickup.status}</span>
                        <div class="pickup-actions">
                            ${pickup.status === 'pending' ? `<button onclick="updatePickupStatus('${pickup.id}', 'assigned')" class="btn-assign">Assign</button>` : ''}
                            ${pickup.status === 'assigned' ? `<button onclick="updatePickupStatus('${pickup.id}', 'completed')" class="btn-complete">Complete</button>` : ''}
                            ${pickup.status !== 'completed' ? `<button onclick="updatePickupStatus('${pickup.id}', 'cancelled')" class="btn-delete">Cancel</button>` : ''}
                        </div>
                    </div>
                </div>
            `).join('');
        }
    }
}

// Update pickup status
function updatePickupStatus(pickupId, status) {
    const pickups = JSON.parse(localStorage.getItem('userPickups'));
    const pickupIndex = pickups.findIndex(p => p.id === pickupId);
    
    if (pickupIndex !== -1) {
        pickups[pickupIndex].status = status;
        
        // If completed, add points to user
        if (status === 'completed') {
            const userPickup = pickups[pickupIndex];
            const users = JSON.parse(localStorage.getItem('users'));
            const userIndex = users.findIndex(u => u.id === userPickup.userId);
            
            if (userIndex !== -1) {
                users[userIndex].points = (users[userIndex].points || 0) + userPickup.points;
                localStorage.setItem('users', JSON.stringify(users));
                
                // Update current user if it's the same
                const currentUser = JSON.parse(localStorage.getItem('currentUser'));
                if (currentUser && currentUser.id === userPickup.userId) {
                    currentUser.points = users[userIndex].points;
                    localStorage.setItem('currentUser', JSON.stringify(currentUser));
                }
            }
        }
        
        localStorage.setItem('userPickups', JSON.stringify(pickups));
        alert(`Pickup ${status} successfully!`);
        location.reload();
    }
}

// Load all issues for management page
function loadAllIssues() {
    const issues = JSON.parse(localStorage.getItem('userIssues')) || [];
    const container = document.getElementById('issuesList');
    
    if (container) {
        if (issues.length === 0) {
            container.innerHTML = '<p>No issues reported</p>';
        } else {
            container.innerHTML = issues.sort((a, b) => new Date(b.createdAt) - new Date(a.createdAt)).map(issue => `
                <div class="issue-card">
                    <div class="issue-info">
                        <h3>${issue.type} - ${issue.userName}</h3>
                        <p>${issue.description}</p>
                        ${issue.pickupId ? `<p>Pickup ID: ${issue.pickupId}</p>` : ''}
                        <p><small>Reported: ${new Date(issue.createdAt).toLocaleString()}</small></p>
                    </div>
                    <div class="issue-status">
                        <span class="status status-${issue.status}">${issue.status}</span>
                        <div class="issue-actions">
                            ${issue.status === 'open' ? `<button onclick="updateIssueStatus('${issue.id}', 'in-progress')" class="btn-assign">Start</button>` : ''}
                            ${issue.status === 'in-progress' ? `<button onclick="updateIssueStatus('${issue.id}', 'resolved')" class="btn-complete">Resolve</button>` : ''}
                        </div>
                    </div>
                </div>
            `).join('');
        }
    }
}

// Update issue status
function updateIssueStatus(issueId, status) {
    const issues = JSON.parse(localStorage.getItem('userIssues'));
    const issueIndex = issues.findIndex(i => i.id === issueId);
    
    if (issueIndex !== -1) {
        issues[issueIndex].status = status;
        localStorage.setItem('userIssues', JSON.stringify(issues));
        alert(`Issue ${status} successfully!`);
        location.reload();
    }
}

// Load all users for management page
function loadAllUsers() {
    const users = JSON.parse(localStorage.getItem('users')) || [];
    const container = document.getElementById('usersList');
    
    if (container) {
        if (users.length === 0) {
            container.innerHTML = '<p>No users found</p>';
        } else {
            container.innerHTML = users.map(user => `
                <div class="user-card">
                    <div class="user-info">
                        <h3>${user.name}</h3>
                        <p>Email: ${user.email}</p>
                        <p>Phone: ${user.phone}</p>
                        <p>Role: ${user.role} | Status: ${user.status}</p>
                        <p>Points: ${user.points || 0}</p>
                    </div>
                    <div class="user-actions">
                        <button onclick="editUser('${user.id}')" class="btn-edit">Edit</button>
                        <button onclick="toggleUserStatus('${user.id}')" class="btn-${user.status === 'active' ? 'delete' : 'assign'}">
                            ${user.status === 'active' ? 'Block' : 'Activate'}
                        </button>
                    </div>
                </div>
            `).join('');
        }
    }
}

// Edit user
function editUser(userId) {
    const users = JSON.parse(localStorage.getItem('users'));
    const user = users.find(u => u.id === userId);
    
    if (user) {
        document.getElementById('userId').value = user.id;
        document.getElementById('userName').value = user.name;
        document.getElementById('userEmail').value = user.email;
        document.getElementById('userPhone').value = user.phone;
        document.getElementById('userRole').value = user.role;
        document.getElementById('userStatus').value = user.status;
        
        document.getElementById('userModal').style.display = 'flex';
    }
}

// Save user changes
document.addEventListener('submit', function(e) {
    if (e.target.id === 'userForm') {
        e.preventDefault();
        
        const userId = document.getElementById('userId').value;
        const users = JSON.parse(localStorage.getItem('users'));
        const userIndex = users.findIndex(u => u.id === userId);
        
        if (userIndex !== -1) {
            users[userIndex].name = document.getElementById('userName').value;
            users[userIndex].email = document.getElementById('userEmail').value;
            users[userIndex].phone = document.getElementById('userPhone').value;
            users[userIndex].role = document.getElementById('userRole').value;
            users[userIndex].status = document.getElementById('userStatus').value;
            
            localStorage.setItem('users', JSON.stringify(users));
            
            // Update current user if it's the same
            const currentUser = JSON.parse(localStorage.getItem('currentUser'));
            if (currentUser && currentUser.id === userId) {
                localStorage.setItem('currentUser', JSON.stringify(users[userIndex]));
            }
            
            alert('User updated successfully!');
            closeModal();
            loadAllUsers();
        }
    }
});

// Toggle user status
function toggleUserStatus(userId) {
    const users = JSON.parse(localStorage.getItem('users'));
    const userIndex = users.findIndex(u => u.id === userId);
    
    if (userIndex !== -1) {
        users[userIndex].status = users[userIndex].status === 'active' ? 'blocked' : 'active';
        localStorage.setItem('users', JSON.stringify(users));
        
        // Update current user if it's the same
        const currentUser = JSON.parse(localStorage.getItem('currentUser'));
        if (currentUser && currentUser.id === userId) {
            currentUser.status = users[userIndex].status;
            localStorage.setItem('currentUser', JSON.stringify(currentUser));
        }
        
        alert(`User ${users[userIndex].status === 'active' ? 'activated' : 'blocked'}!`);
        loadAllUsers();
    }
}

// Delete user
function deleteUser() {
    if (confirm('Are you sure you want to delete this user?')) {
        const userId = document.getElementById('userId').value;
        let users = JSON.parse(localStorage.getItem('users'));
        users = users.filter(u => u.id !== userId);
        localStorage.setItem('users', JSON.stringify(users));
        
        alert('User deleted successfully!');
        closeModal();
        loadAllUsers();
    }
}

// Load all rewards for management
function loadAllRewards() {
    const rewards = JSON.parse(localStorage.getItem('rewards')) || getDefaultRewards();
    const container = document.getElementById('rewardsList');
    
    if (container) {
        if (rewards.length === 0) {
            container.innerHTML = '<p>No rewards available</p>';
        } else {
            container.innerHTML = rewards.map(reward => `
                <div class="reward-card">
                    <div class="reward-icon">${reward.icon}</div>
                    <div class="reward-info">
                        <h3>${reward.name}</h3>
                        <p>${reward.description}</p>
                        <p>Points: ${reward.points} | Available: ${reward.quantity}</p>
                    </div>
                    <div class="reward-actions">
                        <button onclick="editReward('${reward.id}')" class="btn-edit">Edit</button>
                        <button onclick="deleteReward('${reward.id}')" class="btn-delete">Delete</button>
                    </div>
                </div>
            `).join('');
        }
    }
}

// Get default rewards
function getDefaultRewards() {
    const defaultRewards = [
        { id: '1', name: 'Eco-Friendly Pen', description: 'A pen made from recycled materials', points: 100, quantity: 50, icon: '🎁' },
        { id: '2', name: 'Reusable Bag', description: 'Eco-friendly shopping bag', points: 250, quantity: 30, icon: '🛍️' },
        { id: '3', name: 'Plant a Tree', description: 'We\'ll plant a tree in your name', points: 500, quantity: 100, icon: '🌱' },
        { id: '4', name: '₹500 Voucher', description: 'Shopping voucher', points: 1000, quantity: 10, icon: '🎫' }
    ];
    
    if (!localStorage.getItem('rewards')) {
        localStorage.setItem('rewards', JSON.stringify(defaultRewards));
    }
    
    return JSON.parse(localStorage.getItem('rewards'));
}

// Add reward
function addReward() {
    document.getElementById('rewardId').value = '';
    document.getElementById('rewardName').value = '';
    document.getElementById('rewardDesc').value = '';
    document.getElementById('rewardPoints').value = '';
    document.getElementById('rewardIcon').value = '🎁';
    document.getElementById('rewardQuantity').value = '';
    document.getElementById('rewardModal').style.display = 'flex';
}

// Edit reward
function editReward(rewardId) {
    const rewards = JSON.parse(localStorage.getItem('rewards'));
    const reward = rewards.find(r => r.id === rewardId);
    
    if (reward) {
        document.getElementById('rewardId').value = reward.id;
        document.getElementById('rewardName').value = reward.name;
        document.getElementById('rewardDesc').value = reward.description;
        document.getElementById('rewardPoints').value = reward.points;
        document.getElementById('rewardIcon').value = reward.icon;
        document.getElementById('rewardQuantity').value = reward.quantity;
        document.getElementById('rewardModal').style.display = 'flex';
    }
}

// Save reward
document.addEventListener('submit', function(e) {
    if (e.target.id === 'rewardForm') {
        e.preventDefault();
        
        const rewardId = document.getElementById('rewardId').value;
        const rewards = JSON.parse(localStorage.getItem('rewards'));
        
        const rewardData = {
            id: rewardId || Date.now().toString(),
            name: document.getElementById('rewardName').value,
            description: document.getElementById('rewardDesc').value,
            points: parseInt(document.getElementById('rewardPoints').value),
            icon: document.getElementById('rewardIcon').value,
            quantity: parseInt(document.getElementById('rewardQuantity').value)
        };
        
        if (rewardId) {
            const index = rewards.findIndex(r => r.id === rewardId);
            rewards[index] = rewardData;
        } else {
            rewards.push(rewardData);
        }
        
        localStorage.setItem('rewards', JSON.stringify(rewards));
        alert('Reward saved successfully!');
        closeRewardModal();
        loadAllRewards();
    }
});

// Delete reward
function deleteReward(rewardId) {
    if (confirm('Are you sure you want to delete this reward?')) {
        let rewards = JSON.parse(localStorage.getItem('rewards'));
        rewards = rewards.filter(r => r.id !== rewardId);
        localStorage.setItem('rewards', JSON.stringify(rewards));
        alert('Reward deleted successfully!');
        loadAllRewards();
    }
}

// Load reports and charts
function loadReports() {
    const pickups = JSON.parse(localStorage.getItem('userPickups')) || [];
    const users = JSON.parse(localStorage.getItem('users')) || [];
    
    // Calculate metrics
    const totalPickups = pickups.length;
    const completedPickups = pickups.filter(p => p.status === 'completed').length;
    const totalWaste = pickups.filter(p => p.status === 'completed').reduce((sum, p) => sum + (p.quantity || 0), 0);
    const activeUsers = users.filter(u => u.status === 'active').length;
    
    const metricsGrid = document.getElementById('metricsGrid');
    if (metricsGrid) {
        metricsGrid.innerHTML = `
            <div class="metric-card">
                <div class="metric-value">${totalPickups}</div>
                <div>Total Pickups</div>
            </div>
            <div class="metric-card">
                <div class="metric-value">${completedPickups}</div>
                <div>Completed Pickups</div>
            </div>
            <div class="metric-card">
                <div class="metric-value">${totalWaste} kg</div>
                <div>Total Waste Recycled</div>
            </div>
            <div class="metric-card">
                <div class="metric-value">${activeUsers}</div>
                <div>Active Users</div>
            </div>
        `;
    }
    
    // Create charts if Chart.js is available
    if (typeof Chart !== 'undefined') {
        // Pickup trends chart
        const last7Days = [];
        for (let i = 6; i >= 0; i--) {
            const date = new Date();
            date.setDate(date.getDate() - i);
            last7Days.push(date.toISOString().split('T')[0]);
        }
        
        const pickupCounts = last7Days.map(date => 
            pickups.filter(p => p.date === date).length
        );
        
        const pickupCtx = document.getElementById('pickupChart');
        if (pickupCtx) {
            new Chart(pickupCtx, {
                type: 'line',
                data: {
                    labels: last7Days,
                    datasets: [{
                        label: 'Pickups',
                        data: pickupCounts,
                        borderColor: '#2e7d32',
                        backgroundColor: 'rgba(46, 125, 50, 0.1)',
                        tension: 0.4
                    }]
                }
            });
        }
        
        // Waste type distribution
        const wasteTypes = {
            'Wet Waste': pickups.filter(p => p.wasteTypeCode === 'wet').length,
            'Dry Waste': pickups.filter(p => p.wasteTypeCode === 'dry').length,
            'E-Waste': pickups.filter(p => p.wasteTypeCode === 'ewaste').length,
            'Hazardous': pickups.filter(p => p.wasteTypeCode === 'hazardous').length
        };
        
        const wasteCtx = document.getElementById('wasteChart');
        if (wasteCtx) {
            new Chart(wasteCtx, {
                type: 'doughnut',
                data: {
                    labels: Object.keys(wasteTypes),
                    datasets: [{
                        data: Object.values(wasteTypes),
                        backgroundColor: ['#4caf50', '#2196f3', '#ff9800', '#f44336']
                    }]
                }
            });
        }
    }
}

// Filter pickups
function filterPickups() {
    const status = document.getElementById('statusFilter').value;
    const pickups = JSON.parse(localStorage.getItem('userPickups')) || [];
    const container = document.getElementById('pickupRequestsList');
    
    let filtered = pickups;
    if (status !== 'all') {
        filtered = pickups.filter(p => p.status === status);
    }
    
    if (container) {
        if (filtered.length === 0) {
            container.innerHTML = '<p>No pickup requests found</p>';
        } else {
            container.innerHTML = filtered.map(pickup => `
                <div class="pickup-card">
                    <div class="pickup-info">
                        <h3>${pickup.userName}</h3>
                        <p>Waste: ${pickup.wasteType} (${pickup.quantity} kg)</p>
                        <p>Address: ${pickup.address}</p>
                        <p>Date: ${new Date(pickup.date).toLocaleDateString()}</p>
                    </div>
                    <div class="pickup-status">
                        <span class="status status-${pickup.status}">${pickup.status}</span>
                        <div class="pickup-actions">
                            ${pickup.status === 'pending' ? `<button onclick="updatePickupStatus('${pickup.id}', 'assigned')" class="btn-assign">Assign</button>` : ''}
                            ${pickup.status === 'assigned' ? `<button onclick="updatePickupStatus('${pickup.id}', 'completed')" class="btn-complete">Complete</button>` : ''}
                        </div>
                    </div>
                </div>
            `).join('');
        }
    }
}

// Filter issues
function filterIssues() {
    const status = document.getElementById('statusFilter')?.value || 'all';
    const type = document.getElementById('typeFilter')?.value || 'all';
    const issues = JSON.parse(localStorage.getItem('userIssues')) || [];
    const container = document.getElementById('issuesList');
    
    let filtered = issues;
    if (status !== 'all') {
        filtered = filtered.filter(i => i.status === status);
    }
    if (type !== 'all') {
        filtered = filtered.filter(i => i.typeCode === type);
    }
    
    if (container) {
        if (filtered.length === 0) {
            container.innerHTML = '<p>No issues found</p>';
        } else {
            container.innerHTML = filtered.map(issue => `
                <div class="issue-card">
                    <div class="issue-info">
                        <h3>${issue.type} - ${issue.userName}</h3>
                        <p>${issue.description}</p>
                        <p><small>Reported: ${new Date(issue.createdAt).toLocaleString()}</small></p>
                    </div>
                    <div class="issue-status">
                        <span class="status status-${issue.status}">${issue.status}</span>
                        <div class="issue-actions">
                            ${issue.status === 'open' ? `<button onclick="updateIssueStatus('${issue.id}', 'in-progress')" class="btn-assign">Start</button>` : ''}
                            ${issue.status === 'in-progress' ? `<button onclick="updateIssueStatus('${issue.id}', 'resolved')" class="btn-complete">Resolve</button>` : ''}
                        </div>
                    </div>
                </div>
            `).join('');
        }
    }
}

// Search users
function searchUsers() {
    const searchTerm = document.getElementById('searchUser').value.toLowerCase();
    const users = JSON.parse(localStorage.getItem('users')) || [];
    const container = document.getElementById('usersList');
    
    const filtered = users.filter(u => 
        u.name.toLowerCase().includes(searchTerm) || 
        u.email.toLowerCase().includes(searchTerm)
    );
    
    if (container) {
        if (filtered.length === 0) {
            container.innerHTML = '<p>No users found</p>';
        } else {
            container.innerHTML = filtered.map(user => `
                <div class="user-card">
                    <div class="user-info">
                        <h3>${user.name}</h3>
                        <p>Email: ${user.email}</p>
                        <p>Phone: ${user.phone}</p>
                        <p>Role: ${user.role} | Status: ${user.status}</p>
                        <p>Points: ${user.points || 0}</p>
                    </div>
                    <div class="user-actions">
                        <button onclick="editUser('${user.id}')" class="btn-edit">Edit</button>
                        <button onclick="toggleUserStatus('${user.id}')" class="btn-${user.status === 'active' ? 'delete' : 'assign'}">
                            ${user.status === 'active' ? 'Block' : 'Activate'}
                        </button>
                    </div>
                </div>
            `).join('');
        }
    }
}

// Add new user
function addUser() {
    document.getElementById('userId').value = '';
    document.getElementById('userName').value = '';
    document.getElementById('userEmail').value = '';
    document.getElementById('userPhone').value = '';
    document.getElementById('userRole').value = 'user';
    document.getElementById('userStatus').value = 'active';
    document.getElementById('userModal').style.display = 'flex';
}

// Close modal
function closeModal() {
    document.getElementById('userModal').style.display = 'none';
}

function closeRewardModal() {
    document.getElementById('rewardModal').style.display = 'none';
}

// Export functions
function exportReport() {
    alert('PDF export feature would be implemented here');
}

function exportCSV() {
    alert('CSV export feature would be implemented here');
}