<?php
require_once '../includes/config.php';

// Role-based Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Ensure table exists
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS chatbot_knowledge (
        id INT AUTO_INCREMENT PRIMARY KEY,
        keyword VARCHAR(255) NOT NULL,
        description TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (PDOException $e) {
    // Silently fail or log
}

$success = '';
$error = '';

// Handle Add Knowledge
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_knowledge'])) {
    $keyword = trim($_POST['keyword']);
    $description = trim($_POST['description']);

    if (!empty($keyword) && !empty($description)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO chatbot_knowledge (keyword, description) VALUES (?, ?)");
            $stmt->execute([$keyword, $description]);
            $success = "Chatbot knowledge added successfully.";
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    } else {
        $error = "Please fill in all required fields.";
    }
}

// Handle Edit Knowledge
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_knowledge'])) {
    $id = $_POST['knowledge_id'];
    $keyword = trim($_POST['keyword']);
    $description = trim($_POST['description']);

    if (!empty($keyword) && !empty($description)) {
        try {
            $stmt = $pdo->prepare("UPDATE chatbot_knowledge SET keyword = ?, description = ? WHERE id = ?");
            $stmt->execute([$keyword, $description, $id]);
            $success = "Chatbot knowledge updated successfully.";
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    } else {
        $error = "Please fill in all required fields.";
    }
}

// Handle Delete Knowledge
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_knowledge'])) {
    $id = $_POST['knowledge_id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM chatbot_knowledge WHERE id = ?");
        $stmt->execute([$id]);
        $success = "Chatbot knowledge deleted successfully.";
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

$stmt = $pdo->query("SELECT * FROM chatbot_knowledge ORDER BY keyword ASC");
$knowledges = $stmt->fetchAll();

$pageTitle = "Chatbot Knowledge Base";
$baseUrl = "../";
include '../includes/layouts/header.php';
include '../includes/layouts/sidebar.php';
?>

<div class="p-4 animate-fade-in">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="fw-bold mb-0">Chatbot Knowledge Base</h5>
        <button class="btn btn-primary rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#addKnowledgeModal">
            <i class="fas fa-plus me-2"></i> Add New Keyword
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
                            <th class="ps-4">Keyword</th>
                            <th>Description / Response</th>
                            <th>Created At</th>
                            <th class="pe-4 text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($knowledges)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="fas fa-robot fa-3x mb-3 opacity-25"></i>
                                        <p>No chatbot knowledge entries yet.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach($knowledges as $item): ?>
                        <tr>
                            <td class="ps-4 fw-bold text-heading">
                                <span class="badge bg-primary-soft text-primary px-3 py-2 rounded-pill fw-bold">
                                    <?php echo htmlspecialchars($item['keyword']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="text-muted small" style="max-width: 500px; white-space: normal;">
                                    <?php echo nl2br(htmlspecialchars($item['description'])); ?>
                                </div>
                            </td>
                            <td><small class="text-muted"><?php echo date('M d, Y', strtotime($item['created_at'])); ?></small></td>
                            <td class="pe-4 text-end">
                                <button class="btn btn-sm btn-light rounded-pill px-3 edit-knowledge-btn" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#editKnowledgeModal"
                                        data-id="<?php echo $item['id']; ?>"
                                        data-keyword="<?php echo htmlspecialchars($item['keyword']); ?>"
                                        data-description="<?php echo htmlspecialchars($item['description']); ?>">
                                    <i class="fas fa-edit text-primary"></i>
                                </button>
                                <form action="" method="POST" onsubmit="return confirm('Are you sure you want to delete this keyword?')" class="d-inline-block m-0">
                                    <input type="hidden" name="knowledge_id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" name="delete_knowledge" class="btn btn-sm btn-light rounded-pill px-3">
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

<!-- Add Knowledge Modal -->
<div class="modal fade" id="addKnowledgeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-plus-circle me-2"></i>Add Knowledge</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form action="" method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Keyword / Phrase</label>
                        <input type="text" name="keyword" class="form-control border-0 bg-light" placeholder="e.g., flood, earthquake, help" required>
                        <div class="form-text">What the user might type.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Description / Response</label>
                        <textarea name="description" class="form-control border-0 bg-light" rows="5" placeholder="What the chatbot should say..." required></textarea>
                    </div>
                    <div class="d-grid mt-4">
                        <button type="submit" name="add_knowledge" class="btn btn-primary py-3 fw-bold rounded-pill shadow-sm">
                            Add to Knowledge Base
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Edit Knowledge Modal -->
<div class="modal fade" id="editKnowledgeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-edit me-2"></i>Edit Knowledge</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form action="" method="POST">
                    <input type="hidden" name="knowledge_id" id="edit-knowledge-id">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Keyword / Phrase</label>
                        <input type="text" name="keyword" id="edit-keyword" class="form-control border-0 bg-light" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Description / Response</label>
                        <textarea name="description" id="edit-description" class="form-control border-0 bg-light" rows="5" required></textarea>
                    </div>
                    <div class="d-grid mt-4">
                        <button type="submit" name="edit_knowledge" class="btn btn-primary py-3 fw-bold rounded-pill shadow-sm">
                            Update Knowledge
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const editBtns = document.querySelectorAll('.edit-knowledge-btn');
    editBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('edit-knowledge-id').value = this.dataset.id;
            document.getElementById('edit-keyword').value = this.dataset.keyword;
            document.getElementById('edit-description').value = this.dataset.description;
        });
    });
});
</script>

<?php include '../includes/layouts/footer.php'; ?>
