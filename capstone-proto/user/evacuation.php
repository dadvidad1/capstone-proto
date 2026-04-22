<?php
require_once '../includes/config.php';

// Check if logged in & is user
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit();
}

$stmt = $pdo->query("SELECT * FROM evacuation_centers WHERE status = 'open' ORDER BY name ASC");
$centers = $stmt->fetchAll();

$pageTitle = "Nearby Evacuation Centers";
$baseUrl = "../";
include '../includes/layouts/header.php';
include '../includes/layouts/sidebar.php';
?>

<div class="p-4 animate-fade-in">
    <div class="row g-4">
    <!-- Map Section -->
    <div class="col-lg-8">
        <div class="card h-100 mb-0">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="fas fa-map-marked-alt me-2 text-success"></i>Safe Locations Map</h6>
            </div>
            <div class="card-body p-0">
                <div id="map" style="height: 600px; border-radius: 0;"></div>
            </div>
        </div>
    </div>

    <!-- List Section -->
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold">Active Centers</h6>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush" style="max-height: 540px; overflow-y: auto;">
                    <?php if(empty($centers)): ?>
                        <div class="text-center p-5">
                            <i class="fas fa-hotel fa-3x text-light mb-3"></i>
                            <p class="text-muted">No open centers at the moment.</p>
                        </div>
                    <?php endif; ?>

                    <?php foreach($centers as $center): ?>
                        <div class="list-group-item p-4 border-0 border-bottom center-item" 
                             style="cursor: pointer;"
                             data-lat="<?php echo $center['latitude']; ?>"
                             data-lng="<?php echo $center['longitude']; ?>"
                             data-name="<?php echo htmlspecialchars($center['name']); ?>">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($center['name']); ?></h6>
                                <span class="badge bg-success-soft text-success px-3 py-1 rounded-pill small fw-bold">OPEN</span>
                            </div>
                            <p class="text-muted small mb-3"><i class="fas fa-map-marker-alt me-1 text-danger"></i> <?php echo htmlspecialchars($center['address']); ?></p>
                            
                            <div class="progress mb-2" style="height: 6px; border-radius: 3px;">
                                <div class="progress-bar bg-success" style="width: <?php echo ($center['current_occupancy'] / $center['capacity']) * 100; ?>%"></div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted small text-uppercase fw-bold" style="font-size: 0.65rem;">Capacity</small>
                                <small class="fw-bold small text-muted"><?php echo $center['current_occupancy']; ?> / <?php echo $center['capacity']; ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <div class="alert alert-primary border-0 shadow-sm small animate-fade-in">
            <i class="fas fa-info-circle me-2"></i> Click on a center from the list to focus it on the map.
        </div>
    </div>
</div>
</div>

<?php 
$extraJs = '
<script>
document.addEventListener("DOMContentLoaded", function() {
    const map = L.map("map").setView([14.5995, 120.9842], 12);
    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        attribution: "© OpenStreetMap contributors"
    }).addTo(map);

    const centers = ' . json_encode($centers) . ';
    const markers = {};

    centers.forEach(center => {
        const icon = L.divIcon({
            className: "custom-div-icon",
            html: `<div style="background-color:#198754; width:35px; height:35px; border-radius:50%; border:3px solid white; display:flex; align-items:center; justify-content:center; color:white; box-shadow:0 4px 10px rgba(0,0,0,0.2);"><i class="fas fa-hotel"></i></div>`,
            iconSize: [35, 35],
            iconAnchor: [17, 17]
        });

        const marker = L.marker([center.latitude, center.longitude], {icon: icon})
            .addTo(map)
            .bindPopup(`
                <div class="p-2">
                    <h6 class="fw-bold mb-1">${center.name}</h6>
                    <p class="text-muted small mb-2">${center.address}</p>
                    <div class="d-flex justify-content-between small">
                        <span>Occupancy:</span>
                        <span class="fw-bold">${center.current_occupancy}/${center.capacity}</span>
                    </div>
                </div>
            `);
        
        markers[center.name] = marker;
    });

    // Handle list click
    document.querySelectorAll(".center-item").forEach(item => {
        item.addEventListener("click", function() {
            const lat = this.dataset.lat;
            const lng = this.dataset.lng;
            const name = this.dataset.name;

            map.setView([lat, lng], 16);
            markers[name].openPopup();
        });
    });

    // Get User Location
    if ("geolocation" in navigator) {
        navigator.geolocation.getCurrentPosition(function(pos) {
            const lat = pos.coords.latitude;
            const lng = pos.coords.longitude;
            L.circle([lat, lng], { radius: 200, color: "#4e73df", fillOpacity: 0.2 }).addTo(map);
            L.marker([lat, lng]).addTo(map).bindPopup("<b>You are here</b>");
            map.setView([lat, lng], 13);
        });
    }
});
</script>';
include '../includes/layouts/footer.php'; 
?>
