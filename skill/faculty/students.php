<?php
/*
  File: faculty/students.php
  Purpose: Review students within the faculty member's department and inspect their skill portfolios.
  Database Tables: student_profiles, student_skills, certifications, projects, internships
  Operations: Lists students and displays full talent dossier (skills, projects, verified certificates).
*/

require_once '../database.php';
check_auth(['faculty']);

$user_id = $_SESSION['user_id'];

$f_stmt = $conn->prepare("SELECT * FROM faculty_profiles WHERE user_id = ?");
$f_stmt->bind_param("i", $user_id);
$f_stmt->execute();
$faculty = $f_stmt->get_result()->fetch_assoc();
$faculty_dept = $faculty['department'];

// Filter by search or department
$dept_filter = $_GET['dept'] ?? $faculty_dept;
$search = trim($_GET['search'] ?? '');

$where_clauses = [];
$params = [];
$types = "";

if ($dept_filter !== 'all') {
    $where_clauses[] = "sp.department = ?";
    $params[] = $dept_filter;
    $types .= "s";
}

if (!empty($search)) {
    $where_clauses[] = "(sp.full_name LIKE ? OR sp.roll_no LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

$where_sql = !empty($where_clauses) ? " WHERE " . implode(" AND ", $where_clauses) : "";

$query = "SELECT sp.*, 
          (SELECT COUNT(*) FROM student_skills WHERE student_id = sp.id) as skill_count,
          (SELECT COUNT(*) FROM certifications WHERE student_id = sp.id AND status = 'Verified') as verified_cert_count,
          (SELECT COUNT(*) FROM projects WHERE student_id = sp.id) as project_count 
          FROM student_profiles sp 
          $where_sql 
          ORDER BY sp.full_name ASC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$students_res = $stmt->get_result();

$page_title = "Department Students";
include '../header.php';
?>

<div class="app-container">
    <?php include '../sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../navbar.php'; ?>
        
        <main class="page-content">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h3 class="fw-bold text-dark mb-1">Department Students Roster</h3>
                    <p class="text-muted small mb-0">Review student skill portfolios and evaluate academic performance.</p>
                </div>
            </div>

            <!-- Filters -->
            <div class="custom-card mb-4">
                <div class="custom-card-body p-3">
                    <form method="GET" action="students.php" class="row g-2 align-items-center">
                        <div class="col-md-6">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                                <input type="text" name="search" class="form-control" placeholder="Search by student name or roll number..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <select name="dept" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="<?php echo htmlspecialchars($faculty_dept); ?>" <?php echo ($dept_filter === $faculty_dept) ? 'selected' : ''; ?>>My Department (<?php echo htmlspecialchars($faculty_dept); ?>)</option>
                                <option value="all" <?php echo ($dept_filter === 'all') ? 'selected' : ''; ?>>All College Departments</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Students List -->
            <div class="row g-3">
                <?php if ($students_res->num_rows > 0): ?>
                    <?php while ($st = $students_res->fetch_assoc()): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="custom-card h-100 d-flex flex-column justify-content-between">
                                <div class="custom-card-body">
                                    <div class="d-flex align-items-center gap-3 mb-3">
                                        <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold fs-4" style="width: 48px; height: 48px;">
                                            <?php echo strtoupper(substr($st['full_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold text-dark mb-0"><?php echo htmlspecialchars($st['full_name']); ?></h6>
                                            <span class="small text-muted"><?php echo htmlspecialchars($st['roll_no']); ?> &bull; Sem <?php echo $st['semester']; ?></span>
                                        </div>
                                    </div>

                                    <div class="small text-secondary mb-3">
                                        <div><i class="bi bi-mortarboard me-1 text-primary"></i><?php echo htmlspecialchars($st['department']); ?></div>
                                        <div><i class="bi bi-star-fill me-1 text-warning"></i>CGPA: <strong><?php echo number_format($st['cgpa'], 2); ?></strong></div>
                                    </div>

                                    <div class="d-flex gap-2 flex-wrap mb-3">
                                        <span class="badge bg-primary-subtle text-primary small">
                                            <i class="bi bi-tools me-1"></i><?php echo $st['skill_count']; ?> Skills
                                        </span>
                                        <span class="badge bg-success-subtle text-success small">
                                            <i class="bi bi-patch-check me-1"></i><?php echo $st['verified_cert_count']; ?> Verified Certs
                                        </span>
                                        <span class="badge bg-warning-subtle text-dark small">
                                            <i class="bi bi-code-square me-1"></i><?php echo $st['project_count']; ?> Projects
                                        </span>
                                    </div>
                                </div>

                                <div class="card-footer bg-light border-top p-2 text-center">
                                    <button type="button" class="btn btn-sm btn-outline-primary w-100" data-bs-toggle="modal" data-bs-target="#portfolioModal<?php echo $st['id']; ?>">
                                        <i class="bi bi-eye me-1"></i> View Full Portfolio
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Portfolio Modal for Student -->
                        <?php 
                        $st_id = $st['id'];
                        $st_skills = $conn->query("SELECT ss.*, s.skill_name, s.category FROM student_skills ss JOIN skills s ON ss.skill_id = s.id WHERE ss.student_id = $st_id");
                        $st_projects = $conn->query("SELECT * FROM projects WHERE student_id = $st_id");
                        $st_certs = $conn->query("SELECT * FROM certifications WHERE student_id = $st_id");
                        ?>
                        <div class="modal fade" id="portfolioModal<?php echo $st['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title fw-bold">Student Dossier: <?php echo htmlspecialchars($st['full_name']); ?> (<?php echo htmlspecialchars($st['roll_no']); ?>)</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body p-4">
                                        <h6 class="fw-bold text-primary mb-2"><i class="bi bi-tools me-1"></i>Recorded Skills & Proficiencies</h6>
                                        <div class="mb-4">
                                            <?php if ($st_skills->num_rows > 0): ?>
                                                <?php while ($sk = $st_skills->fetch_assoc()): ?>
                                                    <span class="badge bg-light text-dark border me-1 mb-1 p-2">
                                                        <strong><?php echo htmlspecialchars($sk['skill_name']); ?></strong> 
                                                        <span class="text-primary">(<?php echo htmlspecialchars($sk['skill_level']); ?>)</span>
                                                        <?php if ($sk['is_verified']): ?>
                                                            <i class="bi bi-check-circle-fill text-success ms-1" title="Verified"></i>
                                                        <?php endif; ?>
                                                    </span>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <p class="text-muted small">No skills recorded yet.</p>
                                            <?php endif; ?>
                                        </div>

                                        <h6 class="fw-bold text-success mb-2"><i class="bi bi-patch-check me-1"></i>Certifications</h6>
                                        <div class="mb-4">
                                            <?php if ($st_certs->num_rows > 0): ?>
                                                <ul class="list-group list-group-flush small">
                                                    <?php while ($c = $st_certs->fetch_assoc()): ?>
                                                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                                            <div>
                                                                <strong><?php echo htmlspecialchars($c['certificate_name']); ?></strong> 
                                                                <span class="text-muted">(<?php echo htmlspecialchars($c['issuing_organization']); ?>)</span>
                                                            </div>
                                                            <span class="badge <?php echo ($c['status'] === 'Verified') ? 'bg-success' : (($c['status'] === 'Pending') ? 'bg-warning text-dark' : 'bg-danger'); ?>">
                                                                <?php echo $c['status']; ?>
                                                            </span>
                                                        </li>
                                                    <?php endwhile; ?>
                                                </ul>
                                            <?php else: ?>
                                                <p class="text-muted small">No certificates uploaded.</p>
                                            <?php endif; ?>
                                        </div>

                                        <h6 class="fw-bold text-warning mb-2"><i class="bi bi-code-square me-1"></i>Projects</h6>
                                        <div>
                                            <?php if ($st_projects->num_rows > 0): ?>
                                                <?php while ($p = $st_projects->fetch_assoc()): ?>
                                                    <div class="p-2 bg-light rounded mb-2 small">
                                                        <strong class="text-dark"><?php echo htmlspecialchars($p['title']); ?></strong>
                                                        <div class="text-muted"><?php echo htmlspecialchars($p['technologies_used']); ?></div>
                                                    </div>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <p class="text-muted small">No projects recorded.</p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="modal-footer bg-light">
                                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="custom-card p-5 text-center text-muted">
                            <i class="bi bi-people fs-1 d-block mb-2 text-secondary"></i>
                            <h5>No students found</h5>
                            <p class="small mb-0">No student records match your selected department or filter criteria.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

        </main>
        
        <?php include '../footer.php'; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>script.js"></script>
</body>
</html>
