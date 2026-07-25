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
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Email is already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insert = $db->prepare("INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?)");
            if ($insert->execute([$name, $email, $hash])) {
                $_SESSION['user_id'] = $db->lastInsertId();
                $_SESSION['role'] = 'client';
                $_SESSION['full_name'] = $name;
                header("Location: " . $base_url . "pages/dashboard.php");
                exit;
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
include '../includes/header.php';
?>

<div class="page-header" style="padding-bottom: 40px;">
    <h1>Sign Up</h1>
    <p>Create an account to request services and manage your profile.</p>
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
                <label style="display: block; margin-bottom: 8px; color: var(--text-muted);">Full Name</label>
                <input type="text" name="name" required style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.2); color: #fff;">
            </div>
            <div style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; color: var(--text-muted);">Email Address</label>
                <input type="email" name="email" required style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.2); color: #fff;">
            </div>
            <div style="margin-bottom: 24px;">
                <label style="display: block; margin-bottom: 8px; color: var(--text-muted);">Password</label>
                <input type="password" name="password" required minlength="6" style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.2); color: #fff;">
            </div>
            <button type="submit" class="nav-btn" style="width: 100%; border: none; font-size: 16px; cursor: pointer;">Create Account</button>
        </form>
        <p style="text-align: center; margin-top: 24px; color: var(--text-muted);">
            Already have an account? <a href="login.php" style="color: var(--primary);">Log in</a>
        </p>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
