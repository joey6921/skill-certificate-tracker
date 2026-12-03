<?php
/*
  File: admin/faculty.php
  Purpose: Manage faculty accounts and departmental assignments.
  Database Tables: users, faculty_profiles, certifications
  Operations: Lists faculty members, creates faculty credentials, toggles active status, and removes faculty accounts.
*/

require_once '../database.php';
check_auth(['admin']);

$msg = '';
$msg_type = '';

// Handle New Faculty Creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_faculty_btn'])) {
    $login_id      = trim($_POST['login_id']);
    $full_name     = trim($_POST['full_name']);
    $department    = trim($_POST['department']);
    $designation   = trim($_POST['designation']);
    $employee_id   = trim($_POST['employee_id']);
    $temp_password = trim($_POST['temp_password']) ?: 'faculty123';

    if (empty($login_id) || empty($full_name) || empty($employee_id) || empty($department)) {
        $msg = "Please fill in all required fields.";
        $msg_type = "danger";
    } else {
        // Check uniqueness
        $check = $conn->prepare("SELECT id FROM users WHERE login_id = ?");
        $check->bind_param("s", $login_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $msg = "Login ID '$login_id' already exists.";
            $msg_type = "danger";
        } else {
            $emp_chk = $conn->prepare("SELECT id FROM faculty_profiles WHERE employee_id = ?");
            $emp_chk->bind_param("s", $employee_id);
            $emp_chk->execute();
            if ($emp_chk->get_result()->num_rows > 0) {
                $msg = "Employee ID '$employee_id' is already registered.";
                $msg_type = "danger";
            } else {
                $hashed_pass = password_hash($temp_password, PASSWORD_DEFAULT);
                $role = 'faculty';
                $status = 'active';

                $u_stmt = $conn->prepare("INSERT INTO users (login_id, password_hash, role, status, must_change_password) VALUES (?, ?, ?, ?, 0)");
                $u_stmt->bind_param("ssss", $login_id, $hashed_pass, $role, $status);
                
                if ($u_stmt->execute()) {
                    $new_uid = $conn->insert_id;
                    $f_stmt = $conn->prepare("INSERT INTO faculty_profiles (user_id, full_name, department, designation, employee_id) VALUES (?, ?, ?, ?, ?)");
                    $f_stmt->bind_param("issss", $new_uid, $full_name, $department, $designation, $employee_id);
                    $f_stmt->execute();

                    $msg = "Faculty member <strong>" . htmlspecialchars($full_name) . "</strong> created! Login ID: <code>$login_id</code>, Password: <code>$temp_password</code>";
                    $msg_type = "success";
                } else {
                    $msg = "Error creating account: " . $conn->error;
                    $msg_type = "danger";
                }
            }
        }
    }
}

// Toggle Status
if (isset($_GET['toggle_status']) && isset($_GET['user_id'])) {
    $uid = (int)$_GET['user_id'];
    $new_status = $_GET['toggle_status'] === 'active' ? 'inactive' : 'active';
    $t_stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ? AND role = 'faculty'");
    $t_stmt->bind_param("si", $new_status, $uid);
    $t_stmt->execute();
    header("Location: faculty.php?msg=Status+updated+successfully");
    exit;
}

// Delete Faculty
if (isset($_GET['delete_id'])) {
    $del_uid = (int)$_GET['delete_id'];
    $del_stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'faculty'");
    $del_stmt->bind_param("i", $del_uid);
    $del_stmt->execute();
    header("Location: faculty.php?msg=Faculty+account+deleted+successfully");
    exit;
}

if (isset($_GET['msg'])) {
    $msg = $_GET['msg'];
    $msg_type = "success";
}

// Fetch all faculty members
$faculty_list = $conn->query("SELECT fp.*, u.login_id, u.status, u.created_at,
                              (SELECT COUNT(*) FROM certifications WHERE verified_by = fp.id) as verified_count
                              FROM faculty_profiles fp 
                              JOIN users u ON fp.user_id = u.id 
                              ORDER BY fp.id ASC");

$page_title = "Manage Faculty";
include '../header.php';
?>

<div class="app-container">
    <?php include '../sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../navbar.php'; ?>
        
        <main class="page-content">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h3 class="fw-bold text-dark mb-1">Manage Faculty Evaluators</h3>
                    <p class="text-muted small mb-0">Manage faculty accounts responsible for student certificate authentication.</p>
                </div>
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addFacultyModal">
                    <i class="bi bi-person-plus me-1"></i> Add Faculty Member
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
                    <span><i class="bi bi-person-badge text-success me-2"></i>Faculty Members List (<?php echo $faculty_list->num_rows; ?>)</span>
                </div>
                <div class="table-responsive">
                    <table class="table custom-table">
                        <thead>
                            <tr>
                                <th>Faculty Name & Designation</th>
                                <th>Employee ID / Login ID</th>
                                <th>Department</th>
                                <th>Verified Count</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($faculty_list->num_rows > 0): ?>
                                <?php while ($fac = $faculty_list->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($fac['full_name']); ?></div>
                                            <span class="small text-muted"><?php echo htmlspecialchars($fac['designation']); ?></span>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-secondary"><?php echo htmlspecialchars($fac['employee_id']); ?></div>
                                            <code class="small text-primary"><?php echo htmlspecialchars($fac['login_id']); ?></code>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($fac['department']); ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-success-subtle text-success">
                                                <i class="bi bi-check2-circle"></i> <?php echo $fac['verified_count']; ?> Certs Verified
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($fac['status'] === 'active'): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <div class="btn-group btn-group-sm">
                                                <a href="faculty.php?toggle_status=<?php echo $fac['status']; ?>&user_id=<?php echo $fac['user_id']; ?>" class="btn btn-outline-secondary" title="Toggle Active/Inactive">
                                                    <?php if ($fac['status'] === 'active'): ?>
                                                        <i class="bi bi-pause-circle text-warning"></i>
                                                    <?php else: ?>
                                                        <i class="bi bi-play-circle text-success"></i>
                                                    <?php endif; ?>
                                                </a>
                                                <a href="faculty.php?delete_id=<?php echo $fac['user_id']; ?>" class="btn btn-outline-danger" onclick="return confirmDelete('Are you sure you want to remove <?php echo addslashes($fac['full_name']); ?>?');" title="Delete Faculty">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No faculty members found.</td>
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

<!-- Modal: Add Faculty -->
<div class="modal fade" id="addFacultyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="faculty.php" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-person-plus text-success me-2"></i>Add Faculty Member</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Login ID <span class="text-danger">*</span></label>
                        <input type="text" name="login_id" class="form-control" placeholder="e.g. FAC004" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Temporary Password</label>
                        <input type="text" name="temp_password" class="form-control" value="faculty123" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control" placeholder="e.g. Dr. Priya Nair" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Department <span class="text-danger">*</span></label>
                        <select name="department" class="form-select" required>
                            <option value="Computer Science & Engineering">Computer Science & Engineering</option>
                            <option value="Information Technology">Information Technology</option>
                            <option value="AI & Data Science">AI & Data Science</option>
                            <option value="Electronics & Comm.">Electronics & Comm.</option>
                            <option value="Mechanical Engineering">Mechanical Engineering</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Designation <span class="text-danger">*</span></label>
                        <input type="text" name="designation" class="form-control" placeholder="e.g. Associate Professor" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Employee ID <span class="text-danger">*</span></label>
                        <input type="text" name="employee_id" class="form-control" placeholder="e.g. EMP-CSE-105" required>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_faculty_btn" class="btn btn-primary btn-sm px-3">Create Faculty Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>script.js"></script>
</body>
</html>
