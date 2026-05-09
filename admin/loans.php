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

// Handle approve/reject operations
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['approve_loan'])) {
        $loan_id = $conn->real_escape_string($_POST['loan_id']);
        $admin_id = $_SESSION['admin_id'];
        
        $sql = "UPDATE loans SET 
                status = 'approved',
                approved_by = $admin_id,
                approved_at = GETDATE(),
                updated_at = GETDATE()
                WHERE id = $loan_id";
        
        if($conn->query($sql)) {
            $success = "Loan approved successfully!";
        } else {
            $error = "Error approving loan: " . $conn->error;
        }
    }
    
    if(isset($_POST['reject_loan'])) {
        $loan_id = $conn->real_escape_string($_POST['loan_id']);
        $remarks = $conn->real_escape_string($_POST['remarks']);
        
        $sql = "UPDATE loans SET 
                status = 'rejected',
                updated_at = GETDATE()
                WHERE id = $loan_id";
        
        if($conn->query($sql)) {
            $success = "Loan rejected successfully!";
        } else {
            $error = "Error rejecting loan: " . $conn->error;
        }
    }
    
    if(isset($_POST['disburse_loan'])) {
        $loan_id = $conn->real_escape_string($_POST['loan_id']);
        
        // Get loan details
        $loan = $conn->query("SELECT l.*, lt.name as loan_type_name FROM loans l JOIN loan_types lt ON l.loan_type_id = lt.id WHERE l.id = $loan_id")->fetch_assoc();
        
        if($loan) {
            // Update user balance
            $user_id = $loan['user_id'];
            $amount = $loan['amount'];
            $duration_months = $loan['duration_months'];
            $monthly_installment = $loan['monthly_installment'];
            
            // Calculate due date
            $due_date = date('Y-m-d', strtotime("+$duration_months months"));
            
            // Start transaction with XACT_ABORT ON for proper MARS handling
            $conn->query("SET XACT_ABORT ON");
            $conn->query("BEGIN TRANSACTION");
            
            try {
                // Update loan status and add disbursed date
                $update_loan = "UPDATE loans SET 
                               status = 'active',
                               disbursed_at = GETDATE(),
                               due_date = '$due_date',
                               updated_at = GETDATE()
                               WHERE id = $loan_id";
                
                if(!$conn->query($update_loan)) {
                    throw new Exception("Failed to update loan status");
                }
                
                // Add main_balance to user
                $update_user = "UPDATE users SET
                               main_balance = main_balance + $amount
                               WHERE id = $user_id";
                
                if(!$conn->query($update_user)) {
                    throw new Exception("Failed to update user balance");
                }
                
                // Create repayment schedule
                for($i = 1; $i <= $duration_months; $i++) {
                    $installment_due_date = date('Y-m-d', strtotime("+$i months"));
                    
                    $insert_repayment = "INSERT INTO loan_repayments 
                                        (loan_id, installment_number, due_date, amount, status, created_at)
                                        VALUES ($loan_id, $i, '$installment_due_date', $monthly_installment, 'pending', GETDATE())";
                    
                    if(!$conn->query($insert_repayment)) {
                        throw new Exception("Failed to create repayment schedule");
                    }
                }
                
                // Commit transaction
                $conn->query("COMMIT");
                $success = "Loan disbursed successfully! User balance updated with Rs. " . number_format($amount, 2);
            } catch(Exception $e) {
                $conn->query("ROLLBACK");
                $error = "Error disbursing loan: " . $e->getMessage();
            }
        }
    }
}

// Build query based on filter
if($filter_status == 'all') {
    $loans = $conn->query("SELECT l.*, u.full_name, u.account_no, u.username, lt.name as loan_type_name,
                          a.username as approved_by_name
                          FROM loans l
                          JOIN users u ON l.user_id = u.id
                          JOIN loan_types lt ON l.loan_type_id = lt.id
                          LEFT JOIN admins a ON l.approved_by = a.id
                          ORDER BY l.created_at DESC");
} else {
    $loans = $conn->query("SELECT l.*, u.full_name, u.account_no, u.username, lt.name as loan_type_name,
                          a.username as approved_by_name
                          FROM loans l
                          JOIN users u ON l.user_id = u.id
                          JOIN loan_types lt ON l.loan_type_id = lt.id
                          LEFT JOIN admins a ON l.approved_by = a.id
                          WHERE l.status = '$filter_status'
                          ORDER BY l.created_at DESC");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Management - Moiz Bank</title>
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

        .nav-link i {
            width: 25px;
            margin-right: 10px;
            text-align: center;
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

        .filter-btn:hover {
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
            min-width: 1000px;
        }

        .table th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 2px solid #e9ecef;
            white-space: nowrap;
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

        .badge-approved {
            background: #cce5ff;
            color: #004085;
        }

        .badge-active {
            background: #d4edda;
            color: #155724;
        }

        .badge-paid {
            background: #d4edda;
            color: #155724;
        }

        .badge-default {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-rejected {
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

        .btn-primary:hover {
            background: #5a6fd8;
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

        .btn-info {
            background: var(--info);
            color: white;
        }

        .btn-info:hover {
            background: #45b7b0;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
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
            max-width: 600px;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .modal-header h2 {
            color: var(--dark);
        }

        .close-modal {
            font-size: 2rem;
            font-weight: bold;
            color: #aaa;
            cursor: pointer;
            background: none;
            border: none;
        }

        .close-modal:hover {
            color: var(--dark);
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

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-family: inherit;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .loan-details {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 15px;
        }

        .loan-details p {
            margin: 5px 0;
            color: var(--dark);
        }

        .loan-details strong {
            color: var(--primary);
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
                align-items: flex-start;
            }

            .filter-buttons {
                flex-direction: column;
            }

            .table {
                font-size: 0.9rem;
            }

            .table th, .table td {
                padding: 10px;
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
                <a href="loans.php" class="nav-link active">💳 Loan Applications</a>
            </div>
            <div class="nav-item">
                <a href="loan_repayments.php" class="nav-link">📊 Repayments</a>
            </div>
            <div class="nav-item">
                <a href="suspended_accounts.php" class="nav-link">🚫 Suspended Accounts</a>
            </div>
            <div class="nav-item">
                <a href="manage_users.php" class="nav-link">👥 Users</a>
            </div>
            <div class="nav-item">
                <a href="transactions.php" class="nav-link">📝 Transactions</a>
            </div>
            <div class="nav-item">
                <a href="logout.php" class="nav-link">🔓 Logout</a>
            </div>
        </nav>
    </div>

    <div class="main-content">
        <div class="header">
            <h1>💳 Loan Applications</h1>
            <div class="filter-buttons">
                <a href="?status=all" class="filter-btn <?php echo ($filter_status == 'all') ? 'active' : ''; ?>">All</a>
                <a href="?status=pending" class="filter-btn <?php echo ($filter_status == 'pending') ? 'active' : ''; ?>">Pending</a>
                <a href="?status=approved" class="filter-btn <?php echo ($filter_status == 'approved') ? 'active' : ''; ?>">Approved</a>
                <a href="?status=active" class="filter-btn <?php echo ($filter_status == 'active') ? 'active' : ''; ?>">Active</a>
                <a href="?status=default" class="filter-btn <?php echo ($filter_status == 'default') ? 'active' : ''; ?>">Default</a>
            </div>
        </div>

        <?php if($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="table-container">
            <?php if($loans && $loans->num_rows > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Loan ID</th>
                            <th>User Name</th>
                            <th>Account No</th>
                            <th>Loan Type</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Applied Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($loan = $loans->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo $loan['id']; ?></td>
                                <td><?php echo htmlspecialchars($loan['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($loan['account_no']); ?></td>
                                <td><?php echo htmlspecialchars($loan['loan_type_name']); ?></td>
                                <td>Rs. <?php echo number_format($loan['amount'], 2); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo str_replace(' ', '-', $loan['status']); ?>">
                                        <?php echo ucfirst($loan['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('d-m-Y', strtotime($loan['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-info" onclick="viewLoanDetails(<?php echo $loan['id']; ?>, '<?php echo htmlspecialchars($loan['full_name']); ?>', '<?php echo htmlspecialchars($loan['username']); ?>', '<?php echo htmlspecialchars($loan['account_no']); ?>', '<?php echo htmlspecialchars($loan['loan_type_name']); ?>', <?php echo $loan['amount']; ?>, <?php echo $loan['duration_months']; ?>, <?php echo $loan['interest_rate']; ?>, <?php echo $loan['monthly_installment']; ?>, '<?php echo htmlspecialchars($loan['purpose']); ?>', '<?php echo $loan['status']; ?>', <?php echo $loan['id']; ?>)">View</button>
                                        
                                        <?php if($loan['status'] == 'pending'): ?>
                                            <button class="btn btn-success" onclick="approveLoan(<?php echo $loan['id']; ?>)">Approve</button>
                                            <button class="btn btn-danger" onclick="rejectLoan(<?php echo $loan['id']; ?>)">Reject</button>
                                        <?php endif; ?>
                                        
                                        <?php if($loan['status'] == 'approved'): ?>
                                            <button class="btn btn-success" onclick="disburseLoan(<?php echo $loan['id']; ?>)">Disburse</button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <p>No loans found.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- View Loan Details Modal -->
<div id="loanDetailsModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Loan Details</h2>
            <button class="close-modal" onclick="closeLoanDetailsModal()">&times;</button>
        </div>
        <div id="loanDetailsContent"></div>
    </div>
</div>

<!-- Approve Loan Modal -->
<div id="approveLoanModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Approve Loan</h2>
            <button class="close-modal" onclick="closeApproveModal()">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="loan_id" id="approveLoanId" value="">
            <input type="hidden" name="approve_loan" value="1">
            <div class="form-group">
                <label>Are you sure you want to approve this loan?</label>
                <p style="color: #666; margin-top: 10px;">The loan will be marked as approved and can then be disbursed to the user.</p>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-danger" onclick="closeApproveModal()">Cancel</button>
                <button type="submit" class="btn btn-success">Approve Loan</button>
            </div>
        </form>
    </div>
</div>

<!-- Reject Loan Modal -->
<div id="rejectLoanModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Reject Loan</h2>
            <button class="close-modal" onclick="closeRejectModal()">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="loan_id" id="rejectLoanId" value="">
            <input type="hidden" name="reject_loan" value="1">
            <div class="form-group">
                <label for="remarks">Remarks</label>
                <textarea name="remarks" id="remarks" required></textarea>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-danger" onclick="closeRejectModal()">Cancel</button>
                <button type="submit" class="btn btn-danger">Reject Loan</button>
            </div>
        </form>
    </div>
</div>

<!-- Disburse Loan Modal -->
<div id="disburseLoanModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Disburse Loan</h2>
            <button class="close-modal" onclick="closeDisburseLoanModal()">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="loan_id" id="disburseLoanId" value="">
            <input type="hidden" name="disburse_loan" value="1">
            <div class="form-group">
                <p style="color: #666;">By clicking disburse, the loan amount will be credited to the user's main balance and the repayment schedule will be generated.</p>
                <p style="color: #f00; font-weight: bold; margin-top: 10px;">This action cannot be undone!</p>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-danger" onclick="closeDisburseLoanModal()">Cancel</button>
                <button type="submit" class="btn btn-success">Disburse Loan</button>
            </div>
        </form>
    </div>
</div>

<script>
function viewLoanDetails(loanId, fullName, username, accountNo, loanType, amount, duration, interestRate, monthlyInstallment, purpose, status, id) {
    const content = `
        <div class="loan-details">
            <p><strong>Loan ID:</strong> #${loanId}</p>
            <p><strong>Full Name:</strong> ${fullName}</p>
            <p><strong>Username:</strong> ${username}</p>
            <p><strong>Account No:</strong> ${accountNo}</p>
            <p><strong>Loan Type:</strong> ${loanType}</p>
            <p><strong>Loan Amount:</strong> Rs. ${parseFloat(amount).toLocaleString('en-PK', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</p>
            <p><strong>Duration:</strong> ${duration} months</p>
            <p><strong>Interest Rate:</strong> ${interestRate}% per annum</p>
            <p><strong>Monthly Installment:</strong> Rs. ${parseFloat(monthlyInstallment).toLocaleString('en-PK', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</p>
            <p><strong>Purpose:</strong> ${purpose}</p>
            <p><strong>Status:</strong> <span class="badge badge-${status.replace(/ /g, '-')}">${status.charAt(0).toUpperCase() + status.slice(1)}</span></p>
        </div>
    `;
    
    document.getElementById('loanDetailsContent').innerHTML = content;
    document.getElementById('loanDetailsModal').style.display = 'block';
}

function closeLoanDetailsModal() {
    document.getElementById('loanDetailsModal').style.display = 'none';
}

function approveLoan(loanId) {
    document.getElementById('approveLoanId').value = loanId;
    document.getElementById('approveLoanModal').style.display = 'block';
}

function closeApproveModal() {
    document.getElementById('approveLoanModal').style.display = 'none';
}

function rejectLoan(loanId) {
    document.getElementById('rejectLoanId').value = loanId;
    document.getElementById('remarks').value = '';
    document.getElementById('rejectLoanModal').style.display = 'block';
}

function closeRejectModal() {
    document.getElementById('rejectLoanModal').style.display = 'none';
}

function disburseLoan(loanId) {
    document.getElementById('disburseLoanId').value = loanId;
    document.getElementById('disburseLoanModal').style.display = 'block';
}

function closeDisburseLoanModal() {
    document.getElementById('disburseLoanModal').style.display = 'none';
}

// Close modal when clicking outside of it
window.onclick = function(event) {
    const modal1 = document.getElementById('loanDetailsModal');
    const modal2 = document.getElementById('approveLoanModal');
    const modal3 = document.getElementById('rejectLoanModal');
    const modal4 = document.getElementById('disburseLoanModal');
    
    if(event.target == modal1) modal1.style.display = 'none';
    if(event.target == modal2) modal2.style.display = 'none';
    if(event.target == modal3) modal3.style.display = 'none';
    if(event.target == modal4) modal4.style.display = 'none';
}
</script>
</body>
</html>
