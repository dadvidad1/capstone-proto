<?php
require_once '../includes/config.php';

// Role-based Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Handle Status Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $report_id = $_POST['report_id'];
    $new_status = $_POST['new_status'];
    $pdo->prepare("UPDATE reports SET status = ? WHERE id = ?")->execute([$new_status, $report_id]);
    header("Location: reports.php?status_updated=1");
    exit();
}

$stmt = $pdo->query("SELECT r.*, u.username FROM reports r LEFT JOIN users u ON r.user_id = u.id ORDER BY r.created_at DESC");
$reports = $stmt->fetchAll();

$pageTitle = "Manage Incident Reports";
$baseUrl = "../";
include '../includes/layouts/header.php';
include '../includes/layouts/sidebar.php';
?>

<div class="p-4 animate-fade-in">
    <div class="card mb-0">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold">All Incident Reports</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Type</th>
                        <th>Severity</th>
                        <th>Address & Description</th>
                        <th>Reporter</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th class="pe-4 text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($reports as $report): ?>
                    <tr>
                        <td class="ps-4">
                            <span class="badge bg-light text-dark px-3 py-2 rounded-pill"><?php echo $report['type']; ?></span>
                        </td>
                        <td>
                            <?php 
                                $severityClass = ($report['severity'] == 'Critical' || $report['severity'] == 'High') ? 'danger' : ($report['severity'] == 'Medium' ? 'warning' : 'success'); 
                            ?>
                            <span class="badge bg-<?php echo $severityClass; ?>-soft text-<?php echo $severityClass; ?> px-3 py-2 rounded-pill">
                                <?php echo $report['severity']; ?>
                            </span>
                        </td>
                        <td>
                            <div class="fw-bold small text-primary mb-1"><?php echo htmlspecialchars($report['address']); ?></div>
                            <div class="small text-muted text-truncate" style="max-width: 250px;"><?php echo htmlspecialchars($report['description']); ?></div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="avatar bg-primary-soft text-primary rounded-circle me-2 d-flex align-items-center justify-content-center" style="width: 30px; height: 30px; font-size: 0.8rem; font-weight: 700;">
                                    <?php echo strtoupper(substr($report['username'], 0, 1)); ?>
                                </div>
                                <small class="fw-bold"><?php echo htmlspecialchars($report['username']); ?></small>
                            </div>
                        </td>
                        <td>
                            <form action="" method="POST" class="d-inline">
                                <input type="hidden" name="report_id" value="<?php echo $report['id']; ?>">
                                <select name="new_status" class="form-select form-select-sm border-0 bg-light rounded-pill px-3" onchange="this.form.submit()" style="font-size: 0.8rem; font-weight: 600;">
                                    <option value="pending" <?php echo ($report['status'] === 'pending') ? 'selected' : ''; ?>>Pending</option>
                                    <option value="verified" <?php echo ($report['status'] === 'verified') ? 'selected' : ''; ?>>Verified</option>
                                    <option value="resolved" <?php echo ($report['status'] === 'resolved') ? 'selected' : ''; ?>>Resolved</option>
                                    <option value="fake" <?php echo ($report['status'] === 'fake') ? 'selected' : ''; ?>>Fake</option>
                                </select>
                                <input type="hidden" name="update_status" value="1">
                            </form>
                        </td>
                        <td><small class="text-muted"><?php echo date('M d, H:i', strtotime($report['created_at'])); ?></small></td>
                        <td class="pe-4 text-end">
                            <button class="btn btn-sm btn-primary-soft text-primary rounded-pill px-3 view-on-map" 
                                    data-lat="<?php echo $report['latitude']; ?>" 
                                    data-lng="<?php echo $report['longitude']; ?>" 
                                    data-type="<?php echo $report['type']; ?>"
                                    data-desc="<?php echo htmlspecialchars($report['description']); ?>"
                                    data-img="<?php echo $report['image_path'] ? $baseUrl . $report['image_path'] : ''; ?>"
                                    data-addr="<?php echo htmlspecialchars($report['address']); ?>">
                                <i class="fas fa-eye me-1"></i> Review
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>

<!-- View Map Modal -->
<div class="modal fade" id="mapModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content shadow-lg border-0 overflow-hidden">
            <div class="modal-body p-0">
                <div id="view-map" style="height: 400px;"></div>
                <div class="p-4 bg-card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="modal-title fw-bold" id="mapModalLabel">Incident Review</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="row g-4">
                        <div class="col-md-7">
                            <div class="glass-panel p-3 mb-3">
                                <h6 class="fw-bold small text-uppercase text-muted mb-2">Exact Address:</h6>
                                <p id="modal-address" class="text-dark mb-0 small"></p>
                            </div>
                            <div class="glass-panel p-3">
                                <h6 class="fw-bold small text-uppercase text-muted mb-2">Description:</h6>
                                <p id="modal-description" class="text-dark mb-0 small"></p>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="glass-panel p-3 text-center h-100 d-flex flex-column justify-content-center">
                                <h6 class="fw-bold small text-uppercase text-muted mb-2">Evidence Photo:</h6>
                                <div id="modal-image-container">
                                    <img src="" id="modal-image" class="img-fluid rounded shadow-sm d-none w-100" style="max-height: 200px; object-fit: cover; cursor: pointer;" onclick="window.open(this.src)">
                                    <div id="no-image-text" class="text-muted small py-4">
                                        <i class="fas fa-image fa-3x mb-2 opacity-25"></i>
                                        <p class="mb-0">No photo uploaded</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
$extraJs = '
<script>
document.addEventListener("DOMContentLoaded", function() {
    let viewMap;
    let viewMarker;
    const mapModal = new bootstrap.Modal(document.getElementById("mapModal"));

    document.querySelectorAll(".view-on-map").forEach(btn => {
        btn.addEventListener("click", function() {
            const lat = this.dataset.lat;
            const lng = this.dataset.lng;
            const type = this.dataset.type;
            const addr = this.dataset.addr;
            const desc = this.dataset.desc;
            const img = this.dataset.img;

            document.getElementById("mapModalLabel").innerText = type + " Location";
            document.getElementById("modal-address").innerText = addr || "No address provided";
            document.getElementById("modal-description").innerText = desc || "No description provided";

            const imgElement = document.getElementById("modal-image");
            const noImgText = document.getElementById("no-image-text");
            if (img) {
                imgElement.src = img;
                imgElement.classList.remove("d-none");
                noImgText.classList.add("d-none");
            } else {
                imgElement.classList.add("d-none");
                noImgText.classList.remove("d-none");
            }

            mapModal.show();

            setTimeout(() => {
                if (!viewMap) {
                    viewMap = L.map("view-map").setView([lat, lng], 15);
                    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png").addTo(viewMap);
                } else {
                    viewMap.setView([lat, lng], 15);
                }

                if (viewMarker) {
                    viewMarker.setLatLng([lat, lng]);
                } else {
                    viewMarker = L.marker([lat, lng]).addTo(viewMap);
                }
                viewMap.invalidateSize();
            }, 500);
        });
    });
});
</script>';
include '../includes/layouts/footer.php'; 
?>
