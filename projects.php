<?php
require_once 'header.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle Delete Project
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM projects WHERE id = ? AND user_id = ?");
    if ($stmt->execute([$_GET['delete'], $user_id])) {
        $_SESSION['flash_message'] = "Project deleted successfully.";
        $_SESSION['flash_type'] = "success";
    }
    header("Location: projects.php");
    exit;
}

// Handle Create/Update Project
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $deadline = $_POST['deadline'] ?? '';
    $status = $_POST['status'] ?? 'Pending';
    $project_id = $_POST['project_id'] ?? '';

    if (!empty($name)) {
        if (empty($deadline)) $deadline = null;
        
        if (!empty($project_id)) {
            // Update
            $stmt = $pdo->prepare("UPDATE projects SET name=?, description=?, deadline=?, status=? WHERE id=? AND user_id=?");
            $stmt->execute([$name, $description, $deadline, $status, $project_id, $user_id]);
            $_SESSION['flash_message'] = "Project updated successfully.";
        } else {
            // Create
            $stmt = $pdo->prepare("INSERT INTO projects (user_id, name, description, deadline, status) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $name, $description, $deadline, $status]);
            $_SESSION['flash_message'] = "Project created successfully.";
        }
        $_SESSION['flash_type'] = "success";
        header("Location: projects.php");
        exit;
    } else {
        $error = "Project name is required.";
    }
}

// Search and Filter
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';

$query = "SELECT p.*, (SELECT COUNT(*) FROM tasks WHERE project_id = p.id) as task_count FROM projects p WHERE p.user_id = :user_id";
$params = [':user_id' => $user_id];

if ($search) {
    $query .= " AND p.name LIKE :search";
    $params[':search'] = "%$search%";
}
if ($status_filter) {
    $query .= " AND p.status = :status";
    $params[':status'] = $status_filter;
}

$query .= " ORDER BY p.created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$projects = $stmt->fetchAll();
?>

<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <h2 class="fw-bold text-dark mb-0">My Projects</h2>
        <button class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#projectModal" onclick="resetForm()">
            <i class="bi bi-plus-lg me-1"></i> New Project
        </button>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <!-- Filter & Search Bar -->
    <div class="card shadow-sm border-0 mb-4 bg-white">
        <div class="card-body p-3">
            <form method="GET" action="projects.php" class="row g-3 align-items-center">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control border-start-0" placeholder="Search projects..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>
                <div class="col-md-4">
                    <select name="status" class="form-select">
                        <option value="">Status</option>
                        <option value="Pending" <?= $status_filter === 'Pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="In Progress" <?= $status_filter === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                        <option value="Completed" <?= $status_filter === 'Completed' ? 'selected' : '' ?>>Completed</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">Filter</button>
                    <a href="projects.php" class="btn btn-outline-secondary px-3"><i class="bi bi-x-lg"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- Projects List -->
    <div class="row g-4">
        <?php if (empty($projects)): ?>
            <div class="col-12 text-center py-5">
                <i class="bi bi-folder-x fs-1 text-muted mb-3 d-block"></i>
                <h5 class="text-muted">No projects found.</h5>
                <p class="text-muted">Create a new project to get started.</p>
            </div>
        <?php else: ?>
            <?php foreach ($projects as $project): ?>
                <div class="col-md-6 col-lg-4 animate-fade-in-up delay-2">
                    <div class="card shadow-sm border-0 h-100 hover-elevate">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="card-title fw-bold text-dark mb-0 text-truncate" title="<?= htmlspecialchars($project->name) ?>">
                                    <?= htmlspecialchars($project->name) ?>
                                </h5>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-light border-0" type="button" data-bs-toggle="dropdown">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                                        <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick='editProject(<?= json_encode($project) ?>)'><i class="bi bi-pencil me-2 text-primary"></i>Edit</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item py-2 text-danger" href="javascript:void(0)" onclick="confirmDelete(<?= $project->id ?>)"><i class="bi bi-trash me-2"></i>Delete</a></li>
                                    </ul>
                                </div>
                            </div>
                            
                            <span class="badge status-badge status-<?= str_replace(' ', '-', $project->status) ?> align-self-start mb-3">
                                <?= $project->status ?>
                            </span>
                            
                            <p class="card-text text-muted flex-grow-1 fs-6" style="display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">
                                <?= nl2br(htmlspecialchars($project->description ?: 'No description provided.')) ?>
                            </p>
                            
                            <div class="mt-auto pt-3 border-top mt-3 d-flex justify-content-between align-items-center text-muted" style="font-size: 0.85rem;">
                                <span><i class="bi bi-list-task me-1"></i><?= $project->task_count ?> Tasks</span>
                                <?php if ($project->deadline): ?>
                                    <span class="<?= strtotime($project->deadline) < time() && $project->status !== 'Completed' ? 'text-danger fw-semibold' : '' ?>">
                                        <i class="bi bi-calendar-event me-1"></i><?= date('M d, Y', strtotime($project->deadline)) ?>
                                    </span>
                                <?php else: ?>
                                    <span>No Deadline</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Modal for Create/Edit -->
<div class="modal fade" id="projectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom-0">
                <h5 class="modal-title fw-bold" id="modalTitle">New Project</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="projects.php">
                <div class="modal-body p-4">
                    <input type="hidden" name="project_id" id="project_id">
                    <div class="form-floating mb-3">
                        <input type="text" name="name" id="name" class="form-control" placeholder="Project Name" required>
                        <label class="text-muted">Project Name *</label>
                    </div>
                    <div class="form-floating mb-3">
                        <textarea name="description" id="description" class="form-control" style="height: 100px" placeholder="Description"></textarea>
                        <label class="text-muted">Description</label>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="form-floating">
                                <input type="date" name="deadline" id="deadline" class="form-control">
                                <label class="text-muted">Deadline</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating">
                                <select name="status" id="status" class="form-select">
                                    <option value="Pending">Pending</option>
                                    <option value="In Progress">In Progress</option>
                                    <option value="Completed">Completed</option>
                                </select>
                                <label class="text-muted">Status</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-medium px-4">Save Project</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function resetForm() {
    document.getElementById('modalTitle').innerText = 'New Project';
    document.getElementById('project_id').value = '';
    document.getElementById('name').value = '';
    document.getElementById('description').value = '';
    document.getElementById('deadline').value = '';
    document.getElementById('status').value = 'Pending';
}

function editProject(project) {
    document.getElementById('modalTitle').innerText = 'Edit Project';
    document.getElementById('project_id').value = project.id;
    document.getElementById('name').value = project.name;
    document.getElementById('description').value = project.description;
    document.getElementById('deadline').value = project.deadline ? project.deadline : '';
    document.getElementById('status').value = project.status;
    
    var myModal = new bootstrap.Modal(document.getElementById('projectModal'));
    myModal.show();
}

function confirmDelete(id) {
    if (confirm('Are you sure you want to delete this project? All associated tasks will also be deleted. This action cannot be undone.')) {
        window.location.href = 'projects.php?delete=' + id;
    }
}
</script>

<?php require_once 'footer.php'; ?>
