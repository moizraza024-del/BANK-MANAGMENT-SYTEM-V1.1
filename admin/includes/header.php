<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">
            <i class="fas fa-university"></i> Moiz Bank Admin
        </a>
        <div class="d-flex align-items-center">
            <span class="text-light me-3">Welcome, <?php echo $_SESSION['admin_username'] ?? 'Admin'; ?></span>
            <a href="logout.php" class="btn btn-outline-light btn-sm">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
</nav>