<?php
// Base URL for the application (only set if not already defined)
if (!isset($base_url)) {
    $base_url = '/zk_ridge_agri/';
}
require_once __DIR__ . '/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ZK Ridge Agri & Resource Consultants Limited</title>
    <link rel="stylesheet" href="<?php echo $base_url; ?>css/style.css">
</head>
<body>

<nav class="top-nav">
    <a href="<?php echo $base_url; ?>index.php" class="nav-logo">
        ZK RIDGE <span>AGRI</span>
    </a>
    <div class="nav-links">
        <a href="<?php echo $base_url; ?>index.php" class="nav-link">Home</a>
        <a href="<?php echo $base_url; ?>pages/about.php" class="nav-link">About Us</a>
        <a href="<?php echo $base_url; ?>pages/services.php" class="nav-link">Services</a>
        
        <?php if (isLoggedIn()): ?>
            <?php if (isAdmin()): ?>
                <a href="<?php echo $base_url; ?>pages/admin_dashboard.php" class="nav-link" style="color: var(--primary);">Company Portal</a>
            <?php else: ?>
                <a href="<?php echo $base_url; ?>pages/dashboard.php" class="nav-link" style="color: var(--primary);">My Dashboard</a>
            <?php endif; ?>
            <a href="<?php echo $base_url; ?>auth/logout.php" class="nav-link">Log Out</a>
        <?php else: ?>
            <a href="<?php echo $base_url; ?>auth/login.php" class="nav-link">Log In</a>
            <a href="<?php echo $base_url; ?>auth/register.php" class="nav-btn">Sign Up</a>
        <?php endif; ?>
    </div>
</nav>
