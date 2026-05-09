<?php
include('../includes/config.php');

// Check if admin is logged in
if(!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Update profile functionality
if(isset($_POST['update_profile'])){
    $full_name = $conn->real_escape_string($_POST['full_name']);
    $username = $conn->real_escape_string($_POST['username']);
    $current_password = $conn->real_escape_string($_POST['current_password']);
    $new_password = $conn->real_escape_string($_POST['new_password']);
    
    // Verify current password - check multiple hash formats like in admin login
    $admin_sql = "SELECT * FROM admins WHERE id='{$_SESSION['admin_id']}'";
    $admin_result = $conn->query($admin_sql);
    
    if($admin_result->num_rows > 0) {
        $admin = $admin_result->fetch_assoc();
        $stored_hash = $admin['password'];
        
        // Check if current password matches any of the supported hash formats
        $password_valid = false;
        if(md5($current_password) === $stored_hash) {
            $password_valid = true;
        } elseif(password_verify($current_password, $stored_hash)) {
            $password_valid = true;
        } elseif(hash('sha256', $current_password) === $stored_hash) {
            $password_valid = true;
        }
        
        if($password_valid) {
            if(!empty($new_password)) {
                // Hash the new password with SHA-256 (consistent with user passwords)
                $hashed_new_password = hash('sha256', $new_password);
                $update_sql = "UPDATE admins SET full_name='$full_name', username='$username', password='$hashed_new_password' WHERE id='{$_SESSION['admin_id']}'";
            } else {
                $update_sql = "UPDATE admins SET full_name='$full_name', username='$username' WHERE id='{$_SESSION['admin_id']}'";
            }
            
            if($conn->query($update_sql)) {
                $_SESSION['admin_full_name'] = $full_name;
                $_SESSION['admin_name'] = $username;
                $success = "Profile updated successfully!";
            }
        } else {
            $error = "Current password is incorrect!";
        }
    } else {
        $error = "Admin not found!";
    }
}

// Get admin details
$admin_sql = "SELECT * FROM admins WHERE id='{$_SESSION['admin_id']}'";
$admin_result = $conn->query($admin_sql);
$admin_data = $admin_result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile - Moiz Bank</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        :root {
            --primary: #667eea;
            --secondary: #764ba2;
            --danger: #ff6b6b;
            --success: #51cf66;
            --dark: #2d3436;
        }

        body {
            background: #f5f6fa;
            min-height: 100vh;
        }

        .admin-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 280px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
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

        .admin-info {
            padding: 20px 25px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .admin-name {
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

        .nav-item:hover, .nav-item.active {
            background: rgba(255,255,255,0.1);
            border-left-color: #ffd43b;
        }

        .nav-icon {
            margin-right: 15px;
            font-size: 1.2rem;
            width: 20px;
            text-align: center;
        }

        /* Main Content Styles */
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
            color: var(--dark);
            font-weight: 700;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        /* Profile Styles */
        .profile-container {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 30px;
            max-width: 1000px;
        }

        .profile-sidebar {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            text-align: center;
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            color: white;
            margin: 0 auto 20px;
        }

        .profile-name {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--dark);
        }

        .profile-role {
            color: #666;
            margin-bottom: 20px;
        }

        .profile-stats {
            margin-top: 20px;
        }

        .stat-item {
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .stat-item:last-child {
            border-bottom: none;
        }

        .profile-form {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            color: var(--dark);
            font-weight: 600;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e1e1;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .submit-btn {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid var(--success);
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid var(--danger);
        }

        @media (max-width: 768px) {
            .admin-container {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
            }
            .profile-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo-area">
                <div class="logo">MOIZ BANK</div>
            </div>
            
            <div class="admin-info">
                <div class="admin-name">Welcome, <?php echo $_SESSION['admin_full_name']; ?></div>
                <div class="admin-role">Administrator</div>
            </div>
            
            <div class="nav-menu">
                <a href="dashboard.php" class="nav-item">
                    <span class="nav-icon">📊</span> Dashboard
                </a>
                <a href="create_user.php" class="nav-item">
                    <span class="nav-icon">👥</span> Create User
                </a>
                <a href="manage_users.php" class="nav-item">
                    <span class="nav-icon">🔧</span> Manage Users
                </a>
                <a href="deposits.php" class="nav-item">
                    <span class="nav-icon">💰</span> Deposit Requests
                </a>
                <a href="withdrawals.php" class="nav-item">
                    <span class="nav-icon">💳</span> Withdrawal Requests
                </a>
                <a href="transactions.php" class="nav-item">
                    <span class="nav-icon">📋</span> All Transactions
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
                <h1 class="page-title">Admin Profile</h1>
                <a href="dashboard.php" class="btn btn-primary">← Back to Dashboard</a>
            </div>

            <?php if(isset($success)): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>

            <?php if(isset($error)): ?>
                <div class="alert alert-error">❌ <?php echo $error; ?></div>
            <?php endif; ?>

            <div class="profile-container">
                <!-- Profile Sidebar -->
                <div class="profile-sidebar">
                    <div class="profile-avatar">👨‍💼</div>
                    <div class="profile-name"><?php echo $admin_data['full_name']; ?></div>
                    <div class="profile-role">Administrator</div>
                    
                    <div class="profile-stats">
                        <div class="stat-item">
                            <strong>Username:</strong><br>
                            <?php echo $admin_data['username']; ?>
                        </div>
                        <div class="stat-item">
                            <strong>Member Since:</strong><br>
                            <?php echo date('M j, Y', strtotime($admin_data['created_at'])); ?>
                        </div>
                        <div class="stat-item">
                            <strong>Last Login:</strong><br>
                            Just now
                        </div>
                    </div>
                </div>

                <!-- Profile Form -->
                <div class="profile-form">
                    <h2 style="margin-bottom: 20px; color: var(--dark);">Update Profile Information</h2>
                    <form method="POST">
                        <div class="form-group">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="full_name" class="form-control" 
                                   value="<?php echo $admin_data['full_name']; ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control" 
                                   value="<?php echo $admin_data['username']; ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Current Password</label>
                            <input type="password" name="current_password" class="form-control" 
                                   placeholder="Enter current password to make changes" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">New Password (Leave blank to keep current)</label>
                            <input type="password" name="new_password" class="form-control" 
                                   placeholder="Enter new password">
                        </div>

                        <button type="submit" name="update_profile" class="submit-btn">
                            💾 Update Profile
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>