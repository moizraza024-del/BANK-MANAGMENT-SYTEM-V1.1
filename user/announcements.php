<?php
session_start();
include('../includes/config.php');

if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get all announcements for this user
// SQL Server schema doesn't have target_user_id column, so get all active announcements
$announcements_sql = "SELECT * FROM announcements
                     WHERE is_active = 1
                     ORDER BY created_at DESC";
$announcements_result = $conn->query($announcements_sql);

// Initialize variables to avoid errors
$announcements_count = 0;
$announcements_data = [];

// Check if query succeeded and get data
if ($announcements_result !== false) {
    $announcements_count = $announcements_result->num_rows;
    // Store all rows in array for later use
    while ($row = $announcements_result->fetch_assoc()) {
        $announcements_data[] = $row;
    }
    // Reset pointer for later use if needed
    // Since we stored all data, we'll use $announcements_data array instead
}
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

        .announcement-item {
            border-left: 4px solid #667eea;
            padding: 25px;
            margin-bottom: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .announcement-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .announcement-item.important {
            border-left-color: #ff6b6b;
            background: #fff5f5;
        }

        .announcement-item.warning {
            border-left-color: #ffd43b;
            background: #fff9e6;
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
            color: #2d3436;
            margin-bottom: 5px;
        }

        .announcement-date {
            color: #666;
            font-size: 0.9rem;
        }

        .announcement-content {
            color: #555;
            line-height: 1.6;
            margin-bottom: 15px;
        }

        .announcement-type {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-left: 10px;
        }

        .type-important {
            background: #ff6b6b;
            color: white;
        }

        .type-warning {
            background: #ffd43b;
            color: #333;
        }

        .type-info {
            background: #667eea;
            color: white;
        }

        .no-announcements {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .no-announcements i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .announcement-badge {
            background: #667eea;
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-left: 10px;
        }

        @media (max-width: 768px) {
            .user-container {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
            }
            .announcement-header {
                flex-direction: column;
            }
            .announcement-date {
                margin-top: 5px;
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
                <a href="announcements.php" class="nav-item active">
                    <span class="nav-icon">📢</span> Announcements
                </a>
                <a href="profile.php" class="nav-item">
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
                <h1 class="page-title">Announcements
                    <?php if($announcements_count > 0): ?>
                        <span class="announcement-badge"><?php echo $announcements_count; ?> New</span>
                    <?php endif; ?>
                </h1>
                <a href="logout.php" class="logout-btn">🚪 Logout</a>
            </div>

            <div class="card">
                <h2 style="margin-bottom: 20px; color: #2d3436;">Important Notifications</h2>
                
                <?php if($announcements_count > 0): ?>
                    <?php foreach($announcements_data as $announcement):
                        // All announcements are 'info' type since SQL Server schema doesn't have type column
                        $type_class = 'info';
                        $type_badge = 'type-info';
                        $type_text = 'Information';
                    ?>
                    <div class="announcement-item <?php echo $type_class; ?>">
                        <div class="announcement-header">
                            <div>
                                <div class="announcement-title">
                                    <?php echo htmlspecialchars($announcement['title']); ?>
                                    <span class="announcement-type <?php echo $type_badge; ?>">
                                        <?php echo $type_text; ?>
                                    </span>
                                </div>
                                <div class="announcement-date">
                                    📅 <?php echo date('M j, Y g:i A', strtotime($announcement['created_at'])); ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="announcement-content">
                            <?php echo nl2br(htmlspecialchars($announcement['message'])); ?>
                        </div>
                        
                        <?php if(!empty($announcement['action_url'])): ?>
                        <div style="margin-top: 15px;">
                            <a href="<?php echo $announcement['action_url']; ?>"
                               style="background: #667eea; color: white; padding: 8px 15px; border-radius: 5px; text-decoration: none; font-weight: 600;">
                                Learn More →
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-announcements">
                        <div style="font-size: 4rem; margin-bottom: 20px;">📢</div>
                        <h3>No Announcements</h3>
                        <p>You're all caught up! There are no new announcements at this time.</p>
                        <p style="margin-top: 10px; color: #999;">Check back later for important updates.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Quick Info Section -->
            <div class="card">
                <h2 style="margin-bottom: 20px; color: #2d3436;">Quick Information</h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                    <div style="background: #e8f5e8; padding: 15px; border-radius: 8px; text-align: center;">
                        <div style="font-size: 1.5rem;">✅</div>
                        <div style="font-weight: 600;">Online Banking</div>
                        <div style="color: #666; font-size: 0.9rem;">Operational</div>
                    </div>
                    <div style="background: #e8f5e8; padding: 15px; border-radius: 8px; text-align: center;">
                        <div style="font-size: 1.5rem;">✅</div>
                        <div style="font-weight: 600;">Transactions</div>
                        <div style="color: #666; font-size: 0.9rem;">Processing Normally</div>
                    </div>
                    <div style="background: #e8f5e8; padding: 15px; border-radius: 8px; text-align: center;">
                        <div style="font-size: 1.5rem;">✅</div>
                        <div style="font-weight: 600;">Support</div>
                        <div style="color: #666; font-size: 0.9rem;">Available 24/7</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Auto-refresh announcements every 5 minutes
        setInterval(() => {
            console.log('Checking for new announcements...');
            location.reload();
        }, 300000); // 5 minutes

        // Add some interactivity to announcements
        document.addEventListener('DOMContentLoaded', function() {
            const announcements = document.querySelectorAll('.announcement-item');
            announcements.forEach(announcement => {
                announcement.addEventListener('click', function() {
                    this.style.transform = 'scale(1.02)';
                    setTimeout(() => {
                        this.style.transform = 'scale(1)';
                    }, 200);
                });
            });
        });
    </script>
</body>
</html>