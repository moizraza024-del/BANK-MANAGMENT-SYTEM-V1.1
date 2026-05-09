<?php
session_start();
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

// Get filter parameters from POST
$type_filter = $_POST['type'] ?? '';
$status_filter = $_POST['status'] ?? '';
$account_filter = $_POST['account'] ?? '';

// Build WHERE clause
$where_conditions = ["user_id = '$user_id'"];
if($type_filter) $where_conditions[] = "type = '$type_filter'";
if($status_filter) $where_conditions[] = "status = '$status_filter'";
if($account_filter) $where_conditions[] = "account_type = '$account_filter'";
$where_clause = implode(' AND ', $where_conditions);

// Get all transactions for PDF
$sql = "SELECT * FROM transactions WHERE $where_clause ORDER BY created_at DESC";
$result = $conn->query($sql);

// Calculate totals
$total_deposits = 0;
$total_withdrawals = 0;
$approved_count = 0;

if($result->num_rows > 0) {
    while($transaction = $result->fetch_assoc()) {
        if($transaction['type'] == 'deposit' && $transaction['status'] == 'approved') {
            $total_deposits += $transaction['amount'];
        } elseif($transaction['type'] == 'withdrawal' && $transaction['status'] == 'approved') {
            $total_withdrawals += $transaction['amount'];
        }
        
        if($transaction['status'] == 'approved') {
            $approved_count++;
        }
    }
    // Reset pointer
    $result->data_seek(0);
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Transaction History - <?php echo $user['full_name']; ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        .bank-name {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
        }
        .report-title {
            font-size: 18px;
            color: #34495e;
            margin-top: 10px;
        }
        .section {
            margin-bottom: 20px;
        }
        .section-title {
            font-size: 16px;
            font-weight: bold;
            background-color: #f8f9fa;
            padding: 8px;
            border-left: 4px solid #3498db;
            margin-bottom: 10px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .info-table td {
            padding: 5px 10px;
            border-bottom: 1px solid #ddd;
        }
        .info-table td:first-child {
            font-weight: bold;
            width: 40%;
        }
        .transaction-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }
        .transaction-table th {
            background-color: #34495e;
            color: white;
            padding: 8px;
            text-align: left;
            border: 1px solid #ddd;
        }
        .transaction-table td {
            padding: 8px;
            border: 1px solid #ddd;
        }
        .transaction-table tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        .deposit {
            color: #27ae60;
            font-weight: bold;
        }
        .withdrawal {
            color: #e74c3c;
            font-weight: bold;
        }
        .status-approved {
            color: #27ae60;
            font-weight: bold;
        }
        .status-pending {
            color: #f39c12;
            font-weight: bold;
        }
        .status-rejected {
            color: #e74c3c;
            font-weight: bold;
        }
        .summary {
            background-color: #ecf0f1;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
        }
        .summary-table td {
            padding: 5px 10px;
            border-bottom: 1px solid #bdc3c7;
        }
        .summary-table td:first-child {
            font-weight: bold;
            width: 60%;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            font-size: 10px;
            color: #7f8c8d;
            border-top: 1px solid #bdc3c7;
            padding-top: 10px;
        }
        .download-options {
            text-align: center;
            margin: 20px 0;
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
        }
        .download-btn {
            padding: 10px 20px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin: 5px;
            font-size: 14px;
        }
        .download-btn:hover {
            background: #2980b9;
        }
        @media print {
            .download-options { display: none; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="bank-name">MOIZ BANK</div>
        <div class="report-title">TRANSACTION HISTORY REPORT</div>
    </div>

    <div class="section">
        <div class="section-title">ACCOUNT HOLDER INFORMATION</div>
        <table class="info-table">
            <tr>
                <td>Full Name:</td>
                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
            </tr>
            <tr>
                <td>Account Number:</td>
                <td><?php echo htmlspecialchars($user['account_no']); ?></td>
            </tr>
            <tr>
                <td>Username:</td>
                <td><?php echo htmlspecialchars($user['username']); ?></td>
            </tr>
            <tr>
                <td>Account Created:</td>
                <td><?php echo date('F j, Y', strtotime($user['created_at'])); ?></td>
            </tr>
            <tr>
                <td>Main Balance:</td>
                <td>Rs. <?php echo number_format($user['main_balance'], 2); ?></td>
            </tr>
            <tr>
                <td>Saving Balance:</td>
                <td>Rs. <?php echo number_format($user['saving_balance'], 2); ?></td>
            </tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">REPORT DETAILS</div>
        <table class="info-table">
            <tr>
                <td>Generated On:</td>
                <td><?php echo date('F j, Y g:i A'); ?></td>
            </tr>
            <tr>
                <td>Total Transactions:</td>
                <td><?php echo $result->num_rows; ?></td>
            </tr>
            <tr>
                <td>Report Type:</td>
                <td>Complete History</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">TRANSACTIONS</div>
        <?php if($result->num_rows > 0): ?>
            <table class="transaction-table">
                <thead>
                    <tr>
                        <th>Date</th>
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
                        <td><?php echo date('M j, Y', strtotime($transaction['created_at'])); ?></td>
                        <td class="<?php echo $transaction['type']; ?>">
                            <?php echo ucfirst($transaction['type']); ?>
                        </td>
                        <td><?php echo ucfirst($transaction['account_type']); ?></td>
                        <td class="<?php echo $transaction['type']; ?>">
                            Rs. <?php echo number_format($transaction['amount'], 2); ?>
                        </td>
                        <td class="status-<?php echo $transaction['status']; ?>">
                            <?php echo ucfirst($transaction['status']); ?>
                        </td>
                        <td><?php echo htmlspecialchars($transaction['remarks'] ?: 'N/A'); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="text-align: center; color: #7f8c8d; font-style: italic;">
                No transactions found for the selected filters.
            </p>
        <?php endif; ?>
    </div>

    <div class="summary">
        <div class="section-title">TRANSACTION SUMMARY</div>
        <table class="summary-table">
            <tr>
                <td>Total Deposits:</td>
                <td>Rs. <?php echo number_format($total_deposits, 2); ?></td>
            </tr>
            <tr>
                <td>Total Withdrawals:</td>
                <td>Rs. <?php echo number_format($total_withdrawals, 2); ?></td>
            </tr>
            <tr>
                <td>Net Balance Change:</td>
                <td>Rs. <?php echo number_format($total_deposits - $total_withdrawals, 2); ?></td>
            </tr>
            <tr>
                <td>Total Transactions:</td>
                <td><?php echo $result->num_rows; ?></td>
            </tr>
            <tr>
                <td>Approved Transactions:</td>
                <td><?php echo $approved_count; ?></td>
            </tr>
            <tr>
                <td>Pending Transactions:</td>
                <td><?php echo $result->num_rows - $approved_count; ?></td>
            </tr>
        </table>
    </div>

    <div class="footer">
        <p>This is a computer generated report.</p>
        <p>For any discrepancies, please contact Moiz Bank support.</p>
        <p>Generated on: <?php echo date('Y-m-d H:i:s'); ?></p>
    </div>

    <div class="download-options">
        <h3>Download Options</h3>
        <button onclick="window.print()" class="download-btn">
            🖨️ Print Report (Save as PDF)
        </button>
        <button onclick="downloadAsText()" class="download-btn">
            📝 Download as Text File
        </button>
        <button onclick="window.close()" class="download-btn" style="background: #e74c3c;">
            ❌ Close Window
        </button>
    </div>

    <script>
    // Auto-print after 1 second
    window.onload = function() {
        setTimeout(function() {
            window.print();
        }, 1000);
    };

    // Function to download as text file
    function downloadAsText() {
        const content = `MOIZ BANK - TRANSACTION HISTORY REPORT
==================================================

ACCOUNT HOLDER INFORMATION:
---------------------------
Full Name: <?php echo $user['full_name']; ?>
Account Number: <?php echo $user['account_no']; ?>
Username: <?php echo $user['username']; ?>
Account Status: <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
Main Balance: Rs. <?php echo number_format($user['main_balance'], 2); ?>
Saving Balance: Rs. <?php echo number_format($user['saving_balance'], 2); ?>

REPORT DETAILS:
---------------
Generated On: <?php echo date('F j, Y g:i A'); ?>
Total Transactions: <?php echo $result->num_rows; ?>

TRANSACTION SUMMARY:
-------------------
Total Deposits: Rs. <?php echo number_format($total_deposits, 2); ?>
Total Withdrawals: Rs. <?php echo number_format($total_withdrawals, 2); ?>
Net Balance Change: Rs. <?php echo number_format($total_deposits - $total_withdrawals, 2); ?>
Total Transactions: <?php echo $result->num_rows; ?>
Approved Transactions: <?php echo $approved_count; ?>
Pending Transactions: <?php echo $result->num_rows - $approved_count; ?>

Generated on: <?php echo date('Y-m-d H:i:s'); ?>`;

        const blob = new Blob([content], { type: 'text/plain' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'transaction_report_<?php echo date('Y-m-d'); ?>_<?php echo $user['account_no']; ?>.txt';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(url);
    }

    // Keyboard shortcut for print (Ctrl+P)
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey && e.key === 'p') {
            e.preventDefault();
            window.print();
        }
    });
    </script>
</body>
</html>