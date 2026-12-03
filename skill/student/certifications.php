<?php
/*
  File: student/certifications.php
  Purpose: Upload and manage academic and industry certificates for faculty authentication.
  Database Tables: certifications, student_profiles, faculty_profiles
  Operations: Handles file uploads to uploads/ directory, records certificate metadata with default 'Pending' status, and displays audit notes.
*/

require_once '../database.php';
check_auth(['student']);

$user_id = $_SESSION['user_id'];

// Get student profile ID
$p_stmt = $conn->prepare("SELECT id FROM student_profiles WHERE user_id = ?");
$p_stmt->bind_param("i", $user_id);
$p_stmt->execute();
$student_id = $p_stmt->get_result()->fetch_assoc()['id'];

$msg = '';
$msg_type = '';

// Handle Certificate Upload & Creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_cert_btn'])) {
    $certificate_name     = trim($_POST['certificate_name']);
    $issuing_organization = trim($_POST['issuing_organization']);
    $issue_date           = trim($_POST['issue_date']);
    $expiry_date          = !empty($_POST['expiry_date']) ? trim($_POST['expiry_date']) : NULL;
    $certificate_file     = NULL;

    if (empty($certificate_name) || empty($issuing_organization) || empty($issue_date)) {
        $msg = "Please fill in all mandatory fields.";
        $msg_type = "danger";
    } else {
        // Handle File Upload
        if (isset($_FILES['cert_file']) && $_FILES['cert_file']['error'] === UPLOAD_ERR_OK) {
            $file_tmp  = $_FILES['cert_file']['tmp_name'];
            $file_name = $_FILES['cert_file']['name'];
            $file_ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $allowed   = ['pdf', 'png', 'jpg', 'jpeg'];

            if (in_array($file_ext, $allowed)) {
                $new_file_name = "cert_" . $student_id . "_" . time() . "." . $file_ext;
                $upload_dest   = "../uploads/" . $new_file_name;

                if (move_uploaded_file($file_tmp, $upload_dest)) {
                    $certificate_file = $new_file_name;
                } else {
                    $msg = "Failed to save uploaded file. Using metadata only.";
                }
            } else {
                $msg = "Invalid file format. Only PDF, JPG, and PNG are allowed.";
                $msg_type = "danger";
            }
        }

        if ($msg_type !== "danger") {
            $status = 'Pending'; // Default initial state
            $ins = $conn->prepare("INSERT INTO certifications (student_id, certificate_name, issuing_organization, issue_date, expiry_date, certificate_file, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $ins->bind_param("issssss", $student_id, $certificate_name, $issuing_organization, $issue_date, $expiry_date, $certificate_file, $status);
            
            if ($ins->execute()) {
                $msg = "Certificate <strong>" . htmlspecialchars($certificate_name) . "</strong> submitted for faculty verification!";
                $msg_type = "success";
            } else {
                $msg = "Error submitting certificate: " . $conn->error;
                $msg_type = "danger";
            }
        }
    }
}

// Handle Delete Certificate
if (isset($_GET['delete_id'])) {
    $del_id = (int)$_GET['delete_id'];
    
    // Fetch file to unlink if exists
    $f_stmt = $conn->prepare("SELECT certificate_file FROM certifications WHERE id = ? AND student_id = ?");
    $f_stmt->bind_param("ii", $del_id, $student_id);
    $f_stmt->execute();
    $f_res = $f_stmt->get_result()->fetch_assoc();
    if (!empty($f_res['certificate_file'])) {
        @unlink("../uploads/" . $f_res['certificate_file']);
    }

    $del = $conn->prepare("DELETE FROM certifications WHERE id = ? AND student_id = ?");
    $del->bind_param("ii", $del_id, $student_id);
    $del->execute();
    header("Location: certifications.php?msg=Certificate+deleted+successfully");
    exit;
}

if (isset($_GET['msg'])) {
    $msg = $_GET['msg'];
    $msg_type = "success";
}

// Fetch all certificates for this student
$certs = $conn->query("SELECT c.*, fp.full_name as faculty_name 
                       FROM certifications c 
                       LEFT JOIN faculty_profiles fp ON c.verified_by = fp.id 
                       WHERE c.student_id = $student_id 
                       ORDER BY c.created_at DESC");

$page_title = "My Certifications";
include '../header.php';
?>

<div class="app-container">
    <?php include '../sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../navbar.php'; ?>
        
        <main class="page-content">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div class="page-header mb-0">
                    <h3 class="page-title">Certifications & Credentials</h3>
                    <p class="page-subtitle">Upload accredited course certificates and licenses for faculty review to elevate your verified skill standing.</p>
                </div>
                <button type="button" class="btn btn-primary btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#uploadCertModal">
                    <i class="bi bi-cloud-arrow-up me-1"></i> Upload New Certificate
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
                    <span><i class="bi bi-patch-check text-success me-2"></i>My Uploaded Certificates (<?php echo $certs->num_rows; ?>)</span>
                </div>
                <div class="table-responsive">
                    <table class="table custom-table">
                        <thead>
                            <tr>
                                <th>Certificate Title</th>
                                <th>Issuing Authority</th>
                                <th>Issue Date</th>
                                <th>Document File</th>
                                <th>Verification Status</th>
                                <th>Faculty Remarks</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($certs->num_rows > 0): ?>
                                <?php while ($c = $certs->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <strong class="text-dark"><?php echo htmlspecialchars($c['certificate_name']); ?></strong>
                                        </td>
                                        <td>
                                            <span class="text-secondary"><?php echo htmlspecialchars($c['issuing_organization']); ?></span>
                                        </td>
                                        <td>
                                            <span class="small text-muted"><?php echo date('d M Y', strtotime($c['issue_date'])); ?></span>
                                            <?php if (!empty($c['expiry_date'])): ?>
                                                <br><span class="small text-muted" style="font-size: 0.75rem;">Exp: <?php echo date('d M Y', strtotime($c['expiry_date'])); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($c['certificate_file'])): ?>
                                                <a href="../uploads/<?php echo urlencode($c['certificate_file']); ?>" target="_blank" class="btn btn-light btn-sm py-1 px-2 border text-primary">
                                                    <i class="bi bi-file-earmark-pdf me-1"></i> View Document
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small">No file attached</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($c['status'] === 'Verified'): ?>
                                                <span class="badge-status badge-verified">
                                                    <i class="bi bi-patch-check-fill"></i> Verified
                                                </span>
                                            <?php elseif ($c['status'] === 'Rejected'): ?>
                                                <span class="badge-status badge-rejected">
                                                    <i class="bi bi-x-circle-fill"></i> Rejected
                                                </span>
                                            <?php else: ?>
                                                <span class="badge-status badge-pending">
                                                    <i class="bi bi-hourglass-split"></i> Pending Audit
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($c['verification_remarks'])): ?>
                                                <span class="small text-muted fst-italic">"<?php echo htmlspecialchars($c['verification_remarks']); ?>"</span>
                                                <?php if (!empty($c['faculty_name'])): ?>
                                                    <div class="small text-secondary" style="font-size: 0.75rem;">&mdash; <?php echo htmlspecialchars($c['faculty_name']); ?></div>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted small">&mdash;</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <a href="certifications.php?delete_id=<?php echo $c['id']; ?>" class="btn btn-light text-danger btn-sm py-1 px-2 border" onclick="return confirmDelete('Are you sure you want to delete this certificate record?');">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7">
                                        <div class="empty-state py-5">
                                            <div class="empty-state-icon"><i class="bi bi-patch-check"></i></div>
                                            <div class="empty-state-title">No Certificates Uploaded Yet</div>
                                            <p class="empty-state-desc">Upload certificates from Coursera, NPTEL, AWS, Google, or academic workshops for faculty verification.</p>
                                            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#uploadCertModal">
                                                <i class="bi bi-cloud-arrow-up me-1"></i> Upload Your First Certificate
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

<!-- Upload Certificate Modal -->
<div class="modal fade" id="uploadCertModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-cloud-arrow-up text-primary me-2"></i>Upload Course Certificate</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="certifications.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Certificate Title</label>
                        <input type="text" class="form-control" name="certificate_name" placeholder="e.g. AWS Certified Cloud Practitioner, Python for Data Science" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Issuing Organization / Platform</label>
                        <input type="text" class="form-control" name="issuing_organization" placeholder="e.g. Amazon Web Services, Coursera, NPTEL, Udemy, Cisco" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Issue Date</label>
                            <input type="date" class="form-control" name="issue_date" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Expiry Date (Optional)</label>
                            <input type="date" class="form-control" name="expiry_date">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Certificate File (PDF, PNG, JPG)</label>
                        <input type="file" class="form-control" name="cert_file" accept=".pdf,.png,.jpg,.jpeg">
                        <div class="form-text">Upload a scanned copy or PDF verification badge for faculty validation.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_cert_btn" class="btn btn-primary">
                        <i class="bi bi-upload me-1"></i> Submit for Verification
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
