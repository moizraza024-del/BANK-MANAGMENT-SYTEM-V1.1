<?php
session_start();
ob_start();
include('../includes/config.php');

if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user profile data
$user_sql = "SELECT * FROM users WHERE id='$user_id'";
$user_result = $conn->query($user_sql);
$user = $user_result->fetch_assoc();

// Pagination variables
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Get filter parameters
$type_filter = $_GET['type'] ?? '';
$status_filter = $_GET['status'] ?? '';
$account_filter = $_GET['account'] ?? '';

// Build WHERE clause
$where_conditions = ["user_id = '$user_id'"];
if($type_filter) $where_conditions[] = "type = '$type_filter'";
if($status_filter) $where_conditions[] = "status = '$status_filter'";
if($account_filter) $where_conditions[] = "account_type = '$account_filter'";
$where_clause = implode(' AND ', $where_conditions);

// Get total transactions count
$count_sql = "SELECT COUNT(*) as total FROM transactions WHERE $where_clause";
$total_result = $conn->query($count_sql);
$total_transactions = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total_transactions / $limit);

// Get transactions with pagination
$sql = "SELECT * FROM transactions WHERE $where_clause ORDER BY created_at DESC OFFSET $offset ROWS FETCH NEXT $limit ROWS ONLY";
$result = $conn->query($sql);

// HTML CONTENT
ob_end_clean();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction History - Moiz Bank</title>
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

        /* Card Styles */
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

        /* Profile Summary */
        .profile-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .profile-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            text-align: center;
        }

        .profile-card .icon {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .profile-card .label {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 5px;
        }

        .profile-card .value {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--dark);
        }

        /* Filters and Actions */
        .filters {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-group label {
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--dark);
        }

        .filter-group select {
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
        }

        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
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
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        /* Table Styles */
        .table-container {
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .table th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 2px solid #dee2e6;
        }

        .table td {
            padding: 15px;
            border-bottom: 1px solid #dee2e6;
        }

        .table tr:hover {
            background: #f8f9fa;
        }

        .status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .status.pending { background: #fff3cd; color: #856404; }
        .status.approved { background: #d4edda; color: #155724; }
        .status.rejected { background: #f8d7da; color: #721c24; }

        .amount {
            font-weight: 600;
        }

        .amount.deposit { color: #27ae60; }
        .amount.withdrawal { color: #e74c3c; }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-top: 30px;
            gap: 10px;
        }

        .pagination a, .pagination span {
            padding: 8px 16px;
            border: 1px solid #ddd;
            border-radius: 5px;
            text-decoration: none;
            color: var(--primary);
        }

        .pagination a:hover {
            background: var(--primary);
            color: white;
        }

        .pagination .current {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: #666;
        }

        @media (max-width: 768px) {
            .user-container {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
            }
            .filters {
                grid-template-columns: 1fr;
            }
            .action-buttons {
                flex-direction: column;
            }
            .profile-summary {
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
                <a href="index.php" class="nav-item">
                    <span class="nav-icon">📊</span> Dashboard
                </a>
                <a href="deposit.php" class="nav-item">
                    <span class="nav-icon">💰</span> Deposit
                </a>
                <a href="withdrawal.php" class="nav-item">
                    <span class="nav-icon">💳</span> Withdrawal
                </a>
                <a href="history.php" class="nav-item active">
                    <span class="nav-icon">📋</span> Transaction History
                </a>
                <a href="announcements.php" class="nav-item">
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
                <h1 class="page-title">Transaction History</h1>
                <a href="logout.php" class="logout-btn">🚪 Logout</a>
            </div>

            <!-- Profile Summary -->
            <div class="profile-summary">
                <div class="profile-card">
                    <div class="icon">👤</div>
                    <div class="label">Account Holder</div>
                    <div class="value"><?php echo htmlspecialchars($user['full_name']); ?></div>
                </div>
                <div class="profile-card">
                    <div class="icon">👤</div>
                    <div class="label">Username</div>
                    <div class="value"><?php echo htmlspecialchars($user['username']); ?></div>
                </div>
                <div class="profile-card">
                    <div class="icon">💰</div>
                    <div class="label">Main Balance</div>
                    <div class="value">Rs. <?php echo number_format($user['main_balance'], 2); ?></div>
                </div>
                <div class="profile-card">
                    <div class="icon">🏦</div>
                    <div class="label">Saving Balance</div>
                    <div class="value">Rs. <?php echo number_format($user['saving_balance'], 2); ?></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Transaction History (<?php echo $total_transactions; ?> transactions)</h2>
                </div>
                <div class="card-body" style="padding: 25px;">
                    <!-- Filters -->
                    <form method="GET" action="">
                        <div class="filters">
                            <div class="filter-group">
                                <label>Transaction Type</label>
                                <select name="type">
                                    <option value="">All Types</option>
                                    <option value="deposit" <?php echo $type_filter == 'deposit' ? 'selected' : ''; ?>>Deposit</option>
                                    <option value="withdrawal" <?php echo $type_filter == 'withdrawal' ? 'selected' : ''; ?>>Withdrawal</option>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label>Status</label>
                                <select name="status">
                                    <option value="">All Status</option>
                                    <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>Approved</option>
                                    <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label>Account Type</label>
                                <select name="account">
                                    <option value="">All Accounts</option>
                                    <option value="main" <?php echo $account_filter == 'main' ? 'selected' : ''; ?>>Main Account</option>
                                    <option value="saving" <?php echo $account_filter == 'saving' ? 'selected' : ''; ?>>Saving Account</option>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label>&nbsp;</label>
                                <button type="submit" class="btn btn-primary">🔍 Apply Filters</button>
                            </div>
                        </div>
                    </form>

                    <!-- Action Buttons -->
                    <div class="action-buttons">
                        <form method="POST" action="download_history.php" target="_blank" style="display: inline;">
                            <input type="hidden" name="type" value="<?php echo htmlspecialchars($type_filter); ?>">
                            <input type="hidden" name="status" value="<?php echo htmlspecialchars($status_filter); ?>">
                            <input type="hidden" name="account" value="<?php echo htmlspecialchars($account_filter); ?>">
                            <a href="download_history.php?type=<?php echo urlencode($type_filter); ?>&status=<?php echo urlencode($status_filter); ?>&account=<?php echo urlencode($account_filter); ?>" 
   target="_blank" 
   class="btn btn-success">📄 Download PDF Report</a>
                        </form>
                        <a href="history.php" class="btn btn-primary">🔄 Reset Filters</a>
                    </div>

                    <!-- Transactions Table -->
                    <div class="table-container">
                        <?php if($result->num_rows > 0): ?>
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Date & Time</th>
                                        <th>Type</th>
                                        <th>Account</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Remarks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($transaction = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('M j, Y g:i A', strtotime($transaction['created_at'])); ?></td>
                                        <td>
                                            <span style="color: <?php echo $transaction['type'] == 'deposit' ? '#27ae60' : '#e74c3c'; ?>">
                                                <?php echo ucfirst($transaction['type']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo ucfirst($transaction['account_type']); ?></td>
                                        <td class="amount <?php echo $transaction['type']; ?>">
                                            Rs. <?php echo number_format($transaction['amount'], 2); ?>
                                        </td>
                                        <td>
                                            <span class="status <?php echo $transaction['status']; ?>">
                                                <?php echo ucfirst($transaction['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $transaction['remarks'] ?: 'N/A'; ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div class="no-data">
                                <h3>No transactions found</h3>
                                <p>No transactions match your current filters.</p>
                                <a href="history.php" class="btn btn-primary">Show All Transactions</a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if($page > 1): ?>
                            <a href="?page=1<?php echo $type_filter ? '&type=' . $type_filter : ''; ?><?php echo $status_filter ? '&status=' . $status_filter : ''; ?><?php echo $account_filter ? '&account=' . $account_filter : ''; ?>">First</a>
                            <a href="?page=<?php echo $page - 1; ?><?php echo $type_filter ? '&type=' . $type_filter : ''; ?><?php echo $status_filter ? '&status=' . $status_filter : ''; ?><?php echo $account_filter ? '&account=' . $account_filter : ''; ?>">Prev</a>
                        <?php endif; ?>

                        <?php for($i = max(1, $page - 2); $i <= min($page + 2, $total_pages); $i++): ?>
                            <a href="?page=<?php echo $i; ?><?php echo $type_filter ? '&type=' . $type_filter : ''; ?><?php echo $status_filter ? '&status=' . $status_filter : ''; ?><?php echo $account_filter ? '&account=' . $account_filter : ''; ?>" 
                               class="<?php echo $i == $page ? 'current' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>

                        <?php if($page < $total_pages): ?>
                            <a href="?page=<?php echo $page + 1; ?><?php echo $type_filter ? '&type=' . $type_filter : ''; ?><?php echo $status_filter ? '&status=' . $status_filter : ''; ?><?php echo $account_filter ? '&account=' . $account_filter : ''; ?>">Next</a>
                            <a href="?page=<?php echo $total_pages; ?><?php echo $type_filter ? '&type=' . $type_filter : ''; ?><?php echo $status_filter ? '&status=' . $status_filter : ''; ?><?php echo $account_filter ? '&account=' . $account_filter : ''; ?>">Last</a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Auto-submit form when filters change
        document.querySelectorAll('select[name="type"], select[name="status"], select[name="account"]').forEach(select => {
            select.addEventListener('change', function() {
                this.form.submit();
            });
        });

        // Add loading animation to download
        document.querySelector('button[name="download_pdf"]')?.addEventListener('click', function() {
            this.innerHTML = '⏳ Generating PDF...';
            this.disabled = true;
            setTimeout(() => {
                this.innerHTML = '📄 Download PDF Report';
                this.disabled = false;
            }, 3000);
        });
    </script>
</body>
</html>