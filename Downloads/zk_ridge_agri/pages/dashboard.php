<?php
$base_url = '../';
require_once '../config/database.php';
require_once '../includes/auth.php';

requireLogin();

if (isAdmin()) {
    header("Location: admin_dashboard.php");
    exit;
}

$db = getDB();
$stmt = $db->prepare("SELECT * FROM service_requests WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([getCurrentUserId()]);
$requests = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="page-header" style="padding-bottom: 40px;">
    <h1>My Dashboard</h1>
    <p>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>. Manage your service requests below.</p>
</div>

<div class="container" style="padding-top: 0;">
    
    <!-- Quick Stats & Weather Bar -->
    <div style="display: flex; gap: 24px; margin-bottom: 40px; flex-wrap: wrap;">
        
        <!-- Weather Widget (Mocked API for demo purposes) -->
        <div class="glass-card" style="flex: 1; min-width: 250px; display: flex; align-items: center; gap: 16px;">
            <div style="font-size: 48px;">⛅</div>
            <div>
                <div style="font-size: 14px; color: var(--text-muted);">Current Farm Weather</div>
                <div style="font-size: 24px; font-weight: bold; color: #fff;">24°C / 75°F</div>
                <div style="font-size: 12px; color: rgba(255,255,255,0.6);">Humidity: 60% | Wind: 12km/h</div>
            </div>
        </div>

        <!-- Quick Financial Stat -->
        <div class="glass-card" style="flex: 1; min-width: 250px; display: flex; align-items: center; gap: 16px;">
            <div style="font-size: 48px;">💰</div>
            <div>
                <div style="font-size: 14px; color: var(--text-muted);">Monthly Overview</div>
                <div style="font-size: 18px; font-weight: bold; color: var(--primary);">Income / Expense</div>
                <a href="tools/accounting.php" style="font-size: 12px; color: var(--primary); text-decoration: none;">View Ledger &rarr;</a>
            </div>
        </div>

        <!-- Farm Logs -->
        <div class="glass-card" style="flex: 1; min-width: 250px; display: flex; align-items: center; gap: 16px;">
            <div style="font-size: 48px;">📝</div>
            <div>
                <div style="font-size: 14px; color: var(--text-muted);">Farm Activity</div>
                <div style="font-size: 18px; font-weight: bold; color: #fff;">Daily Logs</div>
                <a href="tools/daily_logs.php" style="font-size: 12px; color: var(--primary); text-decoration: none;">Add New Log &rarr;</a>
            </div>
        </div>

        <!-- Inventory -->
        <div class="glass-card" style="flex: 1; min-width: 250px; display: flex; align-items: center; gap: 16px;">
            <div style="font-size: 48px;">📦</div>
            <div>
                <div style="font-size: 14px; color: var(--text-muted);">Supplies & Feed</div>
                <div style="font-size: 18px; font-weight: bold; color: #fff;">Inventory</div>
                <a href="tools/consumables.php" style="font-size: 12px; color: var(--primary); text-decoration: none;">Check Stock &rarr;</a>
            </div>
        </div>

    </div>

    <div style="margin-bottom: 64px;">
        <h2 style="margin-bottom: 24px;">Interactive Planning Tools</h2>
        <div class="grid grid-3">
            <a href="tools/farm_mapper.php" class="glass-card" style="text-decoration: none; display: block; text-align: center;">
                <div style="font-size: 40px; margin-bottom: 16px;">🗺️</div>
                <h3 style="color: var(--primary);">GIS Farm Mapper</h3>
                <p>Draw your farm boundaries and calculate your exact acreage.</p>
            </a>
            <a href="tools/soil_calculator.php" class="glass-card" style="text-decoration: none; display: block; text-align: center;">
                <div style="font-size: 40px; margin-bottom: 16px;">🧪</div>
                <h3 style="color: var(--primary);">Soil & Fertilizer Calc</h3>
                <p>Get a preliminary crop nutrition plan based on your soil pH.</p>
            </a>
            <a href="tools/stocking_estimator.php" class="glass-card" style="text-decoration: none; display: block; text-align: center;">
                <div style="font-size: 40px; margin-bottom: 16px;">🐟</div>
                <h3 style="color: var(--primary);">Stocking Estimator</h3>
                <p>Calculate safe animal/fish capacities for your facility size.</p>
            </a>
            <a href="tools/livestock_inventory.php" class="glass-card" style="text-decoration: none; display: block; text-align: center;">
                <div style="font-size: 40px; margin-bottom: 16px;">🐄</div>
                <h3 style="color: var(--primary);">Livestock Inventory</h3>
                <p>Register animals by tag and manage your active herd.</p>
            </a>
        </div>
    </div>

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px;">
        <h2>Your Service Requests</h2>
        <a href="request_service.php" class="nav-btn">Request a Service</a>
    </div>

    <?php if (empty($requests)): ?>
        <div class="glass-card" style="text-align: center; padding: 64px 20px;">
            <div style="font-size: 48px; margin-bottom: 16px;">📄</div>
            <h3 style="margin-bottom: 8px;">No requests yet</h3>
            <p>You haven't requested any services from ZK Ridge yet.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-2">
            <?php foreach ($requests as $req): ?>
                <div class="glass-card">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 12px;">
                        <span style="font-size: 14px; color: var(--text-muted);"><?php echo date('M j, Y', strtotime($req['created_at'])); ?></span>
                        <span style="
                            padding: 4px 12px; border-radius: 50px; font-size: 12px; font-weight: bold;
                            <?php 
                                if ($req['status'] === 'completed') echo 'background: rgba(16,185,129,0.2); color: #10b981;';
                                else if ($req['status'] === 'in-progress') echo 'background: rgba(59,130,246,0.2); color: #3b82f6;';
                                else echo 'background: rgba(245,158,11,0.2); color: #f59e0b;';
                            ?>
                        ">
                            <?php echo strtoupper($req['status']); ?>
                        </span>
                    </div>
                    <h3 style="font-size: 20px; color: var(--primary); margin-bottom: 12px;"><?php echo htmlspecialchars($req['service_category']); ?></h3>
                    <p style="font-size: 14px;"><?php echo nl2br(htmlspecialchars($req['details'])); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
