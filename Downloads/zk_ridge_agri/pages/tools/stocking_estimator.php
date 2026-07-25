<?php
$base_url = '../../';
require_once '../../config/database.php';
require_once '../../includes/auth.php';

requireLogin();

$success = '';
$error = '';
$result_capacity = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $facility_type = $_POST['facility_type'] ?? '';
    $area_sqm = $_POST['area_sqm'] ?? 0;

    if (empty($facility_type) || empty($area_sqm)) {
        $error = 'Please provide all required fields.';
    } else {
        $area_sqm = (float)$area_sqm;
        
        // Simple logic for max capacity based on standard metrics
        if ($facility_type === 'Tilapia Pond') {
            // Approx 5 fish per square meter for semi-intensive
            $result_capacity = floor($area_sqm * 5);
        } elseif ($facility_type === 'Poultry House (Broilers)') {
            // Approx 10-12 birds per square meter
            $result_capacity = floor($area_sqm * 10);
        } elseif ($facility_type === 'Pig Pen') {
            // Approx 1 pig per 3-4 square meters
            $result_capacity = floor($area_sqm / 3.5);
        } else {
            $result_capacity = 0;
        }
        
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO livestock_assessments (user_id, facility_type, area_sqm, max_capacity) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([getCurrentUserId(), $facility_type, $area_sqm, $result_capacity])) {
            $success = 'Estimator data saved! See your preliminary stocking density below.';
        } else {
            $error = 'Failed to save estimator data.';
        }
    }
}

include '../../includes/header.php';
?>

<div class="page-header" style="padding-bottom: 40px;">
    <h1>Stocking Density Estimator</h1>
    <p>Calculate the recommended maximum stocking density for your aquaculture or livestock facility.</p>
</div>

<div class="container" style="padding-top: 0; max-width: 800px;">
    <div class="glass-card">
        <?php if ($error): ?>
            <div style="background: rgba(220, 38, 38, 0.2); border: 1px solid red; color: #fca5a5; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div style="background: rgba(59, 130, 246, 0.2); border: 1px solid #3b82f6; color: #bfdbfe; padding: 24px; border-radius: 8px; margin-bottom: 24px; text-align: center;">
                <h3 style="margin-bottom: 12px;">Recommended Maximum Capacity</h3>
                <div style="font-size: 48px; font-weight: 800; color: #fff; margin-bottom: 12px;">
                    <?php echo number_format($result_capacity); ?>
                </div>
                <p>Animals/Fish for a <?php echo htmlspecialchars($area_sqm); ?> m² <?php echo htmlspecialchars($facility_type); ?>.</p>
                <p style="margin-top: 16px; font-size: 13px; color: rgba(255,255,255,0.6);">*This is a baseline estimate. Our livestock experts will review this to provide a customized management plan.</p>
            </div>
            <div style="text-align: center;">
                <a href="../dashboard.php" class="nav-btn">Return to Dashboard</a>
            </div>
        <?php else: ?>
            <form method="POST">
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; color: var(--text-muted);">Facility Type</label>
                    <select name="facility_type" required style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.4); color: #fff; appearance: none;">
                        <option value="">-- Select Production System --</option>
                        <option value="Tilapia Pond">Tilapia Pond (Semi-intensive)</option>
                        <option value="Poultry House (Broilers)">Poultry House (Broilers)</option>
                        <option value="Pig Pen">Pig Pen</option>
                    </select>
                </div>
                
                <div style="margin-bottom: 24px;">
                    <label style="display: block; margin-bottom: 8px; color: var(--text-muted);">Total Facility Area (Square Meters)</label>
                    <input type="number" step="0.1" min="1" name="area_sqm" required placeholder="e.g., 500" style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.2); color: #fff;">
                </div>
                
                <button type="submit" class="nav-btn" style="width: 100%; border: none; font-size: 16px; cursor: pointer;">Calculate Capacity & Save</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
