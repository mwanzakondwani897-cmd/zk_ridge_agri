<?php
$base_url = '../../';
require_once '../../config/database.php';
require_once '../../includes/auth.php';

requireLogin();
$db = getDB();

$success = '';
$error = '';

// Handle adding new consumable
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_item'])) {
    $item_name = $_POST['item_name'] ?? '';
    $category = $_POST['category'] ?? '';
    $quantity = $_POST['quantity'] ?? 0;
    $unit = $_POST['unit'] ?? '';
    $threshold = $_POST['low_stock_threshold'] ?? 0;

    if (empty($item_name) || empty($category) || empty($unit)) {
        $error = 'Please fill out all required fields.';
    } else {
        $stmt = $db->prepare("INSERT INTO consumable_inventory (user_id, item_name, category, quantity, unit, low_stock_threshold) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([getCurrentUserId(), $item_name, $category, $quantity, $unit, $threshold])) {
            $success = 'Item added to inventory.';
        } else {
            $error = 'Failed to add item.';
        }
    }
}

// Handle updating stock (use / add)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $item_id = $_POST['item_id'] ?? 0;
    $amount_change = (float)($_POST['amount_change'] ?? 0);
    $action_type = $_POST['action_type'] ?? 'use'; // 'use' or 'add'
    
    if ($action_type === 'use') {
        $amount_change = -$amount_change; // subtract
    }
    
    $stmt = $db->prepare("UPDATE consumable_inventory SET quantity = quantity + ? WHERE id = ? AND user_id = ?");
    if ($stmt->execute([$amount_change, $item_id, getCurrentUserId()])) {
        $success = 'Stock updated successfully.';
    } else {
        $error = 'Failed to update stock.';
    }
}

// Fetch records
$stmt = $db->prepare("SELECT * FROM consumable_inventory WHERE user_id = ? ORDER BY category, item_name");
$stmt->execute([getCurrentUserId()]);
$inventory = $stmt->fetchAll();

include '../../includes/header.php';
?>

<div class="page-header" style="padding-bottom: 40px;">
    <h1>Consumable Inventory & Alerts</h1>
    <p>Track your feed, medicines, fertilizers, and other supplies. Get warned when stocks run low.</p>
</div>

<div class="container" style="padding-top: 0; max-width: 1200px;">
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
                <h3 style="margin-bottom: 16px;">Add New Item</h3>
                <form method="POST">
                    <input type="hidden" name="add_item" value="1">
                    <div style="margin-bottom: 16px;">
                        <label style="display: block; margin-bottom: 8px; color: var(--text-muted);">Item Name</label>
                        <input type="text" name="item_name" required placeholder="e.g., Broiler Starter Feed" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.2); color: #fff;">
                    </div>
                    <div style="margin-bottom: 16px;">
                        <label style="display: block; margin-bottom: 8px; color: var(--text-muted);">Category</label>
                        <select name="category" required style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.5); color: #fff;">
                            <option value="Feed">Feed</option>
                            <option value="Medicine/Vaccine">Medicine/Vaccine</option>
                            <option value="Fertilizer">Fertilizer</option>
                            <option value="Agrochemical">Agrochemical</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div style="display: flex; gap: 16px; margin-bottom: 16px;">
                        <div style="flex: 1;">
                            <label style="display: block; margin-bottom: 8px; color: var(--text-muted);">Initial Qty</label>
                            <input type="number" step="0.01" name="quantity" required style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.2); color: #fff;">
                        </div>
                        <div style="flex: 1;">
                            <label style="display: block; margin-bottom: 8px; color: var(--text-muted);">Unit</label>
                            <input type="text" name="unit" required placeholder="e.g., kg, L, bags" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.2); color: #fff;">
                        </div>
                    </div>
                    <div style="margin-bottom: 24px;">
                        <label style="display: block; margin-bottom: 8px; color: var(--text-muted);">Low Stock Alert Threshold</label>
                        <input type="number" step="0.01" name="low_stock_threshold" required placeholder="Warn me when below..." style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.2); color: #fff;">
                    </div>
                    <button type="submit" class="nav-btn" style="width: 100%; border: none;">Add to Inventory</button>
                </form>
            </div>
        </div>

        <div style="flex: 2; min-width: 500px;">
            <div class="glass-card" style="padding: 24px;">
                <h3 style="margin-bottom: 16px;">Inventory Status</h3>
                <?php if (empty($inventory)): ?>
                    <p style="color: var(--text-muted);">No consumable items in inventory.</p>
                <?php else: ?>
                    <table style="width: 100%; border-collapse: collapse; text-align: left;">
                        <thead>
                            <tr style="border-bottom: 1px solid var(--glass-border);">
                                <th style="padding: 12px; color: var(--text-muted);">Item</th>
                                <th style="padding: 12px; color: var(--text-muted);">Category</th>
                                <th style="padding: 12px; color: var(--text-muted);">Stock Level</th>
                                <th style="padding: 12px; color: var(--text-muted);">Update Stock</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($inventory as $item): 
                                $is_low = $item['quantity'] <= $item['low_stock_threshold'];
                            ?>
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.05); <?php echo $is_low ? 'background: rgba(239,68,68,0.05);' : ''; ?>">
                                    <td style="padding: 12px;">
                                        <strong><?php echo htmlspecialchars($item['item_name']); ?></strong>
                                        <?php if($is_low): ?>
                                            <span style="display: inline-block; margin-left: 8px; font-size: 10px; padding: 2px 6px; border-radius: 4px; background: rgba(239,68,68,0.2); color: #ef4444;">LOW STOCK</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding: 12px; font-size: 13px; color: var(--text-muted);"><?php echo htmlspecialchars($item['category']); ?></td>
                                    <td style="padding: 12px; font-weight: bold; <?php echo $is_low ? 'color: #ef4444;' : 'color: #10b981;'; ?>">
                                        <?php echo number_format($item['quantity'], 2) . ' ' . htmlspecialchars($item['unit']); ?>
                                    </td>
                                    <td style="padding: 12px;">
                                        <form method="POST" style="display: flex; gap: 8px; align-items: center;">
                                            <input type="hidden" name="update_stock" value="1">
                                            <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                            <input type="number" step="0.01" name="amount_change" required style="width: 60px; padding: 4px 8px; border-radius: 4px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.5); color: #fff;">
                                            <button type="submit" name="action_type" value="use" style="background: rgba(239,68,68,0.2); color: #fca5a5; border: 1px solid #ef4444; border-radius: 4px; cursor: pointer;">Use</button>
                                            <button type="submit" name="action_type" value="add" style="background: rgba(16,185,129,0.2); color: #6ee7b7; border: 1px solid #10b981; border-radius: 4px; cursor: pointer;">Add</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<?php include '../../includes/footer.php'; ?>
