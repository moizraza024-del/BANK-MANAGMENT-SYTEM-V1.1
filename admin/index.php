<?php
include('../includes/config.php');

// If admin already logged in, redirect to dashboard
if(isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit();
}

// Admin login processing
if(isset($_POST['login'])){
    $username = $conn->real_escape_string($_POST['username']);
    $password = $_POST['password']; // Don't escape password before hashing
    
    $sql = "SELECT * FROM admins WHERE username='$username'";
    $result = $conn->query($sql);
    
    if($result && $result->num_rows > 0){
        $admin = $result->fetch_assoc();
        // Check both MD5 (legacy) and proper password_verify for newer passwords
        if(md5($password) === $admin['password'] || password_verify($password, $admin['password']) || hash('sha256', $password) === $admin['password']) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['username'];
            $_SESSION['admin_full_name'] = $admin['full_name'];
            
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Invalid admin credentials!";
        }
    } else {
        $error = "Invalid admin credentials!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Moiz Bank</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .admin-login-container {
            display: flex;
            max-width: 1100px;
            width: 100%;
            background: white;
            border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.15);
            overflow: hidden;
            min-height: 650px;
        }

        .admin-left {
            flex: 1;
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
            color: white;
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .admin-left::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: rgba(255,255,255,0.1);
            transform: rotate(45deg);
        }

        .admin-logo {
            font-size: 2.8rem;
            font-weight: bold;
            margin-bottom: 15px;
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
        }

        .admin-logo::before {
            content: '⚡';
            margin-right: 15px;
            font-size: 2.5rem;
        }

        .admin-welcome {
            font-size: 2.2rem;
            margin-bottom: 10px;
            position: relative;
            z-index: 2;
        }

        .admin-subtitle {
            opacity: 0.9;
            margin-bottom: 40px;
            font-size: 1.1rem;
            position: relative;
            z-index: 2;
        }

        .admin-features {
            list-style: none;
            position: relative;
            z-index: 2;
        }

        .admin-features li {
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            font-size: 1.05rem;
        }

        .admin-features li::before {
            content: '🔧';
            background: rgba(255,255,255,0.2);
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-size: 1.2rem;
        }

        .admin-right {
            flex: 1;
            padding: 60px 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: #f8f9fa;
            position: relative;
        }

        .admin-form {
            width: 100%;
            max-width: 400px;
            margin: 0 auto;
        }

        .admin-form-title {
            font-size: 2.3rem;
            color: #2d3436;
            margin-bottom: 15px;
            text-align: center;
            font-weight: 700;
        }

        .admin-form-subtitle {
            color: #636e72;
            margin-bottom: 50px;
            text-align: center;
            font-size: 1.1rem;
        }

        .admin-input-group {
            margin-bottom: 30px;
            position: relative;
        }

        .admin-input-group label {
            display: block;
            margin-bottom: 12px;
            color: #2d3436;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .admin-input-group input {
            width: 100%;
            padding: 18px 20px;
            border: 2px solid #ddd;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: white;
        }

        .admin-input-group input:focus {
            border-color: #ff6b6b;
            box-shadow: 0 0 0 4px rgba(255, 107, 107, 0.1);
            outline: none;
        }

        .admin-login-btn {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 20px;
        }

        .admin-login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(255, 107, 107, 0.3);
        }

        .admin-error {
            background: #ffeaea;
            color: #d63031;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
            text-align: center;
            border-left: 5px solid #d63031;
            font-weight: 500;
        }

        .back-to-home {
            text-align: center;
            margin-top: 40px;
        }

        .back-to-home a {
            color: #ff6b6b;
            text-decoration: none;
            font-weight: 600;
            font-size: 1.05rem;
        }

        .security-badge {
            position: absolute;
            top: 30px;
            right: 30px;
            background: #00b894;
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .admin-login-container {
                flex-direction: column;
            }
            .admin-left, .admin-right {
                padding: 40px 30px;
            }
        }
    </style>
</head>
<body>
    <div class="admin-login-container">
        <div class="admin-left">
            <div class="admin-logo">ADMIN PANEL</div>
            <h1 class="admin-welcome">Secure Access</h1>
            <p class="admin-subtitle">Administrative dashboard for Moiz Bank</p>
            
            <ul class="admin-features">
                <li>Manage Users & Accounts</li>
                <li>Approve Transactions in Rs.</li>
                <li>Monitor Bank Balance</li>
                <li>Create Announcements</li>
                <li>Full System Control</li>
            </ul>
        </div>
        
        <div class="admin-right">
            <div class="security-badge">🔒 Secure Login</div>
            
            <form class="admin-form" method="POST">
                <h2 class="admin-form-title">Admin Login</h2>
                <p class="admin-form-subtitle">Enter your administrative credentials</p>
                
                <?php if(isset($error)): ?>
                    <div class="admin-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <div class="admin-input-group">
                    <label for="username">Admin Username</label>
                    <input type="text" id="username" name="username" required placeholder="Enter admin username">
                </div>
                
                <div class="admin-input-group">
                    <label for="password">Admin Password</label>
                    <input type="password" id="password" name="password" required placeholder="Enter admin password">
                </div>
                
                <button type="submit" name="login" class="admin-login-btn">
                    Access Dashboard
                </button>
                
                <div class="back-to-home">
                    <a href="../index.php">← Back to Homepage</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>