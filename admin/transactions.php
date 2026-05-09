<?php
include('../includes/config.php');

// Check if admin is logged in
if(!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Delete transaction functionality
if(isset($_GET['delete_id'])) {
    $transaction_id = $conn->real_escape_string($_GET['delete_id']);
    
    $delete_sql = "DELETE FROM transactions WHERE id='$transaction_id'";
    if($conn->query($delete_sql)) {
        $success = "Transaction deleted successfully!";
    } else {
        $error = "Error deleting transaction: " . $conn->error;
    }
}

// Filter functionality
$filter_type = isset($_GET['type']) ? $_GET['type'] : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$filter_account = isset($_GET['account']) ? $_GET['account'] : '';

$where_conditions = [];
$query_params = [];

if($filter_type) {
    $where_conditions[] = "t.type='$filter_type'";
}
if($filter_status) {
    $where_conditions[] = "t.status='$filter_status'";
}
if($filter_account) {
    $where_conditions[] = "t.account_type='$filter_account'";
}

$where_clause = '';
if(!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

// Get all transactions with filters
$transactions = $conn->query("SELECT t.*, u.full_name, u.account_no, a.username as admin_name 
                             FROM transactions t 
                             JOIN users u ON t.user_id = u.id 
                             LEFT JOIN admins a ON t.approved_by = a.id 
                             $where_clause 
                             ORDER BY t.created_at DESC");

// Get statistics for filters
$total_transactions = $conn->query("SELECT COUNT(*) as total FROM transactions")->fetch_assoc()['total'];
$total_deposits = $conn->query("SELECT COUNT(*) as total FROM transactions WHERE type='deposit'")->fetch_assoc()['total'];
$total_withdrawals = $conn->query("SELECT COUNT(*) as total FROM transactions WHERE type='withdrawal'")->fetch_assoc()['total'];
$pending_count = $conn->query("SELECT COUNT(*) as total FROM transactions WHERE status='pending'")->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Transactions - Moiz Bank</title>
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
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-danger {
            background: var(--danger);
            color: white;
            padding: 5px 12px;
            font-size: 0.9rem;
        }

        .btn-small {
            padding: 5px 10px;
            font-size: 0.8rem;
            margin: 2px;
        }

        /* Filter Styles */
        .filter-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .filter-form {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-label {
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--dark);
            font-size: 0.9rem;
        }

        .filter-select {
            padding: 8px 12px;
            border: 2px solid #e1e1e1;
            border-radius: 5px;
            font-size: 14px;
        }

        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: white;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .stat-number {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary);
        }

        .stat-label {
            font-size: 0.9rem;
            color: #666;
        }

        /* Table Styles */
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

        .table-container {
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        .table th {
            background: #f8f9fa;
            padding: 15px 12px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 1px solid #eee;
            font-size: 0.9rem;
        }

        .table td {
            padding: 12px;
            border-bottom: 1px solid #f0f0f0;
            font-size: 0.9rem;
        }

        .table tr:hover {
            background: #f8f9fa;
        }

        .status {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-pending { background: #fff3cd; color: #856404; }
        .status-approved { background: #d4edda; color: #155724; }
        .status-rejected { background: #f8d7da; color: #721c24; }

        .amount {
            font-weight: 600;
        }

        .amount-deposit { color: #27ae60; }
        .amount-withdrawal { color: #e74c3c; }

        .currency {
            font-weight: 600;
            color: #27ae60;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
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
            .filter-form {
                flex-direction: column;
                align-items: stretch;
            }
            .stats-cards {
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
                <a href="transactions.php" class="nav-item active">
                    <span class="nav-icon">📋</span> All Transactions
                </a>
                <a href="announcements.php" class="nav-item">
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
                <h1 class="page-title">All Transactions</h1>
                <a href="dashboard.php" class="btn btn-primary">← Back to Dashboard</a>
            </div>

            <?php if(isset($success)): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>

            <?php if(isset($error)): ?>
                <div class="alert alert-error">❌ <?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="stats-cards">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_transactions; ?></div>
                    <div class="stat-label">Total Transactions</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_deposits; ?></div>
                    <div class="stat-label">Total Deposits</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_withdrawals; ?></div>
                    <div class="stat-label">Total Withdrawals</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $pending_count; ?></div>
                    <div class="stat-label">Pending Requests</div>
                </div>
            </div>

            <!-- Filter Section -->
            <div class="filter-section">
                <form method="GET" class="filter-form">
                    <div class="filter-group">
                        <label class="filter-label">Transaction Type</label>
                        <select name="type" class="filter-select" onchange="this.form.submit()">
                            <option value="">All Types</option>
                            <option value="deposit" <?php echo $filter_type == 'deposit' ? 'selected' : ''; ?>>Deposits</option>
                            <option value="withdrawal" <?php echo $filter_type == 'withdrawal' ? 'selected' : ''; ?>>Withdrawals</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label class="filter-label">Status</label>
                        <select name="status" class="filter-select" onchange="this.form.submit()">
                            <option value="">All Status</option>
                            <option value="pending" <?php echo $filter_status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="approved" <?php echo $filter_status == 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="rejected" <?php echo $filter_status == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label class="filter-label">Account Type</label>
                        <select name="account" class="filter-select" onchange="this.form.submit()">
                            <option value="">All Accounts</option>
                            <option value="main" <?php echo $filter_account == 'main' ? 'selected' : ''; ?>>Main Account</option>
                            <option value="saving" <?php echo $filter_account == 'saving' ? 'selected' : ''; ?>>Saving Account</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label class="filter-label">&nbsp;</label>
                        <a href="transactions.php" class="btn btn-primary" style="padding: 8px 15px;">Clear Filters</a>
                    </div>
                </form>
            </div>

            <!-- Transactions Table -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <?php 
                        if($filter_type || $filter_status || $filter_account) {
                            echo "Filtered Transactions";
                        } else {
                            echo "All Transactions";
                        }
                        ?> 
                        (<?php echo $transactions->num_rows; ?>)
                    </h2>
                </div>
                <div class="card-body">
                    <?php if($transactions->num_rows > 0): ?>
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Date & Time</th>
                                        <th>User</th>
                                        <th>Account No</th>
                                        <th>Type</th>
                                        <th>Account</th>
                                        <th>Amount (Rs.)</th>
                                        <th>Status</th>
                                        <th>Approved By</th>
                                        <th>Remarks</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($transaction = $transactions->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('M j, Y g:i A', strtotime($transaction['created_at'])); ?></td>
                                        <td><?php echo $transaction['full_name']; ?></td>
                                        <td><strong><?php echo $transaction['account_no']; ?></strong></td>
                                        <td>
                                            <span class="amount amount-<?php echo $transaction['type']; ?>">
                                                <?php echo ucfirst($transaction['type']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo ucfirst($transaction['account_type']); ?></td>
                                        <td class="currency">Rs. <?php echo number_format($transaction['amount'], 2); ?></td>
                                        <td>
                                            <span class="status status-<?php echo $transaction['status']; ?>">
                                                <?php echo ucfirst($transaction['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $transaction['admin_name'] ? $transaction['admin_name'] : '-'; ?></td>
                                        <td><?php echo $transaction['remarks'] ? $transaction['remarks'] : '-'; ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="?delete_id=<?php echo $transaction['id']; ?>" class="btn btn-danger" 
                                                   onclick="return confirm('Are you sure you want to delete this transaction?')">
                                                    Delete
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="no-data">
                            <h3>No transactions found</h3>
                            <p>No transactions match your current filters</p>
                            <a href="transactions.php" class="btn btn-primary">Clear Filters</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Confirm before delete
        document.querySelectorAll('.btn-danger').forEach(btn => {
            btn.addEventListener('click', function(e) {
                if(!confirm('Are you sure you want to delete this transaction? This action cannot be undone.')) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>