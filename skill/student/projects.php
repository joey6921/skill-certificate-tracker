<?php
/*
  File: student/projects.php
  Purpose: Manage technical projects built by the student.
  Database Tables: projects, student_profiles
  Operations: Adds, updates, and deletes software and hardware projects.
*/

require_once '../database.php';
check_auth(['student']);

$user_id = $_SESSION['user_id'];

$p_stmt = $conn->prepare("SELECT id FROM student_profiles WHERE user_id = ?");
$p_stmt->bind_param("i", $user_id);
$p_stmt->execute();
$student_id = $p_stmt->get_result()->fetch_assoc()['id'];

$msg = '';
$msg_type = '';

// Add Project
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_project_btn'])) {
    $title             = trim($_POST['title']);
    $description       = trim($_POST['description']);
    $technologies_used = trim($_POST['technologies_used']);
    $project_url       = !empty($_POST['project_url']) ? trim($_POST['project_url']) : NULL;
    $start_date        = !empty($_POST['start_date']) ? trim($_POST['start_date']) : NULL;
    $end_date          = !empty($_POST['end_date']) ? trim($_POST['end_date']) : NULL;

    if (empty($title) || empty($description) || empty($technologies_used)) {
        $msg = "Please fill in project title, description, and technologies used.";
        $msg_type = "danger";
    } else {
        $ins = $conn->prepare("INSERT INTO projects (student_id, title, description, technologies_used, project_url, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $ins->bind_param("issssss", $student_id, $title, $description, $technologies_used, $project_url, $start_date, $end_date);
        if ($ins->execute()) {
            $msg = "Project added successfully!";
            $msg_type = "success";
        } else {
            $msg = "Error: " . $conn->error;
            $msg_type = "danger";
        }
    }
}

// Edit Project
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_project_btn'])) {
    $project_id        = (int)$_POST['project_id'];
    $title             = trim($_POST['title']);
    $description       = trim($_POST['description']);
    $technologies_used = trim($_POST['technologies_used']);
    $project_url       = !empty($_POST['project_url']) ? trim($_POST['project_url']) : NULL;
    $start_date        = !empty($_POST['start_date']) ? trim($_POST['start_date']) : NULL;
    $end_date          = !empty($_POST['end_date']) ? trim($_POST['end_date']) : NULL;

    $upd = $conn->prepare("UPDATE projects SET title = ?, description = ?, technologies_used = ?, project_url = ?, start_date = ?, end_date = ? WHERE id = ? AND student_id = ?");
    $upd->bind_param("ssssssii", $title, $description, $technologies_used, $project_url, $start_date, $end_date, $project_id, $student_id);
    if ($upd->execute()) {
        $msg = "Project details updated!";
        $msg_type = "success";
    }
}

// Delete Project
if (isset($_GET['delete_id'])) {
    $del_id = (int)$_GET['delete_id'];
    $del = $conn->prepare("DELETE FROM projects WHERE id = ? AND student_id = ?");
    $del->bind_param("ii", $del_id, $student_id);
    $del->execute();
    header("Location: projects.php?msg=Project+deleted+successfully");
    exit;
}

if (isset($_GET['msg'])) {
    $msg = $_GET['msg'];
    $msg_type = "success";
}

$projects = $conn->query("SELECT * FROM projects WHERE student_id = $student_id ORDER BY created_at DESC");

$page_title = "My Projects";
include '../header.php';
?>

<div class="app-container">
    <?php include '../sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../navbar.php'; ?>
        
        <main class="page-content">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div class="page-header mb-0">
                    <h3 class="page-title">Academic & Personal Projects</h3>
                    <p class="page-subtitle">Showcase software, systems, and research projects built during your academic coursework.</p>
                </div>
                <button type="button" class="btn btn-primary btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#addProjectModal">
                    <i class="bi bi-plus-circle me-1"></i> Add New Project
                </button>
            </div>

            <?php if (!empty($msg)): ?>
                <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show small mb-4" role="alert">
                    <i class="bi bi-info-circle-fill me-1"></i>
                    <div><?php echo $msg; ?></div>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <?php if ($projects->num_rows > 0): ?>
                    <?php while ($p = $projects->fetch_assoc()): ?>
                        <div class="col-md-6">
                            <div class="custom-card h-100 d-flex flex-column mb-0">
                                <div class="custom-card-header">
                                    <span class="fw-bold text-dark"><i class="bi bi-code-slash text-primary me-2"></i><?php echo htmlspecialchars($p['title']); ?></span>
                                    <div class="d-flex gap-1">
                                        <button type="button" class="btn btn-light btn-sm py-1 px-2 border" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $p['id']; ?>">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <a href="projects.php?delete_id=<?php echo $p['id']; ?>" class="btn btn-light text-danger btn-sm py-1 px-2 border" onclick="return confirmDelete('Delete project <?php echo addslashes($p['title']); ?>?');">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </div>
                                <div class="custom-card-body flex-grow-1">
                                    <p class="text-secondary small mb-3"><?php echo nl2br(htmlspecialchars($p['description'])); ?></p>
                                    
                                    <div class="mb-3">
                                        <span class="small text-muted fw-semibold d-block mb-1">Technologies & Tools:</span>
                                        <?php 
                                        $techs = explode(',', $p['technologies_used']);
                                        foreach ($techs as $t): ?>
                                            <span class="badge-status badge-primary-soft me-1 mb-1"><?php echo htmlspecialchars(trim($t)); ?></span>
                                        <?php endforeach; ?>
                                    </div>

                                    <?php if (!empty($p['project_url'])): ?>
                                        <div class="mb-2 small">
                                            <i class="bi bi-link-45deg text-primary"></i>
                                            <a href="<?php echo htmlspecialchars($p['project_url']); ?>" target="_blank" class="text-primary text-decoration-none fw-medium">
                                                <?php echo htmlspecialchars($p['project_url']); ?>
                                            </a>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!empty($p['start_date'])): ?>
                                        <div class="small text-muted">
                                            <i class="bi bi-calendar-event me-1"></i>
                                            <?php echo date('M Y', strtotime($p['start_date'])); ?> &mdash; <?php echo !empty($p['end_date']) ? date('M Y', strtotime($p['end_date'])) : 'Ongoing'; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Edit Project Modal -->
                        <div class="modal fade" id="editModal<?php echo $p['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Edit Project: <?php echo htmlspecialchars($p['title']); ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form action="projects.php" method="POST">
                                        <div class="modal-body">
                                            <input type="hidden" name="project_id" value="<?php echo $p['id']; ?>">
                                            <div class="mb-3">
                                                <label class="form-label">Project Title</label>
                                                <input type="text" class="form-control" name="title" value="<?php echo htmlspecialchars($p['title']); ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Description & Key Contributions</label>
                                                <textarea class="form-control" name="description" rows="3" required><?php echo htmlspecialchars($p['description']); ?></textarea>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Technologies Used (comma separated)</label>
                                                <input type="text" class="form-control" name="technologies_used" value="<?php echo htmlspecialchars($p['technologies_used']); ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Project / Repository URL</label>
                                                <input type="url" class="form-control" name="project_url" value="<?php echo htmlspecialchars($p['project_url'] ?? ''); ?>" placeholder="https://github.com/...">
                                            </div>
                                            <div class="row g-2">
                                                <div class="col-6">
                                                    <label class="form-label">Start Date</label>
                                                    <input type="date" class="form-control" name="start_date" value="<?php echo htmlspecialchars($p['start_date'] ?? ''); ?>">
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label">End Date</label>
                                                    <input type="date" class="form-control" name="end_date" value="<?php echo htmlspecialchars($p['end_date'] ?? ''); ?>">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="edit_project_btn" class="btn btn-primary">Save Changes</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="custom-card p-5">
                            <div class="empty-state">
                                <div class="empty-state-icon"><i class="bi bi-code-square"></i></div>
                                <div class="empty-state-title">No Projects Added Yet</div>
                                <p class="empty-state-desc">Adding projects demonstrates practical problem solving and boosts your Skill Score by up to 25 points.</p>
                                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addProjectModal">
                                    <i class="bi bi-plus-circle me-1"></i> Add Your First Project
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

        </main>
        
        <?php include '../footer.php'; ?>
    </div>
</div>

<!-- Add Project Modal -->
<div class="modal fade" id="addProjectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-plus-circle text-primary me-2"></i>Add Project to Portfolio</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="projects.php" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Project Title</label>
                        <input type="text" class="form-control" name="title" placeholder="e.g. Distributed Task Scheduler, AI Image Classifier" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description & Scope</label>
                        <textarea class="form-control" name="description" rows="3" placeholder="Describe the problem solved, architecture, and your contributions..." required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Technologies Used (comma separated)</label>
                        <input type="text" class="form-control" name="technologies_used" placeholder="e.g. React, Node.js, PostgreSQL, Docker" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Project / GitHub URL (Optional)</label>
                        <input type="url" class="form-control" name="project_url" placeholder="https://github.com/username/project">
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label">Start Date</label>
                            <input type="date" class="form-control" name="start_date">
                        </div>
                        <div class="col-6">
                            <label class="form-label">End Date (Leave blank if ongoing)</label>
                            <input type="date" class="form-control" name="end_date">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_project_btn" class="btn btn-primary">
                        <i class="bi bi-check-circle me-1"></i> Add Project
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>script.js"></script>
</body>
</html>
