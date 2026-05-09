<?php
include('../includes/config.php');

// Check if admin is logged in
if(!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Approve/Reject deposit functionality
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
        
        // Update user balance
        if($transaction['account_type'] == 'main') {
            $new_balance = $transaction['main_balance'] + $transaction['amount'];
            $update_sql = "UPDATE users SET main_balance='$new_balance' WHERE id='{$transaction['user_id']}'";
        } else {
            $new_balance = $transaction['saving_balance'] + $transaction['amount'];
            $update_sql = "UPDATE users SET saving_balance='$new_balance' WHERE id='{$transaction['user_id']}'";
        }
        
        if($conn->query($update_sql)) {
            // Update transaction status
            $update_transaction = "UPDATE transactions SET status='approved', approved_by='{$_SESSION['admin_id']}', remarks='$remarks' WHERE id='$transaction_id'";
            if($conn->query($update_transaction)) {
                $success = "Deposit approved successfully!";
            }
        }
    } elseif($action == 'reject') {
        $update_sql = "UPDATE transactions SET status='rejected', approved_by='{$_SESSION['admin_id']}', remarks='$remarks' WHERE id='$transaction_id'";
        if($conn->query($update_sql)) {
            $success = "Deposit rejected successfully!";
        }
    }
}

// First, let's check if proof_image column exists
$check_column_sql = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'transactions' AND COLUMN_NAME = 'proof_image'";
$column_result = $conn->query($check_column_sql);

if($column_result->num_rows == 0) {
    // Add the proof_image column if it doesn't exist
    $alter_sql = "ALTER TABLE transactions ADD proof_image VARCHAR(255) NULL";
    $conn->query($alter_sql);
}

// Get pending deposit requests with proof information
$deposits = $conn->query("SELECT t.*, u.full_name, u.account_no, u.main_balance, u.saving_balance 
                         FROM transactions t 
                         JOIN users u ON t.user_id = u.id 
                         WHERE t.type='deposit' AND t.status='pending' 
                         ORDER BY t.created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deposit Requests - Moiz Bank</title>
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

        .btn-info {
            background: var(--primary);
            color: white;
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

        .deposit-item {
            padding: 25px;
            border-bottom: 1px solid #f0f0f0;
        }

        .deposit-item:last-child {
            border-bottom: none;
        }

        .deposit-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .user-info {
            flex: 1;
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

        .deposit-amount {
            font-size: 1.3rem;
            font-weight: 700;
            color: #27ae60;
            margin: 10px 0;
        }

        .deposit-details {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
        }

        .proof-section {
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            border: 2px dashed #ddd;
        }

        .proof-title {
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--dark);
            font-size: 1.1rem;
        }

        .proof-image {
            max-width: 100%;
            max-height: 300px;
            border-radius: 8px;
            cursor: pointer;
            transition: transform 0.3s ease;
            border: 2px solid #e1e1e1;
        }

        .proof-image:hover {
            transform: scale(1.02);
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            justify-content: flex-end;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.9);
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

        .image-modal-content {
            background: transparent;
            max-width: 95%;
            max-height: 95%;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
        }

        .image-modal-content img {
            max-width: 100%;
            max-height: 90vh;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }

        .close-btn {
            position: absolute;
            top: -40px;
            right: 0;
            background: var(--danger);
            color: white;
            border: none;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            font-size: 18px;
            cursor: pointer;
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

        .no-data {
            text-align: center;
            padding: 40px;
            color: #666;
        }

        .proof-placeholder {
            padding: 40px;
            text-align: center;
            background: #e9ecef;
            border-radius: 8px;
            color: #6c757d;
            border: 2px dashed #adb5bd;
        }

        .debug-info {
            background: #fff3cd;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            font-family: monospace;
            font-size: 12px;
            display: none;
        }

        @media (max-width: 768px) {
            .admin-container {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
            }
            .deposit-header {
                flex-direction: column;
            }
            .action-buttons {
                margin-top: 15px;
                width: 100%;
                justify-content: space-between;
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
                <a href="deposits.php" class="nav-item active">
                    <span class="nav-icon">💰</span> Deposit Requests
                </a>
                <a href="withdrawals.php" class="nav-item">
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
                <h1 class="page-title">Deposit Requests</h1>
                <a href="dashboard.php" class="btn btn-primary">← Back to Dashboard</a>
            </div>

            <?php if(isset($success)): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Pending Deposit Requests (<?php echo $deposits->num_rows; ?>)</h2>
                </div>
                <div class="card-body">
                    <?php if($deposits->num_rows > 0): ?>
                        <?php while($deposit = $deposits->fetch_assoc()): ?>
                        <div class="deposit-item">
                            <div class="deposit-header">
                                <div class="user-info">
                                    <div class="user-name"><?php echo $deposit['full_name']; ?></div>
                                    <div class="account-info">
                                        Account: <strong><?php echo $deposit['account_no']; ?></strong> | 
                                        Type: <strong><?php echo ucfirst($deposit['account_type']); ?> Account</strong>
                                    </div>
                                    <div class="deposit-amount">Rs. <?php echo number_format($deposit['amount'], 2); ?></div>
                                </div>
                            </div>
                            
                            <div class="deposit-details">
                                <strong>Current Balance:</strong> 
                                Main: Rs. <?php echo number_format($deposit['main_balance'], 2); ?> | 
                                Saving: Rs. <?php echo number_format($deposit['saving_balance'], 2); ?><br>
                                <strong>Date:</strong> <?php echo date('M j, Y g:i A', strtotime($deposit['created_at'])); ?>
                                <?php if(!empty($deposit['reference'])): ?>
                                    <br><strong>Reference:</strong> <?php echo $deposit['reference']; ?>
                                <?php endif; ?>
                            </div>

                            <!-- Proof Section -->
                            <div class="proof-section">
                                <div class="proof-title">📷 Deposit Proof:</div>
                                <?php 
                                $proofImage = $deposit['proof_image'];
                                
                                // Try multiple possible paths for the proof image
                                $possiblePaths = array(
                                    '../uploads/proofs/' . $proofImage,
                                    'uploads/proofs/' . $proofImage,
                                    '../uploads/' . $proofImage,
                                    'uploads/' . $proofImage,
                                    '../proofs/' . $proofImage,
                                    'proofs/' . $proofImage,
                                    '../' . $proofImage,
                                    $proofImage
                                );
                                
                                $proofPath = null;
                                foreach ($possiblePaths as $path) {
                                    if (!empty($proofImage) && file_exists($path)) {
                                        $proofPath = $path;
                                        break;
                                    }
                                }
                                ?>
                                
                                <?php if(!empty($proofPath)): ?>
                                    <img src="<?php echo $proofPath; ?>" 
                                         alt="Deposit Proof" 
                                         class="proof-image"
                                         onclick="openImageModal('<?php echo $proofPath; ?>')"
                                         onerror="this.style.display='none'; document.getElementById('proof-error-<?php echo $deposit['id']; ?>').style.display='block'">
                                    
                                    <div style="margin-top: 10px;">
                                        <button class="btn btn-info" onclick="openImageModal('<?php echo $proofPath; ?>')">
                                            🔍 View Full Size
                                        </button>
                                        <a href="<?php echo $proofPath; ?>" download class="btn btn-primary">
                                            📥 Download Proof
                                        </a>
                                    </div>
                                    
                                    <!-- Error fallback -->
                                    <div id="proof-error-<?php echo $deposit['id']; ?>" style="display: none; color: var(--danger); margin-top: 10px;">
                                        ❌ Image failed to load. <a href="<?php echo $proofPath; ?>" target="_blank">Try opening directly</a>
                                    </div>
                                    
                                <?php elseif(!empty($proofImage)): ?>
                                    <div class="proof-placeholder">
                                        <p>⚠️ Proof image not found on server</p>
                                        <small>Filename: <?php echo $proofImage; ?></small>
                                        <br>
                                        <a href="javascript:void(0)" onclick="checkImagePath('<?php echo $proofImage; ?>')" class="btn btn-info" style="margin-top: 10px;">
                                            🔍 Check Image Path
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <div class="proof-placeholder">
                                        <p>📷 No proof image uploaded for this deposit</p>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="action-buttons">
                                <button class="btn btn-success" onclick="openModal('approve', <?php echo $deposit['id']; ?>)">
                                    ✅ Approve
                                </button>
                                <button class="btn btn-danger" onclick="openModal('reject', <?php echo $deposit['id']; ?>)">
                                    ❌ Reject
                                </button>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="no-data">
                            <h3>No pending deposit requests</h3>
                            <p>All deposit requests have been processed</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Action Modal -->
    <div id="actionModal" class="modal">
        <div class="modal-content">
            <h3 class="modal-title" id="modalTitle">Approve Deposit</h3>
            <form method="POST" id="actionForm">
                <input type="hidden" name="transaction_id" id="transactionId">
                <input type="hidden" name="action" id="actionType">
                
                <div class="form-group">
                    <label class="form-label">Remarks (Optional)</label>
                    <textarea name="remarks" class="form-control" rows="3" placeholder="Add remarks..."></textarea>
                </div>
                
                <div class="modal-buttons">
                    <button type="button" class="btn" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn" id="submitBtn">Confirm</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Image Modal -->
    <div id="imageModal" class="modal">
        <div class="image-modal-content">
            <button class="close-btn" onclick="closeImageModal()">×</button>
            <img id="modalImage" src="" alt="Proof Image">
        </div>
    </div>

    <script>
        function openModal(action, transactionId) {
            const modal = document.getElementById('actionModal');
            const modalTitle = document.getElementById('modalTitle');
            const actionType = document.getElementById('actionType');
            const transactionIdInput = document.getElementById('transactionId');
            const submitBtn = document.getElementById('submitBtn');
            
            if(action === 'approve') {
                modalTitle.textContent = 'Approve Deposit';
                submitBtn.textContent = 'Approve';
                submitBtn.className = 'btn btn-success';
            } else {
                modalTitle.textContent = 'Reject Deposit';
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

        function openImageModal(imageSrc) {
            const modal = document.getElementById('imageModal');
            const modalImage = document.getElementById('modalImage');
            modalImage.src = imageSrc;
            modal.style.display = 'flex';
        }

        function closeImageModal() {
            document.getElementById('imageModal').style.display = 'none';
        }

        function checkImagePath(filename) {
            alert('Image filename: ' + filename + '\n\nPlease check if the file exists in your uploads directory.');
        }

        // Close modals when clicking outside
        window.addEventListener('click', function(event) {
            const actionModal = document.getElementById('actionModal');
            const imageModal = document.getElementById('imageModal');
            
            if(event.target === actionModal) {
                closeModal();
            }
            if(event.target === imageModal) {
                closeImageModal();
            }
        });

        // Close image modal with Escape key
        document.addEventListener('keydown', function(event) {
            if(event.key === 'Escape') {
                closeImageModal();
                closeModal();
            }
        });
    </script>
</body>
</html>