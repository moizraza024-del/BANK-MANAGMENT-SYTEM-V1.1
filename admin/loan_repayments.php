<?php
include('../includes/config.php');

// Check if admin is logged in
if(!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

$success = '';
$error = '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';

// Handle mark as paid operation
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['mark_paid'])) {
        $repayment_id = $conn->real_escape_string($_POST['repayment_id']);
        $paid_amount = floatval($_POST['paid_amount']);
        
        // Get current repayment details
        $repayment = $conn->query("SELECT * FROM loan_repayments WHERE id = $repayment_id")->fetch_assoc();
        
        if($repayment) {
            if($paid_amount >= $repayment['amount']) {
                // Full payment
                $sql = "UPDATE loan_repayments SET 
                        paid_amount = $paid_amount,
                        status = 'paid',
                        paid_at = GETDATE(),
                        updated_at = GETDATE()
                        WHERE id = $repayment_id";
                        
                if($conn->query($sql)) {
                    // Update user balance
                    $loan_id = $repayment['loan_id'];
                    $loan = $conn->query("SELECT user_id FROM loans WHERE id = $loan_id")->fetch_assoc();
                    $user_id = $loan['user_id'];
                    
                    $update_balance = "UPDATE users SET main_balance = main_balance - $paid_amount WHERE id = $user_id";
                    $conn->query($update_balance);
                    
                    // Check if all payments are done
                    $unpaid_count = $conn->query("SELECT COUNT(*) as count FROM loan_repayments WHERE loan_id = $loan_id AND status != 'paid'")->fetch_assoc()['count'];
                    if($unpaid_count == 0) {
                        $conn->query("UPDATE loans SET status = 'paid', updated_at = GETDATE() WHERE id = $loan_id");
                    }
                    
                    $success = "Payment recorded successfully!";
                } else {
                    $error = "Error recording payment: " . $conn->error;
                }
            } else {
                // Partial payment
                $sql = "UPDATE loan_repayments SET 
                        paid_amount = paid_amount + $paid_amount,
                        status = 'partial',
                        updated_at = GETDATE()
                        WHERE id = $repayment_id";
                        
                if($conn->query($sql)) {
                    // Update user balance
                    $loan_id = $repayment['loan_id'];
                    $loan = $conn->query("SELECT user_id FROM loans WHERE id = $loan_id")->fetch_assoc();
                    $user_id = $loan['user_id'];
                    
                    $update_balance = "UPDATE users SET main_balance = main_balance - $paid_amount WHERE id = $user_id";
                    $conn->query($update_balance);
                    
                    $success = "Partial payment recorded successfully!";
                } else {
                    $error = "Error recording payment: " . $conn->error;
                }
            }
        }
    }
    
    // Mark as overdue
    if(isset($_POST['mark_overdue'])) {
        $repayment_id = $conn->real_escape_string($_POST['repayment_id']);
        
        $sql = "UPDATE loan_repayments SET status = 'overdue', updated_at = GETDATE() WHERE id = $repayment_id";
        
        if($conn->query($sql)) {
            // Check if user should be suspended
            $repayment = $conn->query("SELECT loan_id FROM loan_repayments WHERE id = $repayment_id")->fetch_assoc();
            $loan = $conn->query("SELECT user_id FROM loans WHERE id = " . $repayment['loan_id'])->fetch_assoc();
            $user_id = $loan['user_id'];
            
            // Check if user has multiple overdue payments
            $overdue_count = $conn->query("SELECT COUNT(*) as count FROM loan_repayments lr 
                                          JOIN loans l ON lr.loan_id = l.id 
                                          WHERE l.user_id = $user_id AND lr.status = 'overdue'")->fetch_assoc()['count'];
            
            if($overdue_count >= 2) {
                // Suspend the loan and update user account
                $suspend_sql = "INSERT INTO loan_suspensions (user_id, loan_id, reason, suspended_by, suspended_at, is_active)
                               VALUES ($user_id, " . $repayment['loan_id'] . ", 'Multiple overdue loan installments', " . $_SESSION['admin_id'] . ", GETDATE(), 1)";
                $conn->query($suspend_sql);
                
                // Update user status to suspended
                $update_user = "UPDATE users SET is_active = 0 WHERE id = $user_id";
                $conn->query($update_user);
            }
            
            $success = "Installment marked as overdue!";
        } else {
            $error = "Error marking as overdue: " . $conn->error;
        }
    }
}

// Build query based on filter
if($filter_status == 'all') {
    $repayments = $conn->query("SELECT lr.*, l.user_id, l.amount as loan_amount, l.due_date, u.full_name, u.account_no, lt.name as loan_type_name
                              FROM loan_repayments lr
                              JOIN loans l ON lr.loan_id = l.id
                              JOIN users u ON l.user_id = u.id
                              JOIN loan_types lt ON l.loan_type_id = lt.id
                              ORDER BY lr.due_date ASC");
} else {
    $repayments = $conn->query("SELECT lr.*, l.user_id, l.amount as loan_amount, l.due_date, u.full_name, u.account_no, lt.name as loan_type_name
                              FROM loan_repayments lr
                              JOIN loans l ON lr.loan_id = l.id
                              JOIN users u ON l.user_id = u.id
                              JOIN loan_types lt ON l.loan_type_id = lt.id
                              WHERE lr.status = '$filter_status'
                              ORDER BY lr.due_date ASC");
}

// Get summary statistics
$pending_count = $conn->query("SELECT COUNT(*) as count FROM loan_repayments WHERE status IN ('pending', 'partial')")->fetch_assoc()['count'];
$overdue_count = $conn->query("SELECT COUNT(*) as count FROM loan_repayments WHERE status = 'overdue'")->fetch_assoc()['count'];
$paid_count = $conn->query("SELECT COALESCE(SUM(paid_amount), 0) as total FROM loan_repayments WHERE status = 'paid'")->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Repayments - Moiz Bank</title>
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

        .filter-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 8px 16px;
            border: 2px solid var(--primary);
            background: white;
            color: var(--primary);
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
        }

        .filter-btn.active {
            background: var(--primary);
            color: white;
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

        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1200px;
        }

        .table th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 2px solid #e9ecef;
        }

        .table td {
            padding: 15px;
            border-bottom: 1px solid #e9ecef;
        }

        .table tr:hover {
            background: #f8f9fa;
        }

        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .badge-pending {
            background: #fff3cd;
            color: #856404;
        }

        .badge-paid {
            background: #d4edda;
            color: #155724;
        }

        .badge-partial {
            background: #cce5ff;
            color: #004085;
        }

        .badge-overdue {
            background: #f8d7da;
            color: #721c24;
        }

        .btn {
            padding: 8px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
            font-size: 0.9rem;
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

        .btn-info {
            background: var(--info);
            color: white;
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

        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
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
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 15px;
            }

            .header {
                flex-direction: column;
            }

            .stats {
                grid-template-columns: 1fr;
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
                <a href="loan_repayments.php" class="nav-link active">📊 Repayments</a>
            </div>
            <div class="nav-item">
                <a href="suspended_accounts.php" class="nav-link">🚫 Suspended Accounts</a>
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
            <h1>📊 Loan Repayments</h1>
        </div>

        <div class="stats">
            <div class="stat-card">
                <h3>Pending Installments</h3>
                <div class="value"><?php echo $pending_count; ?></div>
            </div>
            <div class="stat-card">
                <h3>Overdue Installments</h3>
                <div class="value" style="color: var(--danger);"><?php echo $overdue_count; ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Received</h3>
                <div class="value">Rs. <?php echo number_format($paid_count, 2); ?></div>
            </div>
        </div>

        <div class="filter-buttons" style="margin-bottom: 20px;">
            <a href="?status=all" class="filter-btn <?php echo ($filter_status == 'all') ? 'active' : ''; ?>">All</a>
            <a href="?status=pending" class="filter-btn <?php echo ($filter_status == 'pending') ? 'active' : ''; ?>">Pending</a>
            <a href="?status=paid" class="filter-btn <?php echo ($filter_status == 'paid') ? 'active' : ''; ?>">Paid</a>
            <a href="?status=partial" class="filter-btn <?php echo ($filter_status == 'partial') ? 'active' : ''; ?>">Partial</a>
            <a href="?status=overdue" class="filter-btn <?php echo ($filter_status == 'overdue') ? 'active' : ''; ?>">Overdue</a>
        </div>

        <?php if($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="table-container">
            <?php if($repayments && $repayments->num_rows > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>User Name</th>
                            <th>Account No</th>
                            <th>Installment #</th>
                            <th>Due Date</th>
                            <th>Amount</th>
                            <th>Paid Amount</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($rep = $repayments->fetch_assoc()): 
                            $is_overdue = strtotime($rep['due_date']) < time() && $rep['status'] != 'paid';
                        ?>
                            <tr style="background: <?php echo ($is_overdue && $rep['status'] != 'paid') ? '#fff5f5' : 'white'; ?>">
                                <td><?php echo htmlspecialchars($rep['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($rep['account_no']); ?></td>
                                <td>#<?php echo $rep['installment_number']; ?></td>
                                <td><?php echo date('d-m-Y', strtotime($rep['due_date'])); ?></td>
                                <td>Rs. <?php echo number_format($rep['amount'] ?? 0, 2); ?></td>
                                <td>Rs. <?php echo number_format($rep['paid_amount'] ?? 0, 2); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo str_replace(' ', '-', $rep['status']); ?>">
                                        <?php echo ucfirst($rep['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if($rep['status'] != 'paid'): ?>
                                        <button class="btn btn-success" onclick="openPaymentModal(<?php echo $rep['id']; ?>, <?php echo ($rep['amount'] ?? 0); ?>, <?php echo ($rep['paid_amount'] ?? 0); ?>)">Record Payment</button>
                                        
                                        <?php if($is_overdue && $rep['status'] != 'overdue'): ?>
                                            <button class="btn btn-danger" onclick="markOverdue(<?php echo $rep['id']; ?>)">Mark Overdue</button>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color: var(--success); font-weight: bold;">✓ Paid</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <p>No repayments found.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Payment Modal -->
<div id="paymentModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Record Payment</h2>
            <button class="close-modal" onclick="closePaymentModal()">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="repayment_id" id="repaymentId" value="">
            <input type="hidden" name="mark_paid" value="1">
            
            <div class="form-group">
                <label>Total Amount Due: <strong id="totalAmount"></strong></label>
            </div>
            
            <div class="form-group">
                <label>Already Paid: <strong id="alreadyPaid"></strong></label>
            </div>
            
            <div class="form-group">
                <label>Remaining Amount: <strong id="remainingAmount"></strong></label>
            </div>
            
            <div class="form-group">
                <label for="paidAmount">Payment Amount (Rs.)</label>
                <input type="number" name="paid_amount" id="paidAmount" step="0.01" min="0" required>
            </div>
            
            <div class="form-actions">
                <button type="button" class="btn btn-danger" onclick="closePaymentModal()">Cancel</button>
                <button type="submit" class="btn btn-success">Record Payment</button>
            </div>
        </form>
    </div>
</div>

<!-- Mark Overdue Modal -->
<div id="overdueModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Mark as Overdue</h2>
            <button class="close-modal" onclick="closeOverdueModal()">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="repayment_id" id="overdueRepaymentId" value="">
            <input type="hidden" name="mark_overdue" value="1">
            
            <div class="form-group">
                <p style="color: #666;">By marking this as overdue, the system will check if the user has multiple overdue payments. If so, the user account will be automatically suspended.</p>
            </div>
            
            <div class="form-actions">
                <button type="button" class="btn btn-danger" onclick="closeOverdueModal()">Cancel</button>
                <button type="submit" class="btn btn-danger">Confirm Overdue</button>
            </div>
        </form>
    </div>
</div>

<script>
function openPaymentModal(repaymentId, totalAmount, paidAmount) {
    const remaining = parseFloat(totalAmount) - parseFloat(paidAmount);
    
    document.getElementById('repaymentId').value = repaymentId;
    document.getElementById('totalAmount').textContent = 'Rs. ' + parseFloat(totalAmount).toLocaleString('en-PK', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    document.getElementById('alreadyPaid').textContent = 'Rs. ' + parseFloat(paidAmount).toLocaleString('en-PK', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    document.getElementById('remainingAmount').textContent = 'Rs. ' + remaining.toLocaleString('en-PK', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    document.getElementById('paidAmount').value = remaining;
    document.getElementById('paymentModal').style.display = 'block';
}

function closePaymentModal() {
    document.getElementById('paymentModal').style.display = 'none';
}

function markOverdue(repaymentId) {
    document.getElementById('overdueRepaymentId').value = repaymentId;
    document.getElementById('overdueModal').style.display = 'block';
}

function closeOverdueModal() {
    document.getElementById('overdueModal').style.display = 'none';
}

window.onclick = function(event) {
    const modal1 = document.getElementById('paymentModal');
    const modal2 = document.getElementById('overdueModal');
    
    if(event.target == modal1) modal1.style.display = 'none';
    if(event.target == modal2) modal2.style.display = 'none';
}
</script>
</body>
</html>
