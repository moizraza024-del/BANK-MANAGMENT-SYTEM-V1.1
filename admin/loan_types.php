<?php
include('../includes/config.php');

// Check if admin is logged in
if(!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

$success = '';
$error = '';

// Handle add/edit/delete operations
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['add_loan_type'])) {
        $name = $_POST['name'];
        $description = $_POST['description'];
        $interest_rate = $_POST['interest_rate'];
        $max_amount = $_POST['max_amount'];
        $min_amount = $_POST['min_amount'];
        $max_duration = $_POST['max_duration_months'];
        $min_duration = $_POST['min_duration_months'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $admin_id = $_SESSION['admin_id'];
        
        $sql = "INSERT INTO loan_types (name, description, interest_rate, max_amount, min_amount, max_duration_months, min_duration_months, is_active, created_by) 
                VALUES ('$name', '$description', $interest_rate, $max_amount, $min_amount, $max_duration, $min_duration, $is_active, $admin_id)";
        
        if($conn->query($sql)) {
            $success = "Loan type added successfully!";
        } else {
            $error = "Error adding loan type: " . $conn->error;
        }
    }
    
    if(isset($_POST['update_loan_type'])) {
        $id = $_POST['id'];
        $name = $_POST['name'];
        $description = $_POST['description'];
        $interest_rate = $_POST['interest_rate'];
        $max_amount = $_POST['max_amount'];
        $min_amount = $_POST['min_amount'];
        $max_duration = $_POST['max_duration_months'];
        $min_duration = $_POST['min_duration_months'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        $sql = "UPDATE loan_types SET 
                name = '$name',
                description = '$description',
                interest_rate = $interest_rate,
                max_amount = $max_amount,
                min_amount = $min_amount,
                max_duration_months = $max_duration,
                min_duration_months = $min_duration,
                is_active = $is_active,
                updated_at = GETDATE()
                WHERE id = $id";
        
        if($conn->query($sql)) {
            $success = "Loan type updated successfully!";
        } else {
            $error = "Error updating loan type: " . $conn->error;
        }
    }
}

// Handle delete
if(isset($_GET['delete_id'])) {
    $id = $conn->real_escape_string($_GET['delete_id']);
    
    // Check if loan type has active loans
    $check_sql = "SELECT COUNT(*) as count FROM loans WHERE loan_type_id = $id";
    $check_result = $conn->query($check_sql);
    $loan_count = $check_result->fetch_assoc()['count'];
    
    if($loan_count > 0) {
        $error = "Cannot delete loan type with active loans!";
    } else {
        $delete_sql = "DELETE FROM loan_types WHERE id = $id";
        if($conn->query($delete_sql)) {
            $success = "Loan type deleted successfully!";
        } else {
            $error = "Error deleting loan type: " . $conn->error;
        }
    }
}

// Get all loan types
$loan_types = $conn->query("SELECT lt.*, a.username as created_by_name 
                           FROM loan_types lt 
                           LEFT JOIN admins a ON lt.created_by = a.id 
                           ORDER BY lt.created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Types - Moiz Bank</title>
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
            --light: #f8f9fa;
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

        .admin-role {
            font-size: 0.9rem;
            opacity: 0.8;
        }

        .nav {
            padding: 20px 0;
        }

        .nav-item {
            margin: 5px 0;
        }

        .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 25px;
            display: flex;
            align-items: center;
            text-decoration: none;
            transition: all 0.3s;
        }

        .nav-link:hover, .nav-link.active {
            color: white;
            background: rgba(255,255,255,0.1);
            border-left: 4px solid white;
        }

        .nav-link i {
            width: 25px;
            margin-right: 10px;
            text-align: center;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            padding: 30px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .header h1 {
            color: var(--dark);
            font-size: 1.8rem;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: #5a6fd8;
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .btn-warning {
            background: var(--warning);
            color: var(--dark);
        }

        .btn-sm {
            padding: 5px 10px;
            font-size: 0.9rem;
        }

        /* Alert Styles */
        .alert {
            padding: 15px;
            border-radius: 5px;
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

        /* Table Styles */
        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            overflow: hidden;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 2px solid #e9ecef;
        }

        .table td {
            padding: 15px;
            border-bottom: 1px solid #e9ecef;
        }

        .table tr:hover {
            background: #f8f9fa;
        }

        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .badge-success {
            background: #d4edda;
            color: #155724;
        }

        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
        }

        .modal-content {
            background: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 10px;
            width: 500px;
            max-width: 90%;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .modal-header h3 {
            color: var(--dark);
        }

        .close {
            font-size: 1.5rem;
            cursor: pointer;
            color: #999;
        }

        .close:hover {
            color: var(--dark);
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

        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
        }

        .checkbox-group {
            display: flex;
            align-items: center;
        }

        .checkbox-group input {
            margin-right: 10px;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 30px;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <?php include('includes/sidebar.php'); ?>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1><i class="fas fa-list-alt"></i> Loan Types Management</h1>
                <button class="btn btn-primary" onclick="openAddModal()">
                    <i class="fas fa-plus"></i> Add New Loan Type
                </button>
            </div>

            <?php if($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <?php if($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Interest Rate</th>
                            <th>Amount Range</th>
                            <th>Duration (Months)</th>
                            <th>Status</th>
                            <th>Created By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $loan_types->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($row['name']); ?></strong><br>
                                <small style="color: #666;"><?php echo htmlspecialchars($row['description']); ?></small>
                            </td>
                            <td><?php echo $row['interest_rate']; ?>%</td>
                            <td>
                                <?php echo number_format($row['min_amount'], 2); ?> - 
                                <?php echo number_format($row['max_amount'], 2); ?>
                            </td>
                            <td>
                                <?php echo $row['min_duration_months']; ?> - 
                                <?php echo $row['max_duration_months']; ?>
                            </td>
                            <td>
                                <?php if($row['is_active']): ?>
                                    <span class="badge badge-success">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($row['created_by_name']); ?></td>
                            <td>
                                <button class="btn btn-warning btn-sm" onclick="openEditModal(
                                    <?php echo $row['id']; ?>,
                                    '<?php echo addslashes($row['name']); ?>',
                                    '<?php echo addslashes($row['description']); ?>',
                                    <?php echo $row['interest_rate']; ?>,
                                    <?php echo $row['max_amount']; ?>,
                                    <?php echo $row['min_amount']; ?>,
                                    <?php echo $row['max_duration_months']; ?>,
                                    <?php echo $row['min_duration_months']; ?>,
                                    <?php echo $row['is_active']; ?>
                                )">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <a href="?delete_id=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this loan type?')">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add/Edit Modal -->
    <div id="loanTypeModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Add New Loan Type</h3>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <form method="POST" action="">
                <input type="hidden" id="loanTypeId" name="id">
                
                <div class="form-group">
                    <label for="name">Loan Type Name *</label>
                    <input type="text" id="name" name="name" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                </div>

                <div class="form-group">
                    <label for="interest_rate">Annual Interest Rate (%) *</label>
                    <input type="number" id="interest_rate" name="interest_rate" class="form-control" step="0.01" min="0" max="100" required>
                </div>

                <div class="form-group">
                    <label for="min_amount">Minimum Amount *</label>
                    <input type="number" id="min_amount" name="min_amount" class="form-control" step="0.01" min="0" required>
                </div>

                <div class="form-group">
                    <label for="max_amount">Maximum Amount *</label>
                    <input type="number" id="max_amount" name="max_amount" class="form-control" step="0.01" min="0" required>
                </div>

                <div class="form-group">
                    <label for="min_duration_months">Minimum Duration (Months) *</label>
                    <input type="number" id="min_duration_months" name="min_duration_months" class="form-control" min="1" required>
                </div>

                <div class="form-group">
                    <label for="max_duration_months">Maximum Duration (Months) *</label>
                    <input type="number" id="max_duration_months" name="max_duration_months" class="form-control" min="1" required>
                </div>

                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" id="is_active" name="is_active" value="1" checked>
                        <label for="is_active">Active</label>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn" onclick="closeModal()">Cancel</button>
                    <button type="submit" id="submitBtn" name="add_loan_type" class="btn btn-primary">Add Loan Type</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Add New Loan Type';
            document.getElementById('loanTypeId').value = '';
            document.getElementById('name').value = '';
            document.getElementById('description').value = '';
            document.getElementById('interest_rate').value = '';
            document.getElementById('min_amount').value = '';
            document.getElementById('max_amount').value = '';
            document.getElementById('min_duration_months').value = '';
            document.getElementById('max_duration_months').value = '';
            document.getElementById('is_active').checked = true;
            document.getElementById('submitBtn').name = 'add_loan_type';
            document.getElementById('submitBtn').textContent = 'Add Loan Type';
            document.getElementById('loanTypeModal').style.display = 'block';
        }

        function openEditModal(id, name, description, interest_rate, max_amount, min_amount, max_duration, min_duration, is_active) {
            document.getElementById('modalTitle').textContent = 'Edit Loan Type';
            document.getElementById('loanTypeId').value = id;
            document.getElementById('name').value = name;
            document.getElementById('description').value = description;
            document.getElementById('interest_rate').value = interest_rate;
            document.getElementById('min_amount').value = min_amount;
            document.getElementById('max_amount').value = max_amount;
            document.getElementById('min_duration_months').value = min_duration;
            document.getElementById('max_duration_months').value = max_duration;
            document.getElementById('is_active').checked = is_active == 1;
            document.getElementById('submitBtn').name = 'update_loan_type';
            document.getElementById('submitBtn').textContent = 'Update Loan Type';
            document.getElementById('loanTypeModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('loanTypeModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            var modal = document.getElementById('loanTypeModal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>
