<?php
require_once '../includes/config.php';

// Check if logged in & is user
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM reports WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$my_reports = $stmt->fetchAll();

$pageTitle = "My Incident Reports";
$baseUrl = "../";
include '../includes/layouts/header.php';
include '../includes/layouts/sidebar.php';
?>

<div class="p-4 animate-fade-in">
    <div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="fw-bold mb-0">My Submitted Reports</h5>
    <button class="btn btn-primary rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#reportModal">
        <i class="fas fa-plus me-2"></i> Report New Incident
    </button>
</div>

<div class="card mb-0">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Incident Type</th>
                        <th>Severity</th>
                        <th>Address</th>
                        <th>Status</th>
                        <th>Date Reported</th>
                        <th class="pe-4 text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($my_reports)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="fas fa-clipboard-list fa-3x mb-3 opacity-25"></i>
                                    <p>You haven't submitted any reports yet.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach($my_reports as $report): ?>
                    <tr>
                        <td class="ps-4">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon bg-light text-dark me-3" style="width: 40px; height: 40px; border-radius: 12px;">
                                    <i class="fas <?php 
                                        echo $report['type'] == 'Flood' ? 'fa-water text-primary' : 
                                            ($report['type'] == 'Fire' ? 'fa-fire text-danger' : 
                                            ($report['type'] == 'Earthquake' ? 'fa-house-damage text-warning' : 'fa-exclamation-triangle text-secondary')); 
                                    ?>"></i>
                                </div>
                                <span class="fw-bold"><?php echo htmlspecialchars($report['type']); ?></span>
                            </div>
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
                            <div class="small text-muted text-truncate" style="max-width: 200px;" title="<?php echo htmlspecialchars($report['address']); ?>">
                                <?php echo htmlspecialchars($report['address']); ?>
                            </div>
                        </td>
                        <td>
                            <?php 
                                $statusClass = $report['status'] == 'pending' ? 'warning' : 
                                    ($report['status'] == 'verified' ? 'primary' : 
                                    ($report['status'] == 'resolved' ? 'success' : 'danger'));
                            ?>
                            <span class="text-capitalize small fw-bold text-<?php echo $statusClass; ?>">
                                <i class="fas fa-circle me-1" style="font-size: 0.5rem;"></i>
                                <?php echo $report['status']; ?>
                            </span>
                        </td>
                        <td><small class="text-muted"><?php echo date('M d, Y - H:i', strtotime($report['created_at'])); ?></small></td>
                        <td class="pe-4 text-end">
                            <button class="btn btn-sm btn-primary-soft text-primary rounded-pill px-3 view-my-report" 
                                    data-lat="<?php echo $report['latitude']; ?>" 
                                    data-lng="<?php echo $report['longitude']; ?>"
                                    data-addr="<?php echo htmlspecialchars($report['address']); ?>"
                                    data-desc="<?php echo htmlspecialchars($report['description']); ?>">
                                <i class="fas fa-eye me-1"></i> View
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

<!-- Report Details Modal -->
<div class="modal fade" id="reportDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg border-0 overflow-hidden">
            <div class="modal-body p-0">
                <div id="mini-map" style="height: 300px;"></div>
                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="modal-title fw-bold">Report Details</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="glass-panel p-3 mb-3 border-0">
                        <h6 class="fw-bold small text-uppercase text-muted mb-2">Description:</h6>
                        <p id="detail-desc" class="mb-0"></p>
                    </div>
                    <div>
                        <h6 class="fw-bold small text-uppercase text-muted mb-2">Location:</h6>
                        <p id="detail-addr" class="text-muted small mb-0"><i class="fas fa-location-dot me-1"></i> </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Include the same Report Modal from dashboard for consistency -->
<div class="modal fade" id="reportModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-exclamation-triangle me-2"></i>Report an Incident</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form id="incidentForm" method="POST" enctype="multipart/form-data" onsubmit="return false;">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    
                    <div class="mb-4">
                        <label class="form-label fw-bold small text-uppercase">1. Set Location</label>
                        <div id="report-picker-map" style="height: 300px; border-radius: 12px; margin-bottom: 15px;"></div>
                        <div class="input-group mb-2">
                            <span class="input-group-text bg-light border-0"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" name="address" id="report-address" class="form-control border-0 bg-light" placeholder="Search address or click on map" required>
                            <button type="button" id="use-my-location" class="btn btn-primary px-3">
                                <i class="fas fa-location-arrow"></i>
                            </button>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-uppercase">2. Incident Type</label>
                            <select name="type" class="form-select border-0 bg-light py-2" required>
                                <option value="Flood">Flood</option>
                                <option value="Earthquake">Earthquake</option>
                                <option value="Fire">Fire</option>
                                <option value="Landslide">Landslide</option>
                                <option value="Accident">Road Accident</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-uppercase">3. Severity Level</label>
                            <select name="severity" class="form-select border-0 bg-light py-2">
                                <option value="Low">Low</option>
                                <option value="Medium">Medium</option>
                                <option value="High">High</option>
                                <option value="Critical">Critical</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">4. Upload Photo (Optional)</label>
                        <input type="file" name="incident_image" class="form-control border-0 bg-light py-2" accept="image/*">
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold small text-uppercase">5. Description</label>
                        <textarea name="description" class="form-control border-0 bg-light" rows="3" placeholder="Provide details about the incident..." required></textarea>
                    </div>

                    <div class="alert alert-info py-2 border-0 small mb-4">
                        <i class="fas fa-info-circle me-1"></i> Your current coordinates will be sent with this report for faster response.
                    </div>

                    <div class="row d-none">
                        <input type="hidden" name="latitude" id="report-lat">
                        <input type="hidden" name="longitude" id="report-lng">
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary py-3 fw-bold rounded-pill shadow-sm">
                            Submit Emergency Report
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php 
$extraJs = '
<script src="../assets/js/dashboard.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    let miniMap;
    let miniMarker;
    const detailModal = new bootstrap.Modal(document.getElementById("reportDetailsModal"));

    document.querySelectorAll(".view-my-report").forEach(btn => {
        btn.addEventListener("click", function() {
            const lat = parseFloat(this.dataset.lat);
            const lng = parseFloat(this.dataset.lng);
            const addr = this.dataset.addr;
            const desc = this.dataset.desc;

            document.getElementById("detail-desc").innerText = desc;
            document.getElementById("detail-addr").innerText = addr;

            detailModal.show();

            setTimeout(() => {
                if (!miniMap) {
                    miniMap = L.map("mini-map").setView([lat, lng], 15);
                    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png").addTo(miniMap);
                } else {
                    miniMap.setView([lat, lng], 15);
                }

                if (miniMarker) {
                    miniMarker.setLatLng([lat, lng]);
                } else {
                    miniMarker = L.marker([lat, lng]).addTo(miniMap);
                }
                miniMap.invalidateSize();
            }, 500);
        });
    });
});
</script>';
include '../includes/layouts/footer.php'; 
?>
