<?php
include('../includes/config.php');

// Check if admin is logged in
if(!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Create settings table if it doesn't exist
$create_table_sql = "
IF NOT EXISTS (SELECT * FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_NAME = 'bank_settings')
BEGIN
    CREATE TABLE bank_settings (
        id INT IDENTITY(1,1) PRIMARY KEY,
        setting_key VARCHAR(100) UNIQUE NOT NULL,
        setting_value TEXT NOT NULL,
        setting_type VARCHAR(50) DEFAULT 'text',
        description VARCHAR(255),
        is_active BIT DEFAULT 1,
        created_at DATETIME DEFAULT GETDATE(),
        updated_at DATETIME DEFAULT GETDATE()
    )
END
";
sqlsrv_query($sqlsrv_conn, $create_table_sql);

// CRUD Operations
$success = '';
$error = '';

// CREATE - Add new setting
if(isset($_POST['action']) && $_POST['action'] == 'create') {
    $setting_key = $conn->real_escape_string($_POST['setting_key']);
    $setting_value = $conn->real_escape_string($_POST['setting_value']);
    $setting_type = $conn->real_escape_string($_POST['setting_type']);
    $description = $conn->real_escape_string($_POST['description']);
    
    // Check if setting already exists
    $check_sql = "SELECT id FROM bank_settings WHERE setting_key='$setting_key'";
    $check_result = $conn->query($check_sql);
    
    if($check_result && $check_result->num_rows > 0) {
        $error = "Setting key already exists!";
    } else {
        $insert_sql = "INSERT INTO bank_settings (setting_key, setting_value, setting_type, description) 
                      VALUES ('$setting_key', '$setting_value', '$setting_type', '$description')";
        if($conn->query($insert_sql)) {
            $success = "Setting created successfully!";
        } else {
            $error = "Failed to create setting!";
        }
    }
}

// UPDATE - Update existing setting
if(isset($_POST['action']) && $_POST['action'] == 'update') {
    $setting_id = intval($_POST['setting_id']);
    $setting_value = $conn->real_escape_string($_POST['setting_value']);
    $description = $conn->real_escape_string($_POST['description']);
    
    $update_sql = "UPDATE bank_settings SET setting_value='$setting_value', description='$description', updated_at=GETDATE() WHERE id=$setting_id";
    if($conn->query($update_sql)) {
        $success = "Setting updated successfully!";
    } else {
        $error = "Failed to update setting!";
    }
}

// DELETE - Delete setting
if(isset($_POST['action']) && $_POST['action'] == 'delete') {
    $setting_id = intval($_POST['setting_id']);
    
    $delete_sql = "DELETE FROM bank_settings WHERE id=$setting_id";
    if($conn->query($delete_sql)) {
        $success = "Setting deleted successfully!";
    } else {
        $error = "Failed to delete setting!";
    }
}

// TOGGLE - Toggle active status
if(isset($_POST['action']) && $_POST['action'] == 'toggle') {
    $setting_id = intval($_POST['setting_id']);
    
    $toggle_sql = "UPDATE bank_settings SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END, updated_at=GETDATE() WHERE id=$setting_id";
    if($conn->query($toggle_sql)) {
        $success = "Setting status updated!";
    } else {
        $error = "Failed to toggle setting!";
    }
}

// Get all settings
$all_settings_sql = "SELECT * FROM bank_settings ORDER BY created_at DESC";
$all_settings_result = $conn->query($all_settings_sql);
$all_settings = array();
if($all_settings_result && $all_settings_result->num_rows > 0) {
    while($row = $all_settings_result->fetch_assoc()) {
        $all_settings[] = $row;
    }
}

// Get setting for edit
$edit_setting = null;
if(isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $edit_sql = "SELECT * FROM bank_settings WHERE id=$edit_id";
    $edit_result = $conn->query($edit_sql);
    if($edit_result && $edit_result->num_rows > 0) {
        $edit_setting = $edit_result->fetch_assoc();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bank Settings - Admin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header h1 {
            color: #333;
            font-size: 24px;
        }

        header a {
            background: #667eea;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            transition: 0.3s;
        }

        header a:hover {
            background: #764ba2;
        }

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            display: none;
        }

        .alert.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            display: block;
        }

        .alert.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            display: block;
        }

        .content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .card h2 {
            color: #333;
            margin-bottom: 20px;
            font-size: 18px;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
        }

        input[type="text"],
        input[type="number"],
        select,
        textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            font-family: inherit;
        }

        textarea {
            resize: vertical;
            min-height: 80px;
        }

        input[type="text"]:focus,
        input[type="number"]:focus,
        select:focus,
        textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
        }

        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        button {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            transition: 0.3s;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background: #764ba2;
        }

        .btn-secondary {
            background: #999;
            color: white;
        }

        .btn-secondary:hover {
            background: #777;
        }

        .settings-list {
            grid-column: 1 / -1;
        }

        .settings-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .settings-table th {
            background: #667eea;
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: 500;
        }

        .settings-table td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }

        .settings-table tr:hover {
            background: #f9f9f9;
        }

        .settings-table .key {
            font-weight: 500;
            color: #333;
        }

        .settings-table .value {
            color: #666;
            font-family: 'Courier New', monospace;
            max-width: 300px;
            word-break: break-word;
        }

        .settings-table .type {
            background: #e3f2fd;
            color: #1976d2;
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: 500;
        }

        .settings-table .status {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: 500;
            background: #d4edda;
            color: #155724;
        }

        .settings-table .status.inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .actions {
            display: flex;
            gap: 5px;
        }

        .actions a, .actions button {
            padding: 6px 12px;
            font-size: 12px;
            text-decoration: none;
            border: none;
            border-radius: 3px;
            cursor: pointer;
        }

        .btn-edit {
            background: #007bff;
            color: white;
            border: none;
        }

        .btn-edit:hover {
            background: #0056b3;
        }

        .btn-toggle {
            background: #ffc107;
            color: black;
            border: none;
        }

        .btn-toggle:hover {
            background: #e0a800;
        }

        .btn-delete {
            background: #dc3545;
            color: white;
            border: none;
        }

        .btn-delete:hover {
            background: #c82333;
        }

        @media (max-width: 768px) {
            .content {
                grid-template-columns: 1fr;
            }

            .settings-table {
                font-size: 12px;
            }

            .settings-table td {
                padding: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>🏦 Bank Settings</h1>
            <a href="dashboard.php">← Back to Dashboard</a>
        </header>

        <?php if(!empty($success)): ?>
            <div class="alert success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if(!empty($error)): ?>
            <div class="alert error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="content">
            <!-- Add/Edit Setting Form -->
            <div class="card">
                <h2><?php echo $edit_setting ? '✏️ Edit Setting' : '➕ Add New Setting'; ?></h2>
                
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $edit_setting ? 'update' : 'create'; ?>">
                    
                    <?php if($edit_setting): ?>
                        <input type="hidden" name="setting_id" value="<?php echo $edit_setting['id']; ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="setting_key">Setting Key *</label>
                        <input type="text" id="setting_key" name="setting_key" 
                               value="<?php echo $edit_setting ? $edit_setting['setting_key'] : ''; ?>"
                               <?php echo $edit_setting ? 'readonly' : 'required'; ?>
                               placeholder="e.g., bank_name, interest_rate">
                    </div>

                    <div class="form-group">
                        <label for="setting_value">Setting Value *</label>
                        <textarea id="setting_value" name="setting_value" required 
                                  placeholder="Enter the setting value"><?php echo $edit_setting ? $edit_setting['setting_value'] : ''; ?></textarea>
                    </div>

                    <?php if(!$edit_setting): ?>
                        <div class="form-group">
                            <label for="setting_type">Setting Type</label>
                            <select id="setting_type" name="setting_type">
                                <option value="text">Text</option>
                                <option value="number">Number</option>
                                <option value="boolean">Boolean</option>
                                <option value="decimal">Decimal</option>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" 
                                  placeholder="Optional description"><?php echo $edit_setting ? $edit_setting['description'] : ''; ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-primary">
                            <?php echo $edit_setting ? '💾 Update Setting' : '➕ Create Setting'; ?>
                        </button>
                        <?php if($edit_setting): ?>
                            <a href="settings.php" class="btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Quick Add Preset Settings -->
            <?php if(!$edit_setting): ?>
            <div class="card">
                <h2>🎯 Quick Setup</h2>
                <p style="color: #666; margin-bottom: 15px; font-size: 13px;">Quickly add common bank settings:</p>
                
                <?php 
                $presets = array(
                    array('key' => 'bank_name', 'value' => 'Moiz Bank', 'type' => 'text', 'desc' => 'Official bank name'),
                    array('key' => 'bank_email', 'value' => 'info@moizbank.com', 'type' => 'text', 'desc' => 'Contact email'),
                    array('key' => 'bank_phone', 'value' => '+92-1234567890', 'type' => 'text', 'desc' => 'Contact phone'),
                    array('key' => 'deposit_fee', 'value' => '0.5', 'type' => 'decimal', 'desc' => 'Deposit fee %'),
                    array('key' => 'withdrawal_fee', 'value' => '1.0', 'type' => 'decimal', 'desc' => 'Withdrawal fee %'),
                    array('key' => 'interest_rate', 'value' => '3.5', 'type' => 'decimal', 'desc' => 'Annual interest %'),
                );
                ?>

                <div style="display: grid; grid-template-columns: 1fr; gap: 8px;">
                    <?php foreach($presets as $preset): ?>
                    <form method="POST" style="display: grid; grid-template-columns: 1fr auto; gap: 10px; align-items: center;">
                        <input type="hidden" name="action" value="create">
                        <input type="hidden" name="setting_key" value="<?php echo $preset['key']; ?>">
                        <input type="hidden" name="setting_value" value="<?php echo $preset['value']; ?>">
                        <input type="hidden" name="setting_type" value="<?php echo $preset['type']; ?>">
                        <input type="hidden" name="description" value="<?php echo $preset['desc']; ?>">
                        
                        <span style="font-size: 13px; color: #555;">
                            <strong><?php echo $preset['key']; ?></strong><br>
                            <small style="color: #999;"><?php echo $preset['desc']; ?></small>
                        </span>
                        <button type="submit" class="btn-primary" style="padding: 6px 12px; font-size: 12px;">Add</button>
                    </form>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Settings List -->
        <div class="card settings-list">
            <h2>📋 All Settings (<?php echo count($all_settings); ?>)</h2>
            
            <?php if(count($all_settings) > 0): ?>
                <table class="settings-table">
                    <thead>
                        <tr>
                            <th>Setting Key</th>
                            <th>Value</th>
                            <th>Type</th>
                            <th>Description</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($all_settings as $setting): ?>
                        <tr>
                            <td class="key"><?php echo htmlspecialchars($setting['setting_key']); ?></td>
                            <td class="value"><?php echo htmlspecialchars(substr($setting['setting_value'], 0, 50)) . (strlen($setting['setting_value']) > 50 ? '...' : ''); ?></td>
                            <td><span class="type"><?php echo ucfirst($setting['setting_type']); ?></span></td>
                            <td><?php echo $setting['description'] ? htmlspecialchars($setting['description']) : '-'; ?></td>
                            <td>
                                <span class="status <?php echo !$setting['is_active'] ? 'inactive' : ''; ?>">
                                    <?php echo $setting['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="settings.php?edit=<?php echo $setting['id']; ?>" class="btn-edit">Edit</a>
                                    
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="setting_id" value="<?php echo $setting['id']; ?>">
                                        <button type="submit" class="btn-toggle">
                                            <?php echo $setting['is_active'] ? 'Disable' : 'Enable'; ?>
                                        </button>
                                    </form>
                                    
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this setting?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="setting_id" value="<?php echo $setting['id']; ?>">
                                        <button type="submit" class="btn-delete">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="text-align: center; color: #999; padding: 20px;">No settings found. Add your first setting above!</p>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.display = 'none';
            });
        }, 5000);
    </script>
</body>
</html>
