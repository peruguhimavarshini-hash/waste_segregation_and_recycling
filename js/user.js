// User Dashboard JavaScript

// Load user data
document.addEventListener('DOMContentLoaded', function() {
    // Check if user is logged in
    const currentUser = JSON.parse(localStorage.getItem('currentUser'));
    if (!currentUser) {
        window.location.href = '../login.html';
        return;
    }
    
    if (currentUser.role === 'admin') {
        window.location.href = '../admin/dashboard.html';
        return;
    }
    
    // Display user name
    const userNameSpan = document.getElementById('userName');
    if (userNameSpan) {
        userNameSpan.textContent = currentUser.name;
    }
    
    // Initialize user data structure if not exists
    if (!localStorage.getItem('userPickups')) {
        localStorage.setItem('userPickups', JSON.stringify([]));
    }
    if (!localStorage.getItem('userIssues')) {
        localStorage.setItem('userIssues', JSON.stringify([]));
    }
    if (!localStorage.getItem('userRewards')) {
        localStorage.setItem('userRewards', JSON.stringify([]));
    }
    
    // Load dashboard stats
    loadDashboardStats();
    loadRecentPickups();
    loadUpcomingPickups();
    loadIssueHistory();
    loadPointsHistory();
    loadProfileData();
    
    // Handle pickup form
    const pickupForm = document.getElementById('pickupForm');
    if (pickupForm) {
        pickupForm.addEventListener('submit', schedulePickup);
    }
    
    // Handle issue form
    const issueForm = document.getElementById('issueForm');
    if (issueForm) {
        issueForm.addEventListener('submit', reportIssue);
    }
    
    // Handle profile form
    const profileForm = document.getElementById('profileForm');
    if (profileForm) {
        profileForm.addEventListener('submit', updateProfile);
    }
    
    // Set min date for pickup
    const dateInput = document.getElementById('pickupDate');
    if (dateInput) {
        const today = new Date().toISOString().split('T')[0];
        dateInput.min = today;
    }
});

// Load dashboard statistics
function loadDashboardStats() {
    const currentUser = JSON.parse(localStorage.getItem('currentUser'));
    const userPickups = JSON.parse(localStorage.getItem('userPickups')).filter(p => p.userId === currentUser.id);
    const completedPickups = userPickups.filter(p => p.status === 'completed');
    
    const totalPickups = userPickups.length;
    const totalPoints = currentUser.points || 0;
    const totalWeight = completedPickups.reduce((sum, p) => sum + (p.quantity || 0), 0);
    const carbonSaved = (totalWeight * 0.5).toFixed(1); // Rough estimate
    
    document.getElementById('totalPickups').textContent = totalPickups;
    document.getElementById('totalPoints').textContent = totalPoints;
    document.getElementById('wasteRecycled').textContent = totalWeight;
    document.getElementById('carbonSaved').textContent = carbonSaved;
}

// Load recent pickups
function loadRecentPickups() {
    const currentUser = JSON.parse(localStorage.getItem('currentUser'));
    const userPickups = JSON.parse(localStorage.getItem('userPickups'))
        .filter(p => p.userId === currentUser.id)
        .sort((a, b) => new Date(b.date) - new Date(a.date))
        .slice(0, 5);
    
    const tbody = document.getElementById('pickupHistory');
    if (tbody) {
        if (userPickups.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" style="text-align: center">No pickups yet</td></tr>';
        } else {
            tbody.innerHTML = userPickups.map(pickup => `
                <tr>
                    <td>${new Date(pickup.date).toLocaleDateString()}</td>
                    <td>${pickup.wasteType}</td>
                    <td><span class="status status-${pickup.status}">${pickup.status}</span></td>
                    <td>${pickup.points || 0}</td>
                </tr>
            `).join('');
        }
    }
}

// Schedule a pickup
function schedulePickup(e) {
    e.preventDefault();
    
    const currentUser = JSON.parse(localStorage.getItem('currentUser'));
    const wasteType = document.getElementById('wasteType').value;
    const quantity = parseFloat(document.getElementById('quantity').value);
    const address = document.getElementById('address').value;
    const pickupDate = document.getElementById('pickupDate').value;
    const timeSlot = document.getElementById('timeSlot').value;
    const instructions = document.getElementById('instructions').value;
    
    const wasteTypeNames = {
        'wet': 'Wet Waste',
        'dry': 'Dry Waste',
        'ewaste': 'E-Waste',
        'hazardous': 'Hazardous Waste',
        'mixed': 'Mixed Waste'
    };
    
    const newPickup = {
        id: Date.now().toString(),
        userId: currentUser.id,
        userName: currentUser.name,
        wasteType: wasteTypeNames[wasteType],
        wasteTypeCode: wasteType,
        quantity: quantity,
        address: address,
        date: pickupDate,
        timeSlot: timeSlot,
        instructions: instructions,
        status: 'pending',
        points: Math.floor(quantity * 10), // 10 points per kg
        createdAt: new Date().toISOString()
    };
    
    const userPickups = JSON.parse(localStorage.getItem('userPickups'));
    userPickups.push(newPickup);
    localStorage.setItem('userPickups', JSON.stringify(userPickups));
    
    alert('Pickup scheduled successfully! You will earn ' + newPickup.points + ' points upon completion.');
    e.target.reset();
    loadDashboardStats();
    loadRecentPickups();
    loadUpcomingPickups();
}

// Load upcoming pickups
function loadUpcomingPickups() {
    const currentUser = JSON.parse(localStorage.getItem('currentUser'));
    const userPickups = JSON.parse(localStorage.getItem('userPickups'))
        .filter(p => p.userId === currentUser.id && p.status === 'pending')
        .sort((a, b) => new Date(a.date) - new Date(b.date));
    
    const container = document.getElementById('upcomingList');
    if (container) {
        if (userPickups.length === 0) {
            container.innerHTML = '<p>No upcoming pickups</p>';
        } else {
            container.innerHTML = userPickups.map(pickup => `
                <div class="pickup-card">
                    <div class="pickup-info">
                        <strong>${pickup.wasteType}</strong> - ${pickup.quantity} kg
                        <br>Date: ${new Date(pickup.date).toLocaleDateString()}
                        <br>Time: ${pickup.timeSlot}
                    </div>
                    <div class="pickup-status">Status: ${pickup.status}</div>
                </div>
            `).join('');
        }
    }
}

// Report an issue
function reportIssue(e) {
    e.preventDefault();
    
    const currentUser = JSON.parse(localStorage.getItem('currentUser'));
    const issueType = document.getElementById('issueType').value;
    const description = document.getElementById('description').value;
    const pickupId = document.getElementById('pickupId').value;
    
    const issueTypes = {
        'missed': 'Missed Pickup',
        'wrong': 'Wrong Collection',
        'damage': 'Damaged Bin',
        'staff': 'Staff Behavior',
        'other': 'Other Issue'
    };
    
    const newIssue = {
        id: Date.now().toString(),
        userId: currentUser.id,
        userName: currentUser.name,
        type: issueTypes[issueType],
        typeCode: issueType,
        description: description,
        pickupId: pickupId,
        status: 'open',
        createdAt: new Date().toISOString()
    };
    
    const userIssues = JSON.parse(localStorage.getItem('userIssues'));
    userIssues.push(newIssue);
    localStorage.setItem('userIssues', JSON.stringify(userIssues));
    
    alert('Issue reported successfully! Our team will address it soon.');
    e.target.reset();
    loadIssueHistory();
}

// Load issue history
function loadIssueHistory() {
    const currentUser = JSON.parse(localStorage.getItem('currentUser'));
    const userIssues = JSON.parse(localStorage.getItem('userIssues'))
        .filter(i => i.userId === currentUser.id)
        .sort((a, b) => new Date(b.createdAt) - new Date(a.createdAt));
    
    const container = document.getElementById('issueHistory');
    if (container) {
        if (userIssues.length === 0) {
            container.innerHTML = '<p>No issues reported</p>';
        } else {
            container.innerHTML = userIssues.map(issue => `
                <div class="issue-card">
                    <div class="issue-info">
                        <strong>${issue.type}</strong>
                        <br>${issue.description}
                        <br><small>Reported: ${new Date(issue.createdAt).toLocaleDateString()}</small>
                    </div>
                    <div class="issue-status status-${issue.status}">${issue.status}</div>
                </div>
            `).join('');
        }
    }
}

// Redeem reward
function redeemReward(points) {
    const currentUser = JSON.parse(localStorage.getItem('currentUser'));
    
    if (currentUser.points < points) {
        alert(`You need ${points} points. You only have ${currentUser.points} points.`);
        return;
    }
    
    const reward = {
        id: Date.now().toString(),
        userId: currentUser.id,
        points: points,
        status: 'redeemed',
        redeemedAt: new Date().toISOString()
    };
    
    // Update user points
    currentUser.points -= points;
    localStorage.setItem('currentUser', JSON.stringify(currentUser));
    
    // Update users list
    const users = JSON.parse(localStorage.getItem('users'));
    const userIndex = users.findIndex(u => u.id === currentUser.id);
    users[userIndex].points = currentUser.points;
    localStorage.setItem('users', JSON.stringify(users));
    
    // Save reward record
    const userRewards = JSON.parse(localStorage.getItem('userRewards'));
    userRewards.push(reward);
    localStorage.setItem('userRewards', JSON.stringify(userRewards));
    
    alert(`Reward redeemed successfully! You used ${points} points.`);
    loadDashboardStats();
    loadPointsHistory();
    document.getElementById('userPoints').textContent = currentUser.points;
}

// Load points history
function loadPointsHistory() {
    const currentUser = JSON.parse(localStorage.getItem('currentUser'));
    const userPickups = JSON.parse(localStorage.getItem('userPickups'))
        .filter(p => p.userId === currentUser.id && p.status === 'completed');
    const userRewards = JSON.parse(localStorage.getItem('userRewards'))
        .filter(r => r.userId === currentUser.id);
    
    const container = document.getElementById('pointsHistory');
    if (container) {
        let history = [];
        
        userPickups.forEach(p => {
            history.push(`+${p.points} points for pickup on ${new Date(p.date).toLocaleDateString()}`);
        });
        
        userRewards.forEach(r => {
            history.push(`-${r.points} points for reward redeemed on ${new Date(r.redeemedAt).toLocaleDateString()}`);
        });
        
        if (history.length === 0) {
            container.innerHTML = '<p>No points history yet</p>';
        } else {
            container.innerHTML = '<ul>' + history.map(h => `<li>${h}</li>`).join('') + '</ul>';
        }
    }
    
    // Update points display
    const pointsDisplay = document.getElementById('userPoints');
    if (pointsDisplay) {
        pointsDisplay.textContent = currentUser.points || 0;
    }
    
    // Update progress bar
    const progressBar = document.getElementById('pointsProgress');
    if (progressBar) {
        const progress = ((currentUser.points % 500) / 500) * 100;
        progressBar.style.width = progress + '%';
    }
}

// Load profile data
function loadProfileData() {
    const currentUser = JSON.parse(localStorage.getItem('currentUser'));
    
    document.getElementById('fullName').value = currentUser.name || '';
    document.getElementById('email').value = currentUser.email || '';
    document.getElementById('phone').value = currentUser.phone || '';
    document.getElementById('address').value = currentUser.address || '';
}

// Update profile
function updateProfile(e) {
    e.preventDefault();
    
    const currentUser = JSON.parse(localStorage.getItem('currentUser'));
    const newName = document.getElementById('fullName').value;
    const newPhone = document.getElementById('phone').value;
    const newAddress = document.getElementById('address').value;
    const newPassword = document.getElementById('newPassword').value;
    
    // Update current user
    currentUser.name = newName;
    currentUser.phone = newPhone;
    currentUser.address = newAddress;
    if (newPassword) {
        currentUser.password = newPassword;
    }
    
    localStorage.setItem('currentUser', JSON.stringify(currentUser));
    
    // Update users list
    const users = JSON.parse(localStorage.getItem('users'));
    const userIndex = users.findIndex(u => u.id === currentUser.id);
    users[userIndex] = currentUser;
    localStorage.setItem('users', JSON.stringify(users));
    
    alert('Profile updated successfully!');
    
    // Update displayed name
    const userNameSpan = document.getElementById('userName');
    if (userNameSpan) {
        userNameSpan.textContent = currentUser.name;
    }
}

// Quiz functionality
function checkQuizAnswer(selected, correct) {
    if (selected === correct) {
        alert('Correct! +10 points earned!');
        const currentUser = JSON.parse(localStorage.getItem('currentUser'));
        currentUser.points = (currentUser.points || 0) + 10;
        localStorage.setItem('currentUser', JSON.stringify(currentUser));
        loadDashboardStats();
    } else {
        alert('Incorrect. Check the guide and try again!');
    }
}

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
                localStorage.setItem('userPhoto', event.target.result);
            };
            reader.readAsDataURL(file);
        }
    };
    input.click();
}

// Load saved photo
const savedPhoto = localStorage.getItem('userPhoto');
if (savedPhoto && document.getElementById('profileImg')) {
    document.getElementById('profileImg').src = savedPhoto;
}