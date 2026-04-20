<?php
// File: guide.php

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database configuration (optional)
if (file_exists('config/db.php')) {
    require_once 'config/db.php';
}

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userRole = $_SESSION['user_role'] ?? null;
$userName = $_SESSION['user_name'] ?? '';

// Page variables
$pageTitle = "Waste Segregation Guide - EcoWaste";
$currentYear = date('Y');

// Guide categories data
$guideCategories = [
    'wet' => [
        'title' => 'Wet Waste',
        'icon' => 'https://cdn-icons-png.flaticon.com/512/2948/2948036.png',
        'bin_color' => 'GREEN BIN',
        'bin_class' => 'bin-green',
        'examples' => [
            'Kitchen waste & food scraps',
            'Vegetable and fruit peels',
            'Coffee grounds & tea bags',
            'Eggshells & garden waste'
        ],
        'tips' => [
            'Use green bin for wet waste',
            'Remove excess water before disposal',
            'Can be used for composting'
        ],
        'border_color' => '#4caf50'
    ],
    'dry' => [
        'title' => 'Dry Waste',
        'icon' => 'https://cdn-icons-png.flaticon.com/512/2454/2454226.png',
        'bin_color' => 'BLUE BIN',
        'bin_class' => 'bin-blue',
        'examples' => [
            'Plastic bottles & containers',
            'Paper & cardboard',
            'Glass bottles & jars',
            'Metal cans & packaging'
        ],
        'tips' => [
            'Use blue bin for dry waste',
            'Clean and dry items before disposal',
            'Flatten cardboard boxes'
        ],
        'border_color' => '#2196f3'
    ],
    'ewaste' => [
        'title' => 'E-Waste',
        'icon' => 'https://cdn-icons-png.flaticon.com/512/2265/2265620.png',
        'bin_color' => 'E-WASTE BIN',
        'bin_class' => 'bin-orange',
        'examples' => [
            'Old mobile phones & laptops',
            'Batteries & chargers',
            'TVs & monitors',
            'Computer parts & accessories'
        ],
        'tips' => [
            'Do not mix with regular waste',
            'Remove personal data from devices',
            'Use designated e-waste bins'
        ],
        'border_color' => '#ff9800'
    ],
    'hazardous' => [
        'title' => 'Hazardous Waste',
        'icon' => 'https://cdn-icons-png.flaticon.com/512/2584/2584618.png',
        'bin_color' => 'RED BIN',
        'bin_class' => 'bin-red',
        'examples' => [
            'Paint & chemicals',
            'Medicines & syringes',
            'Used batteries',
            'Cleaning products & bulbs'
        ],
        'tips' => [
            'Handle with extreme care',
            'Use red bins for hazardous waste',
            'Never mix with other waste types'
        ],
        'border_color' => '#f44336'
    ]
];

// Importance points data
$importancePoints = [
    [
        'icon' => 'https://cdn-icons-png.flaticon.com/512/2952/2952506.png',
        'title' => 'Better Recycling',
        'description' => 'Proper segregation ensures more waste can be recycled effectively.'
    ],
    [
        'icon' => 'https://cdn-icons-png.flaticon.com/512/2970/2970673.png',
        'title' => 'Reduces Pollution',
        'description' => 'Prevents harmful materials from ending up in landfills.'
    ],
    [
        'icon' => 'https://cdn-icons-png.flaticon.com/512/2032/2032997.png',
        'title' => 'Protects Health',
        'description' => 'Reduces exposure to hazardous materials and diseases.'
    ],
    [
        'icon' => 'https://cdn-icons-png.flaticon.com/512/4209/4209660.png',
        'title' => 'Conserves Resources',
        'description' => 'Helps save natural resources by enabling recycling.'
    ]
];

// Quiz questions data
$quizQuestions = [
    [
        'question' => 'Where should you dispose a plastic water bottle?',
        'correct_answer' => 'Blue Bin',
        'correct_type' => 'dry',
        'options' => ['Green Bin', 'Blue Bin', 'Red Bin']
    ],
    [
        'question' => 'What bin is used for vegetable peels?',
        'correct_answer' => 'Green Bin',
        'correct_type' => 'wet',
        'options' => ['Green Bin', 'Blue Bin', 'E-Waste Bin']
    ],
    [
        'question' => 'How should you dispose old batteries?',
        'correct_answer' => 'Hazardous Waste Bin',
        'correct_type' => 'hazardous',
        'options' => ['Regular Trash', 'Recycling Bin', 'Hazardous Waste Bin']
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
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

        /* Page Header */
        .page-header {
            background: linear-gradient(rgba(26, 92, 26, 0.85), rgba(46, 125, 50, 0.9)), url('https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?w=1200');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 80px 0;
            text-align: center;
        }

        .page-header h1 {
            font-size: 3rem;
            margin-bottom: 15px;
            animation: fadeInUp 0.6s ease;
        }

        .page-header p {
            font-size: 1.2rem;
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

        /* Guide Content */
        .guide-content {
            padding: 80px 0;
            background: #f8faf5;
        }

        .guide-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 30px;
        }

        .guide-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            transition: all 0.3s;
        }

        .guide-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.12);
        }

        .card-header {
            padding: 25px 25px 15px;
            border-bottom: 3px solid;
        }

        .card-header img {
            width: 60px;
            height: 60px;
            margin-bottom: 15px;
        }

        .card-header h2 {
            font-size: 1.8rem;
            margin-top: 10px;
        }

        .card-content {
            padding: 25px;
        }

        .waste-examples {
            background: #f8faf5;
            padding: 15px;
            border-radius: 12px;
            margin: 15px 0;
        }

        .waste-examples h4 {
            color: #1a5c1a;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .waste-examples h4 img {
            width: 20px;
            height: 20px;
        }

        .waste-examples ul {
            padding-left: 20px;
            color: #5a6e5a;
        }

        .waste-examples ul li {
            margin: 8px 0;
        }

        .tips {
            background: #e8f5e9;
            padding: 15px;
            border-radius: 12px;
            margin-top: 15px;
        }

        .tips h4 {
            color: #1a5c1a;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .tips h4 img {
            width: 20px;
            height: 20px;
        }

        .tips ul {
            padding-left: 20px;
            color: #2d5a2d;
        }

        .tips ul li {
            margin: 8px 0;
        }

        .bin-info {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 20px;
            padding: 12px;
            background: white;
            border-radius: 12px;
            border: 1px solid #e0e8e0;
        }

        .bin-info img {
            width: 40px;
            height: 40px;
        }

        .bin-info span {
            font-weight: bold;
            color: #1a5c1a;
        }

        /* Color borders for cards */
        .guide-card.wet .card-header { border-bottom-color: #4caf50; }
        .guide-card.dry .card-header { border-bottom-color: #2196f3; }
        .guide-card.ewaste .card-header { border-bottom-color: #ff9800; }
        .guide-card.hazardous .card-header { border-bottom-color: #f44336; }

        /* Info Section */
        .info-section {
            padding: 60px 0;
            background: white;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
        }

        .info-card {
            text-align: center;
            padding: 30px;
            background: #f8faf5;
            border-radius: 15px;
            transition: all 0.3s;
        }

        .info-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
        }

        .info-card img {
            width: 70px;
            height: 70px;
            margin-bottom: 20px;
        }

        .info-card h3 {
            color: #1a5c1a;
            margin-bottom: 15px;
        }

        .info-card p {
            color: #5a6e5a;
        }

        /* Quiz Section */
        .quiz-section {
            padding: 80px 0;
            background: #f0f4ec;
        }

        .section-header {
            text-align: center;
            margin-bottom: 50px;
        }

        .section-header h2 {
            font-size: 2.2rem;
            color: #1a5c1a;
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
        }

        .section-header h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #ffd700;
        }

        .section-header p {
            color: #5a6e5a;
            font-size: 1.1rem;
        }

        .quiz-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }

        .quiz-question {
            margin-bottom: 30px;
        }

        .quiz-question h3 {
            color: #1a5c1a;
            margin-bottom: 20px;
        }

        .quiz-options {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .quiz-btn {
            padding: 12px 25px;
            background: #f8faf5;
            border: 2px solid #e0e8e0;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 1rem;
        }

        .quiz-btn:hover {
            background: #2e7d32;
            color: white;
            border-color: #2e7d32;
        }

        .quiz-feedback {
            margin-top: 20px;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
        }

        .quiz-feedback.correct {
            background: #d4edda;
            color: #155724;
        }

        .quiz-feedback.wrong {
            background: #f8d7da;
            color: #721c24;
        }

        /* Footer */
        footer {
            background: #1a2e1a;
            color: #c8e6c9;
            padding: 40px 0 20px;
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
                font-size: 2rem;
            }
            
            .guide-grid {
                grid-template-columns: 1fr;
            }
            
            .quiz-options {
                flex-direction: column;
            }
            
            .quiz-btn {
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
                <li><a href="index.php">Home</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="services.php">Services</a></li>
                <li><a href="guide.php">Guide</a></li>
                <li><a href="contact.php">Contact</a></li>
                <?php if ($isLoggedIn && $userRole === 'admin'): ?>
                    <li><a href="admin/dashboard.php">Dashboard</a></li>
                    <li><a href="logout.php">Logout</a></li>
                <?php elseif ($isLoggedIn): ?>
                    <li><a href="user/dashboard.php">Dashboard</a></li>
                    <li><a href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="btn-login">Login</a></li>
                    <li><a href="register.php" class="btn-register">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>Waste Segregation Guide</h1>
            <p>Learn how to properly sort your waste for better recycling</p>
        </div>
    </section>

    <!-- Guide Cards -->
    <section class="guide-content">
        <div class="container">
            <div class="guide-grid">
                <?php foreach ($guideCategories as $key => $category): ?>
                <div class="guide-card <?php echo $key; ?>">
                    <div class="card-header">
                        <img src="<?php echo $category['icon']; ?>" alt="<?php echo $category['title']; ?>">
                        <h2><?php echo htmlspecialchars($category['title']); ?></h2>
                    </div>
                    <div class="card-content">
                        <div class="waste-examples">
                            <h4>
                                <img src="https://cdn-icons-png.flaticon.com/512/1651/1651200.png" alt="Examples">
                                Examples:
                            </h4>
                            <ul>
                                <?php foreach ($category['examples'] as $example): ?>
                                <li><?php echo htmlspecialchars($example); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <div class="tips">
                            <h4>
                                <img src="https://cdn-icons-png.flaticon.com/512/3360/3360624.png" alt="Tips">
                                Tips:
                            </h4>
                            <ul>
                                <?php foreach ($category['tips'] as $tip): ?>
                                <li><?php echo htmlspecialchars($tip); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <div class="bin-info">
                            <img src="https://cdn-icons-png.flaticon.com/512/4644/4644613.png" alt="Bin">
                            <span>Dispose in: <?php echo $category['bin_color']; ?></span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Important Information Section -->
    <section class="info-section">
        <div class="container">
            <div class="section-header">
                <h2>Why Segregation Matters</h2>
                <p>Proper waste segregation helps protect our environment</p>
            </div>
            <div class="info-grid">
                <?php foreach ($importancePoints as $point): ?>
                <div class="info-card">
                    <img src="<?php echo $point['icon']; ?>" alt="<?php echo $point['title']; ?>">
                    <h3><?php echo htmlspecialchars($point['title']); ?></h3>
                    <p><?php echo htmlspecialchars($point['description']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Quiz Section -->
    <section class="quiz-section">
        <div class="container">
            <div class="section-header">
                <h2>Test Your Knowledge</h2>
                <p>Take this quick quiz to check your understanding</p>
            </div>
            <div class="quiz-container">
                <?php foreach ($quizQuestions as $index => $question): ?>
                <div class="quiz-question">
                    <h3><?php echo ($index + 1) . '. ' . htmlspecialchars($question['question']); ?></h3>
                    <div class="quiz-options">
                        <?php foreach ($question['options'] as $option): ?>
                        <button class="quiz-btn" data-correct="<?php echo $question['correct_type']; ?>" data-question="<?php echo $index; ?>">
                            <?php echo htmlspecialchars($option); ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                <div id="quizFeedback" class="quiz-feedback"></div>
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
        // Quiz functionality
        const quizQuestions = <?php echo json_encode($quizQuestions); ?>;
        let score = 0;
        let answered = new Array(3).fill(false);

        document.querySelectorAll('.quiz-btn').forEach(button => {
            button.addEventListener('click', function() {
                const parent = this.closest('.quiz-question');
                const questionIndex = parseInt(this.getAttribute('data-question'));
                const correctAnswer = quizQuestions[questionIndex].correct_answer;
                
                if (answered[questionIndex]) {
                    document.getElementById('quizFeedback').innerHTML = '<div class="quiz-feedback wrong">You already answered this question!</div>';
                    setTimeout(() => {
                        if (document.getElementById('quizFeedback').innerHTML.includes('You already answered')) {
                            document.getElementById('quizFeedback').innerHTML = '';
                        }
                    }, 2000);
                    return;
                }
                
                if (this.textContent === correctAnswer) {
                    this.style.background = '#4caf50';
                    this.style.color = 'white';
                    this.style.borderColor = '#4caf50';
                    score += 10;
                    answered[questionIndex] = true;
                    
                    document.getElementById('quizFeedback').innerHTML = `<div class="quiz-feedback correct">✅ Correct! +10 points. ${this.textContent} is the right answer.</div>`;
                    
                    // Add points to user if logged in (optional AJAX call)
                    <?php if ($isLoggedIn): ?>
                    // You can add AJAX call here to save points to database
                    console.log('User earned 10 points for quiz question');
                    <?php endif; ?>
                } else {
                    this.style.background = '#f44336';
                    this.style.color = 'white';
                    this.style.borderColor = '#f44336';
                    answered[questionIndex] = true;
                    
                    document.getElementById('quizFeedback').innerHTML = `<div class="quiz-feedback wrong">❌ Wrong! The correct answer is ${correctAnswer}.</div>`;
                }
                
                // Disable all buttons in this question
                const buttonsInQuestion = parent.querySelectorAll('.quiz-btn');
                buttonsInQuestion.forEach(btn => {
                    btn.disabled = true;
                });
                
                // Check if all questions answered
                if (answered.every(a => a === true)) {
                    const totalPoints = quizQuestions.length * 10;
                    const percentage = (score / totalPoints) * 100;
                    let message = '';
                    if (percentage === 100) {
                        message = "Perfect score! You're a segregation expert! 🌟";
                    } else if (percentage >= 70) {
                        message = "Good job! Keep learning about waste segregation! 📚";
                    } else {
                        message = "Good effort! Review the guide to improve your score! 💪";
                    }
                    
                    setTimeout(() => {
                        document.getElementById('quizFeedback').innerHTML += `<div class="quiz-feedback correct" style="margin-top: 15px;">🎉 Quiz completed! Your score: ${score}/${totalPoints} points. ${message}</div>`;
                    }, 500);
                }
                
                setTimeout(() => {
                    if (!answered.every(a => a === true)) {
                        const feedback = document.getElementById('quizFeedback');
                        if (feedback.innerHTML.includes('Correct') || feedback.innerHTML.includes('Wrong')) {
                            feedback.innerHTML = '';
                        }
                    }
                }, 3000);
            });
        });
        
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
        
        // Observe guide cards and info cards
        document.querySelectorAll('.guide-card, .info-card').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(30px)';
            el.style.transition = 'all 0.6s ease';
            observer.observe(el);
        });
    </script>
</body>
</html>