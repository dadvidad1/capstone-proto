<?php
require_once '../includes/config.php';

// Check if logged in & is user
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit();
}

// Fetch Hotlines
$hotlines_stmt = $pdo->query("SELECT * FROM hotlines ORDER BY category ASC, name ASC");
$hotlines = $hotlines_stmt->fetchAll();

// Fetch Dashboard Stats
$user_id = $_SESSION['user_id'];
$totalReports = $pdo->prepare("SELECT COUNT(*) FROM reports WHERE user_id = ?");
$totalReports->execute([$user_id]);
$myReportsCount = $totalReports->fetchColumn();

$safeZonesCount = $pdo->query("SELECT COUNT(*) FROM evacuation_centers WHERE status = 'open'")->fetchColumn();

$activeAlertsCount = $pdo->query("SELECT COUNT(*) FROM alerts WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)")->fetchColumn();

$pageTitle = "User Dashboard";
$baseUrl = "../";
include '../includes/layouts/header.php';
include '../includes/layouts/sidebar.php';
?>

<div class="p-4 animate-fade-in">
    <!-- Top Stats -->
    <div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card stat-card mb-0">
            <div class="stat-icon bg-primary-soft text-primary">
                <i class="fas fa-file-alt"></i>
            </div>
            <div class="stat-info">
                <h6>My Total Reports</h6>
                <h2 id="total-reports-count"><?php echo $myReportsCount; ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card mb-0">
            <div class="stat-icon bg-success-soft text-success">
                <i class="fas fa-shield-alt"></i>
            </div>
            <div class="stat-info">
                <h6>Safe Zones Near Me</h6>
                <h2 id="safe-zones-count"><?php echo $safeZonesCount; ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card mb-0">
            <div class="stat-icon bg-warning-soft text-warning">
                <i class="fas fa-bell"></i>
            </div>
            <div class="stat-info">
                <h6>Active Alerts</h6>
                <h2 id="active-alerts-count"><?php echo $activeAlertsCount; ?></h2>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Map Section -->
    <div class="col-lg-8">
        <div class="card h-100 mb-0">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-map-marked-alt me-2 text-primary"></i>Real-time Hazard Map</span>
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#reportModal">
                    <i class="fas fa-plus me-1"></i> Report Now
                </button>
            </div>
            <div class="card-body p-0">
                <div id="map" style="height: 600px; border-radius: 0;"></div>
            </div>
        </div>
    </div>

    <!-- Side Info -->
    <div class="col-lg-4">
        <!-- Weather Card -->
        <div class="card glass-panel border-0 mb-4 text-white" style="background: linear-gradient(135deg, #4361ee 0%, #3f37c9 100%);">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 id="current-date" class="mb-0 opacity-75 small">Loading date...</h6>
                        <h4 id="current-time" class="fw-bold mb-0">00:00:00</h4>
                    </div>
                    <div class="text-end">
                        <div class="badge bg-white bg-opacity-25 rounded-pill px-3 py-2" id="location">
                            <i class="fas fa-location-dot me-1"></i> Manila, PH
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h2 id="temp" class="fw-bold mb-0" style="font-size: 3rem;">--°C</h2>
                        <p id="weather-desc" class="mb-0 opacity-75 text-capitalize">Loading weather...</p>
                    </div>
                    <i id="weather-icon" class="fas fa-cloud-sun fa-4x opacity-50"></i>
                </div>
            </div>
        </div>

        <!-- Recent Reports Card -->
        <div class="card mb-0">
            <div class="card-header bg-white">
                <i class="fas fa-bullhorn me-2 text-danger"></i>Recent Incidents
            </div>
            <div class="card-body p-0">
                <div id="reports-list" class="list-group list-group-flush" style="max-height: 450px; overflow-y: auto;">
                    <div class="text-center p-5">
                        <div class="spinner-border text-primary" role="status"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Emergency Hotlines Card -->
        <div class="card mt-4 mb-0 shadow-sm border-0" style="border-radius: 20px;">
            <div class="card-header bg-white py-3 border-bottom-0">
                <h6 class="mb-0 fw-bold"><i class="fas fa-phone-alt me-2 text-primary"></i>Emergency Hotlines</h6>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush" style="max-height: 350px; overflow-y: auto;">
                    <?php if(empty($hotlines)): ?>
                        <div class="text-center p-4">
                            <small class="text-muted">No hotlines listed.</small>
                        </div>
                    <?php endif; ?>

                    <?php foreach($hotlines as $hotline): ?>
                        <div class="list-group-item p-3 border-0 border-bottom">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1 fw-bold small text-heading"><?php echo htmlspecialchars($hotline['name']); ?></h6>
                                    <small class="text-muted d-block" style="font-size: 0.7rem;"><?php echo htmlspecialchars($hotline['category']); ?></small>
                                </div>
                                <a href="tel:<?php echo $hotline['number']; ?>" class="btn btn-primary-soft text-primary btn-sm rounded-pill px-3 fw-bold">
                                    <i class="fas fa-phone me-1"></i> <?php echo htmlspecialchars($hotline['number']); ?>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="p-3 bg-light text-center" style="border-bottom-left-radius: 20px; border-bottom-right-radius: 20px;">
                    <small class="text-muted">Tap the number to call directly.</small>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<!-- Report Modal (Same as before but with modern styling) -->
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
$extraJs = '<script src="../assets/js/dashboard.js?v=' . time() . '"></script>';
include '../includes/layouts/footer.php'; 
?>
