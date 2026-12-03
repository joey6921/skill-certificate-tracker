<?php
/*
  File: admin/skills.php
  Purpose: Manage master repository of skills and categories.
  Database Tables: skills, student_skills
  Operations: Displays skills catalog, adds new skills, edits existing skills, and deletes unneeded skills.
*/

require_once '../database.php';
check_auth(['admin']);

$msg = '';
$msg_type = '';

// Add Skill
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_skill_btn'])) {
    $skill_name  = trim($_POST['skill_name']);
    $category    = trim($_POST['category']);
    $description = trim($_POST['description']);

    if (empty($skill_name) || empty($category)) {
        $msg = "Skill name and category are required.";
        $msg_type = "danger";
    } else {
        $chk = $conn->prepare("SELECT id FROM skills WHERE skill_name = ?");
        $chk->bind_param("s", $skill_name);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            $msg = "Skill '$skill_name' already exists in the master catalog.";
            $msg_type = "danger";
        } else {
            $s_stmt = $conn->prepare("INSERT INTO skills (skill_name, category, description) VALUES (?, ?, ?)");
            $s_stmt->bind_param("sss", $skill_name, $category, $description);
            if ($s_stmt->execute()) {
                $msg = "Skill <strong>" . htmlspecialchars($skill_name) . "</strong> added successfully!";
                $msg_type = "success";
            } else {
                $msg = "Error adding skill: " . $conn->error;
                $msg_type = "danger";
            }
        }
    }
}

// Edit Skill
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_skill_btn'])) {
    $skill_id    = (int)$_POST['skill_id'];
    $skill_name  = trim($_POST['skill_name']);
    $category    = trim($_POST['category']);
    $description = trim($_POST['description']);

    if (empty($skill_name) || empty($category)) {
        $msg = "Skill name and category are required.";
        $msg_type = "danger";
    } else {
        $u_stmt = $conn->prepare("UPDATE skills SET skill_name = ?, category = ?, description = ? WHERE id = ?");
        $u_stmt->bind_param("sssi", $skill_name, $category, $description, $skill_id);
        if ($u_stmt->execute()) {
            $msg = "Skill updated successfully!";
            $msg_type = "success";
        }
    }
}

// Delete Skill
if (isset($_GET['delete_id'])) {
    $del_id = (int)$_GET['delete_id'];
    $del_stmt = $conn->prepare("DELETE FROM skills WHERE id = ?");
    $del_stmt->bind_param("i", $del_id);
    $del_stmt->execute();
    header("Location: skills.php?msg=Skill+deleted+successfully");
    exit;
}

if (isset($_GET['msg'])) {
    $msg = $_GET['msg'];
    $msg_type = "success";
}

// List all skills with student adoption count
$skills_list = $conn->query("SELECT s.*, 
                             (SELECT COUNT(*) FROM student_skills WHERE skill_id = s.id) as student_count
                             FROM skills s 
                             ORDER BY s.category ASC, s.skill_name ASC");

$page_title = "Manage Master Skills";
include '../header.php';
?>

<div class="app-container">
    <?php include '../sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../navbar.php'; ?>
        
        <main class="page-content">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h3 class="fw-bold text-dark mb-1">Master Skills Catalog</h3>
                    <p class="text-muted small mb-0">Define and maintain the standardized competency and skill dictionary available to students and recruiters.</p>
                </div>
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addSkillModal">
                    <i class="bi bi-plus-circle me-1"></i> Add New Skill
                </button>
            </div>

            <?php if (!empty($msg)): ?>
                <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show small" role="alert">
                    <?php echo $msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="custom-card">
                <div class="custom-card-header">
                    <span><i class="bi bi-tags text-primary me-2"></i>Institutional Skills Inventory (<?php echo $skills_list->num_rows; ?>)</span>
                </div>
                <div class="table-responsive">
                    <table class="table custom-table">
                        <thead>
                            <tr>
                                <th>Skill Name</th>
                                <th>Category</th>
                                <th>Description</th>
                                <th>Student Adoption</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($skills_list->num_rows > 0): ?>
                                <?php while ($sk = $skills_list->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <strong class="text-dark"><?php echo htmlspecialchars($sk['skill_name']); ?></strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary-subtle text-primary"><?php echo htmlspecialchars($sk['category']); ?></span>
                                        </td>
                                        <td class="text-muted small">
                                            <?php echo htmlspecialchars($sk['description'] ?? 'No description provided.'); ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border">
                                                <i class="bi bi-people me-1"></i><?php echo $sk['student_count']; ?> students
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <div class="btn-group btn-group-sm">
                                                <!-- Edit button opens modal -->
                                                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $sk['id']; ?>" title="Edit Skill">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <!-- Delete button -->
                                                <a href="skills.php?delete_id=<?php echo $sk['id']; ?>" class="btn btn-outline-danger" onclick="return confirmDelete('Are you sure you want to delete <?php echo addslashes($sk['skill_name']); ?>?');" title="Delete Skill">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>

                                            <!-- Edit Modal for this specific skill -->
                                            <div class="modal fade text-start" id="editModal<?php echo $sk['id']; ?>" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <form action="skills.php" method="POST">
                                                            <input type="hidden" name="skill_id" value="<?php echo $sk['id']; ?>">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title fw-bold">Edit Skill: <?php echo htmlspecialchars($sk['skill_name']); ?></h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <div class="modal-body p-4">
                                                                <div class="mb-3">
                                                                    <label class="form-label small fw-semibold">Skill Name</label>
                                                                    <input type="text" name="skill_name" class="form-control" value="<?php echo htmlspecialchars($sk['skill_name']); ?>" required>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label small fw-semibold">Category</label>
                                                                    <select name="category" class="form-select" required>
                                                                        <?php 
                                                                        $cats = ['Programming', 'Database', 'Web Development', 'AI/ML', 'Cybersecurity', 'Cloud', 'Soft Skills', 'Other'];
                                                                        foreach ($cats as $c): ?>
                                                                            <option value="<?php echo $c; ?>" <?php echo ($sk['category'] == $c) ? 'selected' : ''; ?>><?php echo $c; ?></option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label small fw-semibold">Description</label>
                                                                    <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($sk['description']); ?></textarea>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer bg-light">
                                                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                                <button type="submit" name="edit_skill_btn" class="btn btn-primary btn-sm px-3">Save Changes</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>

                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">No skills defined in the catalog.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
        
        <?php include '../footer.php'; ?>
    </div>
</div>

<!-- Modal: Add New Skill -->
<div class="modal fade" id="addSkillModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="skills.php" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle text-primary me-2"></i>Add New Skill to Catalog</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Skill Name <span class="text-danger">*</span></label>
                        <input type="text" name="skill_name" class="form-control" placeholder="e.g. Flutter" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Category <span class="text-danger">*</span></label>
                        <select name="category" class="form-select" required>
                            <option value="Programming">Programming</option>
                            <option value="Database">Database</option>
                            <option value="Web Development">Web Development</option>
                            <option value="AI/ML">AI/ML</option>
                            <option value="Cybersecurity">Cybersecurity</option>
                            <option value="Cloud">Cloud</option>
                            <option value="Soft Skills">Soft Skills</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Description</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Brief explanation of skill domain and scope..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_skill_btn" class="btn btn-primary btn-sm px-3">Add Skill</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>script.js"></script>
</body>
</html>
