<?php
require_once '../includes/config.php';

// Check if logged in & is user
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit();
}

$stmt = $pdo->query("SELECT * FROM alerts ORDER BY created_at DESC");
$alerts = $stmt->fetchAll();

$pageTitle = "Emergency Alerts";
$baseUrl = "../";
include '../includes/layouts/header.php';
include '../includes/layouts/sidebar.php';
?>

<div class="p-4 animate-fade-in">
    <div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex align-items-center mb-4">
            <h5 class="fw-bold mb-0">Broadcast History</h5>
            <div class="ms-auto">
                <span class="badge bg-white text-dark border-0 shadow-sm px-3 py-2 rounded-pill">
                    <i class="fas fa-bell text-warning me-2"></i><?php echo count($alerts); ?> Alerts Received
                </span>
            </div>
        </div>

        <?php if(empty($alerts)): ?>
            <div class="card mb-0">
                <div class="card-body text-center p-5">
                    <div class="stat-icon bg-light text-muted mx-auto mb-4" style="width: 80px; height: 80px; font-size: 2.5rem; border-radius: 20px;">
                        <i class="fas fa-bell-slash"></i>
                    </div>
                    <h5 class="fw-bold">No Alerts Yet</h5>
                    <p class="text-muted">You will receive real-time notifications here nang direkta mula sa aming response team.</p>
                </div>
            </div>
        <?php endif; ?>

        <div class="alert-timeline">
            <?php foreach($alerts as $alert): ?>
                <?php 
                    $sevClass = $alert['severity'] == 'Danger' ? 'danger' : ($alert['severity'] == 'Warning' ? 'warning' : 'primary'); 
                    $icon = $alert['severity'] == 'Danger' ? 'fa-exclamation-triangle' : ($alert['severity'] == 'Warning' ? 'fa-exclamation-circle' : 'fa-info-circle');
                ?>
                <div class="card mb-4 alert-card animate-fade-in" style="border-left: 6px solid var(--<?php echo $sevClass; ?>) !important;">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon bg-<?php echo $sevClass; ?>-soft text-<?php echo $sevClass; ?> me-3" style="width: 45px; height: 45px; font-size: 1.1rem; border-radius: 12px;">
                                    <i class="fas <?php echo $icon; ?>"></i>
                                </div>
                                <div>
                                    <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($alert['title']); ?></h6>
                                    <small class="text-muted" style="font-size: 0.75rem;"><i class="fas fa-clock me-1"></i> <?php echo date('F d, Y - h:i A', strtotime($alert['created_at'])); ?></small>
                                </div>
                            </div>
                            <span class="badge bg-<?php echo $sevClass; ?>-soft text-<?php echo $sevClass; ?> px-3 py-2 rounded-pill small fw-bold">
                                <?php echo strtoupper($alert['severity']); ?>
                            </span>
                        </div>
                        <div class="glass-panel p-3 border-0">
                            <p class="text-main mb-0 lh-base"><?php echo nl2br(htmlspecialchars($alert['message'])); ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
</div>

<style>
.alert-card {
    transition: transform 0.2s;
}
.alert-card:hover {
    transform: scale(1.01);
}
</style>

<?php 
include '../includes/layouts/footer.php'; 
?>
