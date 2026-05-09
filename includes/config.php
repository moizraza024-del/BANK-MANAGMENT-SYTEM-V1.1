<?php
// Session start only if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Database Configuration for SQL Server
$serverName = "DESKTOP-QHN7DPV\\SQLEXPRESS";
$database = "moiz_bank";

// Connection configuration using sqlsrv driver with Windows Authentication
$connectionInfo = array(
    "Database" => $database,
    "Encrypt" => false,
    "TrustServerCertificate" => true
    // Windows Authentication is used by default when UID/PWD are not specified
);

// Create connection resource
$sqlsrv_conn = sqlsrv_connect($serverName, $connectionInfo);

// Check connection
if ($sqlsrv_conn === false) {
    die("Database connection failed: " . print_r(sqlsrv_errors(), true));
}

/**
 * SQL Server wrapper class to mimic MySQLi object-oriented interface
 */
class SQLSRVConnection {
    private $conn;
    public $error;
    
    public function __construct($conn) {
        $this->conn = $conn;
        $this->error = '';
    }
    
    /**
     * Execute a SQL query and return a result object or true
     */
    public function query($sql) {
        $result = sqlsrv_query($this->conn, $sql);
        if ($result === false) {
            // Store error for caller access
            $errors = sqlsrv_errors();
            $this->error = $errors ? print_r($errors, true) : 'Unknown SQL Server error';
            // Log error but don't die; let caller handle
            error_log("SQL Server query error: " . $this->error);
            return false;
        }
        $this->error = '';
        
        // Determine if this is a SELECT query by checking first word
        $firstWord = strtoupper(trim(substr($sql, 0, strpos($sql . ' ', ' '))));
        $isSelect = ($firstWord === 'SELECT' || $firstWord === 'SHOW' || $firstWord === 'DESCRIBE' || $firstWord === 'EXEC' || $firstWord === 'EXECUTE');
        
        if ($isSelect) {
            // SELECT query - always return result object (even if empty)
            return new SQLSRVResult($result);
        } else {
            // INSERT/UPDATE/DELETE - no result set
            sqlsrv_free_stmt($result);
            return true;
        }
    }
    
    /**
     * Escape string for SQL Server (simple quote doubling)
     * Note: Use parameterized queries for better security
     */
    public function real_escape_string($string) {
        return str_replace("'", "''", $string);
    }
    
    /**
     * Get the last inserted ID (not straightforward in SQL Server)
     * We'll use SELECT SCOPE_IDENTITY() but need to execute separately.
     * This method returns the last identity value generated in the current session.
     */
    public function insert_id() {
        $stmt = sqlsrv_query($this->conn, "SELECT SCOPE_IDENTITY() AS id");
        if ($stmt === false) return 0;
        $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        return $row ? (int)$row['id'] : 0;
    }
    
    /**
     * Get the raw SQL Server connection resource (for direct sqlsrv_* functions)
     */
    public function getConnection() {
        return $this->conn;
    }
    
    /**
     * Close connection (optional)
     */
    public function close() {
        sqlsrv_close($this->conn);
    }
}

/**
 * SQL Server result wrapper
 */
class SQLSRVResult {
    private $rows = [];
    private $position = 0;
    public $num_rows = 0;
    
    public function __construct($result) {
        // Buffer all rows
        while ($row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)) {
            // Convert DateTime objects to strings
            foreach ($row as $key => $value) {
                if ($value instanceof DateTime) {
                    // Format as MySQL datetime string
                    $row[$key] = $value->format('Y-m-d H:i:s');
                }
            }
            $this->rows[] = $row;
        }
        $this->num_rows = count($this->rows);
        sqlsrv_free_stmt($result);
    }
    
    /**
     * Fetch associative array
     */
    public function fetch_assoc() {
        if ($this->position < $this->num_rows) {
            return $this->rows[$this->position++];
        }
        return false;
    }
}

// Create wrapper object
$conn = new SQLSRVConnection($sqlsrv_conn);

// Function to generate account number
function generateAccountNo() {
    global $conn;
    $prefix = 'MB' . date('Y');
    $sql = "SELECT COUNT(*) as count FROM users WHERE account_no LIKE '$prefix%'";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    $count = $row ? $row['count'] + 1 : 1;
    return $prefix . str_pad($count, 4, '0', STR_PAD_LEFT);
}

// Admin login check function
function requireAdminLogin() {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: index.php");
        exit();
    }
}

// User login check function
function requireUserLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../login.php");
        exit();
    }
}

// Safe redirect function
function redirect($url) {
    header("Location: $url");
    exit();
}

// Password hashing function (for future security)
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Verify password function
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}
?>