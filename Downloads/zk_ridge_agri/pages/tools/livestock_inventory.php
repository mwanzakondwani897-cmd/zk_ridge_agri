<?php
$base_url = '../../';
require_once '../../config/database.php';
require_once '../../includes/auth.php';

requireLogin();

$db = getDB();
$success = '';
$error = '';

// Handle status updates (Sold, Deceased, Active)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['animal_id'])) {
    $action = $_POST['action'];
    $animal_id = $_POST['animal_id'];
    
    if (in_array($action, ['Active', 'Sold', 'Deceased'])) {
        $update = $db->prepare("UPDATE livestock_inventory SET status = ? WHERE id = ? AND user_id = ?");
        if ($update->execute([$action, $animal_id, getCurrentUserId()])) {
            $success = "Animal status updated to {$action}.";
        }
    }
}

// Handle adding new livestock
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_livestock'])) {
    $tag = $_POST['tag_number'] ?? '';
    $species = $_POST['species'] ?? '';
    $breed = $_POST['breed'] ?? '';
    $dob = $_POST['birth_date'] ?? '';
    $photo_path = null;

    if (empty($tag) || empty($species) || empty($dob)) {
        $error = 'Tag number, species, and birth date are required.';
    } else {
        // Handle photo upload
        if (isset($_FILES['animal_photo']) && $_FILES['animal_photo']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../../uploads/livestock/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            $file_ext = strtolower(pathinfo($_FILES['animal_photo']['name'], PATHINFO_EXTENSION));
            $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (in_array($file_ext, $allowed_exts)) {
                $file_name = uniqid('livestock_') . '.' . $file_ext;
                if (move_uploaded_file($_FILES['animal_photo']['tmp_name'], $upload_dir . $file_name)) {
                    $photo_path = 'uploads/livestock/' . $file_name;
                }
            }
        }

        $stmt = $db->prepare("INSERT INTO livestock_inventory (user_id, tag_number, species, breed, birth_date, photo_path) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([getCurrentUserId(), $tag, $species, $breed, $dob, $photo_path])) {
            $success = 'Livestock successfully registered to your inventory.';
        } else {
            $error = 'Failed to register livestock. Please ensure the tag number is unique.';
        }
    }
}

// Fetch user's inventory
$stmt = $db->prepare("SELECT * FROM livestock_inventory WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([getCurrentUserId()]);
$inventory = $stmt->fetchAll();

include '../../includes/header.php';
?>

<div class="page-header" style="padding-bottom: 40px;">
    <h1>Livestock Inventory</h1>
    <p>Register new animals using physical tags and manage your active herd.</p>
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
        
        <!-- Add Livestock Form -->
        <div style="flex: 1; min-width: 300px; max-width: 400px;">
            <div class="glass-card" style="padding: 24px;">
                <h3 style="margin-bottom: 16px; font-size: 20px;">Register New Animal</h3>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="add_livestock" value="1">
                    <div style="margin-bottom: 16px;">
                        <label style="display: block; margin-bottom: 8px; font-size: 14px; color: var(--text-muted);">Physical Tag Number</label>
                        <input type="text" name="tag_number" required placeholder="e.g., ZK-2026-001" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.2); color: #fff;">
                    </div>
                    <div style="margin-bottom: 16px;">
                        <label style="display: block; margin-bottom: 8px; font-size: 14px; color: var(--text-muted);">Species</label>
                        <select name="species" id="species-select" required style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.5); color: #fff;">
                            <option value="">-- Select --</option>
                            <option value="Cattle">Cattle</option>
                            <option value="Goat">Goat</option>
                            <option value="Sheep">Sheep</option>
                            <option value="Pig">Pig</option>
                        </select>
                    </div>
                    <div style="margin-bottom: 16px;">
                        <label style="display: block; margin-bottom: 8px; font-size: 14px; color: var(--text-muted);">Breed (Optional)</label>
                        <select name="breed" id="breed-select" disabled style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.5); color: #fff;">
                            <option value="">-- Select Species First --</option>
                        </select>
                    </div>
                    <div style="margin-bottom: 16px;">
                        <label style="display: block; margin-bottom: 8px; font-size: 14px; color: var(--text-muted);">Birth / Acquisition Date</label>
                        <input type="date" name="birth_date" required style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.2); color: #fff; color-scheme: dark;">
                    </div>
                    <div style="margin-bottom: 24px;">
                        <label style="display: block; margin-bottom: 8px; font-size: 14px; color: var(--text-muted);">Animal Photo (Tag Visible)</label>
                        <input type="file" name="animal_photo" accept="image/*" capture="environment" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.5); color: #fff;">
                    </div>
                    <button type="submit" class="nav-btn" style="width: 100%; border: none; cursor: pointer;">Register Animal</button>
                </form>
            </div>
        </div>

        <!-- Inventory List -->
        <div style="flex: 2; min-width: 500px;">
            <div class="glass-card" style="padding: 24px;">
                <h3 style="margin-bottom: 16px; font-size: 20px;">My Herd Ledger</h3>
                <?php if (empty($inventory)): ?>
                    <p style="color: var(--text-muted);">No livestock registered yet.</p>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse; text-align: left;">
                            <thead>
                                <tr style="border-bottom: 1px solid var(--glass-border);">
                                    <th style="padding: 12px; color: var(--text-muted);">Photo</th>
                                    <th style="padding: 12px; color: var(--text-muted);">Tag #</th>
                                    <th style="padding: 12px; color: var(--text-muted);">Species</th>
                                    <th style="padding: 12px; color: var(--text-muted);">Breed</th>
                                    <th style="padding: 12px; color: var(--text-muted);">Age</th>
                                    <th style="padding: 12px; color: var(--text-muted);">Status</th>
                                    <th style="padding: 12px; color: var(--text-muted);">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($inventory as $animal): ?>
                                    <tr style="border-bottom: 1px solid rgba(255,255,255,0.05); <?php echo $animal['status'] !== 'Active' ? 'opacity: 0.6;' : ''; ?>">
                                        <td style="padding: 12px;">
                                            <?php if (!empty($animal['photo_path'])): ?>
                                                <a href="<?php echo $base_url . htmlspecialchars($animal['photo_path']); ?>" target="_blank">
                                                    <img src="<?php echo $base_url . htmlspecialchars($animal['photo_path']); ?>" alt="Animal" style="width: 40px; height: 40px; border-radius: 4px; object-fit: cover;">
                                                </a>
                                            <?php else: ?>
                                                <div style="width: 40px; height: 40px; border-radius: 4px; background: rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; font-size: 10px; color: var(--text-muted);">N/A</div>
                                            <?php endif; ?>
                                        </td>
                                        <td style="padding: 12px; font-weight: bold;"><?php echo htmlspecialchars($animal['tag_number']); ?></td>
                                        <td style="padding: 12px;"><?php echo htmlspecialchars($animal['species']); ?></td>
                                        <td style="padding: 12px;"><?php echo htmlspecialchars($animal['breed'] ?: '-'); ?></td>
                                        <td style="padding: 12px;">
                                            <?php 
                                                $birthDate = new DateTime($animal['birth_date']);
                                                $today = new DateTime('today');
                                                echo $birthDate->diff($today)->y . "y " . $birthDate->diff($today)->m . "m";
                                            ?>
                                        </td>
                                        <td style="padding: 12px;">
                                            <span style="
                                                padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: bold;
                                                <?php 
                                                    if ($animal['status'] === 'Active') echo 'background: rgba(16,185,129,0.2); color: #10b981;';
                                                    else if ($animal['status'] === 'Sold') echo 'background: rgba(59,130,246,0.2); color: #3b82f6;';
                                                    else echo 'background: rgba(245,158,11,0.2); color: #f59e0b;';
                                                ?>
                                            ">
                                                <?php echo strtoupper($animal['status']); ?>
                                            </span>
                                        </td>
                                        <td style="padding: 12px;">
                                            <div style="display: flex; gap: 8px; align-items: center;">
                                                <a href="animal_profile.php?id=<?php echo $animal['id']; ?>" style="background: rgba(16,185,129,0.2); color: #10b981; border: 1px solid #10b981; padding: 4px 8px; border-radius: 4px; text-decoration: none; font-size: 12px; white-space: nowrap;">View Profile</a>
                                                <?php if ($animal['status'] === 'Active'): ?>
                                                    <form method="POST" style="display: flex; gap: 8px; margin: 0;">
                                                        <input type="hidden" name="animal_id" value="<?php echo $animal['id']; ?>">
                                                        <button type="submit" name="action" value="Sold" style="background: rgba(59,130,246,0.2); color: #bfdbfe; border: 1px solid #3b82f6; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 12px; white-space: nowrap;">Mark Sold</button>
                                                        <button type="submit" name="action" value="Deceased" style="background: rgba(245,158,11,0.2); color: #fde68a; border: 1px solid #f59e0b; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 12px; white-space: nowrap;">Mark Deceased</button>
                                                    </form>
                                                <?php else: ?>
                                                    <form method="POST" style="margin: 0;">
                                                        <input type="hidden" name="animal_id" value="<?php echo $animal['id']; ?>">
                                                        <button type="submit" name="action" value="Active" style="background: transparent; color: var(--text-muted); border: 1px solid var(--text-muted); padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 12px; white-space: nowrap;">Restore to Active</button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<script>
    const breedData = {
        'Cattle': ['Brahman', 'Boran', 'Tuli', 'Friesian', 'Jersey', 'Angus', 'Other'],
        'Goat': ['Boer', 'Kalahari Red', 'Savannah', 'Saanen', 'Local', 'Other'],
        'Sheep': ['Dorper', 'Merino', 'Damara', 'Local', 'Other'],
        'Pig': ['Large White', 'Landrace', 'Duroc', 'Other']
    };

    const speciesSelect = document.getElementById('species-select');
    const breedSelect = document.getElementById('breed-select');

    if (speciesSelect && breedSelect) {
        speciesSelect.addEventListener('change', function() {
            const species = this.value;
            breedSelect.innerHTML = '<option value="">-- Select Breed --</option>';
            
            if (species && breedData[species]) {
                breedSelect.disabled = false;
                breedData[species].forEach(function(breed) {
                    const option = document.createElement('option');
                    option.value = breed;
                    option.textContent = breed;
                    breedSelect.appendChild(option);
                });
            } else {
                breedSelect.disabled = true;
                breedSelect.innerHTML = '<option value="">-- Select Species First --</option>';
            }
        });
    }
</script>

<?php include '../../includes/footer.php'; ?>
