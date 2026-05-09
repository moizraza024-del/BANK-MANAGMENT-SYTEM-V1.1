<?php
// Database connection (must be included before using these functions)
// include('config.php');

/**
 * Check if a user has an active loan suspension
 * @param int $user_id User ID
 * @param mysqli $conn Database connection
 * @return bool True if user is suspended, false otherwise
 */
function isUserSuspended($user_id, $conn) {
    $result = $conn->query("SELECT COUNT(*) as count FROM loan_suspensions WHERE user_id = $user_id AND is_active = 1");
    $count = $result->fetch_assoc()['count'];
    return $count > 0;
}

/**
 * Get active suspensions for a user
 * @param int $user_id User ID
 * @param mysqli $conn Database connection
 * @return array Array of suspension records
 */
function getUserSuspensions($user_id, $conn) {
    $result = $conn->query("SELECT * FROM loan_suspensions WHERE user_id = $user_id AND is_active = 1");
    $suspensions = [];
    while($row = $result->fetch_assoc()) {
        $suspensions[] = $row;
    }
    return $suspensions;
}

/**
 * Calculate monthly installment amount
 * @param float $amount Total loan amount
 * @param float $interest_rate Annual interest rate (%)
 * @param int $duration_months Loan duration in months
 * @return float Monthly installment amount
 */
function calculateMonthlyInstallment($amount, $interest_rate, $duration_months) {
    $monthly_rate = $interest_rate / 100 / 12;
    if($monthly_rate == 0) {
        return $amount / $duration_months;
    }
    $installment = ($amount * $monthly_rate * pow(1 + $monthly_rate, $duration_months)) / 
                   (pow(1 + $monthly_rate, $duration_months) - 1);
    return round($installment, 2);
}

/**
 * Calculate total payable amount (principal + interest)
 * @param float $amount Loan amount
 * @param float $interest_rate Annual interest rate (%)
 * @param int $duration_months Duration in months
 * @return float Total payable amount
 */
function calculateTotalPayable($amount, $interest_rate, $duration_months) {
    $monthly_installment = calculateMonthlyInstallment($amount, $interest_rate, $duration_months);
    return round($monthly_installment * $duration_months, 2);
}

/**
 * Get outstanding balance for a loan
 * @param int $loan_id Loan ID
 * @param mysqli $conn Database connection
 * @return float Outstanding amount
 */
function getOutstandingBalance($loan_id, $conn) {
    $result = $conn->query("SELECT SUM(amount - paid_amount) as balance FROM loan_repayments 
                           WHERE loan_id = $loan_id AND status IN ('pending', 'partial', 'overdue')");
    $balance = $result->fetch_assoc()['balance'];
    return $balance ?? 0;
}

/**
 * Get number of overdue payments for a loan
 * @param int $loan_id Loan ID
 * @param mysqli $conn Database connection
 * @return int Number of overdue payments
 */
function getOverduePaymentCount($loan_id, $conn) {
    $result = $conn->query("SELECT COUNT(*) as count FROM loan_repayments 
                           WHERE loan_id = $loan_id AND status = 'overdue'");
    return $result->fetch_assoc()['count'];
}

/**
 * Check if a loan has overdue payments
 * @param int $loan_id Loan ID
 * @param mysqli $conn Database connection
 * @return bool True if loan has overdue payments
 */
function hasOverduePayments($loan_id, $conn) {
    return getOverduePaymentCount($loan_id, $conn) > 0;
}

/**
 * Get user's total outstanding loan amount
 * @param int $user_id User ID
 * @param mysqli $conn Database connection
 * @return float Total outstanding amount
 */
function getUserOutstandingLoans($user_id, $conn) {
    $result = $conn->query("SELECT SUM(lr.amount - lr.paid_amount) as balance 
                           FROM loan_repayments lr
                           JOIN loans l ON lr.loan_id = l.id
                           WHERE l.user_id = $user_id AND lr.status IN ('pending', 'partial', 'overdue')");
    $balance = $result->fetch_assoc()['balance'];
    return $balance ?? 0;
}

/**
 * Get active loans for a user
 * @param int $user_id User ID
 * @param mysqli $conn Database connection
 * @return array Array of loan records
 */
function getUserActiveLoans($user_id, $conn) {
    $result = $conn->query("SELECT l.*, lt.name as loan_type_name 
                           FROM loans l
                           JOIN loan_types lt ON l.loan_type_id = lt.id
                           WHERE l.user_id = $user_id AND l.status IN ('active', 'approved')");
    $loans = [];
    while($row = $result->fetch_assoc()) {
        $loans[] = $row;
    }
    return $loans;
}

/**
 * Check if user can apply for a new loan
 * @param int $user_id User ID
 * @param float $requested_amount Amount requested
 * @param int $max_amount Maximum allowed amount for this loan type
 * @param mysqli $conn Database connection
 * @return array Array with ['allowed' => bool, 'message' => string]
 */
function canUserApplyForLoan($user_id, $requested_amount, $max_amount, $conn) {
    // Check if user is suspended
    if(isUserSuspended($user_id, $conn)) {
        return ['allowed' => false, 'message' => 'Your account is suspended due to overdue loan payments'];
    }
    
    // Check if amount exceeds maximum
    if($requested_amount > $max_amount) {
        return ['allowed' => false, 'message' => 'Requested amount exceeds maximum allowed limit'];
    }
    
    // Check if user has existing overdue payments
    $overdue = $conn->query("SELECT COUNT(*) as count FROM loan_repayments lr
                            JOIN loans l ON lr.loan_id = l.id
                            WHERE l.user_id = $user_id AND lr.status = 'overdue'");
    $overdue_count = $overdue->fetch_assoc()['count'];
    
    if($overdue_count > 0) {
        return ['allowed' => false, 'message' => 'You have overdue loan payments. Please clear them before applying for a new loan'];
    }
    
    return ['allowed' => true, 'message' => 'Eligible for loan'];
}

/**
 * Get loan details with all related information
 * @param int $loan_id Loan ID
 * @param mysqli $conn Database connection
 * @return array Detailed loan information
 */
function getLoanDetails($loan_id, $conn) {
    $loan = $conn->query("SELECT l.*, u.full_name, u.username, u.account_no,
                         lt.name as loan_type_name, lt.interest_rate as type_interest_rate,
                         a.username as approved_by_name
                         FROM loans l
                         JOIN users u ON l.user_id = u.id
                         JOIN loan_types lt ON l.loan_type_id = lt.id
                         LEFT JOIN admins a ON l.approved_by = a.id
                         WHERE l.id = $loan_id")->fetch_assoc();
    
    if($loan) {
        // Add repayment schedule
        $repayments = $conn->query("SELECT * FROM loan_repayments WHERE loan_id = $loan_id ORDER BY installment_number");
        $loan['repayments'] = [];
        while($rep = $repayments->fetch_assoc()) {
            $loan['repayments'][] = $rep;
        }
        
        // Add summary stats
        $loan['outstanding_balance'] = getOutstandingBalance($loan_id, $conn);
        $loan['overdue_count'] = getOverduePaymentCount($loan_id, $conn);
    }
    
    return $loan;
}

/**
 * Format currency for display
 * @param float $amount Amount to format
 * @param string $currency Currency code (default: PKR)
 * @return string Formatted amount
 */
function formatCurrency($amount, $currency = 'PKR') {
    return 'Rs. ' . number_format($amount, 2);
}

/**
 * Get loan status badge HTML
 * @param string $status Loan status
 * @return string HTML badge
 */
function getLoanStatusBadge($status) {
    $colors = [
        'pending' => '#fff3cd',
        'approved' => '#cce5ff',
        'active' => '#d4edda',
        'paid' => '#d4edda',
        'default' => '#f8d7da',
        'rejected' => '#f8d7da',
        'cancelled' => '#f8d7da'
    ];
    
    $text_colors = [
        'pending' => '#856404',
        'approved' => '#004085',
        'active' => '#155724',
        'paid' => '#155724',
        'default' => '#721c24',
        'rejected' => '#721c24',
        'cancelled' => '#721c24'
    ];
    
    $bg = $colors[$status] ?? '#e9ecef';
    $text = $text_colors[$status] ?? '#333';
    
    return "<span style='background: $bg; color: $text; padding: 5px 12px; border-radius: 20px; font-weight: 600; font-size: 0.85rem;'>" . ucfirst($status) . "</span>";
}

/**
 * Check if repayment is overdue
 * @param string $due_date Due date
 * @param string $status Payment status
 * @return bool True if overdue
 */
function isPaymentOverdue($due_date, $status) {
    if($status === 'paid') return false;
    return strtotime($due_date) < time();
}

/**
 * Get days until due date
 * @param string $due_date Due date
 * @return int Number of days
 */
function daysUntilDue($due_date) {
    $days = ceil((strtotime($due_date) - time()) / (60 * 60 * 24));
    return $days;
}

/**
 * Log loan action for audit trail
 * @param string $action Action performed
 * @param int $loan_id Loan ID
 * @param int $admin_id Admin ID performing action
 * @param string $details Additional details
 * @param mysqli $conn Database connection
 * @return bool True if logged successfully
 */
function logLoanAction($action, $loan_id, $admin_id, $details, $conn) {
    // This could be extended to a proper audit table
    // For now, we just log to error_log
    $log_message = "LOAN_ACTION: $action | Loan ID: $loan_id | Admin ID: $admin_id | Details: $details";
    error_log($log_message);
    return true;
}
?>