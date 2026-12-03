<?php
/*
  File: student/visibility.php
  Purpose: Manage recruiter discovery preferences.
  Database Tables: student_profiles
  Operations: Toggles the is_recruiter_visible flag (1 = visible in recruiter skill searches, 0 = hidden).
*/

require_once '../database.php';
check_auth(['student']);

$user_id = $_SESSION['user_id'];
$msg = '';
$msg_type = '';

// Handle Toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_visibility_btn'])) {
    $is_visible = isset($_POST['is_recruiter_visible']) ? 1 : 0;
    
    $upd = $conn->prepare("UPDATE student_profiles SET is_recruiter_visible = ? WHERE user_id = ?");
    $upd->bind_param("ii", $is_visible, $user_id);
    if ($upd->execute()) {
        $msg = "Recruiter visibility preference updated successfully!";
        $msg_type = "success";
    }
}

// Fetch current setting
$p_stmt = $conn->prepare("SELECT is_recruiter_visible, full_name, roll_no FROM student_profiles WHERE user_id = ?");
$p_stmt->bind_param("i", $user_id);
$p_stmt->execute();
$student = $p_stmt->get_result()->fetch_assoc();
$current_visibility = (int)$student['is_recruiter_visible'];

$page_title = "Recruiter Visibility Settings";
include '../header.php';
?>

<div class="app-container">
    <?php include '../sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../navbar.php'; ?>
        
        <main class="page-content">
            <div class="mb-4">
                <h3 class="fw-bold text-dark mb-1">Recruiter Profile Visibility</h3>
                <p class="text-muted small mb-0">Control whether corporate recruiters and companies can discover and shortlist your talent profile.</p>
            </div>

            <?php if (!empty($msg)): ?>
                <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show small" role="alert">
                    <?php echo $msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="custom-card">
                        <div class="custom-card-header">
                            <span><i class="bi bi-eye text-primary me-2"></i>Campus Placement Visibility Status</span>
                        </div>
                        <div class="custom-card-body p-4">
                            <form action="visibility.php" method="POST">
                                <div class="p-4 rounded-3 mb-4 <?php echo $current_visibility ? 'bg-success-subtle text-success border border-success' : 'bg-light text-secondary border'; ?>">
                                    <div class="form-check form-switch fs-5 mb-2">
                                        <input class="form-check-input" type="checkbox" name="is_recruiter_visible" value="1" id="visSwitch" <?php echo $current_visibility ? 'checked' : ''; ?>>
                                        <label class="form-check-label fw-bold" for="visSwitch">
                                            Available for Corporate Recruiters
                                        </label>
                                    </div>
                                    <p class="small mb-0 ms-5 text-dark">
                                        <?php if ($current_visibility): ?>
                                            <i class="bi bi-check-circle-fill text-success me-1"></i> Your profile is currently <strong>VISIBLE</strong> to registered companies (TCS, Infosys, Cognizant, etc.) during skill searches.
                                        <?php else: ?>
                                            <i class="bi bi-eye-slash-fill text-danger me-1"></i> Your profile is currently <strong>HIDDEN</strong> from company skill searches and cannot be shortlisted.
                                        <?php endif; ?>
                                    </p>
                                </div>

                                <div class="bg-light p-3 rounded-3 border mb-4 small text-secondary">
                                    <h6 class="fw-bold text-dark mb-2"><i class="bi bi-info-circle text-primary me-1"></i>What happens when visibility is enabled?</h6>
                                    <ul class="mb-0 ps-3">
                                        <li>Verified hiring companies can match your profile by searching specific skills (e.g. Python, SQL).</li>
                                        <li>Companies can inspect your projects, verified certificates, and Skill Score.</li>
                                        <li>Recruiters can add you to their official Shortlist for campus interviews.</li>
                                    </ul>
                                </div>

                                <button type="submit" name="save_visibility_btn" class="btn btn-primary px-4 fw-semibold shadow-sm">
                                    <i class="bi bi-check2-circle me-1"></i> Save Visibility Preference
                                </button>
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
