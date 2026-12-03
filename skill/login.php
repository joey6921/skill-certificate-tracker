<?php
/*
  File: login.php
  Purpose: Unified Authentication Portal for all four user roles (Student, Faculty, Company, Admin).
  Database Tables: users, student_profiles, faculty_profiles, companies
  Operations: Validates credentials, checks password hash, initializes PHP session, and redirects to the appropriate role dashboard.
*/

require_once 'database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If user is already logged in, redirect them directly to their role dashboard
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    header("Location: " . BASE_URL . $_SESSION['role'] . "/dashboard.php");
    exit;
}

$error = $_GET['error'] ?? '';
$warning = $_GET['warning'] ?? '';
$success = $_GET['success'] ?? '';

// Handle Login Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_btn'])) {
    $login_id = trim($_POST['login_id'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($login_id) || empty($password)) {
        $error = "Please enter both Login ID and Password.";
    } else {
        // Step 1: Query users table by login_id using prepared statement
        $sql = "SELECT id, login_id, password_hash, role, status, must_change_password FROM users WHERE login_id = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $login_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {
            // Step 2: Verify account status
            if ($user['status'] !== 'active') {
                $error = "Your account has been deactivated. Please contact the Administrator.";
            } 
            // Step 3: Verify hashed password
            elseif (password_verify($password, $user['password_hash'])) {
                // Determine user full name depending on role
                $user_name = "User";
                $role = $user['role'];
                $user_id = $user['id'];

                if ($role === 'student') {
                    $p_sql = "SELECT id, full_name FROM student_profiles WHERE user_id = ?";
                    $p_stmt = $conn->prepare($p_sql);
                    $p_stmt->bind_param("i", $user_id);
                    $p_stmt->execute();
                    $profile = $p_stmt->get_result()->fetch_assoc();
                    $user_name = $profile['full_name'] ?? 'Student';
                    $_SESSION['student_profile_id'] = $profile['id'] ?? null;
                } elseif ($role === 'faculty') {
                    $p_sql = "SELECT id, full_name FROM faculty_profiles WHERE user_id = ?";
                    $p_stmt = $conn->prepare($p_sql);
                    $p_stmt->bind_param("i", $user_id);
                    $p_stmt->execute();
                    $profile = $p_stmt->get_result()->fetch_assoc();
                    $user_name = $profile['full_name'] ?? 'Faculty Member';
                    $_SESSION['faculty_profile_id'] = $profile['id'] ?? null;
                } elseif ($role === 'company') {
                    $p_sql = "SELECT id, company_name FROM companies WHERE user_id = ?";
                    $p_stmt = $conn->prepare($p_sql);
                    $p_stmt->bind_param("i", $user_id);
                    $p_stmt->execute();
                    $profile = $p_stmt->get_result()->fetch_assoc();
                    $user_name = $profile['company_name'] ?? 'Recruiter';
                    $_SESSION['company_id'] = $profile['id'] ?? null;
                } elseif ($role === 'admin') {
                    $user_name = "System Administrator";
                }

                // Step 4: Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['login_id'] = $user['login_id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['user_name'] = $user_name;
                $_SESSION['must_change_password'] = (int)$user['must_change_password'];

                // Step 5: Check if user must change their temporary password
                if ($user['must_change_password'] == 1 && $role === 'student') {
                    header("Location: " . BASE_URL . "student/change-password.php?warning=" . urlencode("First time login: Please set a new personal password."));
                    exit;
                }

                // Step 6: Redirect to the corresponding dashboard
                header("Location: " . BASE_URL . $role . "/dashboard.php");
                exit;
            } else {
                $error = "Invalid Login ID or Password. Please try again.";
            }
        } else {
            $error = "User not found with this Login ID.";
        }
    }
}

$page_title = "Login";
include 'header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">
        
        <!-- Brand Header -->
        <div class="text-center mb-4">
            <a href="index.php" class="text-decoration-none d-inline-block">
                <div class="brand-icon-wrapper mx-auto mb-2" style="width: 48px; height: 48px; font-size: 1.5rem;">
                    <i class="bi bi-mortarboard-fill"></i>
                </div>
                <h4 class="fw-bold text-dark mb-0">Skill Certificate <span class="text-primary">Tracker</span></h4>
                <p class="text-muted small">Academic Skill & Certification Portal</p>
            </a>
        </div>

        <div class="mb-4 text-center">
            <h5 class="fw-bold text-dark mb-1">Unified Sign In</h5>
            <p class="text-muted small mb-0">Enter your assigned ID and password to access your role portal</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show small mb-3" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                <div><?php echo htmlspecialchars($error); ?></div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($warning)): ?>
            <div class="alert alert-warning alert-dismissible fade show small mb-3" role="alert">
                <i class="bi bi-info-circle-fill me-1"></i>
                <div><?php echo htmlspecialchars($warning); ?></div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success alert-dismissible fade show small mb-3" role="alert">
                <i class="bi bi-check-circle-fill me-1"></i>
                <div><?php echo htmlspecialchars($success); ?></div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST" autocomplete="off">
            <div class="mb-3">
                <label for="login_id" class="form-label">Login ID</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input type="text" class="form-control" id="login_id" name="login_id" placeholder="e.g. STU001, FAC001, COMP001, ADMIN001" required value="<?php echo htmlspecialchars($_POST['login_id'] ?? ''); ?>">
                </div>
                <div class="form-text">Role is recognized automatically from your ID.</div>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Enter password" required>
                </div>
            </div>

            <button type="submit" name="login_btn" class="btn btn-primary w-100 py-2 fw-semibold shadow-sm mb-3">
                <i class="bi bi-box-arrow-in-right me-1"></i> Sign In to Portal
            </button>
        </form>

        <div class="text-center mb-3">
            <a href="index.php" class="text-decoration-none small text-muted">
                <i class="bi bi-arrow-left me-1"></i> Back to Homepage
            </a>
        </div>

        <!-- Quick Demo Credentials Box -->
        <div class="p-3 bg-light rounded-3 border">
            <div class="d-flex align-items-center gap-1 mb-2">
                <i class="bi bi-lightbulb-fill text-warning"></i>
                <span class="fw-semibold small text-secondary">Quick Test Credentials:</span>
            </div>
            <div class="row g-2 text-center small">
                <div class="col-6">
                    <div class="p-1 bg-white rounded border">
                        <strong class="d-block text-danger">Admin</strong>
                        <code>ADMIN001</code> / <span class="text-muted">admin123</span>
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-1 bg-white rounded border">
                        <strong class="d-block text-success">Faculty</strong>
                        <code>FAC001</code> / <span class="text-muted">faculty123</span>
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-1 bg-white rounded border">
                        <strong class="d-block text-warning">Company</strong>
                        <code>COMP001</code> / <span class="text-muted">company123</span>
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-1 bg-white rounded border">
                        <strong class="d-block text-primary">Student</strong>
                        <code>STU001</code> / <span class="text-muted">student123</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="text-center mt-3">
            <a href="setup.php" class="text-muted small text-decoration-none">
                <i class="bi bi-database-gear me-1"></i> One-Click Database Setup & Reset
            </a>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>script.js"></script>
</body>
</html>
