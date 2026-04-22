<?php
require_once '../includes/config.php';

// Role-based Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$success = '';
$error = '';

// Handle Add Alert
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_alert'])) {
    $title = trim($_POST['title']);
    $message = trim($_POST['message']);
    $severity = $_POST['severity'];

    try {
        $stmt = $pdo->prepare("INSERT INTO alerts (title, message, severity) VALUES (?, ?, ?)");
        $stmt->execute([$title, $message, $severity]);
        $success = "Emergency alert broadcasted successfully!";
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Handle Delete Alert
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_alert'])) {
    $alert_id = $_POST['alert_id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM alerts WHERE id = ?");
        $stmt->execute([$alert_id]);
        $success = "Alert deleted successfully!";
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

$stmt = $pdo->query("SELECT * FROM alerts ORDER BY created_at DESC");
$alerts = $stmt->fetchAll();

$pageTitle = "System Alerts & Broadcasts";
$baseUrl = "../";
include '../includes/layouts/header.php';
include '../includes/layouts/sidebar.php';
?>

<div class="row g-4">
    <!-- Broadcast Form -->
    <div class="col-lg-5">
        <div class="card mb-0 h-100">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="fas fa-bullhorn me-2 text-danger"></i>Broadcast New Alert</h6>
            </div>
            <div class="card-body p-4">
                <?php if($success): ?> <div class="alert alert-success border-0 rounded-4 py-3 mb-4 shadow-sm animate-fade-in"><i class="fas fa-check-circle me-2"></i> <?php echo $success; ?></div> <?php endif; ?>
                <?php if($error): ?> <div class="alert alert-danger border-0 rounded-4 py-3 mb-4 shadow-sm animate-fade-in"><i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?></div> <?php endif; ?>

                <form action="" method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase text-muted">Alert Title</label>
                        <input type="text" name="title" class="form-control border-0 bg-light py-2 rounded-3" placeholder="e.g., Severe Flood Warning" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase text-muted">Severity Level</label>
                        <select name="severity" class="form-select border-0 bg-light py-2 rounded-3">
                            <option value="Info">Information (Blue)</option>
                            <option value="Warning">Warning (Yellow)</option>
                            <option value="Danger">Critical Danger (Red)</option>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold small text-uppercase text-muted">Alert Message</label>
                        <textarea name="message" class="form-control border-0 bg-light rounded-3" rows="5" placeholder="Enter instructions or details for the public..." required></textarea>
                    </div>
                    <div class="d-grid">
                        <button type="submit" name="send_alert" class="btn btn-danger py-3 fw-bold rounded-pill shadow-sm">
                            <i class="fas fa-paper-plane me-2"></i> Broadcast to All Users
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Alert History -->
    <div class="col-lg-7">
        <div class="card mb-0 h-100">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold">Broadcast History</h6>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush" style="max-height: 600px; overflow-y: auto;">
                    <?php if(empty($alerts)): ?>
                        <div class="text-center p-5">
                            <i class="fas fa-history fa-3x text-light mb-3 opacity-25"></i>
                            <p class="text-muted">No alerts sent yet.</p>
                        </div>
                    <?php endif; ?>

                    <?php foreach($alerts as $alert): ?>
                        <?php 
                            $sevClass = $alert['severity'] == 'Danger' ? 'danger' : ($alert['severity'] == 'Warning' ? 'warning' : 'primary'); 
                        ?>
                        <div class="list-group-item p-4 border-0 border-bottom animate-fade-in">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($alert['title']); ?></h6>
                                <span class="badge bg-<?php echo $sevClass; ?>-soft text-<?php echo $sevClass; ?> px-3 py-2 rounded-pill small fw-bold">
                                    <?php echo strtoupper($alert['severity']); ?>
                                </span>
                            </div>
                            <p class="text-muted small mb-3"><?php echo htmlspecialchars($alert['message']); ?></p>
                            <div class="d-flex align-items-center">
                                <small class="text-muted" style="font-size: 0.75rem;"><i class="fas fa-clock me-1"></i> <?php echo date('M d, Y - H:i', strtotime($alert['created_at'])); ?></small>
                                <div class="ms-auto">
                                    <form action="" method="POST" class="m-0" onsubmit="return confirm('Delete this alert?')">
                                        <input type="hidden" name="alert_id" value="<?php echo $alert['id']; ?>">
                                        <button type="submit" name="delete_alert" class="btn btn-link btn-sm text-danger p-0 text-decoration-none">
                                            <i class="fas fa-trash me-1"></i> Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
include '../includes/layouts/footer.php'; 
?>
