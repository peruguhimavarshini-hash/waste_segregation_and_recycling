// Main JavaScript for EcoWaste - Complete Application

// ==================== UTILITY FUNCTIONS ====================

// Show toast notification
function showToast(message, isError = false) {
    const toast = document.createElement('div');
    toast.className = 'toast';
    toast.style.cssText = `
        position: fixed;
        bottom: 30px;
        right: 30px;
        background: ${isError ? '#f44336' : '#2e7d32'};
        color: white;
        padding: 15px 25px;
        border-radius: 10px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.2);
        z-index: 1100;
        animation: slideIn 0.3s ease;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    `;
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.remove();
    }, 3000);
}

// Format date
function formatDate(dateString) {
    if (!dateString) return new Date().toLocaleDateString();
    const options = { year: 'numeric', month: 'short', day: 'numeric' };
    return new Date(dateString).toLocaleDateString('en-US', options);
}

// Generate unique ID
function generateId() {
    return Date.now().toString() + Math.random().toString(36).substr(2, 9);
}

// Get user from localStorage
function getCurrentUser() {
    return JSON.parse(localStorage.getItem('currentUser'));
}

// Update user points display
function updateUserPoints() {
    const pointsElement = document.getElementById('userPoints');
    if (pointsElement) {
        const user = getCurrentUser();
        pointsElement.textContent = user?.points || 0;
    }
}

// ==================== ANIMATION FUNCTIONS ====================

// Animate numbers counting up
function animateValue(element, start, end, duration = 1500) {
    if (!element) return;
    const range = end - start;
    const increment = range / (duration / 16);
    let current = start;
    
    const timer = setInterval(() => {
        current += increment;
        if (current >= end) {
            current = end;
            clearInterval(timer);
        }
        element.textContent = Math.floor(current).toLocaleString();
    }, 16);
}

// Scroll reveal animation
function initScrollReveal() {
    const elements = document.querySelectorAll('.feature-card, .service-item, .guide-card, .stat-card, .action-card, .reward-card');
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });
    
    elements.forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(30px)';
        el.style.transition = 'all 0.6s ease-out';
        observer.observe(el);
    });
}

// ==================== NAVIGATION FUNCTIONS ====================

// Set active navigation link
function setActiveNavLink() {
    const currentPage = window.location.pathname.split('/').pop() || 'index.html';
    const navLinks = document.querySelectorAll('.nav-links a');
    
    navLinks.forEach(link => {
        const linkPage = link.getAttribute('href');
        if (linkPage === currentPage || 
            (currentPage === '' && linkPage === 'index.html') ||
            (currentPage.includes('dashboard') && linkPage === 'dashboard.html')) {
            link.style.fontWeight = 'bold';
            link.style.borderBottom = '2px solid #ffd700';
        }
    });
}

// Smooth scroll for anchor links
function initSmoothScroll() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });
}

// ==================== AUTHENTICATION FUNCTIONS ====================

// Check if user is logged in
function checkAuth(redirectToLogin = true) {
    const user = getCurrentUser();
    if (!user && redirectToLogin) {
        window.location.href = 'login.html';
        return false;
    }
    return !!user;
}

// Check admin access
function checkAdmin() {
    const user = getCurrentUser();
    if (!user || user.role !== 'admin') {
        window.location.href = '../login.html';
        return false;
    }
    return true;
}

// Logout function
function logout() {
    localStorage.removeItem('currentUser');
    showToast('Logged out successfully!');
    setTimeout(() => {
        window.location.href = '../index.html';
    }, 1000);
}

// ==================== FORM HANDLERS ====================

// Contact form handler
function initContactForm() {
    const contactForm = document.getElementById('contactForm');
    if (contactForm) {
        contactForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const name = this.querySelector('input[placeholder="Your Name"]')?.value || '';
            showToast(`Thank you ${name}! We will get back to you soon.`);
            this.reset();
        });
    }
}

// Login form handler
function initLoginForm() {
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const email = document.getElementById('email')?.value;
            const password = document.getElementById('password')?.value;
            const rememberMe = document.getElementById('rememberMe')?.checked;
            
            const users = JSON.parse(localStorage.getItem('users')) || [];
            const user = users.find(u => u.email === email && u.password === password);
            
            if (user && user.status === 'active') {
                localStorage.setItem('currentUser', JSON.stringify(user));
                if (rememberMe) {
                    localStorage.setItem('rememberedEmail', email);
                }
                showToast('Login successful! Redirecting...');
                
                setTimeout(() => {
                    if (user.role === 'admin') {
                        window.location.href = 'admin/dashboard.html';
                    } else {
                        window.location.href = 'user/dashboard.html';
                    }
                }, 1000);
            } else if (user && user.status === 'blocked') {
                showToast('Your account has been blocked. Contact support.', true);
            } else {
                showToast('Invalid email or password!', true);
            }
        });
    }
}

// Register form handler
function initRegisterForm() {
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const fullname = document.getElementById('fullname')?.value;
            const email = document.getElementById('email')?.value;
            const phone = document.getElementById('phone')?.value;
            const address = document.getElementById('address')?.value;
            const password = document.getElementById('password')?.value;
            const confirmPassword = document.getElementById('confirmPassword')?.value;
            const role = document.getElementById('role')?.value || 'user';
            
            if (password !== confirmPassword) {
                showToast('Passwords do not match!', true);
                return;
            }
            
            if (password.length < 6) {
                showToast('Password must be at least 6 characters!', true);
                return;
            }
            
            const users = JSON.parse(localStorage.getItem('users')) || [];
            if (users.find(u => u.email === email)) {
                showToast('Email already registered!', true);
                return;
            }
            
            const newUser = {
                id: generateId(),
                name: fullname,
                email: email,
                password: password,
                phone: phone,
                address: address,
                role: role,
                points: 0,
                status: 'active',
                createdAt: new Date().toISOString()
            };
            
            users.push(newUser);
            localStorage.setItem('users', JSON.stringify(users));
            
            showToast('Registration successful! Please login.');
            setTimeout(() => {
                window.location.href = 'login.html';
            }, 1500);
        });
    }
}

// ==================== QUIZ FUNCTIONALITY ====================

// Quiz answer checker
function checkAnswer(button, correctAnswer) {
    const feedback = document.getElementById('quizFeedback');
    const selected = button.textContent;
    let isCorrect = false;
    let correctResponse = '';
    
    if (correctAnswer === 'dry' && selected === 'Blue Bin') {
        isCorrect = true;
        correctResponse = 'Blue Bin';
    } else if (correctAnswer === 'wet' && selected === 'Green Bin') {
        isCorrect = true;
        correctResponse = 'Green Bin';
    } else if (correctAnswer === 'ewaste' && selected === 'E-Waste Bin') {
        isCorrect = true;
        correctResponse = 'E-Waste Bin';
    } else if (correctAnswer === 'hazardous' && selected === 'Red Bin') {
        isCorrect = true;
        correctResponse = 'Red Bin';
    }
    
    if (isCorrect) {
        feedback.innerHTML = '<div style="background: #d4edda; color: #155724; padding: 12px; border-radius: 10px; margin-top: 15px;">✓ Correct! Great job!</div>';
        button.style.background = '#4caf50';
        button.style.color = 'white';
        
        const user = getCurrentUser();
        if (user) {
            user.points = (user.points || 0) + 10;
            localStorage.setItem('currentUser', JSON.stringify(user));
            updateUserPoints();
            showToast('+10 Eco Points earned!');
        }
    } else {
        feedback.innerHTML = `<div style="background: #f8d7da; color: #721c24; padding: 12px; border-radius: 10px; margin-top: 15px;">✗ Wrong! The correct answer is ${correctResponse}.</div>`;
        button.style.background = '#f44336';
        button.style.color = 'white';
        
        setTimeout(() => {
            button.style.background = '';
            button.style.color = '';
        }, 1000);
    }
    
    setTimeout(() => {
        feedback.innerHTML = '';
    }, 3000);
}

// Initialize quiz buttons
function initQuiz() {
    const quizButtons = document.querySelectorAll('.quiz-answer');
    quizButtons.forEach(button => {
        button.addEventListener('click', function() {
            const correctAnswer = this.getAttribute('data-correct');
            if (correctAnswer) {
                checkAnswer(this, correctAnswer);
            }
        });
    });
}

// ==================== DASHBOARD FUNCTIONS ====================

// Load dashboard stats
function loadDashboardStats() {
    const user = getCurrentUser();
    if (!user) return;
    
    const pickups = JSON.parse(localStorage.getItem('userPickups')) || [];
    const userPickups = pickups.filter(p => p.userId === user.id);
    const completedPickups = userPickups.filter(p => p.status === 'completed');
    
    const totalPickups = userPickups.length;
    const totalPoints = user.points || 0;
    const totalWeight = completedPickups.reduce((sum, p) => sum + (p.quantity || 0), 0);
    const carbonSaved = (totalWeight * 0.5).toFixed(1);
    
    const pickupsEl = document.getElementById('totalPickups');
    const pointsEl = document.getElementById('totalPoints');
    const recycledEl = document.getElementById('wasteRecycled');
    const carbonEl = document.getElementById('carbonSaved');
    
    if (pickupsEl) animateValue(pickupsEl, 0, totalPickups, 1000);
    if (pointsEl) animateValue(pointsEl, 0, totalPoints, 1000);
    if (recycledEl) animateValue(recycledEl, 0, totalWeight, 1000);
    if (carbonEl) animateValue(carbonEl, 0, parseFloat(carbonSaved), 1000);
}

// Load recent pickups
function loadRecentPickups() {
    const user = getCurrentUser();
    if (!user) return;
    
    const pickups = JSON.parse(localStorage.getItem('userPickups')) || [];
    const userPickups = pickups.filter(p => p.userId === user.id).slice(0, 5);
    const tbody = document.getElementById('pickupHistory');
    
    if (tbody) {
        if (userPickups.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" style="text-align: center">No pickups yet</td></tr>';
        } else {
            tbody.innerHTML = userPickups.map(pickup => `
                <tr>
                    <td data-label="Date">${formatDate(pickup.date)}</td>
                    <td data-label="Waste Type">${pickup.wasteType || 'N/A'}</td>
                    <td data-label="Status">
                        <span class="status-badge status-${pickup.status}">${pickup.status || 'Pending'}</span>
                    </td>
                    <td data-label="Points">${pickup.points || 0}</td>
                </tr>
            `).join('');
        }
    }
}

// ==================== PROFILE FUNCTIONS ====================

// Load profile data
function loadProfileData() {
    const user = getCurrentUser();
    if (!user) return;
    
    const fields = ['fullName', 'email', 'phone', 'address'];
    fields.forEach(field => {
        const el = document.getElementById(field);
        if (el && user[field]) el.value = user[field];
    });
}

// Update profile
function initProfileForm() {
    const profileForm = document.getElementById('profileForm');
    if (profileForm) {
        profileForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const user = getCurrentUser();
            if (!user) return;
            
            const newPassword = document.getElementById('newPassword')?.value;
            const confirmPassword = document.getElementById('confirmPassword')?.value;
            
            if (newPassword && newPassword !== confirmPassword) {
                showToast('Passwords do not match!', true);
                return;
            }
            
            // Update user data
            user.name = document.getElementById('fullName')?.value || user.name;
            user.phone = document.getElementById('phone')?.value || user.phone;
            user.address = document.getElementById('address')?.value || user.address;
            if (newPassword) user.password = newPassword;
            
            localStorage.setItem('currentUser', JSON.stringify(user));
            
            // Update in users array
            const users = JSON.parse(localStorage.getItem('users')) || [];
            const index = users.findIndex(u => u.id === user.id);
            if (index !== -1) users[index] = user;
            localStorage.setItem('users', JSON.stringify(users));
            
            showToast('Profile updated successfully!');
            
            if (document.getElementById('newPassword')) {
                document.getElementById('newPassword').value = '';
                document.getElementById('confirmPassword').value = '';
            }
        });
    }
}

// ==================== PICKUP FUNCTIONS ====================

// Schedule pickup handler
function initPickupForm() {
    const pickupForm = document.getElementById('pickupForm');
    if (pickupForm) {
        pickupForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const user = getCurrentUser();
            if (!user) {
                window.location.href = '../login.html';
                return;
            }
            
            const wasteType = document.getElementById('wasteType')?.value;
            const quantity = parseFloat(document.getElementById('quantity')?.value);
            const address = document.getElementById('address')?.value;
            const pickupDate = document.getElementById('pickupDate')?.value;
            const timeSlot = document.getElementById('timeSlot')?.value;
            const instructions = document.getElementById('instructions')?.value;
            
            const wasteTypeNames = {
                'wet': 'Wet Waste', 'dry': 'Dry Waste', 'ewaste': 'E-Waste',
                'hazardous': 'Hazardous Waste', 'mixed': 'Mixed Waste'
            };
            
            const pointsPerKg = wasteType === 'ewaste' ? 15 : wasteType === 'hazardous' ? 20 : wasteType === 'mixed' ? 8 : 10;
            const points = Math.floor(quantity * pointsPerKg);
            
            const newPickup = {
                id: generateId(),
                userId: user.id,
                userName: user.name,
                wasteType: wasteTypeNames[wasteType],
                quantity: quantity,
                address: address,
                date: pickupDate,
                timeSlot: timeSlot,
                instructions: instructions,
                status: 'pending',
                points: points,
                createdAt: new Date().toISOString()
            };
            
            const pickups = JSON.parse(localStorage.getItem('userPickups')) || [];
            pickups.push(newPickup);
            localStorage.setItem('userPickups', JSON.stringify(pickups));
            
            showToast(`Pickup scheduled! You will earn ${points} Eco Points upon completion.`);
            pickupForm.reset();
            
            if (document.getElementById('pointsPreview')) {
                document.getElementById('pointsPreview').style.display = 'none';
            }
        });
    }
}

// ==================== ISSUE FUNCTIONS ====================

// Report issue handler
function initIssueForm() {
    const issueForm = document.getElementById('issueForm');
    if (issueForm) {
        issueForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const user = getCurrentUser();
            if (!user) {
                window.location.href = '../login.html';
                return;
            }
            
            const issueType = document.getElementById('issueType')?.value;
            const description = document.getElementById('description')?.value;
            const pickupId = document.getElementById('pickupId')?.value;
            
            const issueTypes = {
                'missed': 'Missed Pickup', 'wrong': 'Wrong Collection',
                'damage': 'Damaged Bin', 'staff': 'Staff Behavior', 'other': 'Other Issue'
            };
            
            const newIssue = {
                id: generateId(),
                userId: user.id,
                userName: user.name,
                type: issueTypes[issueType],
                description: description,
                pickupId: pickupId,
                status: 'open',
                createdAt: new Date().toISOString()
            };
            
            const issues = JSON.parse(localStorage.getItem('userIssues')) || [];
            issues.push(newIssue);
            localStorage.setItem('userIssues', JSON.stringify(issues));
            
            showToast('Issue reported successfully! Our team will contact you soon.');
            issueForm.reset();
        });
    }
}

// ==================== REWARD FUNCTIONS ====================

// Redeem reward
function redeemReward(points, rewardName) {
    const user = getCurrentUser();
    if (!user) {
        window.location.href = '../login.html';
        return;
    }
    
    if (user.points >= points) {
        user.points -= points;
        localStorage.setItem('currentUser', JSON.stringify(user));
        
        const users = JSON.parse(localStorage.getItem('users')) || [];
        const index = users.findIndex(u => u.id === user.id);
        if (index !== -1) users[index] = user;
        localStorage.setItem('users', JSON.stringify(users));
        
        const reward = {
            id: generateId(),
            userId: user.id,
            rewardName: rewardName,
            points: points,
            redeemedAt: new Date().toISOString()
        };
        
        const rewards = JSON.parse(localStorage.getItem('userRewards')) || [];
        rewards.push(reward);
        localStorage.setItem('userRewards', JSON.stringify(rewards));
        
        showToast(`Success! You redeemed ${rewardName} for ${points} points.`);
        updateUserPoints();
        
        if (document.getElementById('pointsDisplay')) {
            document.getElementById('pointsDisplay').textContent = user.points;
        }
    } else {
        showToast(`Insufficient points! You need ${points - user.points} more points.`, true);
    }
}

// ==================== INITIALIZATION ====================

// Initialize demo users if not exists
function initializeUsers() {
    if (!localStorage.getItem('users')) {
        const defaultUsers = [
            {
                id: '1',
                name: 'Admin User',
                email: 'admin@ecowaste.com',
                password: 'admin123',
                phone: '1234567890',
                address: 'Admin Office',
                role: 'admin',
                points: 0,
                status: 'active',
                createdAt: new Date().toISOString()
            },
            {
                id: '2',
                name: 'Sarah Johnson',
                email: 'sarah@example.com',
                password: 'user123',
                phone: '9876543210',
                address: '123 Green Street, Eco City',
                role: 'user',
                points: 1250,
                status: 'active',
                createdAt: new Date().toISOString()
            }
        ];
        localStorage.setItem('users', JSON.stringify(defaultUsers));
    }
}

// Initialize data structures
function initializeData() {
    if (!localStorage.getItem('userPickups')) {
        localStorage.setItem('userPickups', JSON.stringify([]));
    }
    if (!localStorage.getItem('userIssues')) {
        localStorage.setItem('userIssues', JSON.stringify([]));
    }
    if (!localStorage.getItem('userRewards')) {
        localStorage.setItem('userRewards', JSON.stringify([]));
    }
}

// Main initialization
document.addEventListener('DOMContentLoaded', function() {
    initializeUsers();
    initializeData();
    setActiveNavLink();
    initSmoothScroll();
    initScrollReveal();
    initContactForm();
    initLoginForm();
    initRegisterForm();
    initQuiz();
    initProfileForm();
    initPickupForm();
    initIssueForm();
    loadDashboardStats();
    loadRecentPickups();
    loadProfileData();
    
    // Set minimum date for pickup form
    const dateInput = document.getElementById('pickupDate');
    if (dateInput) {
        const today = new Date().toISOString().split('T')[0];
        dateInput.min = today;
    }
    
    // Logout button handler
    const logoutBtn = document.getElementById('logoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function(e) {
            e.preventDefault();
            logout();
        });
    }
    
    // Display user name on dashboard
    const userNameSpan = document.getElementById('userName');
    if (userNameSpan) {
        const user = getCurrentUser();
        if (user) userNameSpan.textContent = user.name.split(' ')[0];
    }
    
    // Points preview update for pickup form
    const wasteType = document.getElementById('wasteType');
    const quantity = document.getElementById('quantity');
    
    function updatePointsPreview() {
        const pointsPreview = document.getElementById('pointsPreview');
        if (pointsPreview && wasteType && quantity) {
            const type = wasteType.value;
            const qty = parseFloat(quantity.value);
            if (type && qty && qty > 0) {
                let pointsPerKg = 10;
                if (type === 'ewaste') pointsPerKg = 15;
                if (type === 'hazardous') pointsPerKg = 20;
                if (type === 'mixed') pointsPerKg = 8;
                const points = Math.floor(qty * pointsPerKg);
                document.getElementById('pointsToEarn').textContent = points;
                pointsPreview.style.display = 'flex';
            } else {
                pointsPreview.style.display = 'none';
            }
        }
    }
    
    if (wasteType && quantity) {
        wasteType.addEventListener('change', updatePointsPreview);
        quantity.addEventListener('input', updatePointsPreview);
    }
});

// Export functions for global use
window.checkAnswer = checkAnswer;
window.redeemReward = redeemReward;
window.updateUserPoints = updateUserPoints;
window.showToast = showToast;
window.logout = logout;