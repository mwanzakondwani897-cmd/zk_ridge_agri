<?php
$base_url = '../../';
require_once '../../config/database.php';
require_once '../../includes/auth.php';

requireLogin();

$success = '';
$error = '';
$recommendation = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ph_level = $_POST['ph_level'] ?? '';
    $target_crop = $_POST['target_crop'] ?? '';

    if (empty($ph_level) || empty($target_crop)) {
        $error = 'Please provide all required fields.';
    } else {
        $ph_level = (float)$ph_level;
        
        // Simple agronomic logic for recommendation
        $rec = "For " . htmlspecialchars($target_crop) . " with a soil pH of " . $ph_level . ":\n\n";
        
        if ($ph_level < 5.5) {
            $rec .= "⚠️ Your soil is highly acidic. Application of agricultural lime (Calcium Carbonate) is strongly recommended before planting to raise the pH and improve nutrient availability.\n";
        } elseif ($ph_level > 7.5) {
            $rec .= "⚠️ Your soil is alkaline. Consider applying elemental sulfur or acidifying fertilizers (like Ammonium Sulfate) to lower the pH.\n";
        } else {
            $rec .= "✅ Your soil pH is in the optimal range (5.5 - 7.5) for most crops. Maintain current soil management practices.\n";
        }
        
        $rec .= "\n*Note: This is a preliminary recommendation. Our ZK Ridge Agronomists will review this data and contact you for a comprehensive soil nutrition plan.*";
        $recommendation = $rec;
        
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO soil_assessments (user_id, ph_level, target_crop, recommendation) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([getCurrentUserId(), $ph_level, $target_crop, $recommendation])) {
            $success = 'Soil data saved! Review your preliminary recommendation below.';
        } else {
            $error = 'Failed to save soil assessment.';
        }
    }
}

include '../../includes/header.php';
?>

<div class="page-header" style="padding-bottom: 40px;">
    <h1>Fertilizer & Crop Nutrition Calculator</h1>
    <p>Enter your soil parameters to get a preliminary crop nutrition plan from our system.</p>
</div>

<div class="container" style="padding-top: 0; max-width: 800px;">
    <div class="glass-card">
        <?php if ($error): ?>
            <div style="background: rgba(220, 38, 38, 0.2); border: 1px solid red; color: #fca5a5; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div style="background: rgba(16, 185, 129, 0.2); border: 1px solid #10b981; color: #6ee7b7; padding: 24px; border-radius: 8px; margin-bottom: 24px;">
                <h3 style="margin-bottom: 12px;">System Recommendation</h3>
                <p style="white-space: pre-wrap; font-size: 15px;"><?php echo htmlspecialchars($recommendation); ?></p>
            </div>
            <div style="text-align: center;">
                <a href="../dashboard.php" class="nav-btn">Return to Dashboard</a>
            </div>
        <?php else: ?>
            <form method="POST">
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; color: var(--text-muted);">Target Crop</label>
                    <select name="target_crop" required style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.4); color: #fff; appearance: none;">
                        <option value="">-- Select Crop --</option>
                        <option value="Maize">Maize</option>
                        <option value="Soybeans">Soybeans</option>
                        <option value="Wheat">Wheat</option>
                        <option value="Groundnuts">Groundnuts</option>
                        <option value="Vegetables (Mixed)">Vegetables (Mixed)</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                
                <div style="margin-bottom: 24px;">
                    <label style="display: block; margin-bottom: 8px; color: var(--text-muted);">Current Soil pH Level (e.g., 5.5)</label>
                    <input type="number" step="0.1" min="1" max="14" name="ph_level" required style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.2); color: #fff;">
                </div>
                
                <button type="submit" class="nav-btn" style="width: 100%; border: none; font-size: 16px; cursor: pointer;">Calculate & Save Profile</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
