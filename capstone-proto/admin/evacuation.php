<?php
require_once '../includes/config.php';

// Role-based Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$success = '';
$error = '';

// Handle Add Center
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_center'])) {
    $name = trim($_POST['name']);
    $address = trim($_POST['address']);
    $lat = $_POST['latitude'];
    $lng = $_POST['longitude'];
    $capacity = $_POST['capacity'];
    $status = $_POST['status'];

    try {
        $stmt = $pdo->prepare("INSERT INTO evacuation_centers (name, address, latitude, longitude, capacity, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $address, $lat, $lng, $capacity, $status]);
        $success = "Evacuation center added successfully.";
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Handle Edit Center
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_center'])) {
    $id = $_POST['center_id'];
    $name = trim($_POST['name']);
    $address = trim($_POST['address']);
    $lat = $_POST['latitude'];
    $lng = $_POST['longitude'];
    $capacity = $_POST['capacity'];
    $occupancy = $_POST['current_occupancy'];
    $status = $_POST['status'];

    try {
        $stmt = $pdo->prepare("UPDATE evacuation_centers SET name = ?, address = ?, latitude = ?, longitude = ?, capacity = ?, current_occupancy = ?, status = ? WHERE id = ?");
        $stmt->execute([$name, $address, $lat, $lng, $capacity, $occupancy, $status, $id]);
        $success = "Evacuation center updated successfully.";
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Handle Delete Center
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_center'])) {
    $id = $_POST['center_id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM evacuation_centers WHERE id = ?");
        $stmt->execute([$id]);
        $success = "Evacuation center deleted successfully.";
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

$stmt = $pdo->query("SELECT * FROM evacuation_centers ORDER BY created_at DESC");
$centers = $stmt->fetchAll();

$pageTitle = "Manage Evacuation Centers";
$baseUrl = "../";
include '../includes/layouts/header.php';
include '../includes/layouts/sidebar.php';
?>

<div class="p-4 animate-fade-in">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="fw-bold mb-0">Registered Centers</h5>
        <button class="btn btn-primary rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#addCenterModal">
            <i class="fas fa-plus me-2"></i> Add New Center
        </button>
    </div>

    <?php if($success): ?> <div class="alert alert-success border-0 shadow-sm"><?php echo $success; ?></div> <?php endif; ?>
    <?php if($error): ?> <div class="alert alert-danger border-0 shadow-sm"><?php echo $error; ?></div> <?php endif; ?>

    <div class="row g-4">
        <?php foreach($centers as $center): ?>
        <div class="col-md-4">
            <div class="card h-100 mb-0">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="stat-icon bg-primary-soft text-primary mb-0" style="width: 45px; height: 45px; border-radius: 12px;">
                            <i class="fas fa-hotel"></i>
                        </div>
                        <?php $statusClass = ($center['status'] === 'open') ? 'success' : 'danger'; ?>
                        <span class="badge bg-<?php echo $statusClass; ?>-soft text-<?php echo $statusClass; ?> px-3 py-2 rounded-pill small fw-bold">
                            <?php echo strtoupper($center['status']); ?>
                        </span>
                    </div>
                    <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($center['name']); ?></h5>
                    <p class="text-muted small mb-4"><i class="fas fa-map-marker-alt me-1 text-danger"></i> <?php echo htmlspecialchars($center['address']); ?></p>
                    
                    <div class="glass-panel p-3 mb-4 border-0">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <small class="text-muted fw-bold small text-uppercase">Occupancy</small>
                            <small class="fw-bold"><?php echo round(($center['current_occupancy'] / $center['capacity']) * 100); ?>%</small>
                        </div>
                        <div class="progress mb-2" style="height: 8px; border-radius: 4px;">
                            <div class="progress-bar bg-primary" style="width: <?php echo ($center['current_occupancy'] / $center['capacity']) * 100; ?>%"></div>
                        </div>
                        <div class="d-flex justify-content-between">
                            <small class="text-muted small"><?php echo $center['current_occupancy']; ?> people</small>
                            <small class="text-muted small">Max: <?php echo $center['capacity']; ?></small>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button class="btn btn-primary-soft text-primary btn-sm flex-grow-1 rounded-pill"
                                data-bs-toggle="modal"
                                data-bs-target="#viewEvacModal"
                                data-lat="<?php echo $center['latitude']; ?>"
                                data-lng="<?php echo $center['longitude']; ?>"
                                data-name="<?php echo htmlspecialchars($center['name']); ?>"
                                data-addr="<?php echo htmlspecialchars($center['address']); ?>">
                            <i class="fas fa-map-marked-alt me-1"></i> Map
                        </button>
                        <button class="btn btn-light btn-sm rounded-pill px-3"
                                data-bs-toggle="modal"
                                data-bs-target="#editCenterModal"
                                data-id="<?php echo $center['id']; ?>"
                                data-name="<?php echo htmlspecialchars($center['name']); ?>"
                                data-addr="<?php echo htmlspecialchars($center['address']); ?>"
                                data-lat="<?php echo $center['latitude']; ?>"
                                data-lng="<?php echo $center['longitude']; ?>"
                                data-cap="<?php echo $center['capacity']; ?>"
                                data-occ="<?php echo $center['current_occupancy']; ?>"
                                data-status="<?php echo $center['status']; ?>">
                            <i class="fas fa-edit text-primary"></i>
                        </button>
                        <form action="" method="POST" onsubmit="return confirm('Are you sure you want to delete this center?')" class="m-0">
                            <input type="hidden" name="center_id" value="<?php echo $center['id']; ?>">
                            <button type="submit" name="delete_center" class="btn btn-light btn-sm rounded-pill px-3">
                                <i class="fas fa-trash text-danger"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Modals outside the animation container -->
<!-- Add Center Modal -->
<div class="modal fade" id="addCenterModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-plus-circle me-2"></i>Add Evacuation Center</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form action="" method="POST">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <label class="form-label fw-bold small text-uppercase">1. Location Picker</label>
                            <div id="picker-map" style="height: 300px; border-radius: 12px; margin-bottom: 10px;"></div>
                            <div class="d-grid mb-3">
                                <button type="button" id="admin-use-location" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-location-arrow me-1"></i> Use My Current Location
                                </button>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <label class="form-label fw-bold small text-uppercase">2. Center Details</label>
                            <div class="mb-3">
                                <input type="text" name="name" class="form-control border-0 bg-light" placeholder="Name of Center (e.g., San Jose Gym)" required>
                            </div>
                            <div class="mb-3">
                                <textarea name="address" id="evac-address" class="form-control border-0 bg-light" rows="3" placeholder="Exact address..." required></textarea>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-6 mb-3">
                                    <input type="number" step="any" name="latitude" id="evac-lat" class="form-control border-0 bg-light" placeholder="Latitude" readonly required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <input type="number" step="any" name="longitude" id="evac-lng" class="form-control border-0 bg-light" placeholder="Longitude" readonly required>
                                </div>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-6 mb-3">
                                    <input type="number" name="capacity" class="form-control border-0 bg-light" placeholder="Capacity (Max persons)" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <select name="status" class="form-select border-0 bg-light">
                                        <option value="open">Open</option>
                                        <option value="full">Full</option>
                                        <option value="closed">Closed</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="d-grid mt-4">
                        <button type="submit" name="add_center" class="btn btn-primary py-3 fw-bold rounded-pill shadow-sm">
                            Register Evacuation Center
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Edit Center Modal -->
<div class="modal fade" id="editCenterModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-edit me-2"></i>Edit Evacuation Center</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form action="" method="POST">
                    <input type="hidden" name="center_id" id="edit-evac-id">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <label class="form-label fw-bold small text-uppercase">1. Location Picker</label>
                            <div id="edit-picker-map" style="height: 300px; border-radius: 12px; margin-bottom: 10px;"></div>
                            <div class="d-grid mb-3">
                                <button type="button" id="admin-edit-use-location" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-location-arrow me-1"></i> Use My Current Location
                                </button>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <label class="form-label fw-bold small text-uppercase">2. Center Details</label>
                            <div class="mb-3">
                                <input type="text" name="name" id="edit-evac-name" class="form-control border-0 bg-light" placeholder="Name of Center" required>
                            </div>
                            <div class="mb-3">
                                <textarea name="address" id="edit-evac-address" class="form-control border-0 bg-light" rows="3" placeholder="Exact address..." required></textarea>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-6 mb-3">
                                    <input type="number" step="any" name="latitude" id="edit-evac-lat" class="form-control border-0 bg-light" placeholder="Latitude" readonly required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <input type="number" step="any" name="longitude" id="edit-evac-lng" class="form-control border-0 bg-light" placeholder="Longitude" readonly required>
                                </div>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-4 mb-3">
                                    <label class="small text-muted">Capacity</label>
                                    <input type="number" name="capacity" id="edit-evac-cap" class="form-control border-0 bg-light" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="small text-muted">Occupancy</label>
                                    <input type="number" name="current_occupancy" id="edit-evac-occ" class="form-control border-0 bg-light" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="small text-muted">Status</label>
                                    <select name="status" id="edit-evac-status" class="form-select border-0 bg-light">
                                        <option value="open">Open</option>
                                        <option value="full">Full</option>
                                        <option value="closed">Closed</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="d-grid mt-4">
                        <button type="submit" name="edit_center" class="btn btn-primary py-3 fw-bold rounded-pill shadow-sm">
                            Update Evacuation Center
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- View Evac Map Modal -->
<div class="modal fade" id="viewEvacModal" tabindex="-1">
    <div class="modal-dialog modal-lg border-0">
        <div class="modal-content shadow-lg border-0">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="viewEvacLabel">Evacuation Center Location</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div id="view-evac-map" style="height: 450px;"></div>
                <div class="p-4 bg-light border-top">
                    <h6 class="fw-bold small text-uppercase text-muted mb-2">Location Address:</h6>
                    <p id="view-evac-address" class="mb-0 text-dark"></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
$extraJs = '
<script>
document.addEventListener("DOMContentLoaded", function() {
    // Picker Map Logic
    let pickerMap;
    let pickerMarker;
    const addModal = document.getElementById("addCenterModal");
    
    addModal.addEventListener("shown.bs.modal", function () {
        if (!pickerMap) {
            pickerMap = L.map("picker-map").setView([14.5995, 120.9842], 12);
            L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png").addTo(pickerMap);

            pickerMap.on("click", function(e) {
                const lat = e.latlng.lat;
                const lng = e.latlng.lng;
                setPickerLocation(lat, lng, true);
            });
        }
        pickerMap.invalidateSize();
    });

    function setPickerLocation(lat, lng, reverse = false) {
        if (pickerMarker) pickerMarker.setLatLng([lat, lng]);
        else pickerMarker = L.marker([lat, lng]).addTo(pickerMap);
        
        document.getElementById("evac-lat").value = lat;
        document.getElementById("evac-lng").value = lng;

        if (reverse) {
            fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
                .then(res => res.json())
                .then(data => {
                    if (data.display_name) document.getElementById("evac-address").value = data.display_name;
                });
        }
    }

    // Edit Modal Logic
    let editPickerMap;
    let editPickerMarker;
    const editModalEl = document.getElementById("editCenterModal");

    editModalEl.addEventListener("shown.bs.modal", function(event) {
        const btn = event.relatedTarget;
        const data = btn.dataset;
        document.getElementById("edit-evac-id").value = data.id;
        document.getElementById("edit-evac-name").value = data.name;
        document.getElementById("edit-evac-address").value = data.addr;
        document.getElementById("edit-evac-lat").value = data.lat;
        document.getElementById("edit-evac-lng").value = data.lng;
        document.getElementById("edit-evac-cap").value = data.cap;
        document.getElementById("edit-evac-occ").value = data.occ;
        document.getElementById("edit-evac-status").value = data.status;

        if (!editPickerMap) {
            editPickerMap = L.map("edit-picker-map").setView([data.lat, data.lng], 15);
            L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png").addTo(editPickerMap);
            
            editPickerMap.on("click", function(e) {
                setEditLocation(e.latlng.lat, e.latlng.lng, true);
            });
        } else {
            editPickerMap.setView([data.lat, data.lng], 15);
        }

        if (editPickerMarker) editPickerMarker.setLatLng([data.lat, data.lng]);
        else editPickerMarker = L.marker([data.lat, data.lng]).addTo(editPickerMap);
        
        editPickerMap.invalidateSize();
    });

    function setEditLocation(lat, lng, reverse = false) {
        if (editPickerMarker) editPickerMarker.setLatLng([lat, lng]);
        else editPickerMarker = L.marker([lat, lng]).addTo(editPickerMap);
        
        document.getElementById("edit-evac-lat").value = lat;
        document.getElementById("edit-evac-lng").value = lng;

        if (reverse) {
            fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
                .then(res => res.json())
                .then(data => {
                    if (data.display_name) document.getElementById("edit-evac-address").value = data.display_name;
                });
        }
    }

    // Edit Current Location
    document.getElementById("admin-edit-use-location").addEventListener("click", function() {
        if ("geolocation" in navigator) {
            navigator.geolocation.getCurrentPosition(function(pos) {
                const lat = pos.coords.latitude;
                const lng = pos.coords.longitude;
                editPickerMap.setView([lat, lng], 15);
                setEditLocation(lat, lng, true);
            });
        }
    });

    // View Map Logic
    let viewEvacMap;
    let viewEvacMarker;
    const viewModalEl = document.getElementById("viewEvacModal");

    viewModalEl.addEventListener("shown.bs.modal", function(event) {
        const btn = event.relatedTarget;
        const lat = btn.dataset.lat;
        const lng = btn.dataset.lng;
        const name = btn.dataset.name;
        const addr = btn.dataset.addr;

        document.getElementById("viewEvacLabel").innerText = name;
        document.getElementById("view-evac-address").innerText = addr;

        if (!viewEvacMap) {
            viewEvacMap = L.map("view-evac-map").setView([lat, lng], 15);
            L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png").addTo(viewEvacMap);
        } else viewEvacMap.setView([lat, lng], 15);

        if (viewEvacMarker) viewEvacMarker.setLatLng([lat, lng]);
        else viewEvacMarker = L.marker([lat, lng]).addTo(viewEvacMap);
        
        viewEvacMap.invalidateSize();
    });

    // Use Current Location
    document.getElementById("admin-use-location").addEventListener("click", function() {
        if ("geolocation" in navigator) {
            navigator.geolocation.getCurrentPosition(function(pos) {
                const lat = pos.coords.latitude;
                const lng = pos.coords.longitude;
                pickerMap.setView([lat, lng], 15);
                setPickerLocation(lat, lng, true);
            });
        }
    });
});
</script>';
include '../includes/layouts/footer.php'; 
?>
