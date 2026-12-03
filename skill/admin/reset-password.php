<?php
/*
  File: admin/reset-password.php
  Purpose: Administrative password reset utility for any user role.
  Database Tables: users, student_profiles, faculty_profiles, companies
  Operations: Sets a new temporary hashed password and activates the must_change_password flag.
*/

require_once '../database.php';
check_auth(['admin']);

$msg = '';
$msg_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_pwd_btn'])) {
    $login_id = trim($_POST['login_id'] ?? '');
    $temp_password = trim($_POST['temp_password'] ?? '');

    if (empty($login_id) || empty($temp_password)) {
        $msg = "Please enter both Login ID and temporary password.";
        $msg_type = "danger";
    } else {
        $check_stmt = $conn->prepare("SELECT id, role FROM users WHERE login_id = ?");
        $check_stmt->bind_param("s", $login_id);
        $check_stmt->execute();
        $res = $check_stmt->get_result();

        if ($user = $res->fetch_assoc()) {
            $hashed = password_hash($temp_password, PASSWORD_DEFAULT);
            $must_change = 1;
            $user_id = $user['id'];

            $update_stmt = $conn->prepare("UPDATE users SET password_hash = ?, must_change_password = ? WHERE id = ?");
            $update_stmt->bind_param("sii", $hashed, $must_change, $user_id);
            
            if ($update_stmt->execute()) {
                $msg = "Password for user <strong>" . htmlspecialchars($login_id) . "</strong> has been reset successfully! New temporary password: <code>$temp_password</code>. The user will be required to change it on their next login.";
                $msg_type = "success";
            } else {
                $msg = "Error updating password: " . $conn->error;
                $msg_type = "danger";
            }
        } else {
            $msg = "User with Login ID '$login_id' not found.";
            $msg_type = "danger";
        }
    }
}

// Fetch list of active users for quick selection
$all_users = $conn->query("SELECT u.login_id, u.role, 
                          COALESCE(sp.full_name, fp.full_name, c.company_name, 'Admin') as display_name 
                          FROM users u 
                          LEFT JOIN student_profiles sp ON u.id = sp.user_id 
                          LEFT JOIN faculty_profiles fp ON u.id = fp.user_id 
                          LEFT JOIN companies c ON u.id = c.user_id 
                          ORDER BY u.role, u.login_id");

$page_title = "Reset User Password";
include '../header.php';
?>

<div class="app-container">
    <?php include '../sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../navbar.php'; ?>
        
        <main class="page-content">
            <div class="mb-4">
                <h3 class="fw-bold text-dark mb-1">Reset User Passwords</h3>
                <p class="text-muted small mb-0">Generate temporary credentials for students, faculty, or recruiters who have forgotten their access keys.</p>
            </div>

            <?php if (!empty($msg)): ?>
                <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show small" role="alert">
                    <?php echo $msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="custom-card">
                        <div class="custom-card-header">
                            <span><i class="bi bi-shield-lock text-primary me-2"></i>Reset Credentials Form</span>
                        </div>
                        <div class="custom-card-body">
                            <form action="reset-password.php" method="POST">
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Target User Login ID <span class="text-danger">*</span></label>
                                    <input type="text" name="login_id" id="target_login_id" class="form-control" placeholder="e.g. STU001, FAC001, COMP001" required>
                                    <div class="form-text small">Type the exact Login ID or pick from the user directory on the right.</div>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label small fw-semibold">New Temporary Password <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="text" name="temp_password" id="temp_password_field" class="form-control font-monospace" value="tempPass<?php echo rand(100, 999); ?>" required>
                                        <button class="btn btn-outline-secondary" type="button" onclick="generateNewPass()"><i class="bi bi-arrow-clockwise"></i> Generate</button>
                                    </div>
                                    <div class="form-text small">User will be forced to change this password immediately upon authentication.</div>
                                </div>

                                <button type="submit" name="reset_pwd_btn" class="btn btn-danger w-100 py-2 fw-semibold shadow-sm">
                                    <i class="bi bi-key-fill me-1"></i> Apply Password Reset
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="custom-card">
                        <div class="custom-card-header">
                            <span><i class="bi bi-people text-secondary me-2"></i>Quick User Selection Directory</span>
                        </div>
                        <div class="custom-card-body p-0" style="max-height: 400px; overflow-y: auto;">
                            <div class="list-group list-group-flush small">
                                <?php while ($u = $all_users->fetch_assoc()): ?>
                                    <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" onclick="document.getElementById('target_login_id').value = '<?php echo $u['login_id']; ?>';">
                                        <div>
                                            <strong><?php echo htmlspecialchars($u['display_name']); ?></strong>
                                            <div class="text-muted"><?php echo htmlspecialchars($u['login_id']); ?></div>
                                        </div>
                                        <span class="badge bg-secondary text-uppercase"><?php echo $u['role']; ?></span>
                                    </button>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </main>
        
        <?php include '../footer.php'; ?>
    </div>
</div>

<script>
function generateNewPass() {
    const chars = "abcdefghjkmnpqrstuvwxyz23456789";
    let pass = "temp";
    for(let i=0; i<4; i++) {
        pass += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    document.getElementById('temp_password_field').value = pass;
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>script.js"></script>
</body>
</html>
