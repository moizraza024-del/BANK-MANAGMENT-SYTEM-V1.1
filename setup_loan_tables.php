<?php
require_once 'includes/config.php';

echo "Setting up loan tables...\n";

// Read SQL file
$sqlFile = 'add_loan_system.sql';
if (!file_exists($sqlFile)) {
    die("SQL file not found: $sqlFile\n");
}

$sql = file_get_contents($sqlFile);

// Split by GO statements (SQL Server)
$queries = preg_split('/\bGO\b/i', $sql);

foreach ($queries as $query) {
    $query = trim($query);
    if (empty($query)) {
        continue;
    }
    
    echo "Executing query: " . substr($query, 0, 50) . "...\n";
    
    $stmt = sqlsrv_query($sqlsrv_conn, $query);
    if ($stmt === false) {
        $errors = sqlsrv_errors();
        echo "Error: " . print_r($errors, true) . "\n";
        // Continue with next query
    } else {
        echo "OK\n";
    }
}

echo "Loan tables setup completed.\n";
?>