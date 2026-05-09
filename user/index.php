<?php
session_start();
include('../includes/config.php');

// Agar user pehle se login hai toh dashboard bhej do
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";

// Agar form submit hua hai
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $conn->real_escape_string($_POST['username']);
    $password = $_POST['password']; // raw password

    $sql = "SELECT * FROM users WHERE username='$username' AND is_active=1";
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        // Check SHA-256 hash
        if (hash('sha256', $password) === $user['password']) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['account_no'] = $user['account_no'];
            $_SESSION['main_balance'] = $user['main_balance'];
            $_SESSION['saving_balance'] = $user['saving_balance'];

            header("Location: dashboard.php");
            exit();
        } else {
            $error = "❌ Invalid username or password!";
        }
    } else {
        $error = "❌ Invalid username or password!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Login - Moiz Bank</title>
    <style>
        /* Reset + Global */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }

        /* Container */
        .user-login-container { display: flex; max-width: 1200px; width: 100%; background: #fff; border-radius: 25px; box-shadow: 0 25px 50px rgba(0,0,0,0.15); overflow: hidden; min-height: 750px; animation: fadeIn 1s ease; }
        @keyframes fadeIn { from {opacity:0; transform:scale(0.95);} to {opacity:1; transform:scale(1);} }

        /* Left Panel */
        .user-left { 
            flex: 1; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            color: white; 
            padding: 60px; 
            display: flex; 
            flex-direction: column; 
            justify-content: flex-start;   /* 👈 pehle center tha */
            align-items: flex-start;       /* 👈 left align */
            padding-top: 100px;            /* 👈 thoda upar gap */
            position: relative; 
            overflow: hidden; 
        }
        .user-left::before { content: ''; position: absolute; top: -50%; right: -50%; width: 100%; height: 100%; background: rgba(255,255,255,0.1); transform: rotate(45deg); }
        .user-logo { font-size: 3rem; font-weight: bold; margin-bottom: 20px; position: relative; z-index: 2; display: flex; align-items: center; }
        .user-logo::before { content: '🏦'; margin-right: 15px; font-size: 2.5rem; }
        .user-welcome { font-size: 2.5rem; margin-bottom: 15px; z-index: 2; }
        .user-subtitle { opacity: 0.95; margin-bottom: 40px; font-size: 1.2rem; z-index: 2; }
        .user-features { list-style: none; z-index: 2; }
        .user-features li { margin-bottom: 22px; display: flex; align-items: center; font-size: 1.1rem; }
        .user-features li::before { content: '✔'; background: rgba(255,255,255,0.2); width: 38px; height: 38px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 15px; font-weight: bold; font-size: 1.3rem; }

        /* Right Panel */
        .user-right { flex: 1; padding: 70px 60px; display: flex; flex-direction: column; justify-content: center; background: #f9fafc; position: relative; }
        .security-badge { position: absolute; top: 25px; right: 25px; background: #00b894; color: white; padding: 10px 20px; border-radius: 25px; font-size: 0.95rem; font-weight: 600; }
        .user-form { width: 100%; max-width: 450px; margin: 0 auto; }
        .user-form-title { font-size: 2.5rem; color: #2d3436; margin-bottom: 20px; text-align: center; font-weight: 700; }
        .user-form-subtitle { color: #636e72; margin-bottom: 45px; text-align: center; font-size: 1.15rem; }

        /* Input */
        .user-input-group { margin-bottom: 30px; position: relative; }
        .user-input-group label { display: block; margin-bottom: 12px; color: #2d3436; font-weight: 600; font-size: 1.1rem; }
        .user-input-group input { width: 100%; padding: 18px 20px; border: 2px solid #ddd; border-radius: 12px; font-size: 16px; transition: all 0.3s ease; background: white; }
        .user-input-group input:focus { border-color: #667eea; box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1); outline: none; }

        /* Button */
        .user-login-btn { width: 100%; padding: 18px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 14px; font-size: 18px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; margin-top: 10px; }
        .user-login-btn:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3); }

        /* Error */
        .user-error { background: #ffeaea; color: #d63031; padding: 15px; border-radius: 10px; margin-bottom: 25px; text-align: center; border-left: 5px solid #d63031; font-weight: 500; }

        /* Links */
        .user-links { text-align: center; margin-top: 30px; }
        .user-links a { color: #667eea; text-decoration: none; font-weight: 600; margin: 0 12px; font-size: 1rem; }

        /* Demo */
        .demo-accounts { background: white; padding: 25px; border-radius: 12px; margin-top: 40px; border-left: 5px solid #667eea; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
        .demo-title { font-weight: 700; margin-bottom: 15px; color: #2d3436; font-size: 1.1rem; }
        .demo-account { padding: 10px 0; border-bottom: 1px solid #eee; font-size: 0.95rem; color: #333; }
        .demo-account:last-child { border-bottom: none; }

        /* Responsive */
        @media (max-width: 992px) { .user-login-container { flex-direction: column; } .user-left, .user-right { padding: 40px 30px; } }
    </style>
</head>
<body>
    <div class="user-login-container">
        <!-- Left Side -->
        <div class="user-left">
            <div class="user-logo">MOIZ BANK</div>
            <h1 class="user-welcome">Welcome Back</h1>
            <p class="user-subtitle">Your personal banking dashboard with secure access.</p>
            <ul class="user-features">
                <li>💳 View Main & Saving Balances instantly</li>
                <li>📥 Secure Deposit & Withdrawal</li>
                <li>📜 Complete Transaction History</li>
                <li>🌐 24/7 Account Access</li>
                <li>🔔 Instant Notifications</li>
            </ul>
        </div>

        <!-- Right Side -->
        <div class="user-right">
            <div class="security-badge">🔒 Secure Login</div>
            <form class="user-form" method="POST" action="index.php">
                <h2 class="user-form-title">User Login</h2>
                <p class="user-form-subtitle">Access your account securely</p>

                <?php if (!empty($error)): ?>
                    <div class="user-error"><?php echo $error; ?></div>
                <?php endif; ?>

                <div class="user-input-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required placeholder="Enter your username">
                </div>

                <div class="user-input-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required placeholder="Enter your password">
                </div>

                <input type="submit" name="login" value="Sign In to Dashboard" class="user-login-btn">

                <div class="user-links">
                    <a href="../index.php">← Back to Home</a>
                    <a href="../admin/">Admin Login</a>
                </div>

             
            </form>
        </div>
    </div>

    <script>
        // Form submission effect
        document.querySelector('form').addEventListener('submit', function(e) {
            const btn = this.querySelector('input[type="submit"]');
            btn.value = '⏳ Signing In...';
            btn.disabled = true;
        });

        // Toggle Password
        const passwordInput = document.getElementById('password');
        const toggleBtn = document.createElement('button');
        toggleBtn.type = 'button';
        toggleBtn.innerHTML = '👁️';
        toggleBtn.style.position = 'absolute';
        toggleBtn.style.right = '15px';
        toggleBtn.style.top = '50%';
        toggleBtn.style.transform = 'translateY(-50%)';
        toggleBtn.style.background = 'none';
        toggleBtn.style.border = 'none';
        toggleBtn.style.cursor = 'pointer';
        toggleBtn.style.fontSize = '1.2rem';

        const passwordGroup = passwordInput.parentNode;
        passwordGroup.style.position = 'relative';
        passwordGroup.appendChild(toggleBtn);

        toggleBtn.addEventListener('click', function() {
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleBtn.innerHTML = '🔒';
            } else {
                passwordInput.type = 'password';
                toggleBtn.innerHTML = '👁️';
            }
        });
    </script>
</body>
</html>
