<?php
/*
  File: student/change-password.php
  Purpose: Allows students to change their temporary or existing account passwords.
  Database Tables: users
  Operations: Validates old password with password_verify(), updates password_hash, and clears must_change_password flag.
*/

require_once '../database.php';
check_auth(['student']);

$user_id = $_SESSION['user_id'];
$msg = '';
$msg_type = '';

$warning = $_GET['warning'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_pwd_btn'])) {
    $current_password = trim($_POST['current_password'] ?? '');
    $new_password     = trim($_POST['new_password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $msg = "All password fields are required.";
        $msg_type = "danger";
    } elseif ($new_password !== $confirm_password) {
        $msg = "New password and Confirm password do not match.";
        $msg_type = "danger";
    } elseif (strlen($new_password) < 6) {
        $msg = "New password must be at least 6 characters long.";
        $msg_type = "danger";
    } else {
        // Fetch current password hash
        $stmt = $conn->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($current_password, $user['password_hash'])) {
            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $must_change = 0; // Clear temporary password flag

            $upd = $conn->prepare("UPDATE users SET password_hash = ?, must_change_password = ? WHERE id = ?");
            $upd->bind_param("sii", $new_hash, $must_change, $user_id);
            
            if ($upd->execute()) {
                $_SESSION['must_change_password'] = 0;
                $msg = "Your password has been updated successfully! You can now access all student portal features.";
                $msg_type = "success";
            } else {
                $msg = "Database error: " . $conn->error;
                $msg_type = "danger";
            }
        } else {
            $msg = "Current password is incorrect.";
            $msg_type = "danger";
        }
    }
}

$page_title = "Change Password";
include '../header.php';
?>

<div class="app-container">
    <?php include '../sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../navbar.php'; ?>
        
        <main class="page-content">
            <div class="mb-4">
                <h3 class="fw-bold text-dark mb-1">Account Security & Password</h3>
                <p class="text-muted small mb-0">Update your access key to ensure your student profile and credentials remain protected.</p>
            </div>

            <?php if (!empty($warning)): ?>
                <div class="alert alert-warning alert-dismissible fade show small" role="alert">
                    <i class="bi bi-shield-exclamation me-1"></i> <?php echo htmlspecialchars($warning); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($msg)): ?>
                <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show small" role="alert">
                    <?php echo $msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="custom-card">
                        <div class="custom-card-header">
                            <span><i class="bi bi-shield-lock text-primary me-2"></i>Change Password Form</span>
                        </div>
                        <div class="custom-card-body p-4">
                            <form action="change-password.php" method="POST">
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Current / Temporary Password <span class="text-danger">*</span></label>
                                    <input type="password" name="current_password" class="form-control" placeholder="Enter existing password" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">New Password <span class="text-danger">*</span></label>
                                    <input type="password" name="new_password" class="form-control" placeholder="Enter new password (min. 6 chars)" required>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label small fw-semibold">Confirm New Password <span class="text-danger">*</span></label>
                                    <input type="password" name="confirm_password" class="form-control" placeholder="Re-enter new password" required>
                                </div>

                                <button type="submit" name="change_pwd_btn" class="btn btn-primary w-100 py-2 fw-semibold shadow-sm">
                                    <i class="bi bi-key me-1"></i> Update Password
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
