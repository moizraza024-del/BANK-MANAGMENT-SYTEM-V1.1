<?php
include('includes/config.php');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Moiz Bank - Interest Free Banking</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: white;
        }

        .navbar {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: 20px 50px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
        }

        .logo {
            font-size: 2rem;
            font-weight: bold;
            display: flex;
            align-items: center;
        }

        .logo::before {
            content: '🏦';
            margin-right: 10px;
            font-size: 2.2rem;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            margin-left: 30px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .nav-links a:hover {
            color: #ffd700;
        }

        .hero-section {
            padding: 150px 50px 100px;
            text-align: center;
            max-width: 1200px;
            margin: 0 auto;
        }

        .hero-title {
            font-size: 3.5rem;
            font-weight: bold;
            margin-bottom: 20px;
            animation: fadeInUp 1s ease;
        }

        .hero-subtitle {
            font-size: 1.3rem;
            opacity: 0.9;
            margin-bottom: 40px;
            animation: fadeInUp 1s ease 0.2s both;
        }

        .btn-group {
            margin: 40px 0;
            animation: fadeInUp 1s ease 0.4s both;
        }

        .btn {
            display: inline-block;
            padding: 15px 35px;
            margin: 0 15px;
            background: white;
            color: #667eea;
            text-decoration: none;
            border-radius: 50px;
            font-weight: bold;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            border: 2px solid white;
        }

        .btn-outline {
            background: transparent;
            color: white;
        }

        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }

        .btn-outline:hover {
            background: white;
            color: #667eea;
        }

        .features-section {
            padding: 100px 50px;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
        }

        .section-title {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 60px;
            font-weight: 600;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 40px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .feature-card {
            background: rgba(255, 255, 255, 0.1);
            padding: 40px 30px;
            border-radius: 20px;
            text-align: center;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .feature-card:hover {
            transform: translateY(-10px);
            background: rgba(255, 255, 255, 0.15);
        }

        .feature-icon {
            font-size: 3rem;
            margin-bottom: 20px;
        }

        .feature-title {
            font-size: 1.4rem;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .feature-desc {
            opacity: 0.9;
            line-height: 1.6;
        }

        .stats-section {
            padding: 80px 50px;
            text-align: center;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
            max-width: 1000px;
            margin: 0 auto;
        }

        .stat-item {
            padding: 30px;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 10px;
            color: #ffd700;
        }

        .stat-label {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .footer {
            background: rgba(0, 0, 0, 0.2);
            padding: 40px 50px;
            text-align: center;
            margin-top: 50px;
        }

        .copyright {
            opacity: 0.7;
            font-size: 0.9rem;
        }

        .currency {
            font-family: Arial, sans-serif;
            font-weight: bold;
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

        @media (max-width: 768px) {
            .navbar {
                padding: 15px 20px;
            }
            
            .hero-title {
                font-size: 2.5rem;
            }
            
            .btn {
                display: block;
                margin: 10px auto;
                width: 200px;
            }
            
            .hero-section, .features-section, .stats-section {
                padding: 100px 20px 50px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="logo">MOIZ BANK</div>
        <div class="nav-links">
            <a href="#features">Features</a>
            
            <a href="user/index.php">User Login</a>
            <a href="admin/index.php">Admin Login</a>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <h1 class="hero-title">Moiz Islamic Banking</h1>
        <p class="hero-subtitle">Experience secure, transparent, and Sharia-compliant banking services</p>
        
        <div class="btn-group">
            <a href="user/index.php" class="btn">User Login</a>
            <a href="admin/index.php" class="btn btn-outline">Admin Login</a>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features-section" id="features">
        <h2 class="section-title">Why Choose Moiz Bank?</h2>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">🌙</div>
                <h3 class="feature-title">Sharia Compliant</h3>
                <p class="feature-desc">100% interest-free banking in accordance with Islamic principles</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">🔒</div>
                <h3 class="feature-title">Secure Transactions</h3>
                <p class="feature-desc">Bank-level security with admin-approved transaction system</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">💳</div>
                <h3 class="feature-title">Dual Accounts</h3>
                <p class="feature-desc">Separate Main & Saving accounts for better money management</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">⚡</div>
                <h3 class="feature-title">Fast Processing</h3>
                <p class="feature-desc">Quick approval system for deposits and withdrawals</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">📱</div>
                <h3 class="feature-title">24/7 Access</h3>
                <p class="feature-desc">Manage your accounts anytime from anywhere</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">👨‍💼</div>
                <h3 class="feature-title">Admin Managed</h3>
                <p class="feature-desc">Professional administration for secure banking operations</p>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="stats-grid">
            <div class="stat-item">
                <div class="stat-number">
                    <?php
                    $result = $conn->query("SELECT COUNT(*) as total FROM users WHERE is_active=1");
                    echo $result->fetch_assoc()['total'];
                    ?>
                </div>
                <div class="stat-label">Active Users</div>
            </div>
            
            <div class="stat-item">
                <div class="stat-number">
                    <span class="currency">Rs. </span>
                    <?php
                    $result = $conn->query("SELECT SUM(main_balance + saving_balance) as total FROM users WHERE is_active=1");
                    $total = $result->fetch_assoc()['total'] ?? 0;
                    echo number_format($total, 0);
                    ?>
                </div>
                <div class="stat-label">Total Balance</div>
            </div>
            
            <div class="stat-item">
                <div class="stat-number">
                    <?php
                    $result = $conn->query("SELECT COUNT(*) as total FROM transactions WHERE status='approved'");
                    echo $result->fetch_assoc()['total'];
                    ?>
                </div>
                <div class="stat-label">Transactions</div>
            </div>
            
            <div class="stat-item">
                <div class="stat-number">100%</div>
                <div class="stat-label">Interest Free</div>
            </div>
        </div>
    </section>

    <!-- Financial Summary -->
    <section class="features-section">
        <h2 class="section-title">Financial Summary</h2>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">💰</div>
                <h3 class="feature-title">Total Main Balance</h3>
                <p class="feature-desc" style="font-size: 1.5rem; color: #ffd700;">
                    <span class="currency">Rs. </span>
                    <?php
                    $result = $conn->query("SELECT SUM(main_balance) as total FROM users WHERE is_active=1");
                    echo number_format($result->fetch_assoc()['total'] ?? 0, 2);
                    ?>
                </p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">🏦</div>
                <h3 class="feature-title">Total Saving Balance</h3>
                <p class="feature-desc" style="font-size: 1.5rem; color: #ffd700;">
                    <span class="currency">Rs. </span>
                    <?php
                    $result = $conn->query("SELECT SUM(saving_balance) as total FROM users WHERE is_active=1");
                    echo number_format($result->fetch_assoc()['total'] ?? 0, 2);
                    ?>
                </p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">📈</div>
                <h3 class="feature-title">Total Deposits</h3>
                <p class="feature-desc" style="font-size: 1.5rem; color: #ffd700;">
                    <span class="currency">Rs. </span>
                    <?php
                    $result = $conn->query("SELECT SUM(amount) as total FROM transactions WHERE type='deposit' AND status='approved'");
                    echo number_format($result->fetch_assoc()['total'] ?? 0, 2);
                    ?>
                </p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">📉</div>
                <h3 class="feature-title">Total Withdrawals</h3>
                <p class="feature-desc" style="font-size: 1.5rem; color: #ffd700;">
                    <span class="currency">Rs. </span>
                    <?php
                    $result = $conn->query("SELECT SUM(amount) as total FROM transactions WHERE type='withdrawal' AND status='approved'");
                    echo number_format($result->fetch_assoc()['total'] ?? 0, 2);
                    ?>
                </p>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="copyright">
            &copy; 2024 Moiz Bank. All rights reserved. | Islamic Banking System
        </div>
    </footer>

    <script>
        // Smooth scrolling for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });

        // Navbar background on scroll
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 100) {
                navbar.style.background = 'rgba(0, 0, 0, 0.7)';
            } else {
                navbar.style.background = 'rgba(255, 255, 255, 0.1)';
            }
        });

        // Animate features on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.animation = 'fadeInUp 0.8s ease forwards';
                }
            });
        }, observerOptions);

        // Observe feature cards
        document.querySelectorAll('.feature-card').forEach(card => {
            card.style.opacity = '0';
            observer.observe(card);
        });
    </script>
</body>
</html>