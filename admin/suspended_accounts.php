<?php
include('../includes/config.php');

// Check if admin is logged in
if(!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

$success = '';
$error = '';

// Handle lift suspension operation
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['lift_suspension'])) {
        $suspension_id = $conn->real_escape_string($_POST['suspension_id']);
        $user_id = $conn->real_escape_string($_POST['user_id']);
        
        // Update suspension record
        $sql = "UPDATE loan_suspensions SET 
                is_active = 0,
                lifted_at = GETDATE()
                WHERE id = $suspension_id";
        
        if($conn->query($sql)) {
            // Check if there are other active suspensions for this user
            $active_suspensions = $conn->query("SELECT COUNT(*) as count FROM loan_suspensions WHERE user_id = $user_id AND is_active = 1")->fetch_assoc()['count'];
            
            if($active_suspensions == 0) {
                // No more active suspensions, activate user
                $update_user = "UPDATE users SET is_active = 1 WHERE id = $user_id";
                $conn->query($update_user);
            }
            
            $success = "Suspension lifted successfully! User account has been reactivated.";
        } else {
            $error = "Error lifting suspension: " . $conn->error;
        }
    }
}

// Get all suspended accounts
$suspensions = $conn->query("SELECT ls.*, u.full_name, u.account_no, u.username, u.is_active,
                            l.amount as loan_amount, l.due_date, lt.name as loan_type_name,
                            a.username as suspended_by_name
                            FROM loan_suspensions ls
                            JOIN users u ON ls.user_id = u.id
                            JOIN loans l ON ls.loan_id = l.id
                            JOIN loan_types lt ON l.loan_type_id = lt.id
                            LEFT JOIN admins a ON ls.suspended_by = a.id
                            ORDER BY ls.suspended_at DESC");

// Get suspension statistics
$total_suspended = $conn->query("SELECT COUNT(*) as count FROM loan_suspensions WHERE is_active = 1")->fetch_assoc()['count'];
$currently_suspended = $conn->query("SELECT COUNT(*) as count FROM users WHERE is_active = 0")->fetch_assoc()['count'];
$total_lifted = $conn->query("SELECT COUNT(*) as count FROM loan_suspensions WHERE is_active = 0 AND lifted_at IS NOT NULL")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suspended Accounts - Moiz Bank</title>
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
            --info: #4ecdc4;
            --dark: #2d3436;
            --light: #f8f9fa;
        }

        body {
            background: #f5f6fa;
            min-height: 100vh;
        }

        .admin-container {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 280px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 0;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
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

        .nav {
            padding: 20px 0;
        }

        .nav-item {
            margin: 5px 0;
        }

        .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 25px;
            display: flex;
            align-items: center;
            text-decoration: none;
            transition: all 0.3s;
        }

        .nav-link:hover, .nav-link.active {
            color: white;
            background: rgba(255,255,255,0.1);
            border-left: 4px solid white;
        }

        .main-content {
            flex: 1;
            padding: 30px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .header h1 {
            color: var(--dark);
            font-size: 1.8rem;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        .stat-card h3 {
            color: #999;
            font-size: 0.9rem;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        .stat-card .value {
            font-size: 1.8rem;
            font-weight: bold;
            color: var(--primary);
        }

        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }

        .suspension-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            border-left: 5px solid var(--danger);
            padding: 20px;
            margin-bottom: 20px;
        }

        .suspension-card.lifted {
            border-left-color: var(--success);
            opacity: 0.8;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            border-bottom: 1px solid #e9ecef;
            padding-bottom: 15px;
        }

        .card-header h3 {
            color: var(--dark);
            margin: 0;
        }

        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .badge-active {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-lifted {
            background: #d4edda;
            color: #155724;
        }

        .card-body {
            color: var(--dark);
            line-height: 1.8;
        }

        .card-body p {
            margin: 10px 0;
        }

        .card-body strong {
            color: var(--primary);
        }

        .card-footer {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e9ecef;
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
            font-size: 0.95rem;
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-success:hover {
            background: #40c057;
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .btn-danger:hover {
            background: #ff5252;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.4);
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            width: 90%;
            max-width: 500px;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .close-modal {
            font-size: 2rem;
            font-weight: bold;
            color: #aaa;
            cursor: pointer;
            background: none;
            border: none;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: var(--dark);
        }

        .form-group p {
            color: #666;
            margin: 10px 0;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: #999;
            background: white;
            border-radius: 10px;
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 15px;
            }

            .header {
                flex-direction: column;
                align-items: flex-start;
            }

            .stats {
                grid-template-columns: 1fr;
            }

            .card-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
<div class="admin-container">
    <div class="sidebar">
        <div class="logo-area">
            <div class="logo">Moiz Bank</div>
        </div>
        <nav class="nav">
            <div class="nav-item">
                <a href="dashboard.php" class="nav-link">📊 Dashboard</a>
            </div>
            <div class="nav-item">
                <a href="deposits.php" class="nav-link">💰 Deposits</a>
            </div>
            <div class="nav-item">
                <a href="withdrawals.php" class="nav-link">🏧 Withdrawals</a>
            </div>
            <div class="nav-item">
                <a href="loan_types.php" class="nav-link">📋 Loan Types</a>
            </div>
            <div class="nav-item">
                <a href="loans.php" class="nav-link">💳 Loan Applications</a>
            </div>
            <div class="nav-item">
                <a href="loan_repayments.php" class="nav-link">📊 Repayments</a>
            </div>
            <div class="nav-item">
                <a href="suspended_accounts.php" class="nav-link active">🚫 Suspended Accounts</a>
            </div>
            <div class="nav-item">
                <a href="manage_users.php" class="nav-link">👥 Users</a>
            </div>
            <div class="nav-item">
                <a href="logout.php" class="nav-link">🔓 Logout</a>
            </div>
        </nav>
    </div>

    <div class="main-content">
        <div class="header">
            <h1>🚫 Suspended Accounts</h1>
        </div>

        <div class="stats">
            <div class="stat-card">
                <h3>Currently Active Suspensions</h3>
                <div class="value" style="color: var(--danger);"><?php echo $total_suspended; ?></div>
            </div>
            <div class="stat-card">
                <h3>Currently Suspended Users</h3>
                <div class="value" style="color: var(--danger);"><?php echo $currently_suspended; ?></div>
            </div>
            <div class="stat-card">
                <h3>Lifted Suspensions</h3>
                <div class="value" style="color: var(--success);"><?php echo $total_lifted; ?></div>
            </div>
        </div>

        <?php if($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if($suspensions && $suspensions->num_rows > 0): ?>
            <?php while($suspension = $suspensions->fetch_assoc()): ?>
                <div class="suspension-card <?php echo $suspension['is_active'] == 0 ? 'lifted' : ''; ?>">
                    <div class="card-header">
                        <div>
                            <h3><?php echo htmlspecialchars($suspension['full_name']); ?></h3>
                            <small><?php echo htmlspecialchars($suspension['account_no']); ?></small>
                        </div>
                        <span class="badge badge-<?php echo $suspension['is_active'] == 1 ? 'active' : 'lifted'; ?>">
                            <?php echo $suspension['is_active'] == 1 ? '🚫 ACTIVE' : '✓ LIFTED'; ?>
                        </span>
                    </div>

                    <div class="card-body">
                        <p>
                            <strong>Username:</strong> <?php echo htmlspecialchars($suspension['username']); ?>
                        </p>
                        <p>
                            <strong>Loan Type:</strong> <?php echo htmlspecialchars($suspension['loan_type_name']); ?>
                        </p>
                        <p>
                            <strong>Loan Amount:</strong> Rs. <?php echo number_format($suspension['loan_amount'], 2); ?>
                        </p>
                        <p>
                            <strong>Due Date:</strong> <?php echo date('d-m-Y', strtotime($suspension['due_date'])); ?>
                        </p>
                        <p>
                            <strong>Reason:</strong> <?php echo htmlspecialchars($suspension['reason']); ?>
                        </p>
                        <p>
                            <strong>Suspended At:</strong> <?php echo date('d-m-Y H:i', strtotime($suspension['suspended_at'])); ?>
                        </p>
                        <p>
                            <strong>Suspended By:</strong> <?php echo htmlspecialchars($suspension['suspended_by_name']); ?>
                        </p>
                        
                        <?php if($suspension['lifted_at']): ?>
                            <p>
                                <strong>Lifted At:</strong> <?php echo date('d-m-Y H:i', strtotime($suspension['lifted_at'])); ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <?php if($suspension['is_active'] == 1): ?>
                        <div class="card-footer">
                            <button class="btn btn-success" onclick="openLiftModal(<?php echo $suspension['id']; ?>, <?php echo $suspension['user_id']; ?>, '<?php echo htmlspecialchars($suspension['full_name']); ?>')">Lift Suspension</button>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="no-data">
                <p>No suspended accounts. All users are in good standing! 🎉</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Lift Suspension Modal -->
<div id="liftModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Lift Account Suspension</h2>
            <button class="close-modal" onclick="closeLiftModal()">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="suspension_id" id="suspensionId" value="">
            <input type="hidden" name="user_id" id="userId" value="">
            <input type="hidden" name="lift_suspension" value="1">
            
            <div class="form-group">
                <label>User: <strong id="userName"></strong></label>
            </div>
            
            <div class="form-group">
                <p style="color: #666;">By lifting this suspension, the user's account will be reactivated and they can resume normal banking activities.</p>
                <p style="color: #f00; font-weight: bold;">⚠️ Make sure the user has cleared all overdue payments before lifting the suspension!</p>
            </div>
            
            <div class="form-actions">
                <button type="button" class="btn btn-danger" onclick="closeLiftModal()">Cancel</button>
                <button type="submit" class="btn btn-success">Lift Suspension</button>
            </div>
        </form>
    </div>
</div>

<script>
function openLiftModal(suspensionId, userId, userName) {
    document.getElementById('suspensionId').value = suspensionId;
    document.getElementById('userId').value = userId;
    document.getElementById('userName').textContent = userName;
    document.getElementById('liftModal').style.display = 'block';
}

function closeLiftModal() {
    document.getElementById('liftModal').style.display = 'none';
}

window.onclick = function(event) {
    const modal = document.getElementById('liftModal');
    if(event.target == modal) modal.style.display = 'none';
}
</script>
</body>
</html>
