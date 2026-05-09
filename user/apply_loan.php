<?php
session_start();
include('../includes/config.php');
include('../includes/functions.php');

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$success = '';
$error = '';
$user_id = $_SESSION['user_id'];

// Get user details
$user_sql = "SELECT * FROM users WHERE id = ?";
$user_params = array($user_id);
$user_stmt = sqlsrv_query($conn->getConnection(), $user_sql, $user_params);
$user = sqlsrv_fetch_array($user_stmt, SQLSRV_FETCH_ASSOC);

// Check if user is suspended
if($user && $user['is_active'] == 0) {
    $error = "Your account is currently suspended. Please contact support.";
}

// Get available loan types
$loan_types_sql = "SELECT * FROM loan_types WHERE is_active = 1 ORDER BY name";
$loan_types_stmt = sqlsrv_query($conn->getConnection(), $loan_types_sql);
$loan_types = array();
if($loan_types_stmt) {
    while($type = sqlsrv_fetch_array($loan_types_stmt, SQLSRV_FETCH_ASSOC)) {
        $loan_types[] = $type;
    }
}

// Handle form submission
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['apply_loan'])) {
    // Check if user is suspended
    if(isUserSuspended($user_id, $conn)) {
        $error = "Your account is suspended due to overdue loan payments. Please clear your dues first.";
    } else {
        $loan_type_id = intval($_POST['loan_type_id']);
        $amount = floatval($_POST['amount']);
        $duration_months = intval($_POST['duration_months']);
        $purpose = $_POST['purpose'];
        
        // Get loan type details
        $loan_type_sql = "SELECT * FROM loan_types WHERE id = ? AND is_active = 1";
        $loan_type_params = array($loan_type_id);
        $loan_type_stmt = sqlsrv_query($conn->getConnection(), $loan_type_sql, $loan_type_params);
        $loan_type = sqlsrv_fetch_array($loan_type_stmt, SQLSRV_FETCH_ASSOC);
        
        if(!$loan_type) {
            $error = "Invalid loan type selected.";
        } else if($amount < $loan_type['min_amount']) {
            $error = "Minimum loan amount is Rs. " . number_format($loan_type['min_amount'], 2);
        } else if($amount > $loan_type['max_amount']) {
            $error = "Maximum loan amount is Rs. " . number_format($loan_type['max_amount'], 2);
        } else if($duration_months < $loan_type['min_duration_months']) {
            $error = "Minimum loan duration is " . $loan_type['min_duration_months'] . " months.";
        } else if($duration_months > $loan_type['max_duration_months']) {
            $error = "Maximum loan duration is " . $loan_type['max_duration_months'] . " months.";
        } else {
            // Check loan eligibility
            $eligibility = canUserApplyForLoan($user_id, $amount, $loan_type['max_amount'], $conn);
            
            if(!$eligibility['allowed']) {
                $error = $eligibility['message'];
            } else {
                // Calculate loan details
                $interest_rate = $loan_type['interest_rate'];
                $monthly_installment = calculateMonthlyInstallment($amount, $interest_rate, $duration_months);
                $total_payable = calculateTotalPayable($amount, $interest_rate, $duration_months);
                
                // Insert loan application
                $insert_sql = "INSERT INTO loans (user_id, loan_type_id, amount, duration_months, interest_rate, total_payable, monthly_installment, purpose, status, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', GETDATE())";
                $insert_params = array($user_id, $loan_type_id, $amount, $duration_months, $interest_rate, $total_payable, $monthly_installment, $purpose);
                
                $insert_stmt = sqlsrv_query($conn->getConnection(), $insert_sql, $insert_params);
                if($insert_stmt) {
                    $success = "Loan application submitted successfully! Your application is pending admin approval. You will be notified once it's processed.";
                } else {
                    $error = "Error submitting application: " . print_r(sqlsrv_errors(), true);
                }
            }
        }
    }
}

// Get user's existing loans
$user_loans_sql = "SELECT l.*, lt.name as loan_type_name FROM loans l 
                   JOIN loan_types lt ON l.loan_type_id = lt.id
                   WHERE l.user_id = ?
                   ORDER BY l.created_at DESC";
$user_loans_params = array($user_id);
$user_loans_stmt = sqlsrv_query($conn->getConnection(), $user_loans_sql, $user_loans_params);
$user_loans = array();
if($user_loans_stmt) {
    while($loan = sqlsrv_fetch_array($user_loans_stmt, SQLSRV_FETCH_ASSOC)) {
        $user_loans[] = $loan;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for Loan - Moiz Bank</title>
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

        .header a:hover {
            background: #5a6fd8;
        }

        .alert {
            padding: 15px;
            border-radius: 10px;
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

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-family: inherit;
            font-size: 1rem;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .loan-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-top: 10px;
            border-left: 4px solid var(--info);
        }

        .loan-info p {
            margin: 8px 0;
            color: var(--dark);
        }

        .loan-info strong {
            color: var(--primary);
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: #5a6fd8;
        }

        .btn-primary:disabled {
            background: #ccc;
            cursor: not-allowed;
        }

        .loan-list {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            overflow: hidden;
        }

        .loan-list h2 {
            padding: 20px 25px;
            background: #f8f9fa;
            color: var(--dark);
            border-bottom: 2px solid var(--primary);
            margin: 0;
        }

        .loan-item {
            padding: 20px 25px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .loan-item:last-child {
            border-bottom: none;
        }

        .loan-item:hover {
            background: #f8f9fa;
        }

        .loan-details {
            flex: 1;
        }

        .loan-type {
            font-weight: 600;
            color: var(--dark);
            font-size: 1.1rem;
        }

        .loan-amount {
            color: var(--primary);
            font-weight: bold;
            font-size: 1.3rem;
        }

        .loan-meta {
            color: #666;
            font-size: 0.9rem;
            margin-top: 5px;
        }

        .badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-right: 10px;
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

        .view-btn {
            background: var(--info);
            color: white;
            padding: 8px 15px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s;
        }

        .view-btn:hover {
            background: #45b7b0;
        }

        .loan-action {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .no-loans {
            text-align: center;
            padding: 40px;
            color: #999;
        }

        .calculator {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
        }

        .calculator-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 10px;
        }

        .calc-item {
            background: white;
            padding: 10px 15px;
            border-radius: 5px;
            text-align: center;
        }

        .calc-label {
            color: #666;
            font-size: 0.9rem;
        }

        .calc-value {
            font-size: 1.3rem;
            font-weight: bold;
            color: var(--primary);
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

            .loan-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .loan-action {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div>
                <h1>💳 Apply for Loan</h1>
            </div>
            <div>
                <a href="dashboard.php">← Back to Dashboard</a>
            </div>
        </div>

        <?php if($success): ?>
            <div class="alert alert-success">
                <strong>✓ Success!</strong> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert alert-danger">
                <strong>✗ Error:</strong> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if($user['is_active'] == 0): ?>
            <div class="alert alert-danger">
                <strong>⚠️ Account Suspended:</strong> Your account is currently suspended. Please contact support to resolve this issue before applying for a new loan.
            </div>
        <?php else: ?>
            <div class="row">
                <!-- Loan Application Form -->
                <div class="card">
                    <h2>📋 Loan Application Form</h2>
                    
                    <?php if(count($loan_types) > 0): ?>
                        <form method="POST">
                            <div class="form-group">
                                <label for="loan_type">Loan Type *</label>
                                <select name="loan_type_id" id="loan_type" required onchange="updateLoanInfo()">
                                    <option value="">-- Select a loan type --</option>
                                    <?php 
                                    foreach($loan_types as $type): 
                                    ?>
                                        <option value="<?php echo $type['id']; ?>" 
                                                data-min="<?php echo $type['min_amount']; ?>"
                                                data-max="<?php echo $type['max_amount']; ?>"
                                                data-min-duration="<?php echo $type['min_duration_months']; ?>"
                                                data-max-duration="<?php echo $type['max_duration_months']; ?>"
                                                data-rate="<?php echo $type['interest_rate']; ?>">
                                            <?php echo htmlspecialchars($type['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="amount">Loan Amount (Rs.) *</label>
                                <input type="number" name="amount" id="amount" step="1000" min="0" required onchange="calculateEMI()">
                                <small id="amount-help" style="color: #666; margin-top: 5px; display: block;"></small>
                            </div>

                            <div class="form-group">
                                <label for="duration">Duration (Months) *</label>
                                <input type="number" name="duration_months" id="duration" min="1" max="240" required onchange="calculateEMI()">
                                <small id="duration-help" style="color: #666; margin-top: 5px; display: block;"></small>
                            </div>

                            <div class="form-group">
                                <label for="purpose">Purpose of Loan *</label>
                                <textarea name="purpose" id="purpose" required placeholder="Tell us why you need this loan..."></textarea>
                            </div>

                            <!-- EMI Calculator -->
                            <div class="calculator">
                                <h4 style="color: var(--dark); margin-bottom: 15px;">📊 EMI Calculator</h4>
                                <div class="calculator-row">
                                    <div class="calc-item">
                                        <div class="calc-label">Monthly Installment</div>
                                        <div class="calc-value" id="emi-display">Rs. 0</div>
                                    </div>
                                    <div class="calc-item">
                                        <div class="calc-label">Total Payable</div>
                                        <div class="calc-value" id="total-payable-display">Rs. 0</div>
                                    </div>
                                </div>
                                <div class="calculator-row">
                                    <div class="calc-item">
                                        <div class="calc-label">Principal</div>
                                        <div class="calc-value" id="principal-display">Rs. 0</div>
                                    </div>
                                    <div class="calc-item">
                                        <div class="calc-label">Interest</div>
                                        <div class="calc-value" id="interest-display">Rs. 0</div>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" name="apply_loan" class="btn btn-primary" style="width: 100%; margin-top: 20px; padding: 14px;">
                                ✓ Submit Loan Application
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            No loan types are currently available. Please contact the bank.
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Loan Information -->
                <div class="card">
                    <h2>ℹ️ About Loans</h2>
                    
                    <div class="loan-info">
                        <p><strong>What is a Loan?</strong></p>
                        <p>A loan is a sum of money that we lend to you, which you agree to repay with interest over a fixed period.</p>
                    </div>

                    <div class="loan-info">
                        <p><strong>How EMI Works:</strong></p>
                        <p>EMI (Equated Monthly Installment) is the fixed amount you pay each month. It includes both principal and interest.</p>
                    </div>

                    <div class="loan-info">
                        <p><strong>Application Process:</strong></p>
                        <p>1. Fill the form above<br>2. Submit application<br>3. Wait for admin approval<br>4. Funds will be transferred to your account</p>
                    </div>

                    <div class="loan-info">
                        <p><strong>Important:</strong></p>
                        <p>• Make payments on time to avoid penalties<br>• Late payments may result in account suspension<br>• Contact support if you have concerns</p>
                    </div>

                    <div class="loan-info">
                        <p><strong>Your Account Status:</strong></p>
                        <p>Name: <strong><?php echo htmlspecialchars($user['full_name']); ?></strong><br>
                        Account No: <strong><?php echo htmlspecialchars($user['account_no']); ?></strong><br>
                        Status: <strong style="color: var(--success);">✓ Active</strong></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Your Loans -->
        <div class="loan-list">
            <h2>📋 Your Loan Applications</h2>
            
            <?php if(count($user_loans) > 0): ?>
                <?php foreach($user_loans as $loan): ?>
                    <div class="loan-item">
                        <div class="loan-details">
                            <div class="loan-type"><?php echo htmlspecialchars($loan['loan_type_name']); ?></div>
                            <div class="loan-amount">Rs. <?php echo number_format($loan['amount'], 2); ?></div>
                            <div class="loan-meta">
                                Duration: <strong><?php echo $loan['duration_months']; ?> months</strong> | 
                                Interest: <strong><?php echo $loan['interest_rate']; ?>%</strong> per annum | 
                                Applied: <strong><?php echo ($loan['created_at'] instanceof DateTime) ? $loan['created_at']->format('d-m-Y') : date('d-m-Y', strtotime($loan['created_at'])); ?></strong>
                            </div>
                            <div style="margin-top: 8px;">
                                <span class="badge badge-<?php echo str_replace(' ', '-', $loan['status']); ?>">
                                    <?php echo ucfirst($loan['status']); ?>
                                </span>
                            </div>
                        </div>
                        <div class="loan-action">
                            <a href="loan_details.php?loan_id=<?php echo $loan['id']; ?>" class="view-btn">View Details →</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-loans">
                    <p style="font-size: 1.2rem; margin-bottom: 10px;">No loans yet</p>
                    <p>You haven't applied for any loans yet. Fill the form above to get started!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function updateLoanInfo() {
            const select = document.getElementById('loan_type');
            if (!select) return; // Form not rendered (user suspended)
            
            const option = select.options[select.selectedIndex];
            const amountHelp = document.getElementById('amount-help');
            const durationHelp = document.getElementById('duration-help');
            
            if(option.value) {
                const min = parseFloat(option.getAttribute('data-min'));
                const max = parseFloat(option.getAttribute('data-max'));
                const minDuration = parseInt(option.getAttribute('data-min-duration'));
                const maxDuration = parseInt(option.getAttribute('data-max-duration'));
                
                if (amountHelp) amountHelp.textContent = `Range: Rs. ${min.toLocaleString('en-PK')} to Rs. ${max.toLocaleString('en-PK')}`;
                if (durationHelp) durationHelp.textContent = `Range: ${minDuration} to ${maxDuration} months`;
            }
            calculateEMI();
        }

        function calculateEMI() {
            const select = document.getElementById('loan_type');
            if (!select) return; // Form not rendered
            
            const option = select.options[select.selectedIndex];
            const amountInput = document.getElementById('amount');
            const durationInput = document.getElementById('duration');
            
            if (!amountInput || !durationInput) return;
            
            const amount = parseFloat(amountInput.value) || 0;
            const duration = parseInt(durationInput.value) || 0;
            
            const emiDisplay = document.getElementById('emi-display');
            const totalDisplay = document.getElementById('total-payable-display');
            const principalDisplay = document.getElementById('principal-display');
            const interestDisplay = document.getElementById('interest-display');
            
            if(!option.value || amount <= 0 || duration <= 0) {
                if (emiDisplay) emiDisplay.textContent = 'Rs. 0';
                if (totalDisplay) totalDisplay.textContent = 'Rs. 0';
                if (principalDisplay) principalDisplay.textContent = 'Rs. 0';
                if (interestDisplay) interestDisplay.textContent = 'Rs. 0';
                return;
            }
            
            const rate = parseFloat(option.getAttribute('data-rate'));
            const monthlyRate = rate / 100 / 12;
            
            let emi;
            if(monthlyRate === 0) {
                emi = amount / duration;
            } else {
                emi = (amount * monthlyRate * Math.pow(1 + monthlyRate, duration)) /
                      (Math.pow(1 + monthlyRate, duration) - 1);
            }
            
            const totalPayable = emi * duration;
            const interest = totalPayable - amount;
            
            if (emiDisplay) emiDisplay.textContent = 'Rs. ' + emi.toLocaleString('en-PK', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            if (totalDisplay) totalDisplay.textContent = 'Rs. ' + totalPayable.toLocaleString('en-PK', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            if (principalDisplay) principalDisplay.textContent = 'Rs. ' + amount.toLocaleString('en-PK', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            if (interestDisplay) interestDisplay.textContent = 'Rs. ' + interest.toLocaleString('en-PK', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        }

        // Initialize on page load only if form exists
        window.addEventListener('load', function() {
            const select = document.getElementById('loan_type');
            if (select) {
                updateLoanInfo();
            }
        });
    </script>
</body>
</html>
