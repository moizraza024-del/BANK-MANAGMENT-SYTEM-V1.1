<?php
include('../includes/config.php');

// Check if admin is logged in
if(!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Initialize messages
$success = '';
$error = '';

// CRUD Operations

// CREATE - Add new bank setting
if(isset($_POST['action']) && $_POST['action'] == 'create') {
    $bank_name = $_POST['bank_name'];
    $account_number = $_POST['account_number'];
    $account_holder_name = $_POST['account_holder_name'];
    $created_by = $_SESSION['admin_id'];
    
    // Validate required fields
    if(empty($bank_name) || empty($account_number) || empty($account_holder_name)) {
        $error = "All fields are required!";
    } else {
        // Insert new bank setting
        $sql = "INSERT INTO bank_settings (bank_name, account_number, account_holder_name, created_by) 
                VALUES (?, ?, ?, ?)";
        $params = array($bank_name, $account_number, $account_holder_name, $created_by);
        $stmt = sqlsrv_query($sqlsrv_conn, $sql, $params);
        
        if($stmt) {
            $success = "Bank setting created successfully!";
        } else {
            $error = "Failed to create bank setting: " . print_r(sqlsrv_errors(), true);
        }
    }
}

// UPDATE - Update existing bank setting
if(isset($_POST['action']) && $_POST['action'] == 'update') {
    $id = intval($_POST['id']);
    $bank_name = $_POST['bank_name'];
    $account_number = $_POST['account_number'];
    $account_holder_name = $_POST['account_holder_name'];
    
    if(empty($bank_name) || empty($account_number) || empty($account_holder_name)) {
        $error = "All fields are required!";
    } else {
        $sql = "UPDATE bank_settings SET bank_name = ?, account_number = ?, account_holder_name = ?, updated_at = GETDATE() WHERE id = ?";
        $params = array($bank_name, $account_number, $account_holder_name, $id);
        $stmt = sqlsrv_query($sqlsrv_conn, $sql, $params);
        
        if($stmt) {
            $success = "Bank setting updated successfully!";
        } else {
            $error = "Failed to update bank setting: " . print_r(sqlsrv_errors(), true);
        }
    }
}

// DELETE - Delete bank setting
if(isset($_POST['action']) && $_POST['action'] == 'delete') {
    $id = intval($_POST['id']);
    
    $sql = "DELETE FROM bank_settings WHERE id = ?";
    $params = array($id);
    $stmt = sqlsrv_query($sqlsrv_conn, $sql, $params);
    
    if($stmt) {
        $success = "Bank setting deleted successfully!";
    } else {
        $error = "Failed to delete bank setting: " . print_r(sqlsrv_errors(), true);
    }
}

// TOGGLE - Toggle active status
if(isset($_POST['action']) && $_POST['action'] == 'toggle') {
    $id = intval($_POST['id']);
    
    $sql = "UPDATE bank_settings SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END, updated_at = GETDATE() WHERE id = ?";
    $params = array($id);
    $stmt = sqlsrv_query($sqlsrv_conn, $sql, $params);
    
    if($stmt) {
        $success = "Bank setting status updated!";
    } else {
        $error = "Failed to toggle bank setting: " . print_r(sqlsrv_errors(), true);
    }
}

// Get all bank settings
$sql = "SELECT bs.*, a.username as created_by_name 
        FROM bank_settings bs 
        LEFT JOIN admins a ON bs.created_by = a.id 
        ORDER BY bs.created_at DESC";
$stmt = sqlsrv_query($sqlsrv_conn, $sql);
$bank_settings = array();
if($stmt) {
    while($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $bank_settings[] = $row;
    }
}

// Get active bank settings count
$active_sql = "SELECT COUNT(*) as active_count FROM bank_settings WHERE is_active = 1";
$active_stmt = sqlsrv_query($sqlsrv_conn, $active_sql);
$active_count = 0;
if($active_stmt && $row = sqlsrv_fetch_array($active_stmt, SQLSRV_FETCH_ASSOC)) {
    $active_count = $row['active_count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bank Settings - Admin Panel</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .sidebar {
            background-color: #2d3436;
            color: #fff;
            min-height: calc(100vh - 56px);
            padding: 0;
        }
        .sidebar a {
            color: #ddd;
            display: block;
            padding: 12px 20px;
            text-decoration: none;
            border-left: 4px solid transparent;
            transition: all 0.3s;
        }
        .sidebar a:hover, .sidebar a.active {
            background-color: #40484d;
            color: #fff;
            border-left-color: #667eea;
        }
        .sidebar i {
            width: 24px;
            text-align: center;
            margin-right: 10px;
        }
        .content-header {
            background-color: #fff;
            border-bottom: 1px solid #dee2e6;
            padding: 15px 0;
            margin-bottom: 20px;
        }
        .card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .status-active {
            color: #198754;
            font-weight: bold;
        }
        .status-inactive {
            color: #dc3545;
            font-weight: bold;
        }
        .table th {
            background-color: #f8f9fa;
        }
        .btn-action {
            margin: 2px;
        }
    </style>
</head>
<body>
    <?php include('includes/header.php'); ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include('includes/sidebar.php'); ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Bank Settings</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                            <i class="fas fa-plus"></i> Add New Bank
                        </button>
                    </div>
                </div>

                <!-- Success/Error Messages -->
                <?php if($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <?php if($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <!-- Summary Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-white bg-primary">
                            <div class="card-body">
                                <h5 class="card-title">Total Banks</h5>
                                <p class="card-text display-6"><?php echo count($bank_settings); ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-success">
                            <div class="card-body">
                                <h5 class="card-title">Active Banks</h5>
                                <p class="card-text display-6"><?php echo $active_count; ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-info">
                            <div class="card-body">
                                <h5 class="card-title">Inactive Banks</h5>
                                <p class="card-text display-6"><?php echo count($bank_settings) - $active_count; ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bank Settings Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Bank Accounts List</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Bank Name</th>
                                        <th>Account Number</th>
                                        <th>Account Holder</th>
                                        <th>Status</th>
                                        <th>Created By</th>
                                        <th>Created At</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($bank_settings)): ?>
                                        <tr>
                                            <td colspan="8" class="text-center">No bank settings found.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach($bank_settings as $setting): ?>
                                            <tr>
                                                <td><?php echo $setting['id']; ?></td>
                                                <td><?php echo htmlspecialchars($setting['bank_name']); ?></td>
                                                <td><?php echo htmlspecialchars($setting['account_number']); ?></td>
                                                <td><?php echo htmlspecialchars($setting['account_holder_name']); ?></td>
                                                <td>
                                                    <?php if($setting['is_active'] == 1): ?>
                                                        <span class="status-active"><i class="fas fa-check-circle"></i> Active</span>
                                                    <?php else: ?>
                                                        <span class="status-inactive"><i class="fas fa-times-circle"></i> Inactive</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($setting['created_by_name'] ?? 'N/A'); ?></td>
                                                <td><?php
                                                    $created_at = $setting['created_at'];
                                                    if ($created_at instanceof DateTime) {
                                                        echo $created_at->format('Y-m-d H:i');
                                                    } else {
                                                        echo date('Y-m-d H:i', strtotime($created_at));
                                                    }
                                                ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-warning btn-action" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#editModal"
                                                            data-id="<?php echo $setting['id']; ?>"
                                                            data-bank-name="<?php echo htmlspecialchars($setting['bank_name']); ?>"
                                                            data-account-number="<?php echo htmlspecialchars($setting['account_number']); ?>"
                                                            data-account-holder="<?php echo htmlspecialchars($setting['account_holder_name']); ?>">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </button>
                                                    <form method="POST" style="display:inline;">
                                                        <input type="hidden" name="action" value="toggle">
                                                        <input type="hidden" name="id" value="<?php echo $setting['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-<?php echo $setting['is_active'] == 1 ? 'secondary' : 'success'; ?> btn-action">
                                                            <i class="fas fa-power-off"></i> <?php echo $setting['is_active'] == 1 ? 'Deactivate' : 'Activate'; ?>
                                                        </button>
                                                    </form>
                                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this bank setting?');">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="id" value="<?php echo $setting['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger btn-action">
                                                            <i class="fas fa-trash"></i> Delete
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Add Modal -->
    <div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addModalLabel">Add New Bank Setting</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create">
                        <div class="mb-3">
                            <label for="bank_name" class="form-label">Bank Name *</label>
                            <input type="text" class="form-control" id="bank_name" name="bank_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="account_number" class="form-label">Account Number *</label>
                            <input type="text" class="form-control" id="account_number" name="account_number" required>
                        </div>
                        <div class="mb-3">
                            <label for="account_holder_name" class="form-label">Account Holder Name *</label>
                            <input type="text" class="form-control" id="account_holder_name" name="account_holder_name" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editModalLabel">Edit Bank Setting</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="mb-3">
                            <label for="edit_bank_name" class="form-label">Bank Name *</label>
                            <input type="text" class="form-control" id="edit_bank_name" name="bank_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_account_number" class="form-label">Account Number *</label>
                            <input type="text" class="form-control" id="edit_account_number" name="account_number" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_account_holder_name" class="form-label">Account Holder Name *</label>
                            <input type="text" class="form-control" id="edit_account_holder_name" name="account_holder_name" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Populate edit modal with data
        document.addEventListener('DOMContentLoaded', function() {
            var editModal = document.getElementById('editModal');
            if (editModal) {
                editModal.addEventListener('show.bs.modal', function(event) {
                    var button = event.relatedTarget;
                    var id = button.getAttribute('data-id');
                    var bankName = button.getAttribute('data-bank-name');
                    var accountNumber = button.getAttribute('data-account-number');
                    var accountHolder = button.getAttribute('data-account-holder');
                    
                    document.getElementById('edit_id').value = id;
                    document.getElementById('edit_bank_name').value = bankName;
                    document.getElementById('edit_account_number').value = accountNumber;
                    document.getElementById('edit_account_holder_name').value = accountHolder;
                });
            }
        });
    </script>
</body>
</html>