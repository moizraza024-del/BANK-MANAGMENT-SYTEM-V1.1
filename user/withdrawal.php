<?php
session_start();
include('../includes/config.php');

if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = $success = '';

// Get user current balance
$user_sql = "SELECT * FROM users WHERE id='$user_id'";
$user_result = $conn->query($user_sql);
$user = $user_result->fetch_assoc();

if(isset($_POST['withdraw'])) {
    $amount = floatval($_POST['amount']);
    $account_type = $_POST['account_type'];
    $description = $conn->real_escape_string($_POST['description']);
    $password = $_POST['password'];
    
    // Verify password first - hash with SHA-256 to match database storage
    $hashed_password = hash('sha256', $password);
    $password_sql = "SELECT * FROM users WHERE id='$user_id' AND password='$hashed_password'";
    $password_result = $conn->query($password_sql);
    
    if($password_result->num_rows == 0) {
        $error = "Invalid password! Please enter your correct password.";
    } else {
        // Check available balance
        $available_balance = $account_type == 'main' ? $user['main_balance'] : $user['saving_balance'];
        
        if($amount <= 0) {
            $error = "Please enter a valid amount!";
        } elseif($amount < 100) {
            $error = "Minimum withdrawal amount is Rs. 100!";
        } elseif($amount > $available_balance) {
            $error = "Insufficient balance! Available: Rs. " . number_format($available_balance, 2);
        } else {
            // DONO CASES MEIN ADMIN APPROVAL REQUIRED HAI
            if($account_type == 'saving') {
                // Saving account se withdrawal - ADMIN APPROVAL REQUIRED
                $transaction_description = "Transfer to Main Account: " . $description;
                $insert_sql = "INSERT INTO transactions (user_id, type, account_type, amount, remarks, status)
                        VALUES ('$user_id', 'withdrawal', 'saving', '$amount', '$transaction_description', 'pending')";
                
                if($conn->query($insert_sql)) {
                    $success = "Withdrawal request from Saving Account submitted successfully! Waiting for admin approval.";
                } else {
                    $error = "Error submitting withdrawal request: " . $conn->error;
                }
            } else {
                // Main account se withdrawal (bank transfer) - ADMIN APPROVAL REQUIRED
                $bank_name = $conn->real_escape_string($_POST['bank_name'] ?? '');
                $account_number = $conn->real_escape_string($_POST['account_number'] ?? '');
                $account_holder = $conn->real_escape_string($_POST['account_holder'] ?? '');
                
                // Combine bank details into a single text field for SQL Server
                $bank_details = "Bank: $bank_name, Account: $account_number, Holder: $account_holder";
                
                $insert_sql = "INSERT INTO transactions (user_id, type, account_type, amount, remarks, status, bank_details)
                        VALUES ('$user_id', 'withdrawal', 'main', '$amount', '$description', 'pending',
                        '$bank_details')";
                
                if($conn->query($insert_sql)) {
                    $success = "Withdrawal request submitted successfully! Waiting for admin approval.";
                } else {
                    $error = "Error submitting withdrawal request: " . $conn->error;
                }
            }
        }
    }
    
    // Refresh user data
    $user_result = $conn->query($user_sql);
    $user = $user_result->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Withdrawal - Moiz Bank</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: #f5f6fa;
            min-height: 100vh;
        }

        .user-container {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 280px;
            background: linear-gradient(135deg, #667eea, #764ba2);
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

        .nav-item:hover {
            background: rgba(255,255,255,0.1);
            border-left-color: #ffd43b;
        }

        .nav-item.active {
            background: rgba(255,255,255,0.1);
            border-left-color: #ffd43b;
        }

        .nav-icon {
            margin-right: 15px;
            font-size: 1.2rem;
            width: 20px;
            text-align: center;
        }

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
            color: #2d3436;
            font-weight: 700;
        }

        .logout-btn {
            background: #ff6b6b;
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

        .card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            padding: 30px;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2d3436;
        }

        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }

        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            border-color: #667eea;
            outline: none;
        }

        .submit-btn {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);
        }

        .balance-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .balance-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            text-align: center;
        }

        .balance-card.main {
            border-left: 4px solid #667eea;
        }

        .balance-card.saving {
            border-left: 4px solid #51cf66;
        }

        .error {
            background: #ffeaea;
            color: #e74c3c;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #e74c3c;
        }

        .success {
            background: #eaffea;
            color: #27ae60;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #27ae60;
        }

        .info-box {
            background: #e3f2fd;
            color: #1565c0;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #2196f3;
        }

        .bank-details {
            background: #f3e5f5;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
            display: none;
        }

        .warning-box {
            background: #fff3cd;
            color: #856404;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #ffc107;
        }

        @media (max-width: 768px) {
            .user-container {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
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
                <a href="dashboard.php" class="nav-item">
                    <span class="nav-icon">📊</span> Dashboard
                </a>
                <a href="deposit.php" class="nav-item">
                    <span class="nav-icon">💰</span> Deposit
                </a>
                <a href="withdrawal.php" class="nav-item active">
                    <span class="nav-icon">💳</span> Withdrawal
                </a>
                <a href="history.php" class="nav-item">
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
                <h1 class="page-title">Withdraw Funds</h1>
                <a href="logout.php" class="logout-btn">🚪 Logout</a>
            </div>

            <!-- Current Balances -->
            <div class="balance-info">
                <div class="balance-card main">
                    <div style="font-size: 0.9rem; color: #666;">Main Balance</div>
                    <div style="font-size: 1.5rem; font-weight: bold; color: #2d3436;">
                        Rs. <?php echo number_format($user['main_balance'], 2); ?>
                    </div>
                    <div style="font-size: 0.8rem; color: #27ae60; margin-top: 5px;">Withdraw to any bank</div>
                </div>
                <div class="balance-card saving">
                    <div style="font-size: 0.9rem; color: #666;">Saving Balance</div>
                    <div style="font-size: 1.5rem; font-weight: bold; color: #2d3436;">
                        Rs. <?php echo number_format($user['saving_balance'], 2); ?>
                    </div>
                    <div style="font-size: 0.8rem; color: #ff9800; margin-top: 5px;">Transfer to Main Account</div>
                </div>
            </div>

            <!-- Withdrawal Form -->
            <div class="card">
                <h2 style="margin-bottom: 20px; color: #2d3436;">Withdraw Funds</h2>
                
                <?php if($error): ?>
                    <div class="error">❌ <?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if($success): ?>
                    <div class="success">✅ <?php echo $success; ?></div>
                <?php endif; ?>

                <div class="warning-box">
                    ⚠️ <strong>Important:</strong> ALL withdrawal requests require admin approval. Funds will be processed after verification.
                </div>

                <div class="info-box">
                    💡 <strong>Withdrawal Rules:</strong><br>
                    • <strong>Saving Account:</strong> Transfer to Main Account (Admin approval required)<br>
                    • <strong>Main Account:</strong> Withdraw to bank account (Admin approval required)<br>
                    • Password verification required for security<br>
                    • Minimum withdrawal: Rs. 100<br>
                    • Processing time: 2-6 hours after approval
                </div>

                <form method="POST">
                    <div class="form-group">
                        <label for="account_type">Select Account *</label>
                        <select id="account_type" name="account_type" required onchange="toggleBankDetails()">
                            <option value="">Choose account type</option>
                            <option value="main" <?php echo (isset($_POST['account_type']) && $_POST['account_type'] == 'main') ? 'selected' : ''; ?>>Main Account (Withdraw to bank)</option>
                            <option value="saving" <?php echo (isset($_POST['account_type']) && $_POST['account_type'] == 'saving') ? 'selected' : ''; ?>>Saving Account (Transfer to Main Account)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="amount">Amount (Rs.) *</label>
                        <input type="number" id="amount" name="amount" step="0.01" min="100" required 
                               placeholder="Minimum Rs. 100" value="<?php echo isset($_POST['amount']) ? $_POST['amount'] : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="description">Description *</label>
                        <textarea id="description" name="description" rows="2" required 
                                  placeholder="Purpose of withdrawal"><?php echo isset($_POST['description']) ? $_POST['description'] : ''; ?></textarea>
                    </div>

                    <!-- Bank Details (Only for Main Account withdrawal) -->
                    <div id="bankDetails" class="bank-details">
                        <h3 style="margin-bottom: 15px; color: #7e57c2;">🏦 Bank Transfer Details</h3>
                        <div class="form-group">
                            <label for="bank_name">Bank Name *</label>
                            <input type="text" id="bank_name" name="bank_name" 
                                   value="<?php echo isset($_POST['bank_name']) ? $_POST['bank_name'] : ''; ?>"
                                   placeholder="e.g., HBL, UBL, MCB">
                        </div>
                        <div class="form-group">
                            <label for="account_number">Account Number *</label>
                            <input type="text" id="account_number" name="account_number" 
                                   value="<?php echo isset($_POST['account_number']) ? $_POST['account_number'] : ''; ?>"
                                   placeholder="Receiver's account number">
                        </div>
                        <div class="form-group">
                            <label for="account_holder">Account Holder Name *</label>
                            <input type="text" id="account_holder" name="account_holder" 
                                   value="<?php echo isset($_POST['account_holder']) ? $_POST['account_holder'] : ''; ?>"
                                   placeholder="Receiver's full name">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">Confirm Your Password *</label>
                        <input type="password" id="password" name="password" required 
                               placeholder="Enter your account password for security">
                    </div>

                    <button type="submit" name="withdraw" class="submit-btn">🔒 Submit Withdrawal Request</button>
                </form>
            </div>

            <div class="card">
                <h3 style="margin-bottom: 15px; color: #2d3436;">📋 Approval Process</h3>
                <div style="color: #666; line-height: 1.6;">
                    <p><strong>Step 1:</strong> Submit withdrawal request with password verification</p>
                    <p><strong>Step 2:</strong> Admin reviews and approves the request</p>
                    <p><strong>Step 3:</strong> Funds are transferred after approval</p>
                    <p><strong>Step 4:</strong> You receive notification when completed</p>
                    <p><strong>Support:</strong> Contact admin for urgent requests</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleBankDetails() {
            const accountType = document.getElementById('account_type').value;
            const bankDetails = document.getElementById('bankDetails');
            const bankInputs = bankDetails.querySelectorAll('input[required]');
            
            if(accountType === 'main') {
                bankDetails.style.display = 'block';
                // Bank fields required karo
                document.getElementById('bank_name').required = true;
                document.getElementById('account_number').required = true;
                document.getElementById('account_holder').required = true;
            } else {
                bankDetails.style.display = 'none';
                // Bank fields optional karo
                document.getElementById('bank_name').required = false;
                document.getElementById('account_number').required = false;
                document.getElementById('account_holder').required = false;
            }
        }

        // Page load pe check karo
        document.addEventListener('DOMContentLoaded', function() {
            toggleBankDetails();
        });

        // Real-time balance check
        document.getElementById('account_type').addEventListener('change', function() {
            const accountType = this.value;
            const mainBalance = <?php echo $user['main_balance']; ?>;
            const savingBalance = <?php echo $user['saving_balance']; ?>;
            
            const maxAmount = accountType === 'main' ? mainBalance : savingBalance;
            document.getElementById('amount').max = maxAmount;
        });

        document.getElementById('amount').addEventListener('input', function() {
            const accountType = document.getElementById('account_type').value;
            const amount = parseFloat(this.value);
            
            if(accountType && amount >= 100) {
                const mainBalance = <?php echo $user['main_balance']; ?>;
                const savingBalance = <?php echo $user['saving_balance']; ?>;
                const maxAmount = accountType === 'main' ? mainBalance : savingBalance;
                
                if(amount > maxAmount) {
                    this.style.borderColor = '#e74c3c';
                } else {
                    this.style.borderColor = '#51cf66';
                }
            }
        });

        // Form submission validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const accountType = document.getElementById('account_type').value;
            const amount = parseFloat(document.getElementById('amount').value);
            
            if(!accountType) {
                alert('Please select account type');
                e.preventDefault();
                return;
            }
            
            if(accountType === 'main') {
                const bankName = document.getElementById('bank_name').value;
                const accNumber = document.getElementById('account_number').value;
                const accHolder = document.getElementById('account_holder').value;
                
                if(!bankName || !accNumber || !accHolder) {
                    alert('Please fill all bank details for main account withdrawal');
                    e.preventDefault();
                    return;
                }
            }
            
            if(amount < 100) {
                alert('Minimum withdrawal amount is Rs. 100');
                e.preventDefault();
                return;
            }
            
            // Confirmation dialog
            const action = accountType === 'saving' ? 
                'Saving to Main Account transfer' : 
                'Bank account withdrawal';
            
            if(!confirm(`Submit ${action} request for Rs. ${amount}?\n\nThis requires admin approval.`)) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>