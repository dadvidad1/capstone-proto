<?php
require_once '../includes/config.php';

// Role-based Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$success = '';
$error = '';

// Handle Add Hotline
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_hotline'])) {
    $name = trim($_POST['name']);
    $number = trim($_POST['number']);
    $category = trim($_POST['category']);
    $description = trim($_POST['description']);

    if (!empty($name) && !empty($number)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO hotlines (name, number, category, description) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $number, $category, $description]);
            $success = "Hotline added successfully.";
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    } else {
        $error = "Please fill in all required fields.";
    }
}

// Handle Edit Hotline
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_hotline'])) {
    $id = $_POST['hotline_id'];
    $name = trim($_POST['name']);
    $number = trim($_POST['number']);
    $category = trim($_POST['category']);
    $description = trim($_POST['description']);

    if (!empty($name) && !empty($number)) {
        try {
            $stmt = $pdo->prepare("UPDATE hotlines SET name = ?, number = ?, category = ?, description = ? WHERE id = ?");
            $stmt->execute([$name, $number, $category, $description, $id]);
            $success = "Hotline updated successfully.";
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    } else {
        $error = "Please fill in all required fields.";
    }
}

// Handle Delete Hotline
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_hotline'])) {
    $id = $_POST['hotline_id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM hotlines WHERE id = ?");
        $stmt->execute([$id]);
        $success = "Hotline deleted successfully.";
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

$stmt = $pdo->query("SELECT * FROM hotlines ORDER BY category ASC, name ASC");
$hotlines = $stmt->fetchAll();

$pageTitle = "Emergency Hotlines Directory";
$baseUrl = "../";
include '../includes/layouts/header.php';
include '../includes/layouts/sidebar.php';
?>

<div class="p-4 animate-fade-in">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="fw-bold mb-0">Emergency Hotlines Directory</h5>
        <button class="btn btn-primary rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#addHotlineModal">
            <i class="fas fa-plus me-2"></i> Add New Hotline
        </button>
    </div>

    <?php if($success): ?> <div class="alert alert-success border-0 shadow-sm"><?php echo $success; ?></div> <?php endif; ?>
    <?php if($error): ?> <div class="alert alert-danger border-0 shadow-sm"><?php echo $error; ?></div> <?php endif; ?>

    <div class="card mb-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Agency Name</th>
                            <th>Number</th>
                            <th>Category</th>
                            <th>Description</th>
                            <th class="pe-4 text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($hotlines)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="fas fa-phone-slash fa-3x mb-3 opacity-25"></i>
                                        <p>No hotlines registered yet.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach($hotlines as $hotline): ?>
                        <tr>
                            <td class="ps-4 fw-bold text-heading"><?php echo htmlspecialchars($hotline['name']); ?></td>
                            <td><span class="badge bg-primary-soft text-primary px-3 py-2 rounded-pill fw-bold"><?php echo htmlspecialchars($hotline['number']); ?></span></td>
                            <td><span class="badge bg-light text-dark px-3 py-2 rounded-pill small"><?php echo htmlspecialchars($hotline['category']); ?></span></td>
                            <td><small class="text-muted"><?php echo htmlspecialchars($hotline['description']); ?></small></td>
                            <td class="pe-4 text-end">
                                <button class="btn btn-sm btn-light rounded-pill px-3 edit-hotline-btn" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#editHotlineModal"
                                        data-id="<?php echo $hotline['id']; ?>"
                                        data-name="<?php echo htmlspecialchars($hotline['name']); ?>"
                                        data-number="<?php echo htmlspecialchars($hotline['number']); ?>"
                                        data-category="<?php echo htmlspecialchars($hotline['category']); ?>"
                                        data-desc="<?php echo htmlspecialchars($hotline['description']); ?>">
                                    <i class="fas fa-edit text-primary"></i>
                                </button>
                                <form action="" method="POST" onsubmit="return confirm('Are you sure you want to delete this hotline?')" class="d-inline-block m-0">
                                    <input type="hidden" name="hotline_id" value="<?php echo $hotline['id']; ?>">
                                    <button type="submit" name="delete_hotline" class="btn btn-sm btn-light rounded-pill px-3">
                                        <i class="fas fa-trash text-danger"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Hotline Modal -->
<div class="modal fade" id="addHotlineModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-plus-circle me-2"></i>Add Hotline</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form action="" method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Agency Name</label>
                        <input type="text" name="name" class="form-control border-0 bg-light" placeholder="e.g., PNP, BFP, Hospital" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Hotline Number</label>
                        <input type="text" name="number" class="form-control border-0 bg-light" placeholder="e.g., 911 or (044) 123-4567" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Category</label>
                        <input type="text" name="category" class="form-control border-0 bg-light" list="categoryOptions" placeholder="Type or select category">
                        <datalist id="categoryOptions">
                            <option value="Police">
                            <option value="Fire">
                            <option value="Medical">
                            <option value="Disaster">
                            <option value="Utility">
                            <option value="Other">
                        </datalist>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Description</label>
                        <textarea name="description" class="form-control border-0 bg-light" rows="2" placeholder="Short description..."></textarea>
                    </div>
                    <div class="d-grid mt-4">
                        <button type="submit" name="add_hotline" class="btn btn-primary py-3 fw-bold rounded-pill shadow-sm">
                            Register Hotline
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Edit Hotline Modal -->
<div class="modal fade" id="editHotlineModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-edit me-2"></i>Edit Hotline</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form action="" method="POST">
                    <input type="hidden" name="hotline_id" id="edit-hotline-id">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Agency Name</label>
                        <input type="text" name="name" id="edit-hotline-name" class="form-control border-0 bg-light" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Hotline Number</label>
                        <input type="text" name="number" id="edit-hotline-number" class="form-control border-0 bg-light" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Category</label>
                        <input type="text" name="category" id="edit-hotline-category" class="form-control border-0 bg-light" list="categoryOptions" placeholder="Type or select category">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Description</label>
                        <textarea name="description" id="edit-hotline-desc" class="form-control border-0 bg-light" rows="2"></textarea>
                    </div>
                    <div class="d-grid mt-4">
                        <button type="submit" name="edit_hotline" class="btn btn-primary py-3 fw-bold rounded-pill shadow-sm">
                            Update Hotline
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php 
$extraJs = '
<script>
document.addEventListener("DOMContentLoaded", function() {
    const editModalEl = document.getElementById("editHotlineModal");
    editModalEl.addEventListener("show.bs.modal", function(event) {
        const btn = event.relatedTarget;
        const data = btn.dataset;
        document.getElementById("edit-hotline-id").value = data.id;
        document.getElementById("edit-hotline-name").value = data.name;
        document.getElementById("edit-hotline-number").value = data.number;
        document.getElementById("edit-hotline-category").value = data.category;
        document.getElementById("edit-hotline-desc").value = data.desc;
    });
});
</script>';
include '../includes/layouts/footer.php'; 
?>