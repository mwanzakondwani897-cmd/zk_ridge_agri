<?php
$base_url = '../../';
require_once '../../config/database.php';
require_once '../../includes/auth.php';

requireLogin();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $location_name = $_POST['location_name'] ?? '';
    $area_hectares = $_POST['area_hectares'] ?? 0;
    $boundary_geojson = $_POST['boundary_geojson'] ?? '';

    if (empty($location_name) || empty($boundary_geojson)) {
        $error = 'Please provide a location name and draw a boundary on the map.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO farm_profiles (user_id, location_name, area_hectares, boundary_geojson) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([getCurrentUserId(), $location_name, $area_hectares, $boundary_geojson])) {
            $success = 'Farm profile saved successfully! Our GIS team has been notified.';
        } else {
            $error = 'Failed to save farm profile.';
        }
    }
}

include '../../includes/header.php';
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.js"></script>
<script src="https://unpkg.com/@turf/turf@6/turf.min.js"></script>

<div class="page-header" style="padding-bottom: 40px;">
    <h1>GIS Farm Mapper</h1>
    <p>Draw your farm boundaries to calculate acreage and save your profile for our GIS experts.</p>
</div>

<div class="container" style="padding-top: 0; max-width: 1000px;">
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
            <a href="../dashboard.php" class="nav-btn" style="display: inline-block; text-align: center;">Return to Dashboard</a>
        <?php else: ?>
            
            <div style="display: flex; gap: 24px; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 300px;">
                    <h3 style="margin-bottom: 16px;">1. Map Your Land</h3>
                    <p style="color: var(--text-muted); margin-bottom: 16px; font-size: 14px;">Use the polygon tool on the map to draw the boundaries of your farm.</p>
                    <div id="map" style="height: 400px; border-radius: 8px; border: 2px solid var(--glass-border); z-index: 1;"></div>
                </div>
                
                <div style="flex: 1; min-width: 300px; background: rgba(0,0,0,0.2); padding: 24px; border-radius: 8px;">
                    <h3 style="margin-bottom: 16px;">2. Save Profile</h3>
                    <form method="POST" id="farmForm">
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; color: var(--text-muted);">Farm/Location Name</label>
                            <input type="text" name="location_name" required placeholder="e.g., Silverest Plot 1" style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid var(--glass-border); background: rgba(255,255,255,0.05); color: #fff;">
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; color: var(--text-muted);">Calculated Area (Hectares)</label>
                            <input type="text" id="areaDisplay" disabled value="0.00" style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.5); color: var(--primary); font-weight: bold; font-size: 18px;">
                            <input type="hidden" name="area_hectares" id="areaHidden" value="0">
                            <input type="hidden" name="boundary_geojson" id="geojsonHidden" value="">
                        </div>
                        
                        <button type="submit" class="nav-btn" style="width: 100%; border: none; font-size: 16px; cursor: pointer; margin-top: 24px;">Save Farm Profile</button>
                    </form>
                </div>
            </div>
            
        <?php endif; ?>
    </div>
</div>

<script>
    // Initialize map centered on Lusaka, Zambia
    var map = L.map('map').setView([-15.3875, 28.3228], 10);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    var drawnItems = new L.FeatureGroup();
    map.addTo(drawnItems);

    var drawControl = new L.Control.Draw({
        edit: {
            featureGroup: drawnItems
        },
        draw: {
            polygon: true,
            polyline: false,
            rectangle: false,
            circle: false,
            marker: false,
            circlemarker: false
        }
    });
    map.addControl(drawControl);

    map.on(L.Draw.Event.CREATED, function (event) {
        var layer = event.layer;
        
        // Clear previous drawings (we only want one farm boundary)
        drawnItems.clearLayers();
        drawnItems.addLayer(layer);
        
        var geojson = layer.toGeoJSON();
        document.getElementById('geojsonHidden').value = JSON.stringify(geojson);
        
        // Calculate area using Turf.js
        var areaSqMeters = turf.area(geojson);
        var areaHectares = areaSqMeters / 10000;
        
        document.getElementById('areaDisplay').value = areaHectares.toFixed(2);
        document.getElementById('areaHidden').value = areaHectares.toFixed(2);
    });
    
    document.getElementById('farmForm').addEventListener('submit', function(e) {
        if (!document.getElementById('geojsonHidden').value) {
            e.preventDefault();
            alert('Please draw a farm boundary on the map first.');
        }
    });
</script>

<?php include '../../includes/footer.php'; ?>
