<?php
/*
  File: company/profile.php
  Purpose: View and update corporate recruiter organization details.
  Database Tables: companies, users
  Operations: Updates company profile metadata, contact point of contact, and industry sector.
*/

require_once '../database.php';
check_auth(['company']);

$user_id = $_SESSION['user_id'];
$msg = '';
$msg_type = '';

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_company_btn'])) {
    $company_name   = trim($_POST['company_name']);
    $industry       = trim($_POST['industry']);
    $website        = trim($_POST['website']);
    $contact_person = trim($_POST['contact_person']);
    $contact_email  = trim($_POST['contact_email']);

    if (empty($company_name) || empty($industry)) {
        $msg = "Company name and industry are required.";
        $msg_type = "danger";
    } else {
        $u_stmt = $conn->prepare("UPDATE companies SET company_name = ?, industry = ?, website = ?, contact_person = ?, contact_email = ? WHERE user_id = ?");
        $u_stmt->bind_param("sssssi", $company_name, $industry, $website, $contact_person, $contact_email, $user_id);
        if ($u_stmt->execute()) {
            $_SESSION['user_name'] = $company_name;
            $msg = "Company profile updated successfully!";
            $msg_type = "success";
        } else {
            $msg = "Error updating company profile: " . $conn->error;
            $msg_type = "danger";
        }
    }
}

// Fetch Company Profile
$c_stmt = $conn->prepare("SELECT c.*, u.login_id, u.created_at FROM companies c JOIN users u ON c.user_id = u.id WHERE c.user_id = ?");
$c_stmt->bind_param("i", $user_id);
$c_stmt->execute();
$company = $c_stmt->get_result()->fetch_assoc();

$page_title = "Company Profile";
include '../header.php';
?>

<div class="app-container">
    <?php include '../sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../navbar.php'; ?>
        
        <main class="page-content">
            <div class="mb-4">
                <h3 class="fw-bold text-dark mb-1">Company Profile</h3>
                <p class="text-muted small mb-0">Manage your corporate recruiting entity profile and official campus placement contact details.</p>
            </div>

            <?php if (!empty($msg)): ?>
                <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show small" role="alert">
                    <?php echo $msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="custom-card text-center p-4">
                        <div class="rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center fw-bold fs-2 mx-auto mb-3 shadow-sm" style="width: 80px; height: 80px;">
                            <i class="bi bi-buildings"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($company['company_name']); ?></h5>
                        <p class="text-muted small mb-2"><?php echo htmlspecialchars($company['industry']); ?></p>
                        
                        <div class="border-top pt-3 text-start small">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Login ID:</span>
                                <code><?php echo htmlspecialchars($company['login_id']); ?></code>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Registered On:</span>
                                <span><?php echo date('d M Y', strtotime($company['created_at'])); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="custom-card">
                        <div class="custom-card-header">
                            <span><i class="bi bi-pencil-square text-warning me-2"></i>Edit Company Details</span>
                        </div>
                        <div class="custom-card-body">
                            <form action="profile.php" method="POST">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Company / Organization Name <span class="text-danger">*</span></label>
                                        <input type="text" name="company_name" class="form-control" value="<?php echo htmlspecialchars($company['company_name']); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Industry Sector <span class="text-danger">*</span></label>
                                        <input type="text" name="industry" class="form-control" value="<?php echo htmlspecialchars($company['industry']); ?>" required>
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">Website URL</label>
                                        <input type="url" name="website" class="form-control" value="<?php echo htmlspecialchars($company['website'] ?? ''); ?>" placeholder="https://www.company.com">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">HR / Contact Person Name</label>
                                        <input type="text" name="contact_person" class="form-control" value="<?php echo htmlspecialchars($company['contact_person'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Official Contact Email</label>
                                        <input type="email" name="contact_email" class="form-control" value="<?php echo htmlspecialchars($company['contact_email'] ?? ''); ?>">
                                    </div>

                                    <div class="col-12 text-end mt-4">
                                        <button type="submit" name="update_company_btn" class="btn btn-primary px-4 fw-semibold shadow-sm">
                                            <i class="bi bi-check-circle me-1"></i> Save Company Profile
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
