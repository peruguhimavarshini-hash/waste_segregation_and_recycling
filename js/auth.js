// Authentication JavaScript for EcoWaste - Complete Auth System

// ==================== STORAGE KEYS ====================
const STORAGE_KEYS = {
    USERS: 'users',
    CURRENT_USER: 'currentUser',
    REMEMBERED_EMAIL: 'rememberedEmail',
    SESSION_TOKEN: 'sessionToken'
};

// ==================== HELPER FUNCTIONS ====================

// Show message function with better styling
function showMessage(message, type, duration = 3000) {
    // Remove existing alerts
    const existingAlert = document.querySelector('.auth-alert');
    if (existingAlert) existingAlert.remove();
    
    const alertDiv = document.createElement('div');
    alertDiv.className = `auth-alert alert-${type}`;
    alertDiv.style.cssText = `
        padding: 12px 18px;
        border-radius: 10px;
        margin-bottom: 20px;
        font-size: 0.9rem;
        animation: slideDown 0.3s ease;
    `;
    
    if (type === 'success') {
        alertDiv.style.background = '#d4edda';
        alertDiv.style.color = '#155724';
        alertDiv.style.border = '1px solid #c3e6cb';
    } else {
        alertDiv.style.background = '#f8d7da';
        alertDiv.style.color = '#721c24';
        alertDiv.style.border = '1px solid #f5c6cb';
    }
    
    alertDiv.textContent = message;
    
    const form = document.querySelector('form');
    if (form) {
        form.insertBefore(alertDiv, form.firstChild);
    } else {
        const container = document.querySelector('.auth-box');
        if (container) container.insertBefore(alertDiv, container.firstChild);
    }
    
    setTimeout(() => {
        if (alertDiv) alertDiv.remove();
    }, duration);
}

// Show toast notification
function showToast(message, isError = false) {
    const toast = document.createElement('div');
    toast.className = 'auth-toast';
    toast.style.cssText = `
        position: fixed;
        bottom: 30px;
        right: 30px;
        background: ${isError ? '#f44336' : '#2e7d32'};
        color: white;
        padding: 12px 20px;
        border-radius: 8px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        z-index: 2000;
        animation: slideInRight 0.3s ease;
        font-size: 0.9rem;
    `;
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.remove();
    }, 3000);
}

// Generate unique ID
function generateId() {
    return Date.now().toString() + Math.random().toString(36).substr(2, 9);
}

// Validate email format
function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

// Validate phone number
function isValidPhone(phone) {
    const phoneRegex = /^[\+]?[(]?[0-9]{3}[)]?[-\s\.]?[0-9]{3}[-\s\.]?[0-9]{4,6}$/;
    return phoneRegex.test(phone);
}

// ==================== USER MANAGEMENT ====================

// Initialize users in localStorage
function initializeUsers() {
    if (!localStorage.getItem(STORAGE_KEYS.USERS)) {
        const defaultUsers = [
            {
                id: '1',
                name: 'Admin User',
                email: 'admin@ecowaste.com',
                password: 'admin123',
                phone: '+1 234 567 8900',
                address: '123 Admin Street, Eco City',
                role: 'admin',
                points: 0,
                status: 'active',
                avatar: null,
                createdAt: new Date().toISOString(),
                lastLogin: null
            },
            {
                id: '2',
                name: 'Sarah Johnson',
                email: 'sarah@example.com',
                password: 'user123',
                phone: '+1 987 654 3210',
                address: '456 Green Avenue, Eco City',
                role: 'user',
                points: 1250,
                status: 'active',
                avatar: null,
                createdAt: new Date().toISOString(),
                lastLogin: null
            },
            {
                id: '3',
                name: 'Michael Chen',
                email: 'michael@example.com',
                password: 'user123',
                phone: '+1 555 123 4567',
                address: '789 Recycling Road, Eco City',
                role: 'user',
                points: 540,
                status: 'active',
                avatar: null,
                createdAt: new Date().toISOString(),
                lastLogin: null
            }
        ];
        localStorage.setItem(STORAGE_KEYS.USERS, JSON.stringify(defaultUsers));
    }
}

// Get all users
function getUsers() {
    return JSON.parse(localStorage.getItem(STORAGE_KEYS.USERS)) || [];
}

// Save users
function saveUsers(users) {
    localStorage.setItem(STORAGE_KEYS.USERS, JSON.stringify(users));
}

// Get current logged in user
function getCurrentUser() {
    return JSON.parse(localStorage.getItem(STORAGE_KEYS.CURRENT_USER));
}

// Set current user
function setCurrentUser(user) {
    localStorage.setItem(STORAGE_KEYS.CURRENT_USER, JSON.stringify(user));
}

// Clear current user (logout)
function clearCurrentUser() {
    localStorage.removeItem(STORAGE_KEYS.CURRENT_USER);
}

// Update user in storage
function updateUser(userId, updates) {
    const users = getUsers();
    const index = users.findIndex(u => u.id === userId);
    if (index !== -1) {
        users[index] = { ...users[index], ...updates };
        saveUsers(users);
        
        // Update current user if it's the same
        const currentUser = getCurrentUser();
        if (currentUser && currentUser.id === userId) {
            setCurrentUser(users[index]);
        }
        return true;
    }
    return false;
}

// Check if user is logged in
function isLoggedIn() {
    return getCurrentUser() !== null;
}

// Check if user is admin
function isAdmin() {
    const user = getCurrentUser();
    return user && user.role === 'admin';
}

// ==================== REGISTRATION ====================

// Handle user registration
function handleRegistration(e) {
    e.preventDefault();
    
    // Get form values
    const fullname = document.getElementById('fullname')?.value.trim();
    const email = document.getElementById('email')?.value.trim();
    const phone = document.getElementById('phone')?.value.trim();
    const address = document.getElementById('address')?.value.trim();
    const password = document.getElementById('password')?.value;
    const confirmPassword = document.getElementById('confirmPassword')?.value;
    const role = document.getElementById('role')?.value || 'user';
    
    // Validation
    if (!fullname || !email || !phone || !address || !password) {
        showMessage('Please fill in all required fields!', 'error');
        return;
    }
    
    if (fullname.length < 2) {
        showMessage('Name must be at least 2 characters!', 'error');
        return;
    }
    
    if (!isValidEmail(email)) {
        showMessage('Please enter a valid email address!', 'error');
        return;
    }
    
    if (!isValidPhone(phone)) {
        showMessage('Please enter a valid phone number!', 'error');
        return;
    }
    
    if (password !== confirmPassword) {
        showMessage('Passwords do not match!', 'error');
        return;
    }
    
    if (password.length < 6) {
        showMessage('Password must be at least 6 characters!', 'error');
        return;
    }
    
    // Check if email already exists
    const users = getUsers();
    if (users.find(u => u.email === email)) {
        showMessage('Email already registered! Please login.', 'error');
        return;
    }
    
    // Create new user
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
        avatar: null,
        createdAt: new Date().toISOString(),
        lastLogin: null
    };
    
    users.push(newUser);
    saveUsers(users);
    
    showMessage('Registration successful! Redirecting to login...', 'success');
    
    setTimeout(() => {
        window.location.href = 'login.html';
    }, 2000);
}

// ==================== LOGIN ====================

// Handle user login
function handleLogin(e) {
    e.preventDefault();
    
    const email = document.getElementById('email')?.value.trim();
    const password = document.getElementById('password')?.value;
    const rememberMe = document.getElementById('rememberMe')?.checked;
    
    if (!email || !password) {
        showMessage('Please enter email and password!', 'error');
        return;
    }
    
    const users = getUsers();
    const user = users.find(u => u.email === email && u.password === password);
    
    if (user) {
        if (user.status === 'blocked') {
            showMessage('Your account has been blocked. Please contact support.', 'error');
            return;
        }
        
        // Update last login
        user.lastLogin = new Date().toISOString();
        updateUser(user.id, { lastLogin: new Date().toISOString() });
        
        // Store current user
        setCurrentUser(user);
        
        // Handle remember me
        if (rememberMe) {
            localStorage.setItem(STORAGE_KEYS.REMEMBERED_EMAIL, email);
        } else {
            localStorage.removeItem(STORAGE_KEYS.REMEMBERED_EMAIL);
        }
        
        showMessage('Login successful! Redirecting...', 'success');
        
        // Redirect based on role
        setTimeout(() => {
            if (user.role === 'admin') {
                window.location.href = 'admin/dashboard.html';
            } else {
                window.location.href = 'user/dashboard.html';
            }
        }, 1000);
    } else {
        showMessage('Invalid email or password!', 'error');
    }
}

// ==================== LOGOUT ====================

// Handle user logout
function handleLogout(e) {
    if (e) e.preventDefault();
    
    const user = getCurrentUser();
    if (user) {
        showToast(`Goodbye, ${user.name.split(' ')[0]}!`);
    }
    
    clearCurrentUser();
    
    setTimeout(() => {
        window.location.href = '../index.html';
    }, 500);
}

// ==================== PASSWORD RESET ====================

// Handle forgot password
function handleForgotPassword(e) {
    if (e) e.preventDefault();
    
    const email = prompt('Enter your registered email address:');
    if (!email) return;
    
    const users = getUsers();
    const user = users.find(u => u.email === email);
    
    if (user) {
        // In a real app, send reset link via email
        const newPassword = prompt('Enter new password (min 6 characters):');
        if (newPassword && newPassword.length >= 6) {
            updateUser(user.id, { password: newPassword });
            showToast('Password reset successful! Please login with your new password.');
        } else if (newPassword) {
            showToast('Password must be at least 6 characters!', true);
        }
    } else {
        showToast('Email not found!', true);
    }
}

// ==================== PROFILE MANAGEMENT ====================

// Update user profile
function updateProfile(updates) {
    const currentUser = getCurrentUser();
    if (!currentUser) return false;
    
    const success = updateUser(currentUser.id, updates);
    if (success) {
        showToast('Profile updated successfully!');
    }
    return success;
}

// Change password
function changePassword(oldPassword, newPassword, confirmPassword) {
    const currentUser = getCurrentUser();
    if (!currentUser) return false;
    
    if (currentUser.password !== oldPassword) {
        showToast('Current password is incorrect!', true);
        return false;
    }
    
    if (newPassword !== confirmPassword) {
        showToast('New passwords do not match!', true);
        return false;
    }
    
    if (newPassword.length < 6) {
        showToast('Password must be at least 6 characters!', true);
        return false;
    }
    
    updateUser(currentUser.id, { password: newPassword });
    showToast('Password changed successfully!');
    return true;
}

// ==================== SESSION MANAGEMENT ====================

// Check session and redirect if needed
function checkAuth(redirectToLogin = true) {
    const user = getCurrentUser();
    if (!user && redirectToLogin) {
        window.location.href = 'login.html';
        return false;
    }
    return !!user;
}

// Check admin access
function checkAdmin(redirectToLogin = true) {
    const user = getCurrentUser();
    if (!user && redirectToLogin) {
        window.location.href = '../login.html';
        return false;
    }
    if (user && user.role !== 'admin' && redirectToLogin) {
        window.location.href = '../user/dashboard.html';
        return false;
    }
    return user && user.role === 'admin';
}

// Auto-login from remembered email
function autoLoginFromRemembered() {
    const rememberedEmail = localStorage.getItem(STORAGE_KEYS.REMEMBERED_EMAIL);
    if (rememberedEmail && document.getElementById('email')) {
        document.getElementById('email').value = rememberedEmail;
        document.getElementById('rememberMe').checked = true;
    }
}

// ==================== SOCIAL LOGIN (DEMO) ====================

function socialLogin(provider) {
    showToast(`Login with ${provider} is not implemented in demo. Please use email login.`, true);
}

// ==================== EVENT LISTENERS ====================

// Initialize all event listeners
function initAuthListeners() {
    // Registration form
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', handleRegistration);
    }
    
    // Login form
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', handleLogin);
    }
    
    // Logout button
    const logoutBtn = document.getElementById('logoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', handleLogout);
    }
    
    // Forgot password link
    const forgotLink = document.querySelector('.forgot-link');
    if (forgotLink) {
        forgotLink.addEventListener('click', handleForgotPassword);
    }
    
    // Social login buttons
    const socialBtns = document.querySelectorAll('.social-btn');
    socialBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const provider = this.querySelector('span')?.textContent || 'Social';
            socialLogin(provider);
        });
    });
    
    // Password visibility toggle
    const togglePassword = document.querySelector('.toggle-password');
    if (togglePassword) {
        togglePassword.addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            if (passwordInput) {
                const type = passwordInput.type === 'password' ? 'text' : 'password';
                passwordInput.type = type;
                this.textContent = type === 'password' ? '👁️' : '👁️‍🗨️';
            }
        });
    }
}

// ==================== INITIALIZATION ====================

// Main initialization
document.addEventListener('DOMContentLoaded', function() {
    // Initialize users
    initializeUsers();
    
    // Initialize auth listeners
    initAuthListeners();
    
    // Auto-login from remembered email
    autoLoginFromRemembered();
    
    // Add animation styles
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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
        
        .password-wrapper {
            position: relative;
        }
        
        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            font-size: 1.2rem;
            user-select: none;
        }
        
        .social-btn {
            cursor: pointer;
            transition: transform 0.3s;
        }
        
        .social-btn:hover {
            transform: scale(1.05);
        }
        
        .forgot-link {
            cursor: pointer;
            transition: color 0.3s;
        }
        
        .forgot-link:hover {
            text-decoration: underline;
        }
    `;
    document.head.appendChild(style);
});

// Export functions for global use
window.showMessage = showMessage;
window.showToast = showToast;
window.getCurrentUser = getCurrentUser;
window.isLoggedIn = isLoggedIn;
window.isAdmin = isAdmin;
window.logout = handleLogout;
window.updateProfile = updateProfile;
window.changePassword = changePassword;
window.checkAuth = checkAuth;
window.checkAdmin = checkAdmin;
window.socialLogin = socialLogin;