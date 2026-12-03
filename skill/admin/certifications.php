<?php
/*
  File: admin/certifications.php
  Purpose: Institution-wide monitoring of all student uploaded certificates.
  Database Tables: certifications, student_profiles, faculty_profiles
  Operations: Displays certificate verification statuses, issuing authorities, and faculty audit trails.
*/

require_once '../database.php';
check_auth(['admin']);

$status_filter = $_GET['status'] ?? '';
$where_sql = "";
if (!empty($status_filter)) {
    $where_sql = " WHERE c.status = '" . $conn->real_escape_string($status_filter) . "' ";
}

$query = "SELECT c.*, sp.full_name as student_name, sp.roll_no, sp.department, fp.full_name as faculty_name 
          FROM certifications c 
          JOIN student_profiles sp ON c.student_id = sp.id 
          LEFT JOIN faculty_profiles fp ON c.verified_by = fp.id 
          $where_sql 
          ORDER BY c.created_at DESC";
$certs_list = $conn->query($query);

$page_title = "Certifications Overview";
include '../header.php';
?>

<div class="app-container">
    <?php include '../sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../navbar.php'; ?>
        
        <main class="page-content">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h3 class="fw-bold text-dark mb-1">Institutional Certifications Oversight</h3>
                    <p class="text-muted small mb-0">Review all student credentials, verification outcomes, and faculty review notes.</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="certifications.php" class="btn btn-sm <?php echo empty($status_filter) ? 'btn-primary' : 'btn-outline-secondary'; ?>">All</a>
                    <a href="certifications.php?status=Pending" class="btn btn-sm <?php echo ($status_filter === 'Pending') ? 'btn-warning text-dark' : 'btn-outline-warning text-dark'; ?>">Pending</a>
                    <a href="certifications.php?status=Verified" class="btn btn-sm <?php echo ($status_filter === 'Verified') ? 'btn-success' : 'btn-outline-success'; ?>">Verified</a>
                    <a href="certifications.php?status=Rejected" class="btn btn-sm <?php echo ($status_filter === 'Rejected') ? 'btn-danger' : 'btn-outline-danger'; ?>">Rejected</a>
                </div>
            </div>

            <div class="custom-card">
                <div class="custom-card-header">
                    <span><i class="bi bi-patch-check text-primary me-2"></i>All Student Certificates (<?php echo $certs_list->num_rows; ?>)</span>
                </div>
                <div class="table-responsive">
                    <table class="table custom-table">
                        <thead>
                            <tr>
                                <th>Student Details</th>
                                <th>Certificate Name</th>
                                <th>Issuing Organization</th>
                                <th>Issue Date</th>
                                <th>Status</th>
                                <th>Faculty Auditor</th>
                                <th>Document</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($certs_list->num_rows > 0): ?>
                                <?php while ($c = $certs_list->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($c['student_name']); ?></div>
                                            <span class="small text-muted"><?php echo htmlspecialchars($c['roll_no']); ?> &bull; <?php echo htmlspecialchars($c['department']); ?></span>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark"><?php echo htmlspecialchars($c['certificate_name']); ?></div>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($c['issuing_organization']); ?></span>
                                        </td>
                                        <td class="small text-muted">
                                            <?php echo date('d M Y', strtotime($c['issue_date'])); ?>
                                        </td>
                                        <td>
                                            <?php if ($c['status'] === 'Verified'): ?>
                                                <span class="badge-status badge-verified"><i class="bi bi-check-circle-fill me-1"></i>Verified</span>
                                            <?php elseif ($c['status'] === 'Pending'): ?>
                                                <span class="badge-status badge-pending"><i class="bi bi-hourglass-split me-1"></i>Pending</span>
                                            <?php else: ?>
                                                <span class="badge-status badge-rejected" title="<?php echo htmlspecialchars($c['rejection_reason'] ?? ''); ?>">
                                                    <i class="bi bi-x-circle-fill me-1"></i>Rejected
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small">
                                            <?php if (!empty($c['faculty_name'])): ?>
                                                <div class="text-dark fw-medium"><?php echo htmlspecialchars($c['faculty_name']); ?></div>
                                                <span class="text-muted small"><?php echo date('d M Y', strtotime($c['verified_at'])); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted italic">Awaiting evaluation</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($c['certificate_file'])): ?>
                                                <a href="<?php echo BASE_URL . 'uploads/' . htmlspecialchars($c['certificate_file']); ?>" target="_blank" class="btn btn-sm btn-outline-primary py-1 px-2">
                                                    <i class="bi bi-file-earmark-arrow-down"></i> View File
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small">No file</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">No certificates found.</td>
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
