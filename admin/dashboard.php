<?php
include('../includes/config.php');

// Check if admin is logged in
if(!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Get statistics
$total_users = $conn->query("SELECT COUNT(*) as total FROM users WHERE is_active=1")->fetch_assoc()['total'];
$total_deposits = $conn->query("SELECT SUM(amount) as total FROM transactions WHERE type='deposit' AND status='approved'")->fetch_assoc()['total'];
$total_withdrawals = $conn->query("SELECT SUM(amount) as total FROM transactions WHERE type='withdrawal' AND status='approved'")->fetch_assoc()['total'];
$pending_requests = $conn->query("SELECT COUNT(*) as total FROM transactions WHERE status='pending'")->fetch_assoc()['total'];

// Get loan statistics
$total_loans = $conn->query("SELECT COUNT(*) as total FROM loans")->fetch_assoc()['total'];
$active_loans = $conn->query("SELECT COUNT(*) as total FROM loans WHERE status = 'active'")->fetch_assoc()['total'];
$pending_loans = $conn->query("SELECT COUNT(*) as total FROM loans WHERE status = 'pending'")->fetch_assoc()['total'];
$overdue_payments = $conn->query("SELECT COUNT(*) as total FROM loan_repayments WHERE status = 'overdue'")->fetch_assoc()['total'];
$total_loan_amount = $conn->query("SELECT SUM(amount) as total FROM loans WHERE status IN ('active', 'approved')")->fetch_assoc()['total'];
$suspended_users = $conn->query("SELECT COUNT(*) as total FROM loan_suspensions WHERE is_active = 1")->fetch_assoc()['total'];

// Get recent transactions
$recent_transactions = $conn->query("SELECT TOP 5 t.*, u.full_name, u.account_no
                                   FROM transactions t
                                   JOIN users u ON t.user_id = u.id
                                   ORDER BY t.created_at DESC");

// Get total balances
$total_balance = $conn->query("SELECT SUM(main_balance + saving_balance) as total FROM users WHERE is_active=1")->fetch_assoc()['total'];
$main_balance = $conn->query("SELECT SUM(main_balance) as total FROM users WHERE is_active=1")->fetch_assoc()['total'];
$saving_balance = $conn->query("SELECT SUM(saving_balance) as total FROM users WHERE is_active=1")->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Moiz Bank</title>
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

        /* Sidebar Styles */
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

        .admin-info {
            padding: 20px 25px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .admin-name {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .admin-role {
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

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            border-left: 5px solid var(--primary);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card.users { border-left-color: var(--success); }
        .stat-card.deposits { border-left-color: var(--primary); }
        .stat-card.withdrawals { border-left-color: var(--warning); }
        .stat-card.pending { border-left-color: var(--danger); }

        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }

        .stat-value {
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 5px;
            color: var(--dark);
        }

        .stat-label {
            color: #666;
            font-weight: 500;
        }

        .currency {
            font-size: 1.5rem;
            color: #27ae60;
            font-weight: bold;
        }

        /* Recent Transactions */
        .card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 30px;
            overflow: hidden;
        }

        .card-header {
            padding: 20px 25px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--dark);
        }

        .view-all {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th {
            background: #f8f9fa;
            padding: 15px 20px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 1px solid #eee;
        }

        .table td {
            padding: 15px 20px;
            border-bottom: 1px solid #f0f0f0;
        }

        .status {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .status.approved { background: #d4edda; color: #155724; }
        .status.pending { background: #fff3cd; color: #856404; }
        .status.rejected { background: #f8d7da; color: #721c24; }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .action-btn {
            background: white;
            padding: 25px;
            border-radius: 15px;
            text-decoration: none;
            color: var(--dark);
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .action-btn:hover {
            border-color: var(--primary);
            transform: translateY(-3px);
        }

        .action-icon {
            font-size: 2.5rem;
            margin-bottom: 10px;
            display: block;
        }

        .balance-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .balance-card {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            text-align: center;
        }

        .balance-amount {
            font-size: 1.8rem;
            font-weight: bold;
            color: #27ae60;
            margin: 10px 0;
        }

        @media (max-width: 768px) {
            .admin-container {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
            }
            .stats-grid {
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
                <a href="dashboard.php" class="nav-item active">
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
                <a href="loan_types.php" class="nav-item">
                    <span class="nav-icon">📋</span> Loan Types
                </a>
                <a href="loans.php" class="nav-item">
                    <span class="nav-icon">💳</span> Loan Applications
                </a>
                <a href="loan_repayments.php" class="nav-item">
                    <span class="nav-icon">📊</span> Repayments
                </a>
                <a href="suspended_accounts.php" class="nav-item">
                    <span class="nav-icon">🚫</span> Suspended Accounts
                </a>
                <a href="announcements.php" class="nav-item">
                    <span class="nav-icon">📢</span> Announcements
                </a>
                <a href="bank_settings.php" class="nav-item">
                    <span class="nav-icon">🏦</span> Bank Settings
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
                <h1 class="page-title">Admin Dashboard</h1>
                <a href="logout.php" class="logout-btn">🚪 Logout</a>
            </div>

            <!-- Balance Summary -->
            <div class="balance-summary">
                <div class="balance-card">
                    <div>Total Bank Balance</div>
                    <div class="balance-amount">Rs. <?php echo number_format($total_balance ?? 0, 2); ?></div>
                    <div>All Users Combined</div>
                </div>
                <div class="balance-card">
                    <div>Main Account Balance</div>
                    <div class="balance-amount">Rs. <?php echo number_format($main_balance ?? 0, 2); ?></div>
                    <div>Across All Users</div>
                </div>
                <div class="balance-card">
                    <div>Saving Account Balance</div>
                    <div class="balance-amount">Rs. <?php echo number_format($saving_balance ?? 0, 2); ?></div>
                    <div>Across All Users</div>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card users">
                    <div class="stat-icon">👥</div>
                    <div class="stat-value"><?php echo $total_users; ?></div>
                    <div class="stat-label">Total Active Users</div>
                </div>
                
                <div class="stat-card deposits">
                    <div class="stat-icon">💰</div>
                    <div class="stat-value"><span class="currency">Rs.</span> <?php echo number_format($total_deposits ?? 0, 2); ?></div>
                    <div class="stat-label">Total Deposits</div>
                </div>
                
                <div class="stat-card withdrawals">
                    <div class="stat-icon">💳</div>
                    <div class="stat-value"><span class="currency">Rs.</span> <?php echo number_format($total_withdrawals ?? 0, 2); ?></div>
                    <div class="stat-label">Total Withdrawals</div>
                </div>
                
                <div class="stat-card pending">
                    <div class="stat-icon">⏳</div>
                    <div class="stat-value"><?php echo $pending_requests; ?></div>
                    <div class="stat-label">Pending Requests</div>
                </div>

                <div class="stat-card" style="border-left-color: #667eea;">
                    <div class="stat-icon">💳</div>
                    <div class="stat-value"><?php echo $total_loans; ?></div>
                    <div class="stat-label">Total Loans</div>
                </div>

                <div class="stat-card" style="border-left-color: #51cf66;">
                    <div class="stat-icon">✓</div>
                    <div class="stat-value"><?php echo $active_loans; ?></div>
                    <div class="stat-label">Active Loans</div>
                </div>

                <div class="stat-card" style="border-left-color: #ffd43b;">
                    <div class="stat-icon">⏳</div>
                    <div class="stat-value"><?php echo $pending_loans; ?></div>
                    <div class="stat-label">Pending Loans</div>
                </div>

                <div class="stat-card" style="border-left-color: #ff6b6b;">
                    <div class="stat-icon">⚠️</div>
                    <div class="stat-value"><?php echo $overdue_payments; ?></div>
                    <div class="stat-label">Overdue Payments</div>
                </div>

                <div class="stat-card" style="border-left-color: #4ecdc4;">
                    <div class="stat-icon">💸</div>
                    <div class="stat-value"><span class="currency">Rs.</span> <?php echo number_format($total_loan_amount ?? 0, 2); ?></div>
                    <div class="stat-label">Total Loan Amount</div>
                </div>

                <div class="stat-card" style="border-left-color: #ff6b6b;">
                    <div class="stat-icon">🚫</div>
                    <div class="stat-value"><?php echo $suspended_users; ?></div>
                    <div class="stat-label">Suspended Users</div>
                </div>
            </div>

            <!-- Recent Transactions -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Recent Transactions</h2>
                    <a href="transactions.php" class="view-all">View All →</a>
                </div>
                <div class="card-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Account No</th>
                                <th>Type</th>
                                <th>Amount (Rs.)</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($transaction = $recent_transactions->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $transaction['full_name']; ?></td>
                                <td><?php echo $transaction['account_no']; ?></td>
                                <td><?php echo ucfirst($transaction['type']); ?> (<?php echo $transaction['account_type']; ?>)</td>
                                <td><strong>Rs. <?php echo number_format($transaction['amount'], 2); ?></strong></td>
                                <td><span class="status <?php echo $transaction['status']; ?>"><?php echo ucfirst($transaction['status']); ?></span></td>
                                <td><?php echo date('M j, Y g:i A', strtotime($transaction['created_at'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Quick Actions</h2>
                </div>
                <div class="card-body">
                    <div class="quick-actions">
                        <a href="create_user.php" class="action-btn">
                            <span class="action-icon">👥</span>
                            Create New User
                        </a>
                        <a href="deposits.php" class="action-btn">
                            <span class="action-icon">💰</span>
                            Manage Deposits
                        </a>
                        <a href="withdrawals.php" class="action-btn">
                            <span class="action-icon">💳</span>
                            Manage Withdrawals
                        </a>
                        <a href="loans.php" class="action-btn">
                            <span class="action-icon">📋</span>
                            Loan Applications
                        </a>
                        <a href="loan_repayments.php" class="action-btn">
                            <span class="action-icon">📊</span>
                            Manage Repayments
                        </a>
                        <a href="suspended_accounts.php" class="action-btn">
                            <span class="action-icon">🚫</span>
                            Suspended Users
                        </a>
                        <a href="announcements.php" class="action-btn">
                            <span class="action-icon">📢</span>
                            Post Announcement
                        </a>
                        <a href="loan_types.php" class="action-btn">
                            <span class="action-icon">📋</span>
                            Loan Types
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Add loading animation to cards
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.stat-card, .action-btn, .balance-card');
            cards.forEach((card, index) => {
                card.style.animation = `fadeInUp 0.6s ease ${index * 0.1}s both`;
            });
        });

        // Add CSS animation
        const style = document.createElement('style');
        style.textContent = `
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
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>