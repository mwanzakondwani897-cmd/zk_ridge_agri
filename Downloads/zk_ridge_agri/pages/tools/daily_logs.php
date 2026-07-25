<?php
$base_url = '../../';
require_once '../../config/database.php';
require_once '../../includes/auth.php';

requireLogin();
$db = getDB();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_log'])) {
    $activity_type = $_POST['activity_type'] ?? '';
    $description = $_POST['description'] ?? '';
    $log_date = $_POST['log_date'] ?? '';

    if (empty($activity_type) || empty($description) || empty($log_date)) {
        $error = 'All fields are required.';
    } else {
        $stmt = $db->prepare("INSERT INTO daily_logs (user_id, activity_type, description, log_date) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([getCurrentUserId(), $activity_type, $description, $log_date])) {
            $success = 'Daily log added successfully.';
        } else {
            $error = 'Failed to add log.';
        }
    }
}

// Fetch records
$stmt = $db->prepare("SELECT * FROM daily_logs WHERE user_id = ? ORDER BY log_date DESC, created_at DESC");
$stmt->execute([getCurrentUserId()]);
$logs = $stmt->fetchAll();

include '../../includes/header.php';
?>

<div class="page-header" style="padding-bottom: 40px;">
    <h1>Daily Farm Logs</h1>
    <p>Keep a daily record of activities, scouting, feeding, and tasks on your farm.</p>
</div>

<div class="container" style="padding-top: 0; max-width: 1000px;">
    <?php if ($error): ?>
        <div style="background: rgba(220, 38, 38, 0.2); border: 1px solid red; color: #fca5a5; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div style="background: rgba(16, 185, 129, 0.2); border: 1px solid #10b981; color: #6ee7b7; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>

    <div style="display: flex; gap: 32px; flex-wrap: wrap;">
        
        <div style="flex: 1; min-width: 300px; max-width: 350px;">
            <div class="glass-card" style="padding: 24px;">
                <h3 style="margin-bottom: 16px;">New Log Entry</h3>
                <form method="POST">
                    <input type="hidden" name="add_log" value="1">
                    <div style="margin-bottom: 16px;">
                        <label style="display: block; margin-bottom: 8px; color: var(--text-muted);">Activity Category</label>
                        <select name="activity_type" required style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.5); color: #fff;">
                            <option value="">-- Select --</option>
                            <option value="Feeding">Feeding / Nutrition</option>
                            <option value="Health / Vet">Health / Veterinary</option>
                            <option value="Harvesting">Harvesting</option>
                            <option value="Fertilizer Application">Fertilizer Application</option>
                            <option value="Scouting">Field Scouting</option>
                            <option value="Maintenance">General Maintenance</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div style="margin-bottom: 16px;">
                        <label style="display: block; margin-bottom: 8px; color: var(--text-muted);">Details</label>
                        <textarea name="description" required rows="4" placeholder="What was done today?..." style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.2); color: #fff; resize: vertical;"></textarea>
                    </div>
                    <div style="margin-bottom: 24px;">
                        <label style="display: block; margin-bottom: 8px; color: var(--text-muted);">Date</label>
                        <input type="date" name="log_date" value="<?php echo date('Y-m-d'); ?>" required style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.2); color: #fff; color-scheme: dark;">
                    </div>
                    <button type="submit" class="nav-btn" style="width: 100%; border: none;">Save Entry</button>
                </form>
            </div>
        </div>

        <div style="flex: 2; min-width: 400px;">
            <div class="glass-card" style="padding: 24px;">
                <h3 style="margin-bottom: 16px;">Log History</h3>
                <?php if (empty($logs)): ?>
                    <p style="color: var(--text-muted);">No logs recorded yet.</p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 16px;">
                        <?php foreach ($logs as $log): ?>
                            <div style="background: rgba(0,0,0,0.2); padding: 16px; border-radius: 8px; border-left: 4px solid var(--primary);">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                                    <span style="font-weight: bold; color: var(--primary);"><?php echo htmlspecialchars($log['activity_type']); ?></span>
                                    <span style="font-size: 12px; color: var(--text-muted);"><?php echo date('M d, Y', strtotime($log['log_date'])); ?></span>
                                </div>
                                <p style="margin: 0; font-size: 15px; line-height: 1.5; color: #e2e8f0;">
                                    <?php echo nl2br(htmlspecialchars($log['description'])); ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<?php include '../../includes/footer.php'; ?>
