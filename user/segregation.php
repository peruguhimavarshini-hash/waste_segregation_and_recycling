<?php
// File: segregation.php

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
$userPoints = $_SESSION['user_points'] ?? 0;

// Page variables
$pageTitle = "Waste Segregation Guide - EcoWaste";
$currentYear = date('Y');

// Waste categories data
$wasteCategories = [
    'wet' => [
        'title' => 'Wet Waste (Organic)',
        'icon' => 'https://cdn-icons-png.flaticon.com/512/2948/2948036.png',
        'bin_color' => 'GREEN BIN',
        'bin_class' => 'bin-green',
        'examples' => [
            'Food scraps and leftovers',
            'Vegetable and fruit peels',
            'Coffee grounds and tea bags',
            'Eggshells',
            'Garden waste'
        ],
        'disposal_tip' => 'Use <strong>Green Bin</strong>. Can be composted or used for biogas production.'
    ],
    'dry' => [
        'title' => 'Dry Waste (Recyclable)',
        'icon' => 'https://cdn-icons-png.flaticon.com/512/2454/2454226.png',
        'bin_color' => 'BLUE BIN',
        'bin_class' => 'bin-blue',
        'examples' => [
            'Plastic bottles and containers',
            'Paper and cardboard',
            'Glass bottles and jars',
            'Metal cans',
            'Clean packaging materials'
        ],
        'disposal_tip' => 'Use <strong>Blue Bin</strong>. Clean and dry items before disposal.'
    ],
    'ewaste' => [
        'title' => 'E-Waste (Electronic)',
        'icon' => 'https://cdn-icons-png.flaticon.com/512/2265/2265620.png',
        'bin_color' => 'E-WASTE BIN',
        'bin_class' => 'bin-orange',
        'examples' => [
            'Old mobile phones',
            'Laptops and computers',
            'Batteries and chargers',
            'TVs and monitors',
            'Small electronic appliances'
        ],
        'disposal_tip' => 'Use <strong>E-Waste Bin</strong>. Schedule special pickup for e-waste.'
    ],
    'hazardous' => [
        'title' => 'Hazardous Waste',
        'icon' => 'https://cdn-icons-png.flaticon.com/512/2584/2584618.png',
        'bin_color' => 'RED BIN',
        'bin_class' => 'bin-red',
        'examples' => [
            'Paints and solvents',
            'Chemical cleaners',
            'Medicine and syringes',
            'Used batteries',
            'Light bulbs and tubes'
        ],
        'disposal_tip' => 'Use <strong>Red Bin</strong>. Handle with care. Never mix with regular waste.'
    ]
];

// Quiz questions data
$quizQuestions = [
    [
        'question' => 'Where should you dispose a plastic water bottle?',
        'correct_answer' => 'Blue Bin',
        'correct_type' => 'dry',
        'points' => 10,
        'options' => ['Green Bin', 'Blue Bin', 'Red Bin']
    ]
];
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

        /* Segregation Content */
        .segregation-content {
            padding: 60px 0;
        }

        .waste-categories {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 30px;
            margin-bottom: 60px;
        }

        .category {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            transition: all 0.3s;
        }

        .category:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.12);
        }

        .category-header {
            padding: 25px 25px 15px;
            border-bottom: 3px solid;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .category-header img {
            width: 50px;
            height: 50px;
        }

        .category-header h2 {
            font-size: 1.5rem;
        }

        .category.wet .category-header {
            border-bottom-color: #4caf50;
        }
        .category.dry .category-header {
            border-bottom-color: #2196f3;
        }
        .category.e-waste .category-header {
            border-bottom-color: #ff9800;
        }
        .category.hazardous .category-header {
            border-bottom-color: #f44336;
        }

        .category-content {
            padding: 25px;
        }

        .examples {
            background: #f8faf5;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .examples h3 {
            color: #1a5c1a;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .examples h3 i {
            font-size: 1rem;
        }

        .examples ul {
            padding-left: 20px;
            color: #5a6e5a;
        }

        .examples ul li {
            margin: 8px 0;
        }

        .disposal {
            background: #e8f5e9;
            padding: 15px;
            border-radius: 12px;
        }

        .disposal h3 {
            color: #1a5c1a;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .disposal h3 i {
            font-size: 1rem;
        }

        .disposal p {
            color: #2d5a2d;
        }

        .disposal strong {
            color: #1a5c1a;
        }

        /* Bin Info Badge */
        .bin-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 15px;
            border-radius: 50px;
            font-weight: bold;
            margin-top: 15px;
        }

        .bin-badge i {
            font-size: 1rem;
        }

        .bin-green {
            background: #4caf50;
            color: white;
        }
        .bin-blue {
            background: #2196f3;
            color: white;
        }
        .bin-orange {
            background: #ff9800;
            color: white;
        }
        .bin-red {
            background: #f44336;
            color: white;
        }

        /* Quiz Section */
        .quiz-section {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }

        .quiz-section h2 {
            color: #1a5c1a;
            margin-bottom: 25px;
            text-align: center;
            font-size: 1.8rem;
            position: relative;
            display: inline-block;
            width: 100%;
        }

        .quiz-section h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #ffd700;
        }

        .quiz-question {
            text-align: center;
            margin-top: 30px;
        }

        .quiz-question p {
            font-size: 1.2rem;
            margin-bottom: 20px;
            color: #2d3e2d;
        }

        .quiz-options {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .quiz-answer {
            padding: 12px 25px;
            background: #f8faf5;
            border: 2px solid #e0e8e0;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 1rem;
            font-weight: 500;
        }

        .quiz-answer:hover {
            background: #2e7d32;
            color: white;
            border-color: #2e7d32;
        }

        .quiz-answer:disabled {
            cursor: not-allowed;
            opacity: 0.6;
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
                padding: 0;
            }
            
            .page-header h1 {
                font-size: 1.8rem;
            }
            
            .waste-categories {
                grid-template-columns: 1fr;
            }
            
            .category-header h2 {
                font-size: 1.3rem;
            }
            
            .quiz-options {
                flex-direction: column;
                align-items: center;
            }
            
            .quiz-answer {
                width: 80%;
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
                <?php if ($isLoggedIn): ?>
                    <li><span class="points-badge">⭐ <?php echo number_format($userPoints); ?> pts</span></li>
                    <li><a href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php">Login</a></li>
                    <li><a href="register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>Waste Segregation Guide</h1>
            <p>Learn how to sort your waste correctly</p>
        </div>
    </section>

    <!-- Segregation Content -->
    <section class="segregation-content">
        <div class="container">
            <div class="waste-categories">
                <?php foreach ($wasteCategories as $key => $category): ?>
                <div class="category <?php echo $key; ?>">
                    <div class="category-header">
                        <img src="<?php echo $category['icon']; ?>" alt="<?php echo $category['title']; ?>">
                        <h2><?php echo htmlspecialchars($category['title']); ?></h2>
                    </div>
                    <div class="category-content">
                        <div class="examples">
                            <h3>
                                <i class="fas fa-list"></i>
                                Examples:
                            </h3>
                            <ul>
                                <?php foreach ($category['examples'] as $example): ?>
                                <li><?php echo htmlspecialchars($example); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <div class="disposal">
                            <h3>
                                <i class="fas fa-trash-alt"></i>
                                How to dispose:
                            </h3>
                            <p><?php echo $category['disposal_tip']; ?></p>
                        </div>
                        <div class="bin-badge <?php echo $category['bin_class']; ?>">
                            <i class="fas fa-trash"></i>
                            <?php echo $category['bin_color']; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Quiz Section -->
            <div class="quiz-section">
                <h2>Test Your Knowledge!</h2>
                <?php foreach ($quizQuestions as $index => $quiz): ?>
                <div class="quiz-question">
                    <p><?php echo htmlspecialchars($quiz['question']); ?></p>
                    <div class="quiz-options">
                        <?php foreach ($quiz['options'] as $option): ?>
                        <button class="quiz-answer" 
                                data-correct="<?php echo $quiz['correct_type']; ?>"
                                data-points="<?php echo $quiz['points']; ?>"
                                data-correct-answer="<?php echo htmlspecialchars($quiz['correct_answer']); ?>">
                            <?php echo htmlspecialchars($option); ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                <div id="quizFeedback"></div>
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
        let answered = false;
        let currentPoints = <?php echo $userPoints; ?>;

        document.querySelectorAll('.quiz-answer').forEach(button => {
            button.addEventListener('click', function() {
                if (answered) {
                    document.getElementById('quizFeedback').innerHTML = '<div class="quiz-feedback wrong">You already answered this question!</div>';
                    setTimeout(() => {
                        document.getElementById('quizFeedback').innerHTML = '';
                    }, 2000);
                    return;
                }
                
                const selectedAnswer = this.textContent;
                const correctAnswer = this.getAttribute('data-correct-answer');
                const points = parseInt(this.getAttribute('data-points'));
                
                if (selectedAnswer === correctAnswer) {
                    this.style.background = '#4caf50';
                    this.style.color = 'white';
                    this.style.borderColor = '#4caf50';
                    answered = true;
                    
                    // Update points display if logged in
                    <?php if ($isLoggedIn): ?>
                    currentPoints += points;
                    document.querySelector('.points-badge').textContent = '⭐ ' + currentPoints + ' pts';
                    <?php endif; ?>
                    
                    document.getElementById('quizFeedback').innerHTML = `<div class="quiz-feedback correct">✅ Correct! +${points} points earned. ${correctAnswer} is the right answer.</div>`;
                    
                    <?php if ($isLoggedIn): ?>
                    // Send AJAX request to update points in database
                    fetch('update_points.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            points_to_add: points,
                            quiz_completed: true
                        })
                    }).catch(error => console.error('Error:', error));
                    <?php endif; ?>
                    
                } else {
                    this.style.background = '#f44336';
                    this.style.color = 'white';
                    this.style.borderColor = '#f44336';
                    answered = true;
                    
                    document.getElementById('quizFeedback').innerHTML = `<div class="quiz-feedback wrong">❌ Wrong! The correct answer is ${correctAnswer}.</div>`;
                }
                
                // Disable all buttons
                document.querySelectorAll('.quiz-answer').forEach(btn => {
                    btn.disabled = true;
                });
                
                setTimeout(() => {
                    document.getElementById('quizFeedback').innerHTML = '';
                }, 4000);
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
        
        // Observe categories
        document.querySelectorAll('.category, .quiz-section').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(30px)';
            el.style.transition = 'all 0.6s ease';
            observer.observe(el);
        });
    </script>
</body>
</html>