<?php
$base_url = '../../';
require_once '../../config/database.php';
require_once '../../includes/auth.php';

requireLogin();
$db = getDB();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_record'])) {
    $type = $_POST['type'] ?? '';
    $amount = $_POST['amount'] ?? 0;
    $description = $_POST['description'] ?? '';
    $record_date = $_POST['record_date'] ?? '';

    if (empty($type) || empty($amount) || empty($description) || empty($record_date)) {
        $error = 'All fields are required.';
    } else {
        $stmt = $db->prepare("INSERT INTO financial_records (user_id, type, amount, description, record_date) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([getCurrentUserId(), $type, $amount, $description, $record_date])) {
            $success = 'Financial record added successfully.';
        } else {
            $error = 'Failed to add record.';
        }
    }
}

// Fetch records
$stmt = $db->prepare("SELECT * FROM financial_records WHERE user_id = ? ORDER BY record_date DESC");
$stmt->execute([getCurrentUserId()]);
$records = $stmt->fetchAll();

$total_income = 0;
$total_expense = 0;
foreach ($records as $r) {
    if ($r['type'] === 'Income') $total_income += $r['amount'];
    else $total_expense += $r['amount'];
}
$balance = $total_income - $total_expense;

include '../../includes/header.php';
?>

<div class="page-header" style="padding-bottom: 40px;">
    <h1>Farm Accounting</h1>
    <p>Track your farm's income and expenses to maintain profitability.</p>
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

    <!-- Summary Cards -->
    <div style="display: flex; gap: 24px; margin-bottom: 32px; flex-wrap: wrap;">
        <div class="glass-card" style="flex: 1; text-align: center; padding: 24px;">
            <div style="color: var(--text-muted); font-size: 14px;">Total Income</div>
            <div style="font-size: 28px; font-weight: bold; color: #10b981;">ZMW <?php echo number_format($total_income, 2); ?></div>
        </div>
        <div class="glass-card" style="flex: 1; text-align: center; padding: 24px;">
            <div style="color: var(--text-muted); font-size: 14px;">Total Expenses</div>
            <div style="font-size: 28px; font-weight: bold; color: #ef4444;">ZMW <?php echo number_format($total_expense, 2); ?></div>
        </div>
        <div class="glass-card" style="flex: 1; text-align: center; padding: 24px;">
            <div style="color: var(--text-muted); font-size: 14px;">Net Balance</div>
            <div style="font-size: 28px; font-weight: bold; color: <?php echo $balance >= 0 ? '#10b981' : '#ef4444'; ?>;">ZMW <?php echo number_format($balance, 2); ?></div>
        </div>
    </div>

    <div style="display: flex; gap: 32px; flex-wrap: wrap;">
        
        <div style="flex: 1; min-width: 300px; max-width: 400px;">
            <div class="glass-card" style="padding: 24px;">
                <h3 style="margin-bottom: 16px;">Add Record</h3>
                <form method="POST">
                    <input type="hidden" name="add_record" value="1">
                    <div style="margin-bottom: 16px;">
                        <label style="display: block; margin-bottom: 8px; color: var(--text-muted);">Type</label>
                        <select name="type" required style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.5); color: #fff;">
                            <option value="Income">Income</option>
                            <option value="Expense">Expense</option>
                        </select>
                    </div>
                    <div style="margin-bottom: 16px;">
                        <label style="display: block; margin-bottom: 8px; color: var(--text-muted);">Amount (ZMW)</label>
                        <input type="number" step="0.01" name="amount" required style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.2); color: #fff;">
                    </div>
                    <div style="margin-bottom: 16px;">
                        <label style="display: block; margin-bottom: 8px; color: var(--text-muted);">Description</label>
                        <input type="text" name="description" required placeholder="e.g., Sold 5 goats" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.2); color: #fff;">
                    </div>
                    <div style="margin-bottom: 24px;">
                        <label style="display: block; margin-bottom: 8px; color: var(--text-muted);">Date</label>
                        <input type="date" name="record_date" value="<?php echo date('Y-m-d'); ?>" required style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.2); color: #fff; color-scheme: dark;">
                    </div>
                    <button type="submit" class="nav-btn" style="width: 100%; border: none;">Save Record</button>
                </form>
            </div>
        </div>

        <div style="flex: 2; min-width: 500px;">
            <div class="glass-card" style="padding: 24px;">
                <h3 style="margin-bottom: 16px;">Transaction Ledger</h3>
                <?php if (empty($records)): ?>
                    <p style="color: var(--text-muted);">No records found.</p>
                <?php else: ?>
                    <table style="width: 100%; border-collapse: collapse; text-align: left;">
                        <thead>
                            <tr style="border-bottom: 1px solid var(--glass-border);">
                                <th style="padding: 12px; color: var(--text-muted);">Date</th>
                                <th style="padding: 12px; color: var(--text-muted);">Description</th>
                                <th style="padding: 12px; color: var(--text-muted);">Type</th>
                                <th style="padding: 12px; color: var(--text-muted); text-align: right;">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $r): ?>
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                                    <td style="padding: 12px;"><?php echo date('M d, Y', strtotime($r['record_date'])); ?></td>
                                    <td style="padding: 12px;"><?php echo htmlspecialchars($r['description']); ?></td>
                                    <td style="padding: 12px;">
                                        <span style="font-size: 11px; padding: 4px 8px; border-radius: 4px; font-weight: bold; <?php echo $r['type'] === 'Income' ? 'background: rgba(16,185,129,0.2); color: #10b981;' : 'background: rgba(239,68,68,0.2); color: #ef4444;'; ?>">
                                            <?php echo strtoupper($r['type']); ?>
                                        </span>
                                    </td>
                                    <td style="padding: 12px; text-align: right; font-weight: bold; <?php echo $r['type'] === 'Income' ? 'color: #10b981;' : 'color: #ef4444;'; ?>">
                                        <?php echo $r['type'] === 'Income' ? '+' : '-'; ?>ZMW <?php echo number_format($r['amount'], 2); ?>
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
