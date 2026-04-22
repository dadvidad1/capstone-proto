<?php
require_once '../includes/config.php';

// Role-based Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Fetch Stats
$userCount = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$reportCount = $pdo->query("SELECT COUNT(*) FROM reports")->fetchColumn();
$pendingReports = $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'pending'")->fetchColumn();
$evacCount = $pdo->query("SELECT COUNT(*) FROM evacuation_centers")->fetchColumn();

// Fetch Recent Reports
$stmt = $pdo->query("SELECT r.*, u.username FROM reports r LEFT JOIN users u ON r.user_id = u.id ORDER BY r.created_at DESC LIMIT 5");
$recentReports = $stmt->fetchAll();

$pageTitle = "Admin Dashboard";
$baseUrl = "../";
include '../includes/layouts/header.php';
include '../includes/layouts/sidebar.php';
?>

<div class="p-4 animate-fade-in">
    <!-- Stats Row -->
    <div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card stat-card mb-0">
            <div class="stat-icon bg-primary-soft text-primary">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info">
                <h6>Total Users</h6>
                <h2><?php echo $userCount; ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card mb-0">
            <div class="stat-icon bg-danger-soft text-danger">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <div class="stat-info">
                <h6>Total Reports</h6>
                <h2><?php echo $reportCount; ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card mb-0">
            <div class="stat-icon bg-warning-soft text-warning">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-info">
                <h6>Pending</h6>
                <h2><?php echo $pendingReports; ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card mb-0">
            <div class="stat-icon bg-success-soft text-success">
                <i class="fas fa-hotel"></i>
            </div>
            <div class="stat-info">
                <h6>Evac Centers</h6>
                <h2><?php echo $evacCount; ?></h2>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Recent Reports -->
    <div class="col-lg-8">
        <div class="card mb-0">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold">Recent Incident Reports</h6>
                <a href="reports.php" class="btn btn-sm btn-outline-primary rounded-pill px-3">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Type</th>
                                <th>Reporter</th>
                                <th>Severity</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th class="pe-4 text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($recentReports as $report): ?>
                            <tr>
                                <td class="ps-4">
                                    <span class="badge bg-light text-dark px-3 py-2 rounded-pill"><?php echo $report['type']; ?></span>
                                </td>
                                <td>
                                    <div class="fw-bold"><?php echo htmlspecialchars($report['username']); ?></div>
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
                                    <span class="text-capitalize small fw-bold text-<?php echo $report['status'] == 'pending' ? 'warning' : 'success'; ?>">
                                        <i class="fas fa-circle me-1" style="font-size: 0.5rem;"></i>
                                        <?php echo $report['status']; ?>
                                    </span>
                                </td>
                                <td><small class="text-muted"><?php echo date('M d, H:i', strtotime($report['created_at'])); ?></small></td>
                                <td class="pe-4 text-end">
                                    <a href="reports.php?id=<?php echo $report['id']; ?>" class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm">Review</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="col-lg-4">
        <div class="card h-100 mb-0">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold">Management Tools</h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-3">
                    <button class="btn btn-light text-start py-3 px-4 border-0 bg-light shadow-none animate-fade-in" data-bs-toggle="modal" data-bs-target="#alertModal" style="border-radius: 15px;">
                        <div class="d-flex align-items-center">
                            <div class="stat-icon bg-danger-soft text-danger me-3" style="width: 45px; height: 45px; font-size: 1rem; border-radius: 12px;">
                                <i class="fas fa-bullhorn"></i>
                            </div>
                            <div>
                                <h6 class="mb-0 fw-bold text-heading">Broadcast Alert</h6>
                                <small class="text-muted">Notify all users instantly</small>
                            </div>
                        </div>
                    </button>
                    <a href="evacuation.php" class="btn btn-light text-start py-3 px-4 border-0 bg-light shadow-none animate-fade-in text-decoration-none" style="border-radius: 15px;">
                        <div class="d-flex align-items-center">
                            <div class="stat-icon bg-primary-soft text-primary me-3" style="width: 45px; height: 45px; font-size: 1rem; border-radius: 12px;">
                                <i class="fas fa-plus"></i>
                            </div>
                            <div>
                                <h6 class="mb-0 fw-bold text-heading">New Evac Center</h6>
                                <small class="text-muted">Register a safe location</small>
                            </div>
                        </div>
                    </a>
                    <a href="users.php" class="btn btn-light text-start py-3 px-4 border-0 bg-light shadow-none animate-fade-in text-decoration-none" style="border-radius: 15px;">
                        <div class="d-flex align-items-center">
                            <div class="stat-icon bg-success-soft text-success me-3" style="width: 45px; height: 45px; font-size: 1rem; border-radius: 12px;">
                                <i class="fas fa-user-shield"></i>
                            </div>
                            <div>
                                <h6 class="mb-0 fw-bold text-heading">User Access</h6>
                                <small class="text-muted">Manage roles & permissions</small>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<!-- Broadcast Alert Modal -->
<div class="modal fade" id="alertModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-bullhorn me-2"></i>Broadcast Emergency Alert</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form id="broadcastForm">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Alert Title</label>
                        <input type="text" name="title" class="form-control border-0 bg-light py-2" placeholder="e.g., Severe Flood Warning" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Severity Level</label>
                        <select name="severity" class="form-select border-0 bg-light py-2">
                            <option value="Info">Information (Blue)</option>
                            <option value="Warning">Warning (Yellow)</option>
                            <option value="Danger">Critical Danger (Red)</option>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold small text-uppercase">Message</label>
                        <textarea name="message" class="form-control border-0 bg-light" rows="4" placeholder="Enter instructions or details..." required></textarea>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-danger py-3 fw-bold rounded-pill shadow-sm">
                            <i class="fas fa-paper-plane me-2"></i> Send Broadcast
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('broadcastForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Sending...';
    
    const formData = new FormData(this);
    try {
        const response = await fetch('../api/alert_api.php?action=send_alert', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        
        if (result.success) {
            alert(result.message);
            location.reload();
        } else {
            alert('Error: ' + result.message);
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Failed to send broadcast.');
    } finally {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    }
});
</script>

<?php 
include '../includes/layouts/footer.php'; 
?>
