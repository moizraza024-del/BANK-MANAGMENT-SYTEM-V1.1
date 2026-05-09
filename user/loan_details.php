<?php
include('../includes/config.php');
include('../includes/functions.php');

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$loan_id = isset($_GET['loan_id']) ? intval($_GET['loan_id']) : 0;

// Get loan details
$loan = $conn->query("SELECT l.*, u.full_name, u.account_no, u.username,
                     lt.name as loan_type_name, a.username as approved_by_name
                     FROM loans l
                     JOIN users u ON l.user_id = u.id
                     JOIN loan_types lt ON l.loan_type_id = lt.id
                     LEFT JOIN admins a ON l.approved_by = a.id
                     WHERE l.id = $loan_id AND l.user_id = $user_id")->fetch_assoc();

if(!$loan) {
    header("Location: apply_loan.php");
    exit();
}

// Get repayment schedule - fetch into array for SQL Server compatibility
$repayments_result = $conn->query("SELECT * FROM loan_repayments WHERE loan_id = $loan_id ORDER BY installment_number");
$repayments = [];
$repayments_count = 0;
if ($repayments_result) {
    while($row = $repayments_result->fetch_assoc()) {
        $repayments[] = $row;
    }
    $repayments_count = count($repayments);
}

// Calculate statistics
$total_paid = $conn->query("SELECT SUM(paid_amount) as total FROM loan_repayments WHERE loan_id = $loan_id")->fetch_assoc()['total'];
$outstanding = $conn->query("SELECT SUM(amount - paid_amount) as total FROM loan_repayments WHERE loan_id = $loan_id AND status != 'paid'")->fetch_assoc()['total'];
$pending_count = $conn->query("SELECT COUNT(*) as count FROM loan_repayments WHERE loan_id = $loan_id AND status IN ('pending', 'partial', 'overdue')")->fetch_assoc()['count'];

// Get user's current balance
$user_balance_result = $conn->query("SELECT main_balance FROM users WHERE id = $user_id");
$user_balance = $user_balance_result->fetch_assoc()['main_balance'];

// Handle payment from balance
$payment_success = '';
$payment_error = '';
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['pay_installment'])) {
    $repayment_id = intval($_POST['repayment_id']);
    $amount_to_pay = floatval($_POST['amount_to_pay']);
    
    // Validate payment amount
    if($amount_to_pay <= 0) {
        $payment_error = "Invalid payment amount.";
    } elseif($user_balance < $amount_to_pay) {
        $payment_error = "Insufficient balance. Your balance is Rs. " . number_format($user_balance, 2) . " but you need Rs. " . number_format($amount_to_pay, 2);
    } else {
        // Get repayment details
        $repayment = $conn->query("SELECT * FROM loan_repayments WHERE id = $repayment_id AND loan_id = $loan_id")->fetch_assoc();
        if(!$repayment) {
            $payment_error = "Invalid repayment record.";
        } else {
            $remaining_amount = $repayment['amount'] - $repayment['paid_amount'];
            if($amount_to_pay > $remaining_amount) {
                $payment_error = "Payment amount (Rs. " . number_format($amount_to_pay, 2) . ") exceeds remaining amount (Rs. " . number_format($remaining_amount, 2) . ")";
            } else {
                // Start transaction
                $conn->query("SET XACT_ABORT ON");
                $conn->query("BEGIN TRANSACTION");
                
                try {
                    // Update repayment record
                    $new_paid_amount = $repayment['paid_amount'] + $amount_to_pay;
                    $new_status = ($new_paid_amount >= $repayment['amount']) ? 'paid' : 'partial';
                    
                    $update_repayment = "UPDATE loan_repayments SET
                                        paid_amount = $new_paid_amount,
                                        status = '$new_status',
                                        paid_at = GETDATE(),
                                        payment_method = 'balance',
                                        updated_at = GETDATE()
                                        WHERE id = $repayment_id";
                    
                    if(!$conn->query($update_repayment)) {
                        throw new Exception("Failed to update repayment record: " . $conn->error);
                    }
                    
                    // Deduct from user balance
                    $update_balance = "UPDATE users SET
                                      main_balance = main_balance - $amount_to_pay
                                      WHERE id = $user_id";
                    
                    if(!$conn->query($update_balance)) {
                        throw new Exception("Failed to update user balance: " . $conn->error);
                    }
                    
                    // Update loan status if all installments are paid
                    $unpaid_count = $conn->query("SELECT COUNT(*) as count FROM loan_repayments WHERE loan_id = $loan_id AND status != 'paid'")->fetch_assoc()['count'];
                    if($unpaid_count == 0) {
                        $update_loan = "UPDATE loans SET status = 'paid', updated_at = GETDATE() WHERE id = $loan_id";
                        if(!$conn->query($update_loan)) {
                            throw new Exception("Failed to update loan status: " . $conn->error);
                        }
                    }
                    
                    // Commit transaction
                    $conn->query("COMMIT");
                    $payment_success = "Payment of Rs. " . number_format($amount_to_pay, 2) . " processed successfully!";
                    
                    // Refresh data
                    header("Location: loan_details.php?loan_id=$loan_id&success=1");
                    exit();
                    
                } catch(Exception $e) {
                    $conn->query("ROLLBACK");
                    $payment_error = "Payment failed: " . $e->getMessage();
                }
            }
        }
    }
}

// Check for success message from redirect
if(isset($_GET['success']) && $_GET['success'] == 1) {
    $payment_success = "Payment processed successfully!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Details - Moiz Bank</title>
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

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            color: var(--dark);
            font-size: 1.8rem;
        }

        .header a {
            background: var(--primary);
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: 600;
        }

        .loan-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            border-left: 5px solid var(--primary);
        }

        .stat-card h3 {
            color: #666;
            font-size: 0.9rem;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: bold;
            color: var(--primary);
        }

        .row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }

        .card h2 {
            color: var(--dark);
            margin-bottom: 20px;
            border-bottom: 2px solid var(--primary);
            padding-bottom: 10px;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            color: #666;
            font-weight: 600;
        }

        .detail-value {
            color: var(--dark);
            font-weight: 500;
        }

        .badge {
            display: inline-block;
            padding: 6px 12px;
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

        .repayment-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .repayment-table th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 2px solid #e9ecef;
        }

        .repayment-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
        }

        .repayment-table tr:hover {
            background: #f8f9fa;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-paid {
            background: #d4edda;
            color: #155724;
        }

        .status-partial {
            background: #cce5ff;
            color: #004085;
        }

        .status-overdue {
            background: #f8d7da;
            color: #721c24;
        }

        .progress-bar {
            width: 100%;
            height: 30px;
            background: #e9ecef;
            border-radius: 15px;
            overflow: hidden;
            margin: 15px 0;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .loan-purpose {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid var(--info);
            margin-top: 15px;
        }

        /* Payment button styles */
        .pay-button {
            background: linear-gradient(90deg, var(--success), #2ecc71);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 5px;
            font-weight: 600;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.3s;
        }

        .pay-button:hover {
            background: linear-gradient(90deg, #2ecc71, #27ae60);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .pay-button:active {
            transform: translateY(0);
        }

        .paid-text {
            color: var(--success);
            font-weight: 600;
            font-size: 0.9rem;
        }

        .cannot-pay-text {
            color: #999;
            font-size: 0.9rem;
        }

        /* Balance display */
        .balance-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-left: 4px solid var(--primary);
        }

        .balance-amount {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
            margin: 10px 0;
        }

        /* Message styles */
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #51cf66;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #ff6b6b;
        }

        @media (max-width: 768px) {
            .row {
                grid-template-columns: 1fr;
            }

            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .loan-summary {
                grid-template-columns: 1fr;
            }

            .repayment-table {
                font-size: 0.9rem;
            }

            .repayment-table th,
            .repayment-table td {
                padding: 8px 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div>
                <h1>💳 Loan Details</h1>
            </div>
            <div>
                <a href="apply_loan.php">← Back to Loans</a>
            </div>
        </div>

        <!-- Payment Messages -->
        <?php if($payment_success): ?>
            <div class="alert-success">
                ✅ <?php echo $payment_success; ?>
            </div>
        <?php endif; ?>

        <?php if($payment_error): ?>
            <div class="alert-error">
                ❌ <?php echo $payment_error; ?>
            </div>
        <?php endif; ?>

        <!-- User Balance Card -->
        <div class="balance-card">
            <h3>💰 Your Available Balance</h3>
            <div class="balance-amount">Rs. <?php echo number_format($user_balance, 2); ?></div>
            <p style="color: #666; font-size: 0.9rem;">
                You can pay loan installments directly from your balance using the "Pay Now" buttons below.
                <?php if($user_balance < $outstanding): ?>
                    <br><strong style="color: var(--danger);">Note:</strong> Your balance is insufficient to pay the full outstanding amount.
                <?php endif; ?>
            </p>
        </div>

        <!-- Summary Statistics -->
        <div class="loan-summary">
            <div class="stat-card" style="border-left-color: var(--primary);">
                <h3>Loan Amount</h3>
                <div class="stat-value">Rs. <?php echo number_format($loan['amount'], 2); ?></div>
            </div>

            <div class="stat-card" style="border-left-color: var(--success);">
                <h3>Amount Paid</h3>
                <div class="stat-value">Rs. <?php echo number_format($total_paid ?? 0, 2); ?></div>
            </div>

            <div class="stat-card" style="border-left-color: var(--danger);">
                <h3>Outstanding Balance</h3>
                <div class="stat-value">Rs. <?php echo number_format($outstanding ?? 0, 2); ?></div>
            </div>

            <div class="stat-card" style="border-left-color: var(--warning);">
                <h3>Pending Payments</h3>
                <div class="stat-value"><?php echo $pending_count; ?></div>
            </div>
        </div>

        <!-- Loan Information -->
        <div class="row">
            <div class="card">
                <h2>📋 Loan Information</h2>

                <div class="detail-row">
                    <span class="detail-label">Loan Type</span>
                    <span class="detail-value"><?php echo htmlspecialchars($loan['loan_type_name']); ?></span>
                </div>

                <div class="detail-row">
                    <span class="detail-label">Loan Amount</span>
                    <span class="detail-value">Rs. <?php echo number_format($loan['amount'], 2); ?></span>
                </div>

                <div class="detail-row">
                    <span class="detail-label">Interest Rate</span>
                    <span class="detail-value"><?php echo $loan['interest_rate']; ?>% per annum</span>
                </div>

                <div class="detail-row">
                    <span class="detail-label">Duration</span>
                    <span class="detail-value"><?php echo $loan['duration_months']; ?> months</span>
                </div>

                <div class="detail-row">
                    <span class="detail-label">Monthly Installment</span>
                    <span class="detail-value">Rs. <?php echo number_format($loan['monthly_installment'], 2); ?></span>
                </div>

                <div class="detail-row">
                    <span class="detail-label">Total Payable</span>
                    <span class="detail-value">Rs. <?php echo number_format($loan['total_payable'], 2); ?></span>
                </div>

                <div class="detail-row">
                    <span class="detail-label">Total Interest</span>
                    <span class="detail-value">Rs. <?php echo number_format($loan['total_payable'] - $loan['amount'], 2); ?></span>
                </div>

                <div class="loan-purpose">
                    <strong>Purpose of Loan:</strong><br>
                    <?php echo htmlspecialchars($loan['purpose']); ?>
                </div>
            </div>

            <div class="card">
                <h2>📅 Loan Status & Timeline</h2>

                <div class="detail-row">
                    <span class="detail-label">Current Status</span>
                    <span class="detail-value">
                        <span class="badge badge-<?php echo str_replace(' ', '-', $loan['status']); ?>">
                            <?php echo ucfirst($loan['status']); ?>
                        </span>
                    </span>
                </div>

                <div class="detail-row">
                    <span class="detail-label">Applied On</span>
                    <span class="detail-value"><?php echo date('d-m-Y H:i', strtotime($loan['created_at'])); ?></span>
                </div>

                <?php if($loan['approved_at']): ?>
                    <div class="detail-row">
                        <span class="detail-label">Approved On</span>
                        <span class="detail-value"><?php echo date('d-m-Y H:i', strtotime($loan['approved_at'])); ?></span>
                    </div>

                    <div class="detail-row">
                        <span class="detail-label">Approved By</span>
                        <span class="detail-value"><?php echo htmlspecialchars($loan['approved_by_name'] ?? 'Admin'); ?></span>
                    </div>
                <?php endif; ?>

                <?php if($loan['disbursed_at']): ?>
                    <div class="detail-row">
                        <span class="detail-label">Disbursed On</span>
                        <span class="detail-value"><?php echo date('d-m-Y H:i', strtotime($loan['disbursed_at'])); ?></span>
                    </div>
                <?php endif; ?>

                <?php if($loan['due_date']): ?>
                    <div class="detail-row">
                        <span class="detail-label">Due Date</span>
                        <span class="detail-value"><?php echo date('d-m-Y', strtotime($loan['due_date'])); ?></span>
                    </div>
                <?php endif; ?>

                <!-- Payment Progress -->
                <?php 
                    $total_installments = $loan['duration_months'];
                    $paid_installments = $conn->query("SELECT COUNT(*) as count FROM loan_repayments WHERE loan_id = $loan_id AND status = 'paid'")->fetch_assoc()['count'];
                    $progress = ($paid_installments / $total_installments) * 100;
                ?>
                <div style="margin-top: 20px;">
                    <strong>Payment Progress</strong>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo $progress; ?>%;">
                            <?php echo round($progress, 1); ?>%
                        </div>
                    </div>
                    <small><?php echo $paid_installments; ?> of <?php echo $total_installments; ?> payments completed</small>
                </div>
            </div>
        </div>

        <!-- Repayment Schedule -->
        <div class="card">
            <h2>📊 Repayment Schedule</h2>

            <?php if($repayments_count > 0): ?>
                <table class="repayment-table">
                    <thead>
                        <tr>
                            <th>Installment #</th>
                            <th>Due Date</th>
                            <th>Amount</th>
                            <th>Paid Amount</th>
                            <th>Status</th>
                            <th>Paid Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        foreach($repayments as $rep):
                            $is_overdue = isPaymentOverdue($rep['due_date'], $rep['status']);
                            $remaining_amount = $rep['amount'] - $rep['paid_amount'];
                            $can_pay = ($rep['status'] != 'paid' && $remaining_amount > 0 && $loan['status'] == 'active');
                        ?>
                            <tr style="background: <?php echo ($is_overdue && $rep['status'] != 'paid') ? '#fff5f5' : 'white'; ?>">
                                <td><strong>#<?php echo $rep['installment_number']; ?></strong></td>
                                <td><?php echo date('d-m-Y', strtotime($rep['due_date'])); ?></td>
                                <td>Rs. <?php echo number_format($rep['amount'], 2); ?></td>
                                <td>Rs. <?php echo number_format($rep['paid_amount'], 2); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $rep['status']; ?>">
                                        <?php
                                        if($rep['status'] == 'overdue' && $is_overdue) {
                                            echo '⚠️ Overdue';
                                        } else if($rep['status'] == 'pending') {
                                            if($is_overdue) {
                                                echo '⚠️ Overdue';
                                            } else {
                                                echo '⏳ Pending';
                                            }
                                        } else if($rep['status'] == 'paid') {
                                            echo '✓ Paid';
                                        } else if($rep['status'] == 'partial') {
                                            echo '◐ Partial';
                                        }
                                        ?>
                                    </span>
                                </td>
                                <td><?php echo $rep['paid_at'] ? date('d-m-Y', strtotime($rep['paid_at'])) : '-'; ?></td>
                                <td>
                                    <?php if($can_pay): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="repayment_id" value="<?php echo $rep['id']; ?>">
                                            <input type="hidden" name="amount_to_pay" value="<?php echo $remaining_amount; ?>">
                                            <button type="submit" name="pay_installment" class="pay-button"
                                                    onclick="return confirm('Pay Rs. <?php echo number_format($remaining_amount, 2); ?> from your balance?')">
                                                💳 Pay Now
                                            </button>
                                        </form>
                                    <?php elseif($rep['status'] == 'paid'): ?>
                                        <span class="paid-text">✓ Paid</span>
                                    <?php else: ?>
                                        <span class="cannot-pay-text">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="text-align: center; color: #999; padding: 20px;">
                    Repayment schedule will be generated after your loan is approved and disbursed.
                </p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
