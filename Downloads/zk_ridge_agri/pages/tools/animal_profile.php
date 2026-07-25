<?php
$base_url = '../../';
require_once '../../config/database.php';
require_once '../../includes/auth.php';

requireLogin();

$db = getDB();
$success = '';
$error = '';

$animal_id = $_GET['id'] ?? null;
if (!$animal_id) {
    header('Location: livestock_inventory.php');
    exit;
}

// Fetch animal
$stmt = $db->prepare("SELECT * FROM livestock_inventory WHERE id = ? AND user_id = ?");
$stmt->execute([$animal_id, getCurrentUserId()]);
$animal = $stmt->fetch();

if (!$animal) {
    header('Location: livestock_inventory.php');
    exit;
}

// Handle Photo Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['new_photo'])) {
    if ($_FILES['new_photo']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../../uploads/livestock/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        $file_ext = strtolower(pathinfo($_FILES['new_photo']['name'], PATHINFO_EXTENSION));
        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($file_ext, $allowed_exts)) {
            $file_name = uniqid('profile_') . '.' . $file_ext;
            if (move_uploaded_file($_FILES['new_photo']['tmp_name'], $upload_dir . $file_name)) {
                $photo_path = 'uploads/livestock/' . $file_name;
                $insert = $db->prepare("INSERT INTO livestock_photos (animal_id, user_id, photo_path) VALUES (?, ?, ?)");
                if ($insert->execute([$animal_id, getCurrentUserId(), $photo_path])) {
                    $success = 'Photo added to profile successfully!';
                } else {
                    $error = 'Failed to save photo record to database.';
                }
            } else {
                $error = 'Failed to move uploaded file.';
            }
        } else {
            $error = 'Invalid file type.';
        }
    } else {
        $error = 'Error during file upload.';
    }
}

// Fetch all photos for this animal
$photo_stmt = $db->prepare("SELECT * FROM livestock_photos WHERE animal_id = ? AND user_id = ? ORDER BY created_at DESC");
$photo_stmt->execute([$animal_id, getCurrentUserId()]);
$photos = $photo_stmt->fetchAll();

include '../../includes/header.php';
?>

<div class="page-header" style="padding-bottom: 40px;">
    <h1>Animal Profile: <?php echo htmlspecialchars($animal['tag_number']); ?></h1>
    <p>View details and timeline photos for this animal.</p>
    <a href="livestock_inventory.php" style="color: var(--primary); text-decoration: none; display: inline-block; margin-top: 10px;">&larr; Back to Inventory</a>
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
        <!-- Left Sidebar: Animal Details & Upload -->
        <div style="flex: 1; min-width: 300px; max-width: 400px;">
            <div class="glass-card" style="padding: 24px; margin-bottom: 24px;">
                <h3 style="margin-bottom: 16px; font-size: 20px; border-bottom: 1px solid var(--glass-border); padding-bottom: 12px;">Animal Details</h3>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; font-size: 14px;">
                    <div style="color: var(--text-muted);">Tag Number:</div>
                    <div style="font-weight: bold;"><?php echo htmlspecialchars($animal['tag_number']); ?></div>
                    <div style="color: var(--text-muted);">Species:</div>
                    <div style="font-weight: bold;"><?php echo htmlspecialchars($animal['species']); ?></div>
                    <div style="color: var(--text-muted);">Breed:</div>
                    <div style="font-weight: bold;"><?php echo htmlspecialchars($animal['breed'] ?: '-'); ?></div>
                    <div style="color: var(--text-muted);">Status:</div>
                    <div style="font-weight: bold;">
                        <span style="padding: 4px 8px; border-radius: 4px; font-size: 11px; <?php 
                            if ($animal['status'] === 'Active') echo 'background: rgba(16,185,129,0.2); color: #10b981;';
                            else if ($animal['status'] === 'Sold') echo 'background: rgba(59,130,246,0.2); color: #3b82f6;';
                            else echo 'background: rgba(245,158,11,0.2); color: #f59e0b;';
                        ?>">
                            <?php echo strtoupper($animal['status']); ?>
                        </span>
                    </div>
                    <div style="color: var(--text-muted);">Birth/Acquired:</div>
                    <div style="font-weight: bold;"><?php echo date('M d, Y', strtotime($animal['birth_date'])); ?></div>
                </div>
            </div>

            <div class="glass-card" style="padding: 24px;">
                <h3 style="margin-bottom: 16px; font-size: 18px;">Capture New Photo</h3>
                <form method="POST" enctype="multipart/form-data">
                    <div style="margin-bottom: 16px;">
                        <input type="file" name="new_photo" required accept="image/*" capture="environment" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.5); color: #fff;">
                    </div>
                    <button type="submit" class="nav-btn" style="width: 100%; border: none; cursor: pointer;">Upload Photo</button>
                </form>
            </div>
        </div>

        <!-- Right Side: Photo Gallery -->
        <div style="flex: 2; min-width: 500px;">
            <div class="glass-card" style="padding: 24px; height: 100%;">
                <h3 style="margin-bottom: 16px; font-size: 20px; border-bottom: 1px solid var(--glass-border); padding-bottom: 12px;">Timeline Gallery</h3>
                
                <?php if (empty($photos) && empty($animal['photo_path'])): ?>
                    <div style="padding: 40px; text-align: center; color: var(--text-muted);">
                        <p>No photos have been added to this profile yet.</p>
                        <p>Use the capture form to start building a timeline.</p>
                    </div>
                <?php else: ?>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 16px;">
                        
                        <!-- Primary Photo from Registration -->
                        <?php if (!empty($animal['photo_path'])): ?>
                            <div style="border-radius: 8px; overflow: hidden; border: 1px solid var(--glass-border); position: relative; background: #000;">
                                <a href="<?php echo $base_url . htmlspecialchars($animal['photo_path']); ?>" target="_blank">
                                    <img src="<?php echo $base_url . htmlspecialchars($animal['photo_path']); ?>" style="width: 100%; aspect-ratio: 1; object-fit: cover; display: block; opacity: 0.9; transition: opacity 0.2s;" onmouseover="this.style.opacity=1" onmouseout="this.style.opacity=0.9" alt="Initial Registration">
                                </a>
                                <div style="position: absolute; bottom: 0; left: 0; right: 0; background: rgba(0,0,0,0.8); padding: 8px; font-size: 12px; text-align: center;">
                                    Registration Photo<br>
                                    <span style="color: var(--text-muted);"><?php echo date('M d, Y', strtotime($animal['created_at'])); ?></span>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Gallery Photos -->
                        <?php foreach ($photos as $p): ?>
                            <div style="border-radius: 8px; overflow: hidden; border: 1px solid var(--glass-border); position: relative; background: #000;">
                                <a href="<?php echo $base_url . htmlspecialchars($p['photo_path']); ?>" target="_blank">
                                    <img src="<?php echo $base_url . htmlspecialchars($p['photo_path']); ?>" style="width: 100%; aspect-ratio: 1; object-fit: cover; display: block; opacity: 0.9; transition: opacity 0.2s;" onmouseover="this.style.opacity=1" onmouseout="this.style.opacity=0.9" alt="Timeline Update">
                                </a>
                                <div style="position: absolute; bottom: 0; left: 0; right: 0; background: rgba(0,0,0,0.8); padding: 8px; font-size: 12px; text-align: center;">
                                    Timeline Update<br>
                                    <span style="color: var(--text-muted);"><?php echo date('M d, Y', strtotime($p['created_at'])); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
