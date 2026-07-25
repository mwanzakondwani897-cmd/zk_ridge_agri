<?php
$base_url = '../';
require_once '../config/database.php';
require_once '../includes/auth.php';

requireAdmin();

$db = getDB();

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id'], $_POST['status'])) {
    $req_id = $_POST['request_id'];
    $status = $_POST['status'];
    if (in_array($status, ['pending', 'in-progress', 'completed'])) {
        $update = $db->prepare("UPDATE service_requests SET status = ? WHERE id = ?");
        $update->execute([$status, $req_id]);
    }
    // Redirect to prevent form resubmission
    header("Location: admin_dashboard.php");
    exit;
}

// Fetch all requests with user info
$stmt = $db->query("
    SELECT sr.*, u.full_name, u.email 
    FROM service_requests sr 
    JOIN users u ON sr.user_id = u.id 
    ORDER BY sr.created_at DESC
");
$all_requests = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="page-header" style="padding-bottom: 40px;">
    <h1>Company Portal</h1>
    <p>Manage incoming service requests from clients.</p>
</div>

<div class="container" style="padding-top: 0; max-width: 1400px;">
    <div class="glass-card" style="padding: 24px; overflow-x: auto;">
        <?php if (empty($all_requests)): ?>
            <p style="text-align: center; color: var(--text-muted); padding: 40px 0;">No service requests have been submitted yet.</p>
        <?php else: ?>
            <table style="width: 100%; border-collapse: collapse; text-align: left;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--glass-border);">
                        <th style="padding: 16px; color: var(--text-muted); font-weight: 500;">Date</th>
                        <th style="padding: 16px; color: var(--text-muted); font-weight: 500;">Client Name</th>
                        <th style="padding: 16px; color: var(--text-muted); font-weight: 500;">Contact</th>
                        <th style="padding: 16px; color: var(--text-muted); font-weight: 500;">Service Category</th>
                        <th style="padding: 16px; color: var(--text-muted); font-weight: 500;">Details</th>
                        <th style="padding: 16px; color: var(--text-muted); font-weight: 500;">Status</th>
                        <th style="padding: 16px; color: var(--text-muted); font-weight: 500;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_requests as $req): ?>
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                            <td style="padding: 16px; white-space: nowrap;"><?php echo date('M j, Y', strtotime($req['created_at'])); ?></td>
                            <td style="padding: 16px;"><?php echo htmlspecialchars($req['full_name']); ?></td>
                            <td style="padding: 16px;">
                                <a href="mailto:<?php echo htmlspecialchars($req['email']); ?>" style="color: var(--primary); text-decoration: none;">
                                    <?php echo htmlspecialchars($req['email']); ?>
                                </a>
                            </td>
                            <td style="padding: 16px; font-weight: 600; color: #fff;"><?php echo htmlspecialchars($req['service_category']); ?></td>
                            <td style="padding: 16px; max-width: 300px;">
                                <div style="max-height: 80px; overflow-y: auto; font-size: 14px; color: var(--text-muted);">
                                    <?php echo nl2br(htmlspecialchars($req['details'])); ?>
                                </div>
                            </td>
                            <td style="padding: 16px;">
                                <span style="
                                    display: inline-block; padding: 4px 10px; border-radius: 50px; font-size: 12px; font-weight: bold;
                                    <?php 
                                        if ($req['status'] === 'completed') echo 'background: rgba(16,185,129,0.2); color: #10b981;';
                                        else if ($req['status'] === 'in-progress') echo 'background: rgba(59,130,246,0.2); color: #3b82f6;';
                                        else echo 'background: rgba(245,158,11,0.2); color: #f59e0b;';
                                    ?>
                                ">
                                    <?php echo strtoupper($req['status']); ?>
                                </span>
                            </td>
                            <td style="padding: 16px;">
                                <form method="POST" style="display: flex; gap: 8px;">
                                    <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                    <select name="status" style="padding: 6px; border-radius: 4px; background: rgba(0,0,0,0.5); border: 1px solid var(--glass-border); color: #fff;">
                                        <option value="pending" <?php echo $req['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="in-progress" <?php echo $req['status'] === 'in-progress' ? 'selected' : ''; ?>>In Progress</option>
                                        <option value="completed" <?php echo $req['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    </select>
                                    <button type="submit" style="background: var(--primary); color: #fff; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-weight: bold;">Update</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
