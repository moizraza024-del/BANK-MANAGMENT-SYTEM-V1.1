<?php
include 'includes/config.php';

echo "Simple loan status check...\n";

// Just count loans by status
$sql = "SELECT status, COUNT(*) as count FROM loans GROUP BY status";
$stmt = sqlsrv_query($sqlsrv_conn, $sql);
if($stmt) {
    while($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        echo $row['status'] . ": " . $row['count'] . " loans\n";
    }
}

// Check if there's a loan with status 'approved'
$sql2 = "SELECT id, user_id, amount, approved_at FROM loans WHERE status = 'approved'";
$stmt2 = sqlsrv_query($sqlsrv_conn, $sql2);
if($stmt2) {
    $approved_count = 0;
    while($row2 = sqlsrv_fetch_array($stmt2, SQLSRV_FETCH_ASSOC)) {
        $approved_count++;
        echo "\nApproved loan found:\n";
        echo "  ID: " . $row2['id'] . "\n";
        echo "  User ID: " . $row2['user_id'] . "\n";
        echo "  Amount: " . $row2['amount'] . "\n";
        echo "  Approved At: " . ($row2['approved_at'] ? $row2['approved_at']->format('Y-m-d H:i:s') : 'NULL') . "\n";
    }
    if($approved_count == 0) {
        echo "\nNo approved loans found.\n";
    }
}

// Check repayment schedules
$sql3 = "SELECT loan_id, COUNT(*) as count FROM loan_repayments GROUP BY loan_id";
$stmt3 = sqlsrv_query($sqlsrv_conn, $sql3);
if($stmt3) {
    echo "\nRepayment schedules:\n";
    $total_schedules = 0;
    while($row3 = sqlsrv_fetch_array($stmt3, SQLSRV_FETCH_ASSOC)) {
        $total_schedules++;
        echo "  Loan ID " . $row3['loan_id'] . ": " . $row3['count'] . " repayments\n";
    }
    if($total_schedules == 0) {
        echo "  No repayment schedules found.\n";
    }
}

echo "\nDone.\n";
?>