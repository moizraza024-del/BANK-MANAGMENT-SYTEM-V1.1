<?php
session_start();
include('../includes/config.php');

if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = $success = '';

// Get user data
$user_sql = "SELECT * FROM users WHERE id='$user_id'";
$user_result = $conn->query($user_sql);
$user = $user_result->fetch_assoc();

// Update profile information - only full_name exists in SQL Server schema
if(isset($_POST['update_profile'])) {
    $full_name = $conn->real_escape_string($_POST['full_name']);
    
    $update_sql = "UPDATE users SET full_name='$full_name' WHERE id='$user_id'";
    
    if($conn->query($update_sql)) {
        $_SESSION['user_name'] = $full_name;
        $success = "Profile updated successfully!";
        // Refresh user data
        $user_result = $conn->query($user_sql);
        $user = $user_result->fetch_assoc();
    } else {
        $error = "Error updating profile: " . $conn->error;
    }
}

// Change password - FIXED VERSION with SHA-256 hashing
if(isset($_POST['change_password'])) {
    $current_password = $conn->real_escape_string($_POST['current_password']);
    $new_password = $conn->real_escape_string($_POST['new_password']);
    $confirm_password = $conn->real_escape_string($_POST['confirm_password']);
    
    // Debug information
    error_log("Password Change Attempt - User ID: $user_id");
    error_log("Current Password Input: $current_password");
    error_log("Database Password: " . $user['password']);
    
    // Verify current password - hash with SHA-256 before comparing
    if(empty($current_password)) {
        $error = "Current password is required!";
    }
    // Check if current password matches database password (SHA-256 hash comparison)
    elseif(hash('sha256', $current_password) !== $user['password']) {
        $error = "Current password is incorrect!";
        error_log("Password mismatch: Input hash: " . hash('sha256', $current_password) . ", DB: " . $user['password']);
    }
    elseif(empty($new_password)) {
        $error = "New password is required!";
    }
    elseif(strlen($new_password) < 6) {
        $error = "New password must be at least 6 characters long!";
    }
    elseif($new_password != $confirm_password) {
        $error = "New passwords do not match!";
    }
    elseif($current_password == $new_password) {
        $error = "New password cannot be same as current password!";
    }
    else {
        // Hash the new password with SHA-256 before storing
        $hashed_new_password = hash('sha256', $new_password);
        $update_sql = "UPDATE users SET password='$hashed_new_password' WHERE id='$user_id'";
        if($conn->query($update_sql)) {
            $success = "Password changed successfully!";
            error_log("Password changed successfully for user: $user_id");
            
            // Refresh user data to get updated password
            $user_result = $conn->query($user_sql);
            $user = $user_result->fetch_assoc();
        } else {
            $error = "Error changing password: " . $conn->error;
            error_log("Password change error: " . $conn->error);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Moiz Bank</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: #f5f6fa;
            min-height: 100vh;
        }

        .user-container {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 280px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 0;
        }

        .logo-area {
            padding: 30px 25px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .logo {
            font-size: 1.8rem;
            font-weight: bold;
            display: flex;
            align-items: center;
        }

        .logo::before {
            content: '🏦';
            margin-right: 10px;
            font-size: 2rem;
        }

        .user-info {
            padding: 20px 25px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .user-name {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .nav-menu {
            padding: 20px 0;
        }

        .nav-item {
            padding: 15px 25px;
            display: flex;
            align-items: center;
            text-decoration: none;
            color: white;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }

        .nav-item:hover {
            background: rgba(255,255,255,0.1);
            border-left-color: #ffd43b;
        }

        .nav-item.active {
            background: rgba(255,255,255,0.1);
            border-left-color: #ffd43b;
        }

        .nav-icon {
            margin-right: 15px;
            font-size: 1.2rem;
            width: 20px;
            text-align: center;
        }

        .main-content {
            flex: 1;
            padding: 30px;
            overflow-y: auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .page-title {
            font-size: 2rem;
            color: #2d3436;
            font-weight: 700;
        }

        .logout-btn {
            background: #ff6b6b;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: #ff5252;
            transform: translateY(-2px);
        }

        .card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            padding: 30px;
            margin-bottom: 30px;
        }

        .profile-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 2.5rem;
            color: white;
        }

        .profile-name {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .profile-account {
            color: #666;
            font-size: 1.1rem;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2d3436;
        }

        .form-group input, .form-group textarea, .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }

        .form-group input:focus, .form-group textarea:focus, .form-group select:focus {
            border-color: #667eea;
            outline: none;
        }

        .submit-btn {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);
        }

        .error {
            background: #ffeaea;
            color: #e74c3c;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #e74c3c;
        }

        .success {
            background: #eaffea;
            color: #27ae60;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #27ae60;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .info-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #667eea;
        }

        .info-label {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 5px;
        }

        .info-value {
            font-size: 1.1rem;
            font-weight: 600;
            color: #2d3436;
        }

        .tab-container {
            margin-top: 30px;
        }

        .tabs {
            display: flex;
            border-bottom: 2px solid #e1e1e1;
            margin-bottom: 20px;
        }

        .tab {
            padding: 12px 25px;
            background: none;
            border: none;
            font-size: 1rem;
            font-weight: 600;
            color: #666;
            cursor: pointer;
            transition: all 0.3s;
            border-bottom: 3px solid transparent;
        }

        .tab.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .password-strength {
            height: 5px;
            background: #ddd;
            border-radius: 3px;
            margin-top: 5px;
            overflow: hidden;
        }

        .strength-weak { width: 33%; background: #e74c3c; }
        .strength-medium { width: 66%; background: #f39c12; }
        .strength-strong { width: 100%; background: #27ae60; }

        .password-match {
            margin-top: 5px;
            font-size: 0.9rem;
        }

        .match-success { color: #27ae60; }
        .match-error { color: #e74c3c; }

        @media (max-width: 768px) {
            .user-container {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
            }
            .tabs {
                flex-direction: column;
            }
            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="user-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo-area">
                <div class="logo">MOIZ BANK</div>
            </div>
            
            <div class="user-info">
                <div class="user-name">Welcome, <?php echo $_SESSION['user_name']; ?></div>
                <div class="account-no">Account: <?php echo $_SESSION['account_no']; ?></div>
            </div>
            
            <div class="nav-menu">
                <a href="dashboard.php" class="nav-item">
                    <span class="nav-icon">📊</span> Dashboard
                </a>
                <a href="deposit.php" class="nav-item">
                    <span class="nav-icon">💰</span> Deposit
                </a>
                <a href="withdrawal.php" class="nav-item">
                    <span class="nav-icon">💳</span> Withdrawal
                </a>
                <a href="history.php" class="nav-item">
                    <span class="nav-icon">📋</span> Transaction History
                </a>
                <a href="announcements.php" class="nav-item">
                    <span class="nav-icon">📢</span> Announcements
                </a>
                <a href="profile.php" class="nav-item active">
                    <span class="nav-icon">⚙️</span> Profile
                </a>
                <a href="logout.php" class="nav-item">
                    <span class="nav-icon">🚪</span> Logout
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1 class="page-title">Profile Settings</h1>
                <a href="logout.php" class="logout-btn">🚪 Logout</a>
            </div>

            <?php if($error): ?>
                <div class="error">❌ <?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="success">✅ <?php echo $success; ?></div>
            <?php endif; ?>

            <!-- Profile Header -->
            <div class="card">
                <div class="profile-header">
                    <div class="profile-avatar">
                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                    </div>
                    <div class="profile-name"><?php echo $user['full_name']; ?></div>
                    <div class="profile-account">Account Number: <?php echo $user['account_no']; ?></div>
                </div>

                <!-- Account Information Grid -->
                <div class="info-grid">
                    <div class="info-card">
                        <div class="info-label">Main Account Balance</div>
                        <div class="info-value">Rs. <?php echo number_format($user['main_balance'], 2); ?></div>
                    </div>
                    <div class="info-card">
                        <div class="info-label">Saving Account Balance</div>
                        <div class="info-value">Rs. <?php echo number_format($user['saving_balance'], 2); ?></div>
                    </div>
                    <div class="info-card">
                        <div class="info-label">Member Since</div>
                        <div class="info-value"><?php echo date('M j, Y', strtotime($user['created_at'])); ?></div>
                    </div>
                    <div class="info-card">
                        <div class="info-label">Account Status</div>
                        <div class="info-value" style="color: #27ae60;">✅ Active</div>
                    </div>
                </div>
            </div>

            <!-- Tab Container -->
            <div class="tab-container">
                <div class="tabs">
                    <button class="tab active" onclick="openTab('profile-tab')">👤 Profile Information</button>
                    <button class="tab" onclick="openTab('security-tab')">🛡️ Security Settings</button>
                </div>

                <!-- Profile Information Tab -->
                <div id="profile-tab" class="tab-content active">
                    <div class="card">
                        <h2 style="margin-bottom: 20px;">Personal Information</h2>
                        <form method="POST">
                            <div class="form-group">
                                <label for="full_name">Full Name *</label>
                                <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="username">Username</label>
                                <input type="text" id="username" value="<?php echo htmlspecialchars($user['username']); ?>" disabled style="background: #f5f5f5;">
                                <small style="color: #666;">Username cannot be changed</small>
                            </div>

                            <div class="form-group">
                                <label for="account_no">Account Number</label>
                                <input type="text" id="account_no" value="<?php echo htmlspecialchars($user['account_no']); ?>" disabled style="background: #f5f5f5;">
                            </div>

                            <button type="submit" name="update_profile" class="submit-btn">💾 Update Profile</button>
                        </form>
                    </div>
                </div>

               

                <!-- Security Settings Tab -->
                <div id="security-tab" class="tab-content">
                    <div class="card">
                        <h2 style="margin-bottom: 20px;">Security Settings</h2>
                        
                        <div class="info-card" style="margin-bottom: 20px;">
                            <h3 style="margin-bottom: 10px;">📊 Login Activity</h3>
                            <p>Last login: <?php echo date('M j, Y g:i A'); ?></p>
                            <p>IP Address: <?php echo $_SERVER['REMOTE_ADDR']; ?></p>
                        </div>

                        <div class="info-card" style="margin-bottom: 20px;">
                            <h3 style="margin-bottom: 10px;">🔐 Security Tips</h3>
                            <ul style="color: #666; line-height: 1.6;">
                                <li>Use a strong, unique password</li>
                                <li>Never share your password with anyone</li>
                                <li>Log out after each session</li>
                                <li>Report suspicious activity immediately</li>
                            </ul>
                        </div>

                        <div style="text-align: center; padding: 20px;">
    <button type="button" class="submit-btn" style="background: #e74c3c;"
        onclick="if(confirm('Are you sure you want to log out from all devices?')) window.location.href='logout.php';">
        🚪 Log Out From All Devices
    </button>
</div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Tab functionality
        function openTab(tabId) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active class from all tabs
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Show selected tab content
            document.getElementById(tabId).classList.add('active');
            
            // Add active class to clicked tab
            event.currentTarget.classList.add('active');
        }

        // Password strength checker
        function checkPasswordStrength() {
            const password = document.getElementById('new_password').value;
            const strengthBar = document.getElementById('passwordStrength');
            
            let strength = 0;
            if (password.length >= 6) strength += 1;
            if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength += 1;
            if (password.match(/\d/)) strength += 1;
            if (password.match(/[^a-zA-Z\d]/)) strength += 1;
            
            strengthBar.className = 'password-strength';
            if (password.length === 0) {
                strengthBar.style.width = '0%';
                strengthBar.style.backgroundColor = '#ddd';
            } else if (strength === 1) {
                strengthBar.classList.add('strength-weak');
            } else if (strength === 2 || strength === 3) {
                strengthBar.classList.add('strength-medium');
            } else if (strength === 4) {
                strengthBar.classList.add('strength-strong');
            }
        }

        // Password match checker
        function checkPasswordMatch() {
            const password = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchText = document.getElementById('passwordMatch');
            
            if (confirmPassword.length === 0) {
                matchText.textContent = '';
                matchText.className = 'password-match';
            } else if (password === confirmPassword) {
                matchText.textContent = '✅ Passwords match';
                matchText.className = 'password-match match-success';
            } else {
                matchText.textContent = '❌ Passwords do not match';
                matchText.className = 'password-match match-error';
            }
        }

        // Form validation for password change
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            const currentPassword = document.getElementById('current_password').value;
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const submitBtn = document.getElementById('passwordSubmitBtn');
            
            if (!currentPassword) {
                alert('Please enter your current password');
                e.preventDefault();
                return;
            }
            
            if (newPassword.length < 6) {
                alert('New password must be at least 6 characters long');
                e.preventDefault();
                return;
            }
            
            if (newPassword !== confirmPassword) {
                alert('New passwords do not match');
                e.preventDefault();
                return;
            }
            
            if (currentPassword === newPassword) {
                alert('New password cannot be same as current password');
                e.preventDefault();
                return;
            }
            
            // Show loading state
            submitBtn.innerHTML = '⏳ Changing Password...';
            submitBtn.disabled = true;
        });

        // Enable submit button after form submission (if validation fails)
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function() {
                    const submitBtn = this.querySelector('button[type="submit"]');
                    // Re-enable button after 3 seconds if still on page (validation failed)
                    setTimeout(() => {
                        if (submitBtn.disabled) {
                            submitBtn.disabled = false;
                            if (submitBtn.name === 'change_password') {
                                submitBtn.innerHTML = '🔑 Change Password';
                            }
                        }
                    }, 3000);
                });
            });
        });
    </script>
</body>
</html>