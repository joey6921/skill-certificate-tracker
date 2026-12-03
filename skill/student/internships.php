<?php
/*
  File: student/internships.php
  Purpose: Manage industry internships and professional work experiences.
  Database Tables: internships, student_profiles
  Operations: Adds, updates, and deletes industrial training and internship records.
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

// Add Internship
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_internship_btn'])) {
    $company_name = trim($_POST['company_name']);
    $role_title   = trim($_POST['role_title']);
    $description  = trim($_POST['description']);
    $start_date   = trim($_POST['start_date']);
    $end_date     = !empty($_POST['end_date']) ? trim($_POST['end_date']) : NULL;
    $is_completed = isset($_POST['is_completed']) ? 1 : 0;

    if (empty($company_name) || empty($role_title) || empty($start_date)) {
        $msg = "Please fill in all mandatory fields.";
        $msg_type = "danger";
    } else {
        $ins = $conn->prepare("INSERT INTO internships (student_id, company_name, role_title, description, start_date, end_date, is_completed) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $ins->bind_param("isssssi", $student_id, $company_name, $role_title, $description, $start_date, $end_date, $is_completed);
        if ($ins->execute()) {
            $msg = "Internship experience added successfully!";
            $msg_type = "success";
        } else {
            $msg = "Error: " . $conn->error;
            $msg_type = "danger";
        }
    }
}

// Edit Internship
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_internship_btn'])) {
    $internship_id = (int)$_POST['internship_id'];
    $company_name  = trim($_POST['company_name']);
    $role_title    = trim($_POST['role_title']);
    $description   = trim($_POST['description']);
    $start_date    = trim($_POST['start_date']);
    $end_date      = !empty($_POST['end_date']) ? trim($_POST['end_date']) : NULL;
    $is_completed  = isset($_POST['is_completed']) ? 1 : 0;

    $upd = $conn->prepare("UPDATE internships SET company_name = ?, role_title = ?, description = ?, start_date = ?, end_date = ?, is_completed = ? WHERE id = ? AND student_id = ?");
    $upd->bind_param("sssssiii", $company_name, $role_title, $description, $start_date, $end_date, $is_completed, $internship_id, $student_id);
    if ($upd->execute()) {
        $msg = "Internship details updated!";
        $msg_type = "success";
    }
}

// Delete Internship
if (isset($_GET['delete_id'])) {
    $del_id = (int)$_GET['delete_id'];
    $del = $conn->prepare("DELETE FROM internships WHERE id = ? AND student_id = ?");
    $del->bind_param("ii", $del_id, $student_id);
    $del->execute();
    header("Location: internships.php?msg=Internship+record+deleted");
    exit;
}

if (isset($_GET['msg'])) {
    $msg = $_GET['msg'];
    $msg_type = "success";
}

$internships = $conn->query("SELECT * FROM internships WHERE student_id = $student_id ORDER BY start_date DESC");

$page_title = "My Internships";
include '../header.php';
?>

<div class="app-container">
    <?php include '../sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../navbar.php'; ?>
        
        <main class="page-content">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div class="page-header mb-0">
                    <h3 class="page-title">Internship & Work Experience</h3>
                    <p class="page-subtitle">Record industrial training, corporate apprenticeships, and live work experiences.</p>
                </div>
                <button type="button" class="btn btn-primary btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#addInternshipModal">
                    <i class="bi bi-briefcase me-1"></i> Add Internship
                </button>
            </div>

            <?php if (!empty($msg)): ?>
                <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show small mb-4" role="alert">
                    <i class="bi bi-info-circle-fill me-1"></i>
                    <div><?php echo $msg; ?></div>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="custom-card">
                <div class="custom-card-header">
                    <span><i class="bi bi-briefcase text-primary me-2"></i>My Recorded Internships (<?php echo $internships->num_rows; ?>)</span>
                </div>
                <div class="table-responsive">
                    <table class="table custom-table">
                        <thead>
                            <tr>
                                <th>Company & Role</th>
                                <th>Duration</th>
                                <th>Responsibilities & Key Learning</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($internships->num_rows > 0): ?>
                                <?php while ($in = $internships->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($in['company_name']); ?></div>
                                            <span class="small text-primary fw-medium"><?php echo htmlspecialchars($in['role_title']); ?></span>
                                        </td>
                                        <td class="small text-muted">
                                            <div><?php echo date('d M Y', strtotime($in['start_date'])); ?> &mdash; <?php echo !empty($in['end_date']) ? date('d M Y', strtotime($in['end_date'])) : 'Ongoing'; ?></div>
                                        </td>
                                        <td class="small text-secondary" style="max-width: 340px;">
                                            <?php echo nl2br(htmlspecialchars($in['description'])); ?>
                                        </td>
                                        <td>
                                            <?php if ($in['is_completed']): ?>
                                                <span class="badge-status badge-verified">
                                                    <i class="bi bi-check-circle-fill"></i> Completed
                                                </span>
                                            <?php else: ?>
                                                <span class="badge-status badge-primary-soft">
                                                    <i class="bi bi-play-circle-fill"></i> In Progress
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <button class="btn btn-outline-primary btn-sm py-1 px-2 me-1" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $in['id']; ?>">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <a href="internships.php?delete_id=<?php echo $in['id']; ?>" class="btn btn-light text-danger btn-sm py-1 px-2 border" onclick="return confirmDelete('Delete this internship record?');">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </td>
                                    </tr>

                                    <!-- Edit Internship Modal -->
                                    <div class="modal fade" id="editModal<?php echo $in['id']; ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Internship: <?php echo htmlspecialchars($in['company_name']); ?></h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form action="internships.php" method="POST">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="internship_id" value="<?php echo $in['id']; ?>">
                                                        <div class="mb-3">
                                                            <label class="form-label">Company / Organization</label>
                                                            <input type="text" class="form-control" name="company_name" value="<?php echo htmlspecialchars($in['company_name']); ?>" required>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Role Title / Designation</label>
                                                            <input type="text" class="form-control" name="role_title" value="<?php echo htmlspecialchars($in['role_title']); ?>" required>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Responsibilities & Outcomes</label>
                                                            <textarea class="form-control" name="description" rows="3" required><?php echo htmlspecialchars($in['description']); ?></textarea>
                                                        </div>
                                                        <div class="row g-2 mb-3">
                                                            <div class="col-6">
                                                                <label class="form-label">Start Date</label>
                                                                <input type="date" class="form-control" name="start_date" value="<?php echo htmlspecialchars($in['start_date']); ?>" required>
                                                            </div>
                                                            <div class="col-6">
                                                                <label class="form-label">End Date</label>
                                                                <input type="date" class="form-control" name="end_date" value="<?php echo htmlspecialchars($in['end_date'] ?? ''); ?>">
                                                            </div>
                                                        </div>
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="checkbox" name="is_completed" id="edit_comp<?php echo $in['id']; ?>" <?php echo $in['is_completed'] ? 'checked' : ''; ?>>
                                                            <label class="form-check-label small" for="edit_comp<?php echo $in['id']; ?>">
                                                                Internship Completed
                                                            </label>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" name="edit_internship_btn" class="btn btn-primary">Save Changes</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5">
                                        <div class="empty-state py-5">
                                            <div class="empty-state-icon"><i class="bi bi-briefcase"></i></div>
                                            <div class="empty-state-title">No Internships Recorded</div>
                                            <p class="empty-state-desc">Adding internship experience contributes up to 20 points toward your Institutional Skill Score.</p>
                                            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addInternshipModal">
                                                <i class="bi bi-plus-circle me-1"></i> Add Internship Experience
                                            </button>
                                        </div>
                                    </td>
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

<!-- Add Internship Modal -->
<div class="modal fade" id="addInternshipModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-briefcase text-primary me-2"></i>Add Internship Record</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="internships.php" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Company / Organization</label>
                        <input type="text" class="form-control" name="company_name" placeholder="e.g. Microsoft India, Tata Consultancy Services, Infosys" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role / Designation</label>
                        <input type="text" class="form-control" name="role_title" placeholder="e.g. Software Engineering Intern, Cloud Operations Intern" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description & Key Contributions</label>
                        <textarea class="form-control" name="description" rows="3" placeholder="Key responsibilities, projects worked on, tools used..." required></textarea>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Start Date</label>
                            <input type="date" class="form-control" name="start_date" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">End Date (Leave blank if ongoing)</label>
                            <input type="date" class="form-control" name="end_date">
                        </div>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_completed" id="add_comp" checked>
                        <label class="form-check-label small" for="add_comp">
                            Internship Completed
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_internship_btn" class="btn btn-primary">
                        <i class="bi bi-check-circle me-1"></i> Add Record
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
