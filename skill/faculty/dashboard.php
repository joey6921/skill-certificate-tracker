<?php
/*
  File: faculty/dashboard.php
  Purpose: Main workspace for faculty evaluators to review pending certificates and departmental students.
  Database Tables: faculty_profiles, certifications, student_profiles, users
  Operations: Fetches pending certificates queue, aggregates evaluation metrics, and allows quick verification.
*/

require_once '../database.php';
check_auth(['faculty']);

$user_id = $_SESSION['user_id'];

// Fetch Faculty Profile
$f_stmt = $conn->prepare("SELECT * FROM faculty_profiles WHERE user_id = ?");
$f_stmt->bind_param("i", $user_id);
$f_stmt->execute();
$faculty = $f_stmt->get_result()->fetch_assoc();

if (!$faculty) {
    die("Faculty profile not found. Please contact Administrator.");
}

$faculty_id   = $faculty['id'];
$faculty_dept = $faculty['department'];

// 1. KPI Counts
$pending_count  = $conn->query("SELECT COUNT(*) as c FROM certifications WHERE status = 'Pending'")->fetch_assoc()['c'] ?? 0;
$verified_count = $conn->query("SELECT COUNT(*) as c FROM certifications WHERE verified_by = $faculty_id AND status = 'Verified'")->fetch_assoc()['c'] ?? 0;
$rejected_count = $conn->query("SELECT COUNT(*) as c FROM certifications WHERE verified_by = $faculty_id AND status = 'Rejected'")->fetch_assoc()['c'] ?? 0;
$dept_students  = $conn->query("SELECT COUNT(*) as c FROM student_profiles WHERE department = '" . $conn->real_escape_string($faculty_dept) . "'")->fetch_assoc()['c'] ?? 0;

// 2. Fetch Pending Verification Queue (Latest 10)
$pending_certs_res = $conn->query("SELECT c.*, sp.full_name as student_name, sp.roll_no, sp.department 
                                   FROM certifications c 
                                   JOIN student_profiles sp ON c.student_id = sp.id 
                                   WHERE c.status = 'Pending' 
                                   ORDER BY c.created_at ASC LIMIT 10");

$page_title = "Faculty Dashboard";
include '../header.php';
?>

<div class="app-container">
    <?php include '../sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../navbar.php'; ?>
        
        <main class="page-content">
            <!-- Faculty Header Card -->
            <div class="custom-card mb-4 bg-white">
                <div class="custom-card-body p-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold fs-3 shadow-sm" style="width: 60px; height: 60px;">
                            <i class="bi bi-person-badge"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($faculty['full_name']); ?></h4>
                            <div class="text-muted small">
                                <span class="fw-semibold text-success"><?php echo htmlspecialchars($faculty['designation']); ?></span> &bull; 
                                <span><?php echo htmlspecialchars($faculty['department']); ?></span> &bull; 
                                <code><?php echo htmlspecialchars($faculty['employee_id']); ?></code>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- KPI Metric Cards -->
            <div class="row g-3 mb-4">
                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card border-start border-4 border-warning">
                        <div>
                            <div class="stat-label">Pending Reviews</div>
                            <div class="stat-val text-warning"><?php echo $pending_count; ?></div>
                            <span class="small text-muted">Awaiting your audit</span>
                        </div>
                        <div class="stat-icon-wrapper bg-warning bg-opacity-10 text-warning">
                            <i class="bi bi-hourglass-split"></i>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card border-start border-4 border-success">
                        <div>
                            <div class="stat-label">Verified by You</div>
                            <div class="stat-val text-success"><?php echo $verified_count; ?></div>
                            <span class="small text-muted">Authenticity confirmed</span>
                        </div>
                        <div class="stat-icon-wrapper bg-success bg-opacity-10 text-success">
                            <i class="bi bi-patch-check"></i>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card border-start border-4 border-danger">
                        <div>
                            <div class="stat-label">Rejected Credentials</div>
                            <div class="stat-val text-danger"><?php echo $rejected_count; ?></div>
                            <span class="small text-muted">Remarks provided</span>
                        </div>
                        <div class="stat-icon-wrapper bg-danger bg-opacity-10 text-danger">
                            <i class="bi bi-x-circle"></i>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card border-start border-4 border-primary">
                        <div>
                            <div class="stat-label">Department Students</div>
                            <div class="stat-val text-primary"><?php echo $dept_students; ?></div>
                            <span class="small text-muted"><?php echo htmlspecialchars($faculty_dept); ?></span>
                        </div>
                        <div class="stat-icon-wrapper bg-primary bg-opacity-10 text-primary">
                            <i class="bi bi-mortarboard"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pending Review Queue -->
            <div class="custom-card">
                <div class="custom-card-header">
                    <span><i class="bi bi-hourglass-split text-warning me-2"></i>Pending Verification Queue (<?php echo $pending_certs_res->num_rows; ?>)</span>
                    <a href="certifications.php" class="btn btn-sm btn-outline-primary">View All Records</a>
                </div>
                <div class="table-responsive">
                    <table class="table custom-table">
                        <thead>
                            <tr>
                                <th>Student Details</th>
                                <th>Certificate Name</th>
                                <th>Issuing Authority</th>
                                <th>Issue Date</th>
                                <th>Uploaded File</th>
                                <th class="text-end">Verification Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($pending_certs_res->num_rows > 0): ?>
                                <?php while ($c = $pending_certs_res->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($c['student_name']); ?></div>
                                            <span class="small text-muted"><?php echo htmlspecialchars($c['roll_no']); ?> &bull; <?php echo htmlspecialchars($c['department']); ?></span>
                                        </td>
                                        <td>
                                            <strong class="text-primary"><?php echo htmlspecialchars($c['certificate_name']); ?></strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($c['issuing_organization']); ?></span>
                                        </td>
                                        <td class="small text-muted">
                                            <?php echo date('d M Y', strtotime($c['issue_date'])); ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($c['certificate_file'])): ?>
                                                <a href="<?php echo BASE_URL . 'uploads/' . htmlspecialchars($c['certificate_file']); ?>" target="_blank" class="btn btn-sm btn-outline-secondary py-1 px-2">
                                                    <i class="bi bi-file-earmark-arrow-down"></i> Inspect File
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small">No file</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <a href="verify.php?cert_id=<?php echo $c['id']; ?>" class="btn btn-sm btn-primary">
                                                <i class="bi bi-check-square me-1"></i> Review & Audit
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        <i class="bi bi-check-circle-fill text-success fs-3 d-block mb-1"></i>
                                        All certificate verification requests have been processed!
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>script.js"></script>
</body>
</html>
