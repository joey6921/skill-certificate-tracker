<?php
/*
  File: faculty/verify.php
  Purpose: Certificate verification and audit action handler for faculty evaluators.
  Database Tables: certifications, student_profiles, faculty_profiles, student_skills, skills
  Operations: Approves certificate (setting status to 'Verified') or rejects certificate with required audit explanation.
*/

require_once '../database.php';
check_auth(['faculty']);

$user_id = $_SESSION['user_id'];

// Fetch Faculty Profile ID
$f_stmt = $conn->prepare("SELECT id, full_name FROM faculty_profiles WHERE user_id = ?");
$f_stmt->bind_param("i", $user_id);
$f_stmt->execute();
$faculty = $f_stmt->get_result()->fetch_assoc();
$faculty_id = $faculty['id'];

$cert_id = (int)($_GET['cert_id'] ?? 0);
if ($cert_id <= 0) {
    header("Location: certifications.php");
    exit;
}

$msg = '';
$msg_type = '';

// Handle Verification Action (Verify or Reject)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action_verify'])) {
        $upd = $conn->prepare("UPDATE certifications SET status = 'Verified', rejection_reason = NULL, verified_by = ?, verified_at = NOW() WHERE id = ?");
        $upd->bind_param("ii", $faculty_id, $cert_id);
        if ($upd->execute()) {
            // Also automatically verify student's matching skills if applicable
            $cert_info = $conn->query("SELECT student_id, certificate_name FROM certifications WHERE id = $cert_id")->fetch_assoc();
            if ($cert_info) {
                $st_id = $cert_info['student_id'];
                $c_name = $cert_info['certificate_name'];
                
                // If certificate mentions any student's skill (e.g. Python, SQL, AWS, Web, Linux)
                $skills_res = $conn->query("SELECT ss.id, s.skill_name FROM student_skills ss JOIN skills s ON ss.skill_id = s.id WHERE ss.student_id = $st_id");
                while ($sk = $skills_res->fetch_assoc()) {
                    if (stripos($c_name, $sk['skill_name']) !== false) {
                        $sk_id = $sk['id'];
                        $conn->query("UPDATE student_skills SET is_verified = 1, verified_by = $faculty_id, verified_at = NOW() WHERE id = $sk_id");
                    }
                }
            }

            header("Location: certifications.php?status=Verified&msg=Certificate+verified+successfully");
            exit;
        }
    } elseif (isset($_POST['action_reject'])) {
        $reason = trim($_POST['rejection_reason'] ?? '');
        if (empty($reason)) {
            $msg = "A rejection reason is mandatory when rejecting a student certificate.";
            $msg_type = "danger";
        } else {
            $upd = $conn->prepare("UPDATE certifications SET status = 'Rejected', rejection_reason = ?, verified_by = ?, verified_at = NOW() WHERE id = ?");
            $upd->bind_param("sii", $reason, $faculty_id, $cert_id);
            if ($upd->execute()) {
                header("Location: certifications.php?status=Rejected&msg=Certificate+marked+as+rejected");
                exit;
            }
        }
    }
}

// Fetch Certificate & Student Data
$stmt = $conn->prepare("SELECT c.*, sp.full_name as student_name, sp.roll_no, sp.department, sp.semester, sp.cgpa 
                       FROM certifications c 
                       JOIN student_profiles sp ON c.student_id = sp.id 
                       WHERE c.id = ?");
$stmt->bind_param("i", $cert_id);
$stmt->execute();
$cert = $stmt->get_result()->fetch_assoc();

if (!$cert) {
    die("Certificate record not found.");
}

$page_title = "Audit Certificate: " . htmlspecialchars($cert['certificate_name']);
include '../header.php';
?>

<div class="app-container">
    <?php include '../sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../navbar.php'; ?>
        
        <main class="page-content">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h3 class="fw-bold text-dark mb-1">Audit Student Certificate</h3>
                    <p class="text-muted small mb-0">Review supporting evidence and determine certification authenticity.</p>
                </div>
                <a href="certifications.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Back to Queue
                </a>
            </div>

            <?php if (!empty($msg)): ?>
                <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show small" role="alert">
                    <?php echo $msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <!-- Certificate Details & Document Card -->
                <div class="col-lg-7">
                    <div class="custom-card h-100">
                        <div class="custom-card-header">
                            <span><i class="bi bi-file-earmark-text text-primary me-2"></i>Credential Submission Details</span>
                            <span class="badge <?php echo ($cert['status'] === 'Verified') ? 'bg-success' : (($cert['status'] === 'Pending') ? 'bg-warning text-dark' : 'bg-danger'); ?>">
                                Current Status: <?php echo $cert['status']; ?>
                            </span>
                        </div>
                        <div class="custom-card-body">
                            <h4 class="fw-bold text-dark mb-2"><?php echo htmlspecialchars($cert['certificate_name']); ?></h4>
                            <p class="text-muted mb-4">
                                Issuing Organization / Authority: <strong class="text-dark"><?php echo htmlspecialchars($cert['issuing_organization']); ?></strong>
                            </p>

                            <div class="row g-3 bg-light p-3 rounded-3 border mb-4 small">
                                <div class="col-6">
                                    <span class="text-muted d-block">Issue Date:</span>
                                    <strong class="text-dark"><?php echo date('d F Y', strtotime($cert['issue_date'])); ?></strong>
                                </div>
                                <div class="col-6">
                                    <span class="text-muted d-block">Expiry Date:</span>
                                    <strong class="text-dark">
                                        <?php echo !empty($cert['expiry_date']) ? date('d F Y', strtotime($cert['expiry_date'])) : 'Lifetime Validity'; ?>
                                    </strong>
                                </div>
                                <div class="col-12">
                                    <span class="text-muted d-block">Submitted by Student On:</span>
                                    <span><?php echo date('d M Y, h:i A', strtotime($cert['created_at'])); ?></span>
                                </div>
                            </div>

                            <!-- Document Attachment Preview -->
                            <div class="border rounded-3 p-4 text-center bg-white">
                                <h6 class="fw-bold text-secondary mb-3">Supporting Certificate Document</h6>
                                <?php if (!empty($cert['certificate_file'])): ?>
                                    <div class="mb-3">
                                        <i class="bi bi-file-earmark-pdf text-danger" style="font-size: 3rem;"></i>
                                        <div class="small fw-semibold mt-1"><?php echo htmlspecialchars($cert['certificate_file']); ?></div>
                                    </div>
                                    <a href="<?php echo BASE_URL . 'uploads/' . htmlspecialchars($cert['certificate_file']); ?>" target="_blank" class="btn btn-outline-primary btn-sm px-4">
                                        <i class="bi bi-box-arrow-up-right me-1"></i> Open & Inspect Uploaded File
                                    </a>
                                <?php else: ?>
                                    <p class="text-muted small mb-0">No digital certificate file attached.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Student Info & Faculty Decision Card -->
                <div class="col-lg-5">
                    <!-- Student Info Card -->
                    <div class="custom-card mb-4">
                        <div class="custom-card-header">
                            <span><i class="bi bi-person-circle text-success me-2"></i>Student Information</span>
                        </div>
                        <div class="custom-card-body small">
                            <h5 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($cert['student_name']); ?></h5>
                            <div class="text-primary fw-semibold mb-2"><?php echo htmlspecialchars($cert['roll_no']); ?></div>
                            <div class="text-muted mb-1">Department: <strong><?php echo htmlspecialchars($cert['department']); ?></strong></div>
                            <div class="text-muted mb-1">Semester: <strong><?php echo $cert['semester']; ?></strong> &bull; CGPA: <strong><?php echo number_format($cert['cgpa'], 2); ?></strong></div>
                        </div>
                    </div>

                    <!-- Faculty Action Form -->
                    <div class="custom-card">
                        <div class="custom-card-header">
                            <span><i class="bi bi-shield-check text-primary me-2"></i>Evaluator Decision</span>
                        </div>
                        <div class="custom-card-body p-4">
                            <form action="verify.php?cert_id=<?php echo $cert_id; ?>" method="POST">
                                <div class="mb-4">
                                    <label class="form-label small fw-semibold text-dark">Rejection Reason / Auditor Remarks</label>
                                    <textarea name="rejection_reason" class="form-control small" rows="3" placeholder="If rejecting, state the specific reason (e.g. Unaccredited organization, illegible document)..."><?php echo htmlspecialchars($cert['rejection_reason'] ?? ''); ?></textarea>
                                    <div class="form-text small text-muted">Required only if you click "Reject Certificate".</div>
                                </div>

                                <div class="d-grid gap-2">
                                    <button type="submit" name="action_verify" class="btn btn-success py-2 fw-semibold shadow-sm" onclick="return confirm('Confirm certificate verification and authenticity approval?');">
                                        <i class="bi bi-check-circle-fill me-1"></i> Verify & Approve Certificate
                                    </button>

                                    <button type="submit" name="action_reject" class="btn btn-outline-danger py-2 fw-semibold" onclick="return confirm('Are you sure you want to reject this certificate submission?');">
                                        <i class="bi bi-x-circle-fill me-1"></i> Reject Certificate
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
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
