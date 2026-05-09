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
$user_sql = "SELECT * FROM users WHERE id = ?";
$user_params = array($user_id);
$user_stmt = sqlsrv_query($conn->getConnection(), $user_sql, $user_params);

if($user_stmt === false) {
    die("Query failed: " . print_r(sqlsrv_errors(), true));
}

$user = sqlsrv_fetch_array($user_stmt, SQLSRV_FETCH_ASSOC);

// Get bank details for deposit instructions
$bank_sql = "SELECT TOP 1 bank_name, account_number, account_holder_name FROM bank_settings WHERE is_active = 1 ORDER BY updated_at DESC";
$bank_stmt = sqlsrv_query($conn->getConnection(), $bank_sql);
$bank_details = null;
if($bank_stmt !== false) {
    $bank_details = sqlsrv_fetch_array($bank_stmt, SQLSRV_FETCH_ASSOC);
}

if(isset($_POST['deposit'])) {
    $amount = floatval($_POST['amount']);
    $account_type = $_POST['account_type'];
    $description = $_POST['description'];
    
    if($amount <= 0) {
        $error = "Please enter a valid amount!";
    } else {
        // Handle file upload
        $proof_image = '';
        if(isset($_FILES['proof']) && $_FILES['proof']['error'] == 0) {
            $proof_dir = "../uploads/proofs/";
            if(!is_dir($proof_dir)) {
                mkdir($proof_dir, 0777, true);
            }
            
            // Generate unique filename
            $file_extension = pathinfo($_FILES['proof']['name'], PATHINFO_EXTENSION);
            $proof_name = time() . '_' . uniqid() . '.' . $file_extension;
            $proof_path = $proof_dir . $proof_name;
            
            // Check if file is an image
            $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
            if(in_array(strtolower($file_extension), $allowed_types)) {
                if(move_uploaded_file($_FILES['proof']['tmp_name'], $proof_path)) {
                    $proof_image = $proof_name; // Store only filename, not full path
                } else {
                    $error = "Error uploading file. Please try again.";
                }
            } else {
                $error = "Only JPG, PNG, GIF, and PDF files are allowed.";
            }
        } else {
            $error = "Please upload payment proof screenshot or receipt.";
        }
        
        if(empty($error)) {
            // Insert transaction with proof_image column (matching admin expectation)
            $sql = "INSERT INTO transactions (user_id, type, account_type, amount, remarks, proof_image, status, created_at)
                    VALUES (?, 'deposit', ?, ?, ?, ?, 'pending', GETDATE())";
            
            $params = array($user_id, $account_type, $amount, $description, $proof_image);
            $stmt = sqlsrv_query($conn->getConnection(), $sql, $params);
            
            if($stmt !== false) {
                $success = "Deposit request submitted successfully! Waiting for admin approval.";
            } else {
                $error = "Error submitting deposit request: " . print_r(sqlsrv_errors(), true);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Make Deposit - Moiz Bank</title>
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

        .deposit-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .deposit-card {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }

        .form-title {
            font-size: 1.5rem;
            color: #2d3436;
            margin-bottom: 30px;
            text-align: center;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 600;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: border 0.3s ease;
        }

        .form-control:focus {
            border-color: #667eea;
            outline: none;
        }

        .radio-group {
            display: flex;
            gap: 20px;
            margin-top: 10px;
        }

        .radio-option {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .radio-option input[type="radio"] {
            width: 18px;
            height: 18px;
        }

        .file-upload {
            border: 2px dashed #ddd;
            border-radius: 8px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: border 0.3s ease;
        }

        .file-upload:hover {
            border-color: #667eea;
        }

        .file-upload input[type="file"] {
            display: none;
        }

        .upload-label {
            display: block;
            color: #667eea;
            font-weight: 600;
            cursor: pointer;
        }

        .upload-hint {
            color: #888;
            font-size: 0.9rem;
            margin-top: 10px;
        }

        .btn-submit {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: transform 0.3s ease;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-weight: 600;
        }

        .alert-success {
            background: rgba(81, 207, 102, 0.1);
            color: #51cf66;
            border: 1px solid rgba(81, 207, 102, 0.3);
        }

        .alert-error {
            background: rgba(255, 107, 107, 0.1);
            color: #ff6b6b;
            border: 1px solid rgba(255, 107, 107, 0.3);
        }

        .balance-info {
            background: rgba(102, 126, 234, 0.05);
            border: 1px solid rgba(102, 126, 234, 0.2);
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
        }

        .balance-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .balance-row:last-child {
            margin-bottom: 0;
        }

        .balance-label {
            color: #555;
        }

        .balance-value {
            font-weight: 600;
            color: #2d3436;
        }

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
                border-bottom-color: #ffd43b;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 20px;
            }
            
            .deposit-card {
                padding: 25px;
            }
            
            .radio-group {
                flex-direction: column;
                gap: 10px;
            }
        }

        /* Bank Details Styles */
        .bank-details {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            color: white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            position: relative;
            overflow: hidden;
        }

        .bank-details::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200px;
            height: 200px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
        }

        .bank-details::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -30%;
            width: 150px;
            height: 150px;
            background: rgba(255,255,255,0.05);
            border-radius: 50%;
        }

        .bank-details-header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            position: relative;
            z-index: 1;
        }

        .bank-icon {
            font-size: 2rem;
            margin-right: 15px;
            background: rgba(255,255,255,0.2);
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .bank-title {
            font-size: 1.5rem;
            font-weight: 700;
        }

        .bank-subtitle {
            font-size: 0.9rem;
            opacity: 0.9;
            margin-top: 5px;
        }

        .bank-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            position: relative;
            z-index: 1;
        }

        .bank-info-item {
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            padding: 20px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
        }

        .bank-info-label {
            font-size: 0.9rem;
            opacity: 0.8;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .bank-info-value {
            font-size: 1.3rem;
            font-weight: 700;
            word-break: break-all;
        }

        .bank-note {
            margin-top: 20px;
            padding: 15px;
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            font-size: 0.9rem;
            position: relative;
            z-index: 1;
            border-left: 4px solid #ffd43b;
        }

        .bank-note strong {
            color: #ffd43b;
        }

        @media (max-width: 768px) {
            .bank-info-grid {
                grid-template-columns: 1fr;
            }
            
            .bank-details-header {
                flex-direction: column;
                text-align: center;
            }
            
            .bank-icon {
                margin-right: 0;
                margin-bottom: 15px;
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
                <div class="user-name"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></div>
                <div class="account-no">Account: <?php echo htmlspecialchars($_SESSION['account_no'] ?? 'Not Assigned'); ?></div>
            </div>
            
            <div class="nav-menu">
                <a href="dashboard.php" class="nav-item">
                    <span class="nav-icon">📊</span>
                    Dashboard
                </a>
                <a href="deposit.php" class="nav-item active">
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
                <h1 class="page-title">Make Deposit</h1>
                <a href="logout.php" class="logout-btn">🚪 Logout</a>
            </div>
            
            <div class="deposit-container">
                <?php if($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if($error): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if($bank_details): ?>
                <!-- Bank Details for Deposit -->
                <div class="bank-details">
                    <div class="bank-details-header">
                        <div class="bank-icon">🏦</div>
                        <div>
                            <div class="bank-title">Bank Transfer Details</div>
                            <div class="bank-subtitle">Send money to the following bank account for deposit</div>
                        </div>
                    </div>
                    
                    <div class="bank-info-grid">
                        <div class="bank-info-item">
                            <div class="bank-info-label">
                                <span>🏛️</span> Bank Name
                            </div>
                            <div class="bank-info-value"><?php echo htmlspecialchars($bank_details['bank_name']); ?></div>
                        </div>
                        
                        <div class="bank-info-item">
                            <div class="bank-info-label">
                                <span>🔢</span> Account Number
                            </div>
                            <div class="bank-info-value"><?php echo htmlspecialchars($bank_details['account_number']); ?></div>
                        </div>
                        
                        <div class="bank-info-item">
                            <div class="bank-info-label">
                                <span>👤</span> Account Holder Name
                            </div>
                            <div class="bank-info-value"><?php echo htmlspecialchars($bank_details['account_holder_name']); ?></div>
                        </div>
                    </div>
                    
                    <div class="bank-note">
                        <strong>Important:</strong> After making the transfer, please upload the payment proof (screenshot/receipt) in the form below. Your deposit will be processed after verification by admin.
                    </div>
                </div>
                <?php else: ?>
                <div class="alert alert-error">
                    ⚠️ Bank details are not currently available. Please contact admin for deposit instructions.
                </div>
                <?php endif; ?>
                
                <div class="balance-info">
                    <div class="balance-row">
                        <span class="balance-label">Main Account Balance:</span>
                        <span class="balance-value">Rs. <?php echo number_format($user['main_balance'] ?? 0, 2); ?></span>
                    </div>
                    <div class="balance-row">
                        <span class="balance-label">Saving Account Balance:</span>
                        <span class="balance-value">Rs. <?php echo number_format($user['saving_balance'] ?? 0, 2); ?></span>
                    </div>
                    <div class="balance-row">
                        <span class="balance-label">Total Balance:</span>
                        <span class="balance-value">$<?php echo number_format(($user['main_balance'] ?? 0) + ($user['saving_balance'] ?? 0), 2); ?></span>
                    </div>
                </div>
                
                <div class="deposit-card">
                    <h2 class="form-title">Deposit Funds</h2>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label class="form-label">Amount to Deposit ($)</label>
                            <input type="number" name="amount" class="form-control" placeholder="Enter amount" min="1" step="0.01" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Select Account</label>
                            <div class="radio-group">
                                <label class="radio-option">
                                    <input type="radio" name="account_type" value="main" checked>
                                    Main Account
                                </label>
                                <label class="radio-option">
                                    <input type="radio" name="account_type" value="saving">
                                    Saving Account
                                </label>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Description (Optional)</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="Add any notes about this deposit..."></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Payment Proof</label>
                            <div class="file-upload">
                                <input type="file" name="proof" id="proof" accept=".jpg,.jpeg,.png,.gif,.pdf" required>
                                <label for="proof" class="upload-label">📁 Click to upload proof screenshot/receipt</label>
                                <div class="upload-hint">Supported formats: JPG, PNG, GIF, PDF (Max 5MB)</div>
                            </div>
                        </div>
                        
                        <button type="submit" name="deposit" class="btn-submit">Submit Deposit Request</button>
                    </form>
                </div>
                
                <div style="margin-top: 30px; text-align: center; color: #666; font-size: 0.9rem;">
                    <p>⚠️ Note: Deposits require admin approval. Please allow 24-48 hours for processing.</p>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // File upload preview
        document.getElementById('proof').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if(file) {
                const label = document.querySelector('.upload-label');
                label.textContent = `📁 ${file.name} (${(file.size / 1024 / 1024).toFixed(2)} MB)`;
            }
        });
    </script>
</body>
</html>