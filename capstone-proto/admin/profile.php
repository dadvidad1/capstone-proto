<?php
session_start();
require_once '../includes/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// Get user data
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header('Location: ../logout.php');
    exit();
}

$pageTitle = 'My Profile';
$baseUrl = '../';
include '../includes/layouts/header.php';
include '../includes/layouts/sidebar.php';
?>

<div class="p-4 animate-fade-in">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="fw-bold mb-0">My Profile</h5>
    </div>

    <div class="card mb-0">
        <div class="card-body">
            <form id="profileForm" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_profile">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-uppercase">Full Name</label>
                        <input type="text" class="form-control border-0 bg-light py-2" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-uppercase">Username</label>
                        <input type="text" class="form-control border-0 bg-light py-2" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" readonly>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-uppercase">Email</label>
                        <input type="email" class="form-control border-0 bg-light py-2" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-uppercase">Phone</label>
                        <input type="text" class="form-control border-0 bg-light py-2" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>">
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-uppercase">New Password (leave blank to keep current)</label>
                        <input type="password" class="form-control border-0 bg-light py-2" id="password" name="password">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-uppercase">Confirm New Password</label>
                        <input type="password" class="form-control border-0 bg-light py-2" id="confirm_password" name="confirm_password">
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-bold small text-uppercase">Profile Photo</label>
                    <input type="file" class="form-control border-0 bg-light py-2" id="profile_photo" name="profile_photo" accept="image/*">
                    <?php if (!empty($user['profile_photo'])): ?>
                        <img src="../<?php echo ltrim(htmlspecialchars($user['profile_photo']), '/'); ?>" alt="Current Photo" class="mt-2" style="max-width: 100px;">
                    <?php endif; ?>
                </div>
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary py-3 fw-bold rounded-pill shadow-sm">
                        Update Profile
                    </button>
                </div>
            </form>
            </div>
        </div>

<script>
document.getElementById('profileForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
    if (password && password !== confirmPassword) {
        alert('Passwords do not match!');
        return;
    }
    
    const formData = new FormData(this);
    
    fetch('../api/user_api.php?action=update_profile', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Profile updated successfully!');
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while updating profile.');
    });
});
</script>

<?php include '../includes/layouts/footer.php'; ?>