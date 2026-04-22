<?php
require_once '../includes/config.php';

// Role-based Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();

$pageTitle = "User Management";
$baseUrl = "../";
include '../includes/layouts/header.php';
include '../includes/layouts/sidebar.php';
?>

<div class="p-4 animate-fade-in">
    <div class="card mb-0">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold">System Users</h6>
        <span class="badge bg-primary-soft text-primary px-3 py-2 rounded-pill"><?php echo count($users); ?> Total Users</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">User</th>
                        <th>Email & Phone</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Joined Date</th>
                        <th class="pe-4 text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($users as $user): ?>
                    <tr>
                        <td class="ps-4">
                            <div class="d-flex align-items-center">
                                <div class="avatar bg-primary-soft text-primary rounded-circle me-3 d-flex align-items-center justify-content-center fw-bold" style="width: 45px; height: 45px; font-size: 1.1rem;">
                                    <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                </div>
                                <div>
                                    <div class="fw-bold text-heading"><?php echo htmlspecialchars($user['full_name']); ?></div>
                                    <small class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="small mb-1 text-main"><i class="fas fa-envelope me-1 text-muted"></i> <?php echo htmlspecialchars($user['email']); ?></div>
                            <div class="small text-muted"><i class="fas fa-phone me-1 text-muted"></i> <?php echo htmlspecialchars($user['phone'] ?: 'N/A'); ?></div>
                        </td>
                        <td>
                            <?php $roleClass = $user['role'] == 'admin' ? 'primary' : 'info'; ?>
                            <span class="badge bg-<?php echo $roleClass; ?>-soft text-<?php echo $roleClass; ?> px-3 py-2 rounded-pill small fw-bold">
                                <?php echo strtoupper($user['role']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if($user['status'] == 'active'): ?>
                                <span class="badge bg-success-soft text-success px-3 py-2 rounded-pill small fw-bold">ACTIVE</span>
                            <?php else: ?>
                                <span class="badge bg-danger-soft text-danger px-3 py-2 rounded-pill small fw-bold">INACTIVE</span>
                            <?php endif; ?>
                        </td>
                        <td><small class="text-muted"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></small></td>
                        <td class="pe-4 text-end">
                            <?php if($user['role'] !== 'admin'): ?>
                                <button class="btn btn-sm btn-primary-soft text-primary rounded-pill px-3 me-1" onclick="openEditUser(<?php echo $user['id']; ?>)">
                                    <i class="fas fa-edit me-1"></i> Edit
                                </button>
                                <button class="btn btn-sm btn-danger-soft text-danger rounded-pill px-3" onclick="deleteUser(<?php echo $user['id']; ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            <?php else: ?>
                                <span class="badge bg-light text-muted px-3 py-2 rounded-pill">System Admin</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <div class="modal-header bg-primary text-white py-3 border-0">
                <h5 class="modal-title fw-bold"><i class="fas fa-user-edit me-2"></i>Edit User</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form id="edit-user-form">
                    <input type="hidden" name="id" id="edit-user-id">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Full Name</label>
                        <input type="text" name="full_name" id="edit-full-name" class="form-control border-0 bg-light py-2 px-3 rounded-pill" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Email Address</label>
                        <input type="email" name="email" id="edit-email" class="form-control border-0 bg-light py-2 px-3 rounded-pill" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Phone Number</label>
                        <input type="text" name="phone" id="edit-phone" class="form-control border-0 bg-light py-2 px-3 rounded-pill">
                    </div>
                    <div class="row g-3 mb-4">
                        <div class="col-6">
                            <label class="form-label fw-bold small text-uppercase">Role</label>
                            <select name="role" id="edit-role" class="form-select border-0 bg-light py-2 px-3 rounded-pill">
                                <option value="user">User</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold small text-uppercase">Status</label>
                            <select name="status" id="edit-status" class="form-select border-0 bg-light py-2 px-3 rounded-pill">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary py-3 fw-bold rounded-pill shadow-sm">
                            Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
let editModal;

document.addEventListener('DOMContentLoaded', function() {
    editModal = new bootstrap.Modal(document.getElementById('editUserModal'));
});

function openEditUser(id) {
    fetch(`../api/user_api.php?action=get_user&id=${id}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                document.getElementById('edit-user-id').value = data.user.id;
                document.getElementById('edit-full-name').value = data.user.full_name;
                document.getElementById('edit-email').value = data.user.email;
                document.getElementById('edit-phone').value = data.user.phone;
                document.getElementById('edit-role').value = data.user.role;
                document.getElementById('edit-status').value = data.user.status;
                editModal.show();
            } else {
                alert(data.message);
            }
        });
}

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('edit-user-form');
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const fd = new FormData(this);
            fetch('../api/user_api.php?action=update_user', {
                method: 'POST',
                body: fd
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    editModal.hide();
                    location.reload();
                } else {
                    alert(data.message);
                }
            });
        });
    }
});

function deleteUser(id) {
    if (confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
        const fd = new FormData();
        fd.append('id', id);
        fetch('../api/user_api.php?action=delete_user', {
            method: 'POST',
            body: fd
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message);
            }
        });
    }
}
</script>

<?php 
include '../includes/layouts/footer.php'; 
?>
