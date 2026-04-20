<?php
// File: login.php

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database configuration
require_once 'config/db.php';

// Redirect if already logged in
if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: admin/dashboard.php');
        exit();
    } else {
        header('Location: user/dashboard.php');
        exit();
    }
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $rememberMe = isset($_POST['remember_me']);
    
    if (empty($email) || empty($password)) {
        $error = 'Please enter email and password!';
    } else {
        try {
            $conn = getConnection();
            $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND status = 'active'");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Verify password (works for both hashed and plain text)
                $passwordValid = false;
                
                // Check if password is hashed or plain text
                if (password_verify($password, $user['password'])) {
                    $passwordValid = true;
                } elseif ($user['password'] === $password) {
                    $passwordValid = true;
                    // Optional: Update to hashed password for security
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $updateStmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $updateStmt->execute([$hashedPassword, $user['id']]);
                }
                
                if ($passwordValid) {
                    // Set session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['user_points'] = $user['points'] ?? 0;
                    
                    // Update last login
                    $updateStmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                    $updateStmt->execute([$user['id']]);
                    
                    // Set remember me cookie (30 days)
                    if ($rememberMe) {
                        $token = bin2hex(random_bytes(32));
                        setcookie('remember_token', $token, time() + (86400 * 30), '/');
                        $tokenStmt = $conn->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
                        $tokenStmt->execute([$token, $user['id']]);
                        setcookie('user_email', $email, time() + (86400 * 30), '/');
                    } else {
                        if (isset($_COOKIE['user_email'])) {
                            setcookie('user_email', '', time() - 3600, '/');
                        }
                    }
                    
                    $success = 'Login successful! Redirecting...';
                    
                    // Redirect based on role
                    if ($user['role'] === 'admin') {
                        header("refresh:1;url=admin/dashboard.php");
                    } else {
                        header("refresh:1;url=user/dashboard.php");
                    }
                    exit();
                } else {
                    $error = 'Invalid password!';
                }
            } else {
                $error = 'User not found or account inactive!';
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Remember me feature - pre-fill email
$remembered_email = $_COOKIE['user_email'] ?? '';
$pageTitle = "Login - EcoWaste";
$currentYear = date('Y');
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
            background: #ffffff;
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

        .btn-login, .btn-register {
            padding: 8px 22px;
            border-radius: 25px;
            transition: all 0.3s;
        }

        .btn-login {
            border: 2px solid white;
            background: transparent;
        }

        .btn-login:hover {
            background: white;
            color: #2e7d32 !important;
        }

        .btn-register {
            background: #ffd700;
            color: #1a5c1a !important;
            border: 2px solid #ffd700;
        }

        .btn-register:hover {
            background: transparent;
            color: white !important;
            border-color: white;
        }

        /* Auth Container */
        .auth-container {
            min-height: calc(100vh - 200px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 80px 20px;
            background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
            position: relative;
        }

        .auth-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?w=1200');
            background-size: cover;
            background-position: center;
            opacity: 0.1;
            z-index: 0;
        }

        .auth-box {
            background: white;
            padding: 50px 40px;
            border-radius: 25px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.15);
            width: 100%;
            max-width: 480px;
            position: relative;
            z-index: 1;
            transition: transform 0.3s;
        }

        .auth-box:hover {
            transform: translateY(-5px);
        }

        .auth-header {
            text-align: center;
            margin-bottom: 35px;
        }

        .auth-header img {
            width: 70px;
            height: 70px;
            margin-bottom: 15px;
        }

        .auth-header h2 {
            color: #1a5c1a;
            font-size: 2rem;
            margin-bottom: 8px;
        }

        .auth-header p {
            color: #5a6e5a;
            font-size: 0.95rem;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-group i {
            position: absolute;
            left: 15px;
            font-size: 1.1rem;
            opacity: 0.6;
            color: #2d3e2d;
        }

        .form-group input {
            width: 100%;
            padding: 14px 15px 14px 48px;
            border: 2px solid #e0e8e0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s;
            font-family: inherit;
        }

        .form-group input:focus {
            outline: none;
            border-color: #2e7d32;
            box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.1);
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
            font-size: 1.1rem;
            color: #5a6e5a;
            z-index: 2;
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .remember-me input {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #2e7d32;
        }

        .remember-me span {
            color: #5a6e5a;
            font-size: 0.9rem;
        }

        .forgot-link {
            color: #2e7d32;
            text-decoration: none;
            font-size: 0.9rem;
        }

        .forgot-link:hover {
            text-decoration: underline;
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

        .auth-link {
            text-align: center;
            margin-top: 25px;
            color: #5a6e5a;
        }

        .auth-link a {
            color: #2e7d32;
            text-decoration: none;
            font-weight: bold;
        }

        .auth-link a:hover {
            text-decoration: underline;
        }

        .divider {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 25px 0;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid #e0e8e0;
        }

        .divider span {
            padding: 0 15px;
            color: #5a6e5a;
            font-size: 0.85rem;
        }

        .social-login {
            display: flex;
            gap: 15px;
            justify-content: center;
        }

        .social-btn {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #f8faf5;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
            cursor: pointer;
            border: 1px solid #e0e8e0;
        }

        .social-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .social-btn i {
            font-size: 1.5rem;
            color: #5a6e5a;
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
            
            .auth-box {
                padding: 35px 25px;
                margin: 0 15px;
            }
            
            .form-options {
                flex-direction: column;
                align-items: flex-start;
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
                <li><a href="index.php">Home</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="services.php">Services</a></li>
                <li><a href="guide.php">Guide</a></li>
                <li><a href="contact.php">Contact</a></li>
                <li><a href="login.php" class="btn-login">Login</a></li>
                <li><a href="register.php" class="btn-register">Register</a></li>
            </ul>
        </div>
    </nav>

    <section class="auth-container">
        <div class="auth-box">
            <div class="auth-header">
                <img src="https://cdn-icons-png.flaticon.com/512/2942/2942700.png" alt="EcoWaste Logo">
                <h2>Welcome Back</h2>
                <p>Login to access your dashboard and manage waste</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <div class="input-group">
                        <i class="fas fa-envelope"></i>
                        <input type="email" name="email" id="email" placeholder="Email Address" required value="<?php echo htmlspecialchars($remembered_email); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <div class="input-group password-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" id="password" placeholder="Password" required>
                        <i class="fas fa-eye toggle-password" onclick="togglePassword()"></i>
                    </div>
                </div>

                <div class="form-options">
                    <label class="remember-me">
                        <input type="checkbox" name="remember_me" id="rememberMe">
                        <span>Remember me</span>
                    </label>
                    <a href="forgot-password.php" class="forgot-link">Forgot Password?</a>
                </div>

                <button type="submit" class="btn-primary">Login</button>

                <div class="divider">
                    <span>OR</span>
                </div>

                <div class="social-login">
                    <div class="social-btn" onclick="socialLogin('google')">
                        <i class="fab fa-google"></i>
                    </div>
                    <div class="social-btn" onclick="socialLogin('facebook')">
                        <i class="fab fa-facebook-f"></i>
                    </div>
                    <div class="social-btn" onclick="socialLogin('apple')">
                        <i class="fab fa-apple"></i>
                    </div>
                </div>
            </form>

            <p class="auth-link">Don't have an account? <a href="register.php">Register here</a></p>
            
            <!-- Demo Credentials Hint -->
            <div style="text-align: center; margin-top: 15px; font-size: 0.8rem; color: #5a6e5a;">
                <strong>Demo Credentials:</strong><br>
                Admin: admin@ecowaste.com / admin123<br>
                User: user@ecowaste.com / user123
            </div>
        </div>
    </section>

    <footer>
        <div class="container">
            <p>&copy; <?php echo $currentYear; ?> EcoWaste. All rights reserved. | Together for a Greener Planet</p>
        </div>
    </footer>

    <script>
        // Toggle password visibility
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.querySelector('.toggle-password');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
        
        // Social login demo
        function socialLogin(provider) {
            alert(`Login with ${provider} would be implemented here.`);
        }
        
        // Load remembered email from cookie
        const rememberedEmail = '<?php echo $remembered_email; ?>';
        if (rememberedEmail) {
            document.getElementById('email').value = rememberedEmail;
            document.getElementById('rememberMe').checked = true;
        }
    </script>
</body>
</html>