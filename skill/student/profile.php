<?php
/*
  File: student/profile.php
  Purpose: View and edit personal student profile information.
  Database Tables: student_profiles, users
  Operations: Updates student bio, CGPA, current semester, and graduation year.
*/

require_once '../database.php';
check_auth(['student']);

$user_id = $_SESSION['user_id'];
$msg = '';
$msg_type = '';

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile_btn'])) {
    $semester        = (int)$_POST['semester'];
    $cgpa            = (float)$_POST['cgpa'];
    $graduation_year = (int)$_POST['graduation_year'];
    $bio             = trim($_POST['bio']);

    $u_stmt = $conn->prepare("UPDATE student_profiles SET semester = ?, cgpa = ?, graduation_year = ?, bio = ? WHERE user_id = ?");
    $u_stmt->bind_param("idisi", $semester, $cgpa, $graduation_year, $bio, $user_id);
    
    if ($u_stmt->execute()) {
        $msg = "Profile updated successfully!";
        $msg_type = "success";
    } else {
        $msg = "Error updating profile: " . $conn->error;
        $msg_type = "danger";
    }
}

// Fetch Student Profile
$p_stmt = $conn->prepare("SELECT sp.*, u.login_id, u.created_at FROM student_profiles sp JOIN users u ON sp.user_id = u.id WHERE sp.user_id = ?");
$p_stmt->bind_param("i", $user_id);
$p_stmt->execute();
$student = $p_stmt->get_result()->fetch_assoc();

$page_title = "My Profile";
include '../header.php';
?>

<div class="app-container">
    <?php include '../sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../navbar.php'; ?>
        
        <main class="page-content">
            <div class="page-header">
                <h3 class="page-title">My Academic Profile</h3>
                <p class="page-subtitle">View your verified institutional enrollment information and update your personal bio and academic standing.</p>
            </div>

            <?php if (!empty($msg)): ?>
                <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show small mb-4" role="alert">
                    <i class="bi bi-info-circle-fill me-1"></i>
                    <div><?php echo $msg; ?></div>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <!-- Left Summary Card -->
                <div class="col-lg-4">
                    <div class="custom-card text-center p-4">
                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold fs-2 mx-auto mb-3 shadow-sm" style="width: 76px; height: 76px;">
                            <?php echo strtoupper(substr($student['full_name'], 0, 1)); ?>
                        </div>
                        <h5 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($student['full_name']); ?></h5>
                        <p class="text-muted small mb-2"><?php echo htmlspecialchars($student['department']); ?></p>
                        
                        <div class="mb-3">
                            <span class="badge bg-light text-dark border">Roll No: <?php echo htmlspecialchars($student['roll_no']); ?></span>
                        </div>
                        
                        <div class="border-top pt-3 text-start small">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Login ID:</span>
                                <code><?php echo htmlspecialchars($student['login_id']); ?></code>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Account Registered:</span>
                                <span><?php echo date('d M Y', strtotime($student['created_at'])); ?></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Recruiter Visibility:</span>
                                <span>
                                    <?php echo $student['is_recruiter_visible'] ? '<span class="badge-status badge-verified"><i class="bi bi-eye"></i> Visible</span>' : '<span class="badge-status badge-secondary-soft"><i class="bi bi-eye-slash"></i> Hidden</span>'; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Edit Form -->
                <div class="col-lg-8">
                    <div class="custom-card">
                        <div class="custom-card-header">
                            <span><i class="bi bi-pencil-square text-primary me-2"></i>Edit Profile Details</span>
                        </div>
                        <div class="custom-card-body">
                            <form action="profile.php" method="POST">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Full Name (Institutional)</label>
                                        <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($student['full_name']); ?>" readonly>
                                        <div class="form-text">Name is set by college administration.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Department (Institutional)</label>
                                        <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($student['department']); ?>" readonly>
                                        <div class="form-text">Department is set during enrollment.</div>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label">Current Semester</label>
                                        <select name="semester" class="form-select" required>
                                            <?php for ($i=1; $i<=8; $i++): ?>
                                                <option value="<?php echo $i; ?>" <?php echo ($student['semester'] == $i) ? 'selected' : ''; ?>>Semester <?php echo $i; ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label">Academic CGPA (0.0 - 10.0)</label>
                                        <input type="number" step="0.01" min="0" max="10" class="form-control" name="cgpa" value="<?php echo htmlspecialchars($student['cgpa']); ?>" required>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label">Graduation Year</label>
                                        <input type="number" min="2020" max="2035" class="form-control" name="graduation_year" value="<?php echo htmlspecialchars($student['graduation_year']); ?>" required>
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label">Professional Summary & Bio</label>
                                        <textarea class="form-control" name="bio" rows="4" placeholder="Highlight your career focus, technical passions, and specializations for recruiters..."><?php echo htmlspecialchars($student['bio'] ?? ''); ?></textarea>
                                        <div class="form-text">This summary is visible to corporate recruiters in search results.</div>
                                    </div>

                                    <div class="col-12 text-end mt-4">
                                        <button type="submit" name="update_profile_btn" class="btn btn-primary px-4 fw-semibold shadow-sm">
                                            <i class="bi bi-check2-circle me-1"></i> Save Profile Changes
                                        </button>
                                    </div>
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
