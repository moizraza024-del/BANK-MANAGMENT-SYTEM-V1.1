<?php
include('../includes/config.php');

// Check if admin is logged in
if(!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Create announcement functionality
if(isset($_POST['create_announcement'])){
    $title = $conn->real_escape_string($_POST['title']);
    $message = $conn->real_escape_string($_POST['message']);
    
    $sql = "INSERT INTO announcements (title, message, created_by) 
            VALUES ('$title', '$message', '{$_SESSION['admin_id']}')";
    
    if($conn->query($sql) === TRUE) {
        $success = "Announcement created successfully!";
        $_POST = array(); // Clear form
    } else {
        $error = "Error creating announcement: " . $conn->error;
    }
}

// Delete announcement functionality
if(isset($_GET['delete_id'])) {
    $announcement_id = $conn->real_escape_string($_GET['delete_id']);
    
    $delete_sql = "DELETE FROM announcements WHERE id='$announcement_id'";
    if($conn->query($delete_sql)) {
        $success = "Announcement deleted successfully!";
    } else {
        $error = "Error deleting announcement: " . $conn->error;
    }
}

// Toggle announcement status
if(isset($_GET['toggle_id'])) {
    $announcement_id = $conn->real_escape_string($_GET['toggle_id']);
    
    $toggle_sql = "UPDATE announcements SET is_active = NOT is_active WHERE id='$announcement_id'";
    if($conn->query($toggle_sql)) {
        $success = "Announcement status updated!";
    }
}

// Get all announcements
$announcements = $conn->query("SELECT a.*, adm.username as created_by_name 
                              FROM announcements a 
                              JOIN admins adm ON a.created_by = adm.id 
                              ORDER BY a.created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - Moiz Bank</title>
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
            --warning: #ffd43b;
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
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-danger {
            background: var(--danger);
            color: white;
            padding: 5px 12px;
            font-size: 0.9rem;
        }

        .btn-warning {
            background: var(--warning);
            color: #333;
            padding: 5px 12px;
            font-size: 0.9rem;
        }

        /* Form Styles */
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 30px;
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

        textarea.form-control {
            min-height: 120px;
            resize: vertical;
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

        /* Announcements List */
        .announcements-grid {
            display: grid;
            gap: 20px;
        }

        .announcement-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            padding: 25px;
            border-left: 5px solid var(--primary);
            transition: all 0.3s ease;
        }

        .announcement-card.inactive {
            opacity: 0.6;
            border-left-color: #ccc;
        }

        .announcement-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .announcement-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .announcement-meta {
            color: #666;
            font-size: 0.9rem;
        }

        .announcement-message {
            color: #555;
            line-height: 1.6;
            margin-bottom: 15px;
        }

        .announcement-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-inactive {
            background: #f8d7da;
            color: #721c24;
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

        .no-data {
            text-align: center;
            padding: 40px;
            color: #666;
        }

        @media (max-width: 768px) {
            .admin-container {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
            }
            .announcement-header {
                flex-direction: column;
                gap: 10px;
            }
            .announcement-actions {
                flex-direction: column;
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
                <a href="announcements.php" class="nav-item active">
                    <span class="nav-icon">📢</span> Announcements
                </a>
                <a href="logout.php" class="nav-item">
                    <span class="nav-icon">🚪</span> Logout
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1 class="page-title">Announcements</h1>
                <a href="dashboard.php" class="btn btn-primary">← Back to Dashboard</a>
            </div>

            <?php if(isset($success)): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>

            <?php if(isset($error)): ?>
                <div class="alert alert-error">❌ <?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Create Announcement Form -->
            <div class="form-container">
                <h2 style="margin-bottom: 20px; color: var(--dark);">Create New Announcement</h2>
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label">Announcement Title</label>
                        <input type="text" name="title" class="form-control" 
                               value="<?php echo isset($_POST['title']) ? $_POST['title'] : ''; ?>" 
                               required placeholder="Enter announcement title">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Announcement Message</label>
                        <textarea name="message" class="form-control" 
                                  required placeholder="Enter announcement message"><?php echo isset($_POST['message']) ? $_POST['message'] : ''; ?></textarea>
                    </div>

                    <button type="submit" name="create_announcement" class="submit-btn">
                        📢 Create Announcement
                    </button>
                </form>
            </div>

            <!-- Existing Announcements -->
            <div class="card" style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.08);">
                <h2 style="margin-bottom: 20px; color: var(--dark);">Existing Announcements (<?php echo $announcements->num_rows; ?>)</h2>
                
                <?php if($announcements->num_rows > 0): ?>
                    <div class="announcements-grid">
                        <?php while($announcement = $announcements->fetch_assoc()): ?>
                        <div class="announcement-card <?php echo !$announcement['is_active'] ? 'inactive' : ''; ?>">
                            <div class="announcement-header">
                                <div>
                                    <div class="announcement-title"><?php echo $announcement['title']; ?></div>
                                    <div class="announcement-meta">
                                        Created by: <?php echo $announcement['created_by_name']; ?> | 
                                        Date: <?php echo date('M j, Y g:i A', strtotime($announcement['created_at'])); ?>
                                    </div>
                                </div>
                                <span class="status-badge <?php echo $announcement['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                    <?php echo $announcement['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </div>
                            
                            <div class="announcement-message">
                                <?php echo nl2br($announcement['message']); ?>
                            </div>
                            
                            <div class="announcement-actions">
                                <a href="?toggle_id=<?php echo $announcement['id']; ?>" class="btn <?php echo $announcement['is_active'] ? 'btn-warning' : 'btn-success'; ?>">
                                    <?php echo $announcement['is_active'] ? '⏸️ Deactivate' : '▶️ Activate'; ?>
                                </a>
                                <a href="?delete_id=<?php echo $announcement['id']; ?>" class="btn btn-danger" 
                                   onclick="return confirm('Are you sure you want to delete this announcement?')">
                                    🗑️ Delete
                                </a>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="no-data">
                        <h3>No announcements found</h3>
                        <p>Create your first announcement to notify users</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Confirm before delete
        document.querySelectorAll('.btn-danger').forEach(btn => {
            btn.addEventListener('click', function(e) {
                if(!confirm('Are you sure you want to delete this announcement? This action cannot be undone.')) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>