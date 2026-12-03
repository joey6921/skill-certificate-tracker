<?php
/*
  File: admin/students.php
  Purpose: Manage student accounts and profiles in the institution.
  Database Tables: users, student_profiles, student_skills, certifications, projects, internships
  Operations: Displays student roster, creates new student credentials, activates/deactivates accounts, and deletes accounts.
*/

require_once '../database.php';
check_auth(['admin']);

$msg = '';
$msg_type = '';

// Handle New Student Creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_student_btn'])) {
    $login_id        = trim($_POST['login_id']);
    $full_name       = trim($_POST['full_name']);
    $roll_no         = trim($_POST['roll_no']);
    $department      = trim($_POST['department']);
    $semester        = (int)$_POST['semester'];
    $cgpa            = (float)$_POST['cgpa'];
    $graduation_year = (int)$_POST['graduation_year'];
    $temp_password   = trim($_POST['temp_password']) ?: 'student123';

    // Validation
    if (empty($login_id) || empty($full_name) || empty($roll_no) || empty($department)) {
        $msg = "Please fill in all required fields.";
        $msg_type = "danger";
    } else {
        // Check if login_id or roll_no already exists
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE login_id = ?");
        $check_stmt->bind_param("s", $login_id);
        $check_stmt->execute();
        if ($check_stmt->get_result()->num_rows > 0) {
            $msg = "Login ID '$login_id' already exists. Please choose a different Login ID.";
            $msg_type = "danger";
        } else {
            $roll_stmt = $conn->prepare("SELECT id FROM student_profiles WHERE roll_no = ?");
            $roll_stmt->bind_param("s", $roll_no);
            $roll_stmt->execute();
            if ($roll_stmt->get_result()->num_rows > 0) {
                $msg = "Roll number '$roll_no' is already registered.";
                $msg_type = "danger";
            } else {
                // 1. Insert into users table
                $hashed_pass = password_hash($temp_password, PASSWORD_DEFAULT);
                $role = 'student';
                $status = 'active';
                $must_change = 1; // Force password change on first login

                $user_stmt = $conn->prepare("INSERT INTO users (login_id, password_hash, role, status, must_change_password) VALUES (?, ?, ?, ?, ?)");
                $user_stmt->bind_param("ssssi", $login_id, $hashed_pass, $role, $status, $must_change);
                
                if ($user_stmt->execute()) {
                    $new_user_id = $conn->insert_id;

                    // 2. Insert into student_profiles table
                    $profile_stmt = $conn->prepare("INSERT INTO student_profiles (user_id, full_name, roll_no, department, semester, cgpa, graduation_year, is_recruiter_visible) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
                    $profile_stmt->bind_param("isssidi", $new_user_id, $full_name, $roll_no, $department, $semester, $cgpa, $graduation_year);
                    $profile_stmt->execute();

                    $msg = "Student <strong>" . htmlspecialchars($full_name) . "</strong> created successfully! Login ID: <code>$login_id</code>, Temporary Password: <code>$temp_password</code>";
                    $msg_type = "success";
                } else {
                    $msg = "Error creating account: " . $conn->error;
                    $msg_type = "danger";
                }
            }
        }
    }
}

// Handle Status Toggle (Active <-> Inactive)
if (isset($_GET['toggle_status']) && isset($_GET['user_id'])) {
    $uid = (int)$_GET['user_id'];
    $current_status = $_GET['toggle_status'] === 'active' ? 'inactive' : 'active';
    $t_stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ? AND role = 'student'");
    $t_stmt->bind_param("si", $current_status, $uid);
    $t_stmt->execute();
    header("Location: students.php?msg=Status+updated+successfully");
    exit;
}

// Handle Delete Student
if (isset($_GET['delete_id'])) {
    $del_uid = (int)$_GET['delete_id'];
    $del_stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'student'");
    $del_stmt->bind_param("i", $del_uid);
    $del_stmt->execute();
    header("Location: students.php?msg=Student+account+deleted+successfully");
    exit;
}

if (isset($_GET['msg'])) {
    $msg = $_GET['msg'];
    $msg_type = "success";
}

// Fetch all students with user account status
$search = trim($_GET['search'] ?? '');
if (!empty($search)) {
    $search_term = "%$search%";
    $query = "SELECT sp.*, u.login_id, u.status, u.created_at as account_created,
              (SELECT COUNT(*) FROM student_skills WHERE student_id = sp.id) as skill_count,
              (SELECT COUNT(*) FROM certifications WHERE student_id = sp.id AND status = 'Verified') as verified_cert_count
              FROM student_profiles sp 
              JOIN users u ON sp.user_id = u.id 
              WHERE sp.full_name LIKE ? OR sp.roll_no LIKE ? OR sp.department LIKE ? OR u.login_id LIKE ?
              ORDER BY sp.id DESC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ssss", $search_term, $search_term, $search_term, $search_term);
    $stmt->execute();
    $students_list = $stmt->get_result();
} else {
    $query = "SELECT sp.*, u.login_id, u.status, u.created_at as account_created,
              (SELECT COUNT(*) FROM student_skills WHERE student_id = sp.id) as skill_count,
              (SELECT COUNT(*) FROM certifications WHERE student_id = sp.id AND status = 'Verified') as verified_cert_count
              FROM student_profiles sp 
              JOIN users u ON sp.user_id = u.id 
              ORDER BY sp.id DESC";
    $students_list = $conn->query($query);
}

$page_title = "Manage Students";
include '../header.php';
?>

<div class="app-container">
    <?php include '../sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../navbar.php'; ?>
        
        <main class="page-content">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h3 class="fw-bold text-dark mb-1">Manage Students</h3>
                    <p class="text-muted small mb-0">Create new student accounts, manage enrollment statuses, and view student portfolios.</p>
                </div>
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                    <i class="bi bi-person-plus me-1"></i> Register New Student
                </button>
            </div>

            <?php if (!empty($msg)): ?>
                <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show small" role="alert">
                    <?php echo $msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Filter & Search Toolbar -->
            <div class="custom-card mb-4">
                <div class="custom-card-body p-3">
                    <form method="GET" action="students.php" class="row g-2 align-items-center">
                        <div class="col-md-9">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                                <input type="text" name="search" class="form-control" placeholder="Search by Student Name, Roll No, Department, or Login ID..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                        </div>
                        <div class="col-md-3 d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm w-100">Search</button>
                            <?php if (!empty($search)): ?>
                                <a href="students.php" class="btn btn-outline-secondary btn-sm">Clear</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Students Roster Table -->
            <div class="custom-card">
                <div class="custom-card-header">
                    <span><i class="bi bi-mortarboard text-primary me-2"></i>Registered Students (<?php echo $students_list->num_rows; ?>)</span>
                </div>
                <div class="table-responsive">
                    <table class="table custom-table">
                        <thead>
                            <tr>
                                <th>Student Details</th>
                                <th>Roll No / Login ID</th>
                                <th>Department & Sem</th>
                                <th>CGPA</th>
                                <th>Portfolio Stats</th>
                                <th>Account Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($students_list->num_rows > 0): ?>
                                <?php while ($st = $students_list->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($st['full_name']); ?></div>
                                            <span class="small text-muted">Graduation: <?php echo htmlspecialchars($st['graduation_year']); ?></span>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-primary"><?php echo htmlspecialchars($st['roll_no']); ?></div>
                                            <code class="small text-secondary"><?php echo htmlspecialchars($st['login_id']); ?></code>
                                        </td>
                                        <td>
                                            <div><?php echo htmlspecialchars($st['department']); ?></div>
                                            <span class="badge bg-light text-dark border">Sem <?php echo htmlspecialchars($st['semester']); ?></span>
                                        </td>
                                        <td>
                                            <span class="fw-bold text-dark"><?php echo number_format($st['cgpa'], 2); ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary-subtle text-primary me-1" title="Skills Count">
                                                <i class="bi bi-tools"></i> <?php echo $st['skill_count']; ?> Skills
                                            </span>
                                            <span class="badge bg-success-subtle text-success" title="Verified Certificates">
                                                <i class="bi bi-patch-check"></i> <?php echo $st['verified_cert_count']; ?> Verified
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($st['status'] === 'active'): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <div class="btn-group btn-group-sm">
                                                <!-- Toggle Status -->
                                                <a href="students.php?toggle_status=<?php echo $st['status']; ?>&user_id=<?php echo $st['user_id']; ?>" class="btn btn-outline-secondary" title="Toggle Active/Inactive">
                                                    <?php if ($st['status'] === 'active'): ?>
                                                        <i class="bi bi-pause-circle text-warning"></i>
                                                    <?php else: ?>
                                                        <i class="bi bi-play-circle text-success"></i>
                                                    <?php endif; ?>
                                                </a>
                                                <!-- Delete -->
                                                <a href="students.php?delete_id=<?php echo $st['user_id']; ?>" class="btn btn-outline-danger" onclick="return confirmDelete('Are you sure you want to permanently delete student <?php echo addslashes($st['full_name']); ?>?');" title="Delete Student">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">No students found matching your criteria.</td>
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

<!-- Modal: Register New Student -->
<div class="modal fade" id="addStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="students.php" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-person-plus text-primary me-2"></i>Register New Student Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Login ID <span class="text-danger">*</span></label>
                            <input type="text" name="login_id" class="form-control" placeholder="e.g. STU011" required>
                            <span class="form-text small">Unique login identifier for the student.</span>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Temporary Password</label>
                            <input type="text" name="temp_password" class="form-control" value="student123" required>
                            <span class="form-text small">Student will be prompted to change it on first login.</span>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" class="form-control" placeholder="e.g. Aditi Sharma" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Roll Number <span class="text-danger">*</span></label>
                            <input type="text" name="roll_no" class="form-control" placeholder="e.g. 22CS095" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Department <span class="text-danger">*</span></label>
                            <select name="department" class="form-select" required>
                                <option value="Computer Science & Engineering">Computer Science & Engineering</option>
                                <option value="Information Technology">Information Technology</option>
                                <option value="AI & Data Science">AI & Data Science</option>
                                <option value="Electronics & Comm.">Electronics & Comm.</option>
                                <option value="Mechanical Engineering">Mechanical Engineering</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Semester</label>
                            <input type="number" name="semester" class="form-control" min="1" max="8" value="6" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">CGPA</label>
                            <input type="number" step="0.01" min="0" max="10" name="cgpa" class="form-control" value="8.00" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Grad. Year</label>
                            <input type="number" name="graduation_year" class="form-control" min="2024" max="2030" value="2026" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_student_btn" class="btn btn-primary btn-sm px-3">Create Student Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>script.js"></script>
</body>
</html>
