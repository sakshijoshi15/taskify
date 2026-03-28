<?php
require_once 'header.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Get user projects for the modal dropdown
$stmt = $pdo->prepare("SELECT id, name FROM projects WHERE user_id = ? ORDER BY name");
$stmt->execute([$user_id]);
$all_projects = $stmt->fetchAll();

// --- Action Handlers ---

// Handle Delete Task
if (isset($_GET['delete_task'])) {
    $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ? AND user_id = ?");
    if ($stmt->execute([$_GET['delete_task'], $user_id])) {
        $_SESSION['flash_message'] = "Task deleted successfully.";
        $_SESSION['flash_type'] = "success";
    }
    header("Location: dashboard.php");
    exit;
}

// Handle Status Toggle
if (isset($_GET['toggle_status']) && isset($_GET['id'])) {
    $new_status = $_GET['toggle_status'] === 'Completed' ? 'Pending' : 'Completed';
    $stmt = $pdo->prepare("UPDATE tasks SET status = ? WHERE id = ? AND user_id = ?");
    $stmt->execute([$new_status, $_GET['id'], $user_id]);
    $_SESSION['flash_message'] = "Task status updated.";
    $_SESSION['flash_type'] = "success";
    header("Location: dashboard.php");
    exit;
}

// Handle Create/Update Task
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_task') {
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
            $stmt = $pdo->prepare("UPDATE tasks SET title=?, description=?, deadline=?, status=?, project_id=? WHERE id=? AND user_id=?");
            $stmt->execute([$title, $description, $deadline, $status, $project_id, $task_id, $user_id]);
            $_SESSION['flash_message'] = "Task updated successfully.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO tasks (user_id, project_id, title, description, deadline, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $project_id, $title, $description, $deadline, $status]);
            $_SESSION['flash_message'] = "Task created successfully.";
        }
        $_SESSION['flash_type'] = "success";
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Task title is required.";
    }
}


// --- Fetch Statistics ---
$stats = [
    'total_tasks' => 0,
    'completed_tasks' => 0,
    'pending_tasks' => 0,
    'total_projects' => 0
];

$stmt = $pdo->prepare("SELECT COUNT(*) FROM projects WHERE user_id = ?");
$stmt->execute([$user_id]);
$stats['total_projects'] = $stmt->fetchColumn();

// Using COALESCE ensures it works even if there are no tasks
$stmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM tasks WHERE user_id = ? GROUP BY status");
$stmt->execute([$user_id]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($results as $row) {
    $stats['total_tasks'] += $row['count'];
    if ($row['status'] === 'Completed') {
        $stats['completed_tasks'] += $row['count'];
    } elseif ($row['status'] === 'Pending') {
        $stats['pending_tasks'] += $row['count'];
    }
}

// Get recent tasks
$stmt = $pdo->prepare("
    SELECT t.*, p.name as project_name 
    FROM tasks t 
    LEFT JOIN projects p ON t.project_id = p.id 
    WHERE t.user_id = ? 
    ORDER BY t.created_at DESC 
    LIMIT 6
");
$stmt->execute([$user_id]);
$recent_tasks = $stmt->fetchAll();

// Get upcoming deadlines
$stmt = $pdo->prepare("
    SELECT t.*, p.name as project_name 
    FROM tasks t 
    LEFT JOIN projects p ON t.project_id = p.id 
    WHERE t.user_id = ? AND t.status != 'Completed' AND t.deadline >= CURDATE()
    ORDER BY t.deadline ASC 
    LIMIT 6
");
$stmt->execute([$user_id]);
$upcoming_deadlines = $stmt->fetchAll();
?>

<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h2 class="fw-bold text-dark mb-1">Welcome Back, <?= htmlspecialchars($_SESSION['username']) ?>!</h2>
            <p class="text-muted mb-0">Here's what's happening with your tasks today.</p>
        </div>
        <div>
            <button class="btn btn-primary shadow-sm rounded-pill px-4 py-2 fw-semibold border-0" data-bs-toggle="modal" data-bs-target="#taskModal" onclick="resetForm()">
                <i class="bi bi-plus-circle me-2"></i> Create New Task
            </button>
        </div>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger shadow-sm rounded-3"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Stats Row -->
    <div class="row g-4 mb-5">
        <div class="col-md-3 animate-fade-in-up delay-1">
            <div class="card bg-white shadow-sm border-0 h-100 rounded-4 overflow-hidden position-relative hover-elevate">
                <div class="bg-primary position-absolute top-0 start-0 h-100" style="width: 5px;"></div>
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 fw-bold text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.5px;">Total Tasks</p>
                            <h2 class="fw-bold mb-0 text-dark display-6"><?= $stats['total_tasks'] ?></h2>
                        </div>
                        <div class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                            <i class="bi bi-list-task text-primary fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 animate-fade-in-up delay-2">
            <div class="card bg-white shadow-sm border-0 h-100 rounded-4 overflow-hidden position-relative hover-elevate">
                <div class="bg-success position-absolute top-0 start-0 h-100" style="width: 5px;"></div>
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 fw-bold text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.5px;">Completed</p>
                            <h2 class="fw-bold mb-0 text-success display-6"><?= $stats['completed_tasks'] ?></h2>
                        </div>
                        <div class="rounded-circle bg-success bg-opacity-10 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                            <i class="bi bi-check-circle-fill text-success fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 animate-fade-in-up delay-3">
            <div class="card bg-white shadow-sm border-0 h-100 rounded-4 overflow-hidden position-relative hover-elevate">
                <div class="bg-warning position-absolute top-0 start-0 h-100" style="width: 5px;"></div>
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 fw-bold text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.5px;">Pending</p>
                            <h2 class="fw-bold mb-0 text-warning display-6"><?= $stats['pending_tasks'] ?></h2>
                        </div>
                        <div class="rounded-circle bg-warning bg-opacity-10 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                            <i class="bi bi-clock-history text-warning fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 animate-fade-in-up delay-4">
            <div class="card bg-white shadow-sm border-0 h-100 rounded-4 overflow-hidden position-relative hover-elevate">
                <div class="bg-info position-absolute top-0 start-0 h-100" style="width: 5px;"></div>
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 fw-bold text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.5px;">Total Projects</p>
                            <h2 class="fw-bold mb-0 text-info display-6"><?= $stats['total_projects'] ?></h2>
                        </div>
                        <div class="rounded-circle bg-info bg-opacity-10 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                            <i class="bi bi-folder-fill text-info fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Area -->
    <div class="row g-4">
        
        <!-- Recent Tasks List -->
        <div class="col-lg-7 animate-fade-in-up delay-2">
            <div class="card shadow-sm border-0 h-100 rounded-4">
                <div class="card-header bg-white border-bottom border-light px-4 py-3 d-flex justify-content-between align-items-center rounded-top-4">
                    <h5 class="mb-0 fw-bold text-dark"><i class="bi bi-stars text-warning me-2"></i>Recent Tasks</h5>
                    <a href="tasks.php" class="btn btn-sm btn-light text-primary-custom fw-semibold rounded-pill px-3">View All</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($recent_tasks)): ?>
                        <div class="text-center p-5 text-muted">
                            <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                                <i class="bi bi-card-checklist fs-1 text-secondary opacity-50"></i>
                            </div>
                            <h5 class="fw-bold text-dark">No tasks yet</h5>
                            <p class="mb-3">Get started by creating your first task.</p>
                            <button class="btn btn-outline-primary rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#taskModal" onclick="resetForm()">Create Task</button>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 border-0">
                                <tbody>
                                    <?php foreach ($recent_tasks as $task): 
                                        $isCompleted = $task->status === 'Completed';
                                        $isOverdue = !$isCompleted && $task->deadline && strtotime($task->deadline) < time();
                                    ?>
                                        <tr class="<?= $isCompleted ? 'bg-light bg-opacity-50' : '' ?> border-bottom">
                                            <td class="ps-4" style="width: 40px;">
                                                <div class="form-check fs-5 mb-0">
                                                    <input class="form-check-input border-secondary shadow-none cursor-pointer" type="checkbox" onchange="window.location.href='dashboard.php?toggle_status=<?= urlencode($task->status) ?>&id=<?= $task->id ?>'" <?= $isCompleted ? 'checked' : '' ?>>
                                                </div>
                                            </td>
                                            <td class="py-3">
                                                <div class="d-flex flex-column">
                                                    <span class="fs-6 <?= $isCompleted ? 'text-decoration-line-through text-muted' : 'text-dark fw-bold' ?>">
                                                        <?= htmlspecialchars($task->title) ?>
                                                    </span>
                                                    <div class="d-flex align-items-center mt-1 gap-2 flex-wrap">
                                                        <span class="badge status-badge status-<?= str_replace(' ', '-', $task->status) ?> <?= $isCompleted ? 'opacity-75' : '' ?> px-2 py-1" style="font-size: 0.65rem;">
                                                            <?= $task->status ?>
                                                        </span>
                                                        <?php if ($task->project_name): ?>
                                                            <span class="text-muted d-inline-flex align-items-center" style="font-size: 0.75rem;">
                                                                <i class="bi bi-folder2 text-secondary me-1"></i><?= htmlspecialchars($task->project_name) ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-end pe-4" style="white-space: nowrap;">
                                                <button class="btn btn-sm btn-light border-0 text-primary me-1 rounded-circle hover-elevate" style="width: 32px; height: 32px;" onclick='editTask(<?= json_encode($task) ?>)' title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="btn btn-sm btn-light border-0 text-danger rounded-circle hover-elevate" style="width: 32px; height: 32px;" onclick="confirmDelete(<?= $task->id ?>)" title="Delete">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Upcoming Deadlines -->
        <div class="col-lg-5 animate-fade-in-up delay-3">
            <div class="card shadow border-0 h-100 rounded-4 bg-animated-gradient position-relative overflow-hidden text-white" style="background: linear-gradient(-45deg, #6366f1, #8b5cf6);">
                <!-- Background decoration -->
                <i class="bi bi-calendar-event opacity-10 position-absolute" style="font-size: 15rem; bottom: -40px; right: -30px; transform: rotate(-15deg);"></i>
                
                <div class="card-header bg-transparent border-bottom border-light border-opacity-25 px-4 py-3 z-1 position-relative">
                    <h5 class="mb-0 fw-bold text-white"><i class="bi bi-alarm me-2"></i>Upcoming Deadlines</h5>
                </div>
                <div class="card-body p-0 position-relative z-1">
                    <?php if (empty($upcoming_deadlines)): ?>
                        <div class="text-center p-5">
                            <i class="bi bi-cup-hot fs-1 text-white-50 mb-3 d-block"></i>
                            <h5 class="fw-semibold">All caught up!</h5>
                            <p class="text-white-50 mb-0">You have no upcoming deadlines.</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush border-0">
                            <?php foreach ($upcoming_deadlines as $task): 
                                $days_left = floor((strtotime($task->deadline) - time()) / (60 * 60 * 24)) + 1;
                                if ($days_left < 0) $daysText = "Overdue";
                                elseif ($days_left == 0) $daysText = "Due Today";
                                elseif ($days_left == 1) $daysText = "Due Tomorrow";
                                else $daysText = "In {$days_left} Days";
                            ?>
                                <div class="list-group-item bg-transparent border-bottom border-light border-opacity-10 p-3 text-white hover-bg-light-alpha transition-all" style="cursor: pointer;" onclick='editTask(<?= json_encode($task) ?>)'>
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <h6 class="mb-0 fw-bold text-truncate" style="max-width: 70%;"><?= htmlspecialchars($task->title) ?></h6>
                                        <span class="badge bg-white text-dark rounded-pill fw-bold" style="font-size: 0.70rem;">
                                            <?= $daysText ?>
                                        </span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center text-white-50 mt-2" style="font-size: 0.80rem;">
                                        <span class="fw-medium"><i class="bi bi-calendar-event me-1"></i><?= date('D, M d', strtotime($task->deadline)) ?></span>
                                        <?php if ($task->project_name): ?>
                                            <span><i class="bi bi-folder2 me-1"></i><?= htmlspecialchars($task->project_name) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- Modal for Create/Edit -->
<div class="modal fade" id="taskModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-light border-bottom-0 px-4 pt-4">
                <h5 class="modal-title fw-bold text-dark" id="modalTitle">New Task</h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="dashboard.php">
                <input type="hidden" name="action" value="save_task">
                <div class="modal-body px-4 py-3">
                    <input type="hidden" name="task_id" id="task_id">
                    <div class="form-floating mb-3">
                        <input type="text" name="title" id="title" class="form-control" placeholder="What needs to be done?" required>
                        <label class="text-muted">Task Title <span class="text-danger">*</span></label>
                    </div>
                    <div class="form-floating mb-3">
                        <textarea name="description" id="description" class="form-control" style="height: 100px" placeholder="Add some details..."></textarea>
                        <label class="text-muted">Description</label>
                    </div>
                    <div class="form-floating mb-3">
                        <select name="project_id" id="project_id" class="form-select">
                            <option value="">-- No Project --</option>
                            <?php foreach($all_projects as $p): ?>
                                <option value="<?= $p->id ?>"><?= htmlspecialchars($p->name) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label class="text-muted">Project</label>
                    </div>
                    <div class="row g-3 mb-2">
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
                <div class="modal-footer bg-light border-top-0 px-4 pb-4">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4 fw-medium border-0" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm">Save Task</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Custom Internal CSS for Dashbaord -->
<style>
.cursor-pointer { cursor: pointer; }
.hover-bg-light-alpha:hover { background-color: rgba(255,255,255,0.1) !important; }
.transition-all { transition: all 0.2s ease; }
</style>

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
        window.location.href = 'dashboard.php?delete_task=' + id;
    }
}
</script>

<?php require_once 'footer.php'; ?>
