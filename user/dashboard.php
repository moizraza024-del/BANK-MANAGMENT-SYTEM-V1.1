<?php
session_start();
include('../includes/config.php');
include('../includes/functions.php');

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location:index.php");
    exit();
}

// Safely get session variables with default values
$user_id = $_SESSION['user_id'] ?? '';
$user_name = $_SESSION['user_name'] ?? 'User';
$account_no = $_SESSION['account_no'] ?? 'Not Assigned';

// Get user data from database
$user_sql = "SELECT * FROM users WHERE id = ?";
$params = array($user_id);
$user_stmt = sqlsrv_query($conn->getConnection(), $user_sql, $params);

if($user_stmt === false) {
    die("Query failed: " . print_r(sqlsrv_errors(), true));
}

if(sqlsrv_has_rows($user_stmt)) {
    $user = sqlsrv_fetch_array($user_stmt, SQLSRV_FETCH_ASSOC);
    
    // Update session balances
    $_SESSION['main_balance'] = $user['main_balance'] ?? 0.00;
    $_SESSION['saving_balance'] = $user['saving_balance'] ?? 0.00;
    $_SESSION['account_no'] = $user['account_no'] ?? 'Not Assigned';
} else {
    // User not found, logout
    session_destroy();
    header("Location: ../login.php");
    exit();
}

// Get recent transactions (SQL Server uses TOP instead of LIMIT)
$recent_sql = "SELECT TOP 5 * FROM transactions
               WHERE user_id = ?
               ORDER BY created_at DESC";
$recent_params = array($user_id);
$recent_stmt = sqlsrv_query($conn->getConnection(), $recent_sql, $recent_params);

// Get transaction counts
$total_sql = "SELECT COUNT(*) as total FROM transactions WHERE user_id = ?";
$total_params = array($user_id);
$total_stmt = sqlsrv_query($conn->getConnection(), $total_sql, $total_params);
$total_row = sqlsrv_fetch_array($total_stmt, SQLSRV_FETCH_ASSOC);

// Get loan statistics
$active_loans = 0;
$total_outstanding = 0;
$overdue_count = 0;

$loans_sql = "SELECT COUNT(*) as count FROM loans WHERE user_id = ? AND status = 'active'";
$loans_params = array($user_id);
$loans_stmt = sqlsrv_query($conn->getConnection(), $loans_sql, $loans_params);
if(sqlsrv_has_rows($loans_stmt)) {
    $loans_row = sqlsrv_fetch_array($loans_stmt, SQLSRV_FETCH_ASSOC);
    $active_loans = $loans_row['count'];
}

$outstanding_sql = "SELECT SUM(lr.amount - lr.paid_amount) as total FROM loan_repayments lr
                   JOIN loans l ON lr.loan_id = l.id
                   WHERE l.user_id = ? AND lr.status IN ('pending', 'partial', 'overdue')";
$outstanding_params = array($user_id);
$outstanding_stmt = sqlsrv_query($conn->getConnection(), $outstanding_sql, $outstanding_params);
if(sqlsrv_has_rows($outstanding_stmt)) {
    $outstanding_row = sqlsrv_fetch_array($outstanding_stmt, SQLSRV_FETCH_ASSOC);
    $total_outstanding = $outstanding_row['total'] ?? 0;
}

$overdue_sql = "SELECT COUNT(*) as count FROM loan_repayments lr
               JOIN loans l ON lr.loan_id = l.id
               WHERE l.user_id = ? AND lr.status = 'overdue'";
$overdue_params = array($user_id);
$overdue_stmt = sqlsrv_query($conn->getConnection(), $overdue_sql, $overdue_params);
if(sqlsrv_has_rows($overdue_stmt)) {
    $overdue_row = sqlsrv_fetch_array($overdue_stmt, SQLSRV_FETCH_ASSOC);
    $overdue_count = $overdue_row['count'];
}
$total_transactions = $total_row['total'] ?? 0;

$pending_sql = "SELECT COUNT(*) as total FROM transactions WHERE user_id = ? AND status = 'pending'";
$pending_params = array($user_id);
$pending_stmt = sqlsrv_query($conn->getConnection(), $pending_sql, $pending_params);
$pending_row = sqlsrv_fetch_array($pending_stmt, SQLSRV_FETCH_ASSOC);
$pending_transactions = $pending_row['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Moiz Bank</title>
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
            --success: #51cf66;
            --warning: #ffd43b;
            --danger: #ff6b6b;
            --dark: #2d3436;
        }

        body {
            background: #f5f6fa;
            min-height: 100vh;
        }

        .user-container {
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

        .user-info {
            padding: 20px 25px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .user-name {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .account-no {
            opacity: 0.8;
            font-size: 0.9rem;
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
            border-left-color: var(--warning);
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

        .logout-btn {
            background: var(--danger);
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

        /* Balance Cards */
        .balance-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .balance-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            text-align: center;
            transition: transform 0.3s ease;
            border-left: 5px solid var(--primary);
        }

        .balance-card:hover {
            transform: translateY(-5px);
        }

        .balance-card:nth-child(2) {
            border-left-color: var(--success);
        }

        .balance-card:nth-child(3) {
            border-left-color: var(--warning);
        }

        .balance-label {
            font-size: 1rem;
            color: #666;
            margin-bottom: 10px;
        }

        .balance-amount {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--dark);
        }

        .balance-subtext {
            font-size: 0.9rem;
            color: #888;
            margin-top: 10px;
        }

        /* Stats Cards */
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 20px;
            font-size: 1.8rem;
        }

        .stat-icon.total {
            background: rgba(102, 126, 234, 0.1);
            color: var(--primary);
        }

        .stat-icon.pending {
            background: rgba(255, 212, 59, 0.1);
            color: var(--warning);
        }

        .stat-info h3 {
            font-size: 1.8rem;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .stat-info p {
            color: #666;
            font-size: 0.9rem;
        }

        /* Recent Transactions */
        .recent-transactions {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }

        .section-title {
            font-size: 1.5rem;
            color: var(--dark);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .view-all {
            color: var(--primary);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .view-all:hover {
            text-decoration: underline;
        }

        .transactions-table {
            width: 100%;
            border-collapse: collapse;
        }

        .transactions-table th {
            text-align: left;
            padding: 15px;
            border-bottom: 2px solid #eee;
            color: #666;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .transactions-table td {
            padding: 15px;
            border-bottom: 1px solid #f5f5f5;
        }

        .transaction-type {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .type-deposit {
            background: rgba(81, 207, 102, 0.1);
            color: var(--success);
        }

        .type-withdrawal {
            background: rgba(255, 107, 107, 0.1);
            color: var(--danger);
        }

        .transaction-status {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-approved {
            background: rgba(81, 207, 102, 0.1);
            color: var(--success);
        }

        .status-pending {
            background: rgba(255, 212, 59, 0.1);
            color: var(--warning);
        }

        .status-rejected {
            background: rgba(255, 107, 107, 0.1);
            color: var(--danger);
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .user-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                height: auto;
            }
            
            .nav-menu {
                display: flex;
                overflow-x: auto;
                padding: 0;
            }
            
            .nav-item {
                white-space: nowrap;
                border-left: none;
                border-bottom: 4px solid transparent;
            }
            
            .nav-item:hover, .nav-item.active {
                border-left-color: transparent;
                border-bottom-color: var(--warning);
            }
        }

        @media (max-width: 768px) {
            .balance-cards, .stats-cards {
                grid-template-columns: 1fr;
            }
            
            .main-content {
                padding: 20px;
            }
            
            .transactions-table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <div class="user-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo-area">
                <div class="logo">Moiz Bank</div>
            </div>
            
            <div class="user-info">
                <div class="user-name"><?php echo htmlspecialchars($user_name); ?></div>
                <div class="account-no">Account: <?php echo htmlspecialchars($account_no); ?></div>
            </div>
            
            <div class="nav-menu">
                <a href="dashboard.php" class="nav-item active">
                    <span class="nav-icon">📊</span>
                    Dashboard
                </a>
                <a href="deposit.php" class="nav-item">
                    <span class="nav-icon">💰</span>
                    Deposit
                </a>
                <a href="withdrawal.php" class="nav-item">
                    <span class="nav-icon">💳</span>
                    Withdrawal
                </a>
                <a href="history.php" class="nav-item">
                    <span class="nav-icon">📜</span>
                    Transaction History
                </a>
                <a href="announcements.php" class="nav-item">
                    <span class="nav-icon">📢</span>
                    Announcements
                </a>
                <a href="apply_loan.php" class="nav-item">
                    <span class="nav-icon">💳</span>
                    Loans
                </a>
                <a href="profile.php" class="nav-item">
                    <span class="nav-icon">👤</span>
                    Profile
                </a>
                <a href="logout.php" class="nav-item">
                    <span class="nav-icon">🚪</span> Logout
                    Logout
                </a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1 class="page-title">Dashboard</h1>
                <a href="logout.php" class="logout-btn">🚪 Logout</a>
            </div>
            
            <!-- Balance Cards -->
            <div class="balance-cards">
                <div class="balance-card">
                    <div class="balance-label">Main Account Balance</div>
                    <div class="balance-amount">Rs. <?php echo number_format($user['main_balance'] ?? 0, 2); ?></div>
                    <div class="balance-subtext">Available for transactions</div>
                </div>
                
                <div class="balance-card">
                    <div class="balance-label">Saving Account Balance</div>
                    <div class="balance-amount">Rs. <?php echo number_format($user['saving_balance'] ?? 0, 2); ?></div>
                    <div class="balance-subtext">Earning interest</div>
                </div>
                
                <div class="balance-card">
                    <div class="balance-label">Total Balance</div>
                    <div class="balance-amount">Rs. <?php echo number_format(($user['main_balance'] ?? 0) + ($user['saving_balance'] ?? 0), 2); ?></div>
                    <div class="balance-subtext">Combined balance</div>
                </div>
            </div>
            
            <!-- Stats Cards -->
            <div class="stats-cards">
                <div class="stat-card">
                    <div class="stat-icon total">📈</div>
                    <div class="stat-info">
                        <h3><?php echo $total_transactions; ?></h3>
                        <p>Total Transactions</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon pending">⏳</div>
                    <div class="stat-info">
                        <h3><?php echo $pending_transactions; ?></h3>
                        <p>Pending Requests</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon total">💳</div>
                    <div class="stat-info">
                        <h3><?php echo $active_loans; ?></h3>
                        <p>Active Loans</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon pending">⚠️</div>
                    <div class="stat-info">
                        <h3>Rs. <?php echo number_format($total_outstanding, 2); ?></h3>
                        <p>Outstanding Amount</p>
                    </div>
                </div>

                <?php if($overdue_count > 0): ?>
                    <div class="stat-card">
                        <div class="stat-icon pending">🚨</div>
                        <div class="stat-info">
                            <h3><?php echo $overdue_count; ?></h3>
                            <p>Overdue Payments</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Recent Transactions -->
            <div class="recent-transactions">
                <div class="section-title">
                    <span>Recent Transactions</span>
                    <a href="history.php" class="view-all">View All →</a>
                </div>
                
                <table class="transactions-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Account</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if($recent_stmt !== false) {
                            while($transaction = sqlsrv_fetch_array($recent_stmt, SQLSRV_FETCH_ASSOC)) {
                                $type_class = ($transaction['type'] == 'deposit') ? 'type-deposit' : 'type-withdrawal';
                                $status_class = 'status-' . $transaction['status'];
                                $account_type = ucfirst($transaction['account_type']);
                                $amount = number_format($transaction['amount'], 2);
                                $date = $transaction['created_at']->format('Y-m-d H:i:s');
                                $remarks = htmlspecialchars($transaction['remarks'] ?? 'N/A');
                        ?>
                        <tr>
                            <td><?php echo $date; ?></td>
                            <td><span class="transaction-type <?php echo $type_class; ?>"><?php echo ucfirst($transaction['type']); ?></span></td>
                            <td><?php echo $account_type; ?></td>
                            <td><strong>Rs. <?php echo $amount; ?></strong></td>
                            <td><span class="transaction-status <?php echo $status_class; ?>"><?php echo ucfirst($transaction['status']); ?></span></td>
                            <td><?php echo $remarks; ?></td>
                        </tr>
                        <?php
                            }
                        } else {
                            echo "<tr><td colspan='6' style='text-align: center; padding: 30px; color: #666;'>No transactions found.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>