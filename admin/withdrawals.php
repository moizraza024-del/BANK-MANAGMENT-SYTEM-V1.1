<?php
include('../includes/config.php');

// Check if admin is logged in
if(!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Approve/Reject withdrawal functionality
if(isset($_POST['action'])) {
    $transaction_id = $conn->real_escape_string($_POST['transaction_id']);
    $action = $conn->real_escape_string($_POST['action']);
    $remarks = $conn->real_escape_string($_POST['remarks']);
    
    if($action == 'approve') {
        // Get transaction details
        $transaction_sql = "SELECT t.*, u.main_balance, u.saving_balance 
                           FROM transactions t 
                           JOIN users u ON t.user_id = u.id 
                           WHERE t.id='$transaction_id'";
        $transaction_result = $conn->query($transaction_sql);
        $transaction = $transaction_result->fetch_assoc();
        
        // Check if user has sufficient balance
        if($transaction['account_type'] == 'main') {
            // Main account withdrawal: main balance se deduct
            if($transaction['main_balance'] >= $transaction['amount']) {
                $new_main_balance = $transaction['main_balance'] - $transaction['amount'];
                $update_sql = "UPDATE users SET main_balance='$new_main_balance' WHERE id='{$transaction['user_id']}'";
            } else {
                $error = "Insufficient balance in main account!";
            }
        } else {
            // Saving account withdrawal: saving se deduct, main me add
            if($transaction['saving_balance'] >= $transaction['amount']) {
                $new_saving_balance = $transaction['saving_balance'] - $transaction['amount'];
                $new_main_balance = $transaction['main_balance'] + $transaction['amount'];
                $update_sql = "UPDATE users SET saving_balance='$new_saving_balance', main_balance='$new_main_balance' WHERE id='{$transaction['user_id']}'";
            } else {
                $error = "Insufficient balance in saving account!";
            }
        }
        
        if(!isset($error) && $conn->query($update_sql)) {
            // Update transaction status
            $update_transaction = "UPDATE transactions SET status='approved', approved_by='{$_SESSION['admin_id']}', remarks='$remarks' WHERE id='$transaction_id'";
            if($conn->query($update_transaction)) {
                $success = "Withdrawal approved successfully!";
            } else {
                $error = "Error updating transaction: " . $conn->error;
            }
        } else {
            if(!isset($error)) {
                $error = "Error updating balance: " . $conn->error;
            }
        }
    } else if($action == 'reject') {
        $update_sql = "UPDATE transactions SET status='rejected', approved_by='{$_SESSION['admin_id']}', remarks='$remarks' WHERE id='$transaction_id'";
        if($conn->query($update_sql)) {
            $success = "Withdrawal rejected successfully!";
        } else {
            $error = "Error rejecting withdrawal: " . $conn->error;
        }
    }
}

// Get pending withdrawal requests
$withdrawals = $conn->query("SELECT t.*, u.full_name, u.account_no, u.main_balance, u.saving_balance 
                            FROM transactions t 
                            JOIN users u ON t.user_id = u.id 
                            WHERE t.type='withdrawal' AND t.status='pending' 
                            ORDER BY t.created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Withdrawal Requests - Moiz Bank</title>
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
            padding: 8px 15px;
            font-size: 0.9rem;
        }

        .btn-danger {
            background: var(--danger);
            color: white;
            padding: 8px 15px;
            font-size: 0.9rem;
        }

        .btn-warning {
            background: var(--warning);
            color: #333;
            padding: 8px 15px;
            font-size: 0.9rem;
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

        .withdrawal-item {
            padding: 25px;
            border-bottom: 1px solid #f0f0f0;
        }

        .withdrawal-item:last-child {
            border-bottom: none;
        }

        .user-info {
            margin-bottom: 15px;
        }

        .user-name {
            font-weight: 600;
            font-size: 1.1rem;
            color: var(--dark);
        }

        .account-info {
            color: #666;
            margin: 5px 0;
        }

        .withdrawal-amount {
            font-size: 1.3rem;
            font-weight: 700;
            color: #e74c3c;
            margin: 10px 0;
        }

        .balance-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
        }

        .balance-warning {
            background: #fff3cd;
            color: #856404;
            border-left: 4px solid #ffc107;
        }

        .bank-details {
            background: #e3f2fd;
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
            border-left: 4px solid #2196f3;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            width: 90%;
            max-width: 500px;
        }

        .modal-title {
            font-size: 1.3rem;
            margin-bottom: 20px;
            color: var(--dark);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .form-control {
            width: 100%;
            padding: 10px;
            border: 2px solid #e1e1e1;
            border-radius: 5px;
            font-size: 14px;
        }

        .modal-buttons {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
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

        .transaction-type {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .type-saving {
            background: #e8f5e8;
            color: #2e7d32;
        }
        
        .type-main {
            background: #e3f2fd;
            color: #1565c0;
        }

        @media (max-width: 768px) {
            .admin-container {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
            }
            .action-buttons {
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
                <a href="withdrawals.php" class="nav-item active">
                    <span class="nav-icon">💳</span> Withdrawal Requests
                </a>
                <a href="transactions.php" class="nav-item">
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
                <h1 class="page-title">Withdrawal Requests</h1>
                <a href="dashboard.php" class="btn btn-primary">← Back to Dashboard</a>
            </div>

            <?php if(isset($success)): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>

            <?php if(isset($error)): ?>
                <div class="alert alert-error">❌ <?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Pending Withdrawal Requests (<?php echo $withdrawals->num_rows; ?>)</h2>
                </div>
                <div class="card-body">
                    <?php if($withdrawals->num_rows > 0): ?>
                        <?php while($withdrawal = $withdrawals->fetch_assoc()): 
                            $current_balance = $withdrawal['account_type'] == 'main' ? $withdrawal['main_balance'] : $withdrawal['saving_balance'];
                            $sufficient_balance = $current_balance >= $withdrawal['amount'];
                        ?>
                        <div class="withdrawal-item">
                            <div class="user-info">
                                <div class="user-name"><?php echo $withdrawal['full_name']; ?></div>
                                <div class="account-info">
                                    Account: <strong><?php echo $withdrawal['account_no']; ?></strong> | 
                                    Type: <span class="transaction-type <?php echo $withdrawal['account_type'] == 'saving' ? 'type-saving' : 'type-main'; ?>">
                                        <?php echo ucfirst($withdrawal['account_type']); ?> Account
                                    </span>
                                </div>
                                <div class="withdrawal-amount">Rs. <?php echo number_format($withdrawal['amount'], 2); ?></div>
                                
                                <div class="balance-info <?php echo !$sufficient_balance ? 'balance-warning' : ''; ?>">
                                    <strong>Current Balances:</strong><br>
                                    Main: Rs. <?php echo number_format($withdrawal['main_balance'], 2); ?> | 
                                    Saving: Rs. <?php echo number_format($withdrawal['saving_balance'], 2); ?>
                                    <?php if(!$sufficient_balance): ?>
                                        <br><strong style="color: #e74c3c;">⚠️ Insufficient Balance in <?php echo $withdrawal['account_type']; ?> account!</strong>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if($withdrawal['account_type'] == 'main' && (!empty($withdrawal['bank_name']) || !empty($withdrawal['account_number']))): ?>
                                <div class="bank-details">
                                    <strong>Bank Transfer Details:</strong><br>
                                    Bank: <?php echo $withdrawal['bank_name'] ?? 'N/A'; ?><br>
                                    Account: <?php echo $withdrawal['account_number'] ?? 'N/A'; ?><br>
                                    Holder: <?php echo $withdrawal['account_holder'] ?? 'N/A'; ?>
                                </div>
                                <?php endif; ?>
                                
                                <?php if(!empty($withdrawal['remarks'])): ?>
                                <div style="background: #f8f9fa; padding: 10px; border-radius: 5px; margin: 10px 0;">
                                    <strong>Remarks:</strong> <?php echo $withdrawal['remarks']; ?>
                                </div>
                                <?php endif; ?>
                                
                                <div style="color: #666; font-size: 0.9rem;">
                                    <strong>Request Date:</strong> <?php echo date('M j, Y g:i A', strtotime($withdrawal['created_at'])); ?>
                                </div>
                            </div>
                            
                            <div class="action-buttons">
                                <?php if($sufficient_balance): ?>
                                    <button class="btn btn-success" onclick="openModal('approve', <?php echo $withdrawal['id']; ?>, '<?php echo $withdrawal['account_type']; ?>')">
                                        ✅ Approve
                                    </button>
                                <?php else: ?>
                                    <button class="btn btn-warning" onclick="alert('Cannot approve - Insufficient balance in <?php echo $withdrawal['account_type']; ?> account!')">
                                        ⚠️ Insufficient Balance
                                    </button>
                                <?php endif; ?>
                                <button class="btn btn-danger" onclick="openModal('reject', <?php echo $withdrawal['id']; ?>, '<?php echo $withdrawal['account_type']; ?>')">
                                    ❌ Reject
                                </button>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="no-data">
                            <h3>No pending withdrawal requests</h3>
                            <p>All withdrawal requests have been processed</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Action Modal -->
    <div id="actionModal" class="modal">
        <div class="modal-content">
            <h3 class="modal-title" id="modalTitle">Approve Withdrawal</h3>
            <form method="POST" id="actionForm">
                <input type="hidden" name="transaction_id" id="transactionId">
                <input type="hidden" name="action" id="actionType">
                
                <div class="form-group">
                    <label class="form-label" id="actionDescription">Approve this withdrawal request?</label>
                    <textarea name="remarks" class="form-control" rows="3" placeholder="Add remarks (optional)..."></textarea>
                </div>
                
                <div class="modal-buttons">
                    <button type="button" class="btn" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn" id="submitBtn">Confirm</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal(action, transactionId, accountType) {
            const modal = document.getElementById('actionModal');
            const modalTitle = document.getElementById('modalTitle');
            const actionDescription = document.getElementById('actionDescription');
            const actionType = document.getElementById('actionType');
            const transactionIdInput = document.getElementById('transactionId');
            const submitBtn = document.getElementById('submitBtn');
            
            if(action === 'approve') {
                modalTitle.textContent = 'Approve Withdrawal';
                if(accountType === 'saving') {
                    actionDescription.textContent = 'Approve this saving account withdrawal? Amount will be transferred to main account.';
                } else {
                    actionDescription.textContent = 'Approve this main account withdrawal? Amount will be deducted from main balance.';
                }
                submitBtn.textContent = 'Approve';
                submitBtn.className = 'btn btn-success';
            } else {
                modalTitle.textContent = 'Reject Withdrawal';
                actionDescription.textContent = 'Reject this withdrawal request?';
                submitBtn.textContent = 'Reject';
                submitBtn.className = 'btn btn-danger';
            }
            
            actionType.value = action;
            transactionIdInput.value = transactionId;
            modal.style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('actionModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.addEventListener('click', function(event) {
            const modal = document.getElementById('actionModal');
            if(event.target === modal) {
                closeModal();
            }
        });
    </script>
</body>
</html>