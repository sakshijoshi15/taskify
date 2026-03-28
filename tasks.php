<?php
require_once 'header.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Get user projects for the dropdown
$stmt = $pdo->prepare("SELECT id, name FROM projects WHERE user_id = ? ORDER BY name");
$stmt->execute([$user_id]);
$all_projects = $stmt->fetchAll();

// Handle Delete Task
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ? AND user_id = ?");
    if ($stmt->execute([$_GET['delete'], $user_id])) {
        $_SESSION['flash_message'] = "Task deleted successfully.";
        $_SESSION['flash_type'] = "success";
    }
    header("Location: tasks.php");
    exit;
}

// Handle Status Toggle (Quick Action)
if (isset($_GET['toggle_status']) && isset($_GET['id'])) {
    $new_status = $_GET['toggle_status'] === 'Completed' ? 'Pending' : 'Completed';
    $stmt = $pdo->prepare("UPDATE tasks SET status = ? WHERE id = ? AND user_id = ?");
    $stmt->execute([$new_status, $_GET['id'], $user_id]);
    $_SESSION['flash_message'] = "Task status updated.";
    $_SESSION['flash_type'] = "success";
    header("Location: tasks.php");
    exit;
}

// Handle Create/Update Task
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $deadline = $_POST['deadline'] ?? '';
    $status = $_POST['status'] ?? 'Pending';
    $project_id = $_POST['project_id'] ?? '';
    $task_id = $_POST['task_id'] ?? '';

    if (!empty($title)) {
        if (empty($deadline)) $deadline = null;
        if (empty($project_id)) $project_id = null;
        
        if (!empty($task_id)) {
            // Update
            $stmt = $pdo->prepare("UPDATE tasks SET title=?, description=?, deadline=?, status=?, project_id=? WHERE id=? AND user_id=?");
            $stmt->execute([$title, $description, $deadline, $status, $project_id, $task_id, $user_id]);
            $_SESSION['flash_message'] = "Task updated successfully.";
        } else {
            // Create
            $stmt = $pdo->prepare("INSERT INTO tasks (user_id, project_id, title, description, deadline, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $project_id, $title, $description, $deadline, $status]);
            $_SESSION['flash_message'] = "Task created successfully.";
        }
        $_SESSION['flash_type'] = "success";
        header("Location: tasks.php");
        exit;
    } else {
        $error = "Task title is required.";
    }
}

// Search and Filter
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$project_filter = $_GET['project_id'] ?? '';

$query = "SELECT t.*, p.name as project_name FROM tasks t LEFT JOIN projects p ON t.project_id = p.id WHERE t.user_id = :user_id";
$params = [':user_id' => $user_id];

if ($search) {
    $query .= " AND t.title LIKE :search";
    $params[':search'] = "%$search%";
}
if ($status_filter) {
    if ($status_filter === 'overdue') {
        $query .= " AND t.status != 'Completed' AND t.deadline < CURDATE()";
    } else {
        $query .= " AND t.status = :status";
        $params[':status'] = $status_filter;
    }
}
if ($project_filter) {
    $query .= " AND t.project_id = :project_id";
    $params[':project_id'] = $project_filter;
}

$query .= " ORDER BY t.created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$tasks = $stmt->fetchAll();
?>

<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <h2 class="fw-bold text-dark mb-0">My Tasks</h2>
        <button class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#taskModal" onclick="resetForm()">
            <i class="bi bi-plus-lg me-1"></i> New Task
        </button>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <!-- Filter & Search Bar -->
    <div class="card shadow-sm border-0 mb-4 bg-white">
        <div class="card-body p-3">
            <form method="GET" action="tasks.php" class="row g-3 align-items-center">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control border-start-0" placeholder="Search tasks..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">Status</option>
                        <option value="Pending" <?= $status_filter === 'Pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="In Progress" <?= $status_filter === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                        <option value="Completed" <?= $status_filter === 'Completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="overdue" <?= $status_filter === 'overdue' ? 'selected' : '' ?>>Overdue</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="project_id" class="form-select">
                        <option value="">All Projects</option>
                        <?php foreach($all_projects as $p): ?>
                            <option value="<?= $p->id ?>" <?= $project_filter == $p->id ? 'selected' : '' ?>><?= htmlspecialchars($p->name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">Filter</button>
                    <a href="tasks.php" class="btn btn-outline-secondary px-3" title="Clear Filters"><i class="bi bi-x-lg"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tasks List -->
    <div class="card border-0 shadow-sm overflow-hidden bg-white animate-fade-in-up delay-2">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4" style="width: 50px;"></th>
                        <th scope="col">Task Details</th>
                        <th scope="col">Project</th>
                        <th scope="col">Deadline</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody class="border-top-0">
                    <?php if (empty($tasks)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-check2-square fs-1 mb-3 d-block text-secondary opacity-50"></i>
                                <h5 class="text-muted">No tasks found.</h5>
                                <p class="mb-0">Create a task to keep track of your work.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tasks as $task): 
                            $isCompleted = $task->status === 'Completed';
                            $isOverdue = !$isCompleted && $task->deadline && strtotime($task->deadline) < time();
                        ?>
                            <tr class="<?= $isCompleted ? 'bg-light bg-opacity-50' : '' ?>">
                                <td class="ps-4">
                                    <div class="form-check fs-5">
                                        <input class="form-check-input border-secondary" style="cursor: pointer;" type="checkbox" onchange="window.location.href='tasks.php?toggle_status=<?= urlencode($task->status) ?>&id=<?= $task->id ?>'" <?= $isCompleted ? 'checked' : '' ?>>
                                    </div>
                                </td>
                                <td>
                                    <div class="<?= $isCompleted ? 'text-decoration-line-through text-muted' : 'text-dark fw-bold' ?>">
                                        <?= htmlspecialchars($task->title) ?>
                                    </div>
                                    <?php if ($task->description): ?>
                                        <div class="text-muted small text-truncate mt-1" style="max-width: 350px;">
                                            <?= htmlspecialchars($task->description) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($task->project_name): ?>
                                        <span class="badge bg-light text-secondary border border-secondary border-opacity-25 rounded-pill px-2 py-1 fw-medium">
                                            <i class="bi bi-folder2 me-1"></i><?= htmlspecialchars($task->project_name) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted small fw-medium">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($task->deadline): ?>
                                        <span class="small <?= $isOverdue ? 'text-danger fw-bold' : ($isCompleted ? 'text-muted' : 'text-dark fw-medium') ?>">
                                            <?php if ($isOverdue): ?><i class="bi bi-exclamation-circle-fill me-1"></i><?php endif; ?>
                                            <?= date('M d, Y', strtotime($task->deadline)) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge status-badge status-<?= str_replace(' ', '-', $task->status) ?> <?= $isCompleted ? 'opacity-75' : '' ?>">
                                        <?= $task->status ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <button class="btn btn-sm btn-light border-0 text-primary me-1 rounded-circle" style="width: 32px; height: 32px;" onclick='editTask(<?= json_encode($task) ?>)' title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button class="btn btn-sm btn-light border-0 text-danger rounded-circle" style="width: 32px; height: 32px;" onclick="confirmDelete(<?= $task->id ?>)" title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal for Create/Edit -->
<div class="modal fade" id="taskModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom-0">
                <h5 class="modal-title fw-bold" id="modalTitle">New Task</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="tasks.php">
                <div class="modal-body p-4">
                    <input type="hidden" name="task_id" id="task_id">
                    <div class="form-floating mb-3">
                        <input type="text" name="title" id="title" class="form-control" placeholder="Task Title" required>
                        <label class="text-muted">Task Title *</label>
                    </div>
                    <div class="form-floating mb-3">
                        <textarea name="description" id="description" class="form-control" style="height: 100px" placeholder="Description"></textarea>
                        <label class="text-muted">Description</label>
                    </div>
                    <div class="form-floating mb-3">
                        <select name="project_id" id="project_id" class="form-select">
                            <option value="">No Project</option>
                            <?php foreach($all_projects as $p): ?>
                                <option value="<?= $p->id ?>"><?= htmlspecialchars($p->name) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label class="text-muted">Project</label>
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
                    <button type="submit" class="btn btn-primary fw-medium px-4">Save Task</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function resetForm() {
    document.getElementById('modalTitle').innerText = 'New Task';
    document.getElementById('task_id').value = '';
    document.getElementById('title').value = '';
    document.getElementById('description').value = '';
    document.getElementById('project_id').value = '';
    document.getElementById('deadline').value = '';
    document.getElementById('status').value = 'Pending';
}

function editTask(task) {
    document.getElementById('modalTitle').innerText = 'Edit Task';
    document.getElementById('task_id').value = task.id;
    document.getElementById('title').value = task.title;
    document.getElementById('description').value = task.description;
    
    // Select project if not null
    const projectSelect = document.getElementById('project_id');
    if (task.project_id) {
        projectSelect.value = task.project_id;
    } else {
        projectSelect.value = '';
    }

    document.getElementById('deadline').value = task.deadline ? task.deadline : '';
    document.getElementById('status').value = task.status;
    
    var myModal = new bootstrap.Modal(document.getElementById('taskModal'));
    myModal.show();
}

function confirmDelete(id) {
    if (confirm('Are you sure you want to delete this task?')) {
        window.location.href = 'tasks.php?delete=' + id;
    }
}
</script>

<?php require_once 'footer.php'; ?>
