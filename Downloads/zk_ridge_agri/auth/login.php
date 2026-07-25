<?php
$base_url = '../';
require_once '../config/database.php';
require_once '../includes/auth.php';

if (isLoggedIn()) {
    header("Location: " . $base_url . (isAdmin() ? "pages/admin_dashboard.php" : "pages/dashboard.php"));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    $db = getDB();
    $stmt = $db->prepare("SELECT id, full_name, password_hash, role FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        header("Location: " . $base_url . (isAdmin() ? "pages/admin_dashboard.php" : "pages/dashboard.php"));
        exit;
    } else {
        $error = 'Invalid email or password.';
    }
}
include '../includes/header.php';
?>

<div class="page-header" style="padding-bottom: 40px;">
    <h1>Log In</h1>
    <p>Welcome back to the ZK Ridge Client Portal.</p>
</div>

<div class="container" style="max-width: 500px; padding-top: 0;">
    <div class="glass-card">
        <?php if ($error): ?>
            <div style="background: rgba(220, 38, 38, 0.2); border: 1px solid red; color: #fca5a5; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; color: var(--text-muted);">Email Address</label>
                <input type="email" name="email" required style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.2); color: #fff;">
            </div>
            <div style="margin-bottom: 24px;">
                <label style="display: block; margin-bottom: 8px; color: var(--text-muted);">Password</label>
                <input type="password" name="password" required style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.2); color: #fff;">
            </div>
            <button type="submit" class="nav-btn" style="width: 100%; border: none; font-size: 16px; cursor: pointer;">Log In</button>
        </form>
        <p style="text-align: center; margin-top: 24px; color: var(--text-muted);">
            Don't have an account? <a href="register.php" style="color: var(--primary);">Sign up</a>
        </p>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
