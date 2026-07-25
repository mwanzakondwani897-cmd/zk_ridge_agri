<?php
$base_url = '../';
require_once '../config/database.php';
require_once '../includes/auth.php';

requireLogin();

if (isAdmin()) {
    header("Location: admin_dashboard.php");
    exit;
}

$success = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category = $_POST['category'] ?? '';
    $details = $_POST['details'] ?? '';
    
    if (empty($category) || empty($details)) {
        $error = 'Please fill out all fields.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO service_requests (user_id, service_category, details) VALUES (?, ?, ?)");
        if ($stmt->execute([getCurrentUserId(), $category, $details])) {
            $success = 'Your request has been submitted successfully! We will contact you soon.';
        } else {
            $error = 'Failed to submit request. Please try again.';
        }
    }
}

$categories = [
    'GIS & Land Resource Services',
    'Land Surveying & Consultancy',
    'Agriculture & Soil Consultancy',
    'Irrigation & Water Infrastructure',
    'Livestock, Fisheries & Aquaculture',
    'Environmental & Rehabilitation Services',
    'Construction, Interior & Remodeling'
];

include '../includes/header.php';
?>

<div class="page-header" style="padding-bottom: 40px;">
    <h1>Request a Service</h1>
    <p>Tell us what you need help with, and our experts will get back to you.</p>
</div>

<div class="container" style="max-width: 600px; padding-top: 0;">
    <div class="glass-card">
        <?php if ($error): ?>
            <div style="background: rgba(220, 38, 38, 0.2); border: 1px solid red; color: #fca5a5; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div style="background: rgba(16, 185, 129, 0.2); border: 1px solid #10b981; color: #6ee7b7; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($success); ?>
            </div>
            <a href="dashboard.php" class="nav-btn" style="display: block; text-align: center;">Return to Dashboard</a>
        <?php else: ?>
            <form method="POST">
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; color: var(--text-muted);">Select Service Category</label>
                    <select name="category" required style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.4); color: #fff; appearance: none;">
                        <option value="">-- Choose a Category --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="margin-bottom: 24px;">
                    <label style="display: block; margin-bottom: 8px; color: var(--text-muted);">Project Details & Requirements</label>
                    <textarea name="details" rows="6" required style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.2); color: #fff; resize: vertical;"></textarea>
                </div>
                <button type="submit" class="nav-btn" style="width: 100%; border: none; font-size: 16px; cursor: pointer;">Submit Request</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
