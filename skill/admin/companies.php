<?php
/*
  File: admin/companies.php
  Purpose: Manage corporate recruiters and partner companies.
  Database Tables: users, companies, shortlists, recruiter_searches
  Operations: Registers new hiring companies, manages recruiter account statuses, and tracks hiring partner engagement.
*/

require_once '../database.php';
check_auth(['admin']);

$msg = '';
$msg_type = '';

// Handle New Company Creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_company_btn'])) {
    $login_id       = trim($_POST['login_id']);
    $company_name   = trim($_POST['company_name']);
    $industry       = trim($_POST['industry']);
    $website        = trim($_POST['website']);
    $contact_person = trim($_POST['contact_person']);
    $contact_email  = trim($_POST['contact_email']);
    $temp_password  = trim($_POST['temp_password']) ?: 'company123';

    if (empty($login_id) || empty($company_name) || empty($industry)) {
        $msg = "Please fill in all required fields.";
        $msg_type = "danger";
    } else {
        $check = $conn->prepare("SELECT id FROM users WHERE login_id = ?");
        $check->bind_param("s", $login_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $msg = "Login ID '$login_id' already exists.";
            $msg_type = "danger";
        } else {
            $hashed_pass = password_hash($temp_password, PASSWORD_DEFAULT);
            $role = 'company';
            $status = 'active';

            $u_stmt = $conn->prepare("INSERT INTO users (login_id, password_hash, role, status, must_change_password) VALUES (?, ?, ?, ?, 0)");
            $u_stmt->bind_param("ssss", $login_id, $hashed_pass, $role, $status);
            
            if ($u_stmt->execute()) {
                $new_uid = $conn->insert_id;
                $c_stmt = $conn->prepare("INSERT INTO companies (user_id, company_name, industry, website, contact_person, contact_email) VALUES (?, ?, ?, ?, ?, ?)");
                $c_stmt->bind_param("isssss", $new_uid, $company_name, $industry, $website, $contact_person, $contact_email);
                $c_stmt->execute();

                $msg = "Company <strong>" . htmlspecialchars($company_name) . "</strong> created! Login ID: <code>$login_id</code>, Password: <code>$temp_password</code>";
                $msg_type = "success";
            } else {
                $msg = "Error creating account: " . $conn->error;
                $msg_type = "danger";
            }
        }
    }
}

// Toggle Status
if (isset($_GET['toggle_status']) && isset($_GET['user_id'])) {
    $uid = (int)$_GET['user_id'];
    $new_status = $_GET['toggle_status'] === 'active' ? 'inactive' : 'active';
    $t_stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ? AND role = 'company'");
    $t_stmt->bind_param("si", $new_status, $uid);
    $t_stmt->execute();
    header("Location: companies.php?msg=Status+updated+successfully");
    exit;
}

// Delete Company
if (isset($_GET['delete_id'])) {
    $del_uid = (int)$_GET['delete_id'];
    $del_stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'company'");
    $del_stmt->bind_param("i", $del_uid);
    $del_stmt->execute();
    header("Location: companies.php?msg=Company+account+deleted+successfully");
    exit;
}

if (isset($_GET['msg'])) {
    $msg = $_GET['msg'];
    $msg_type = "success";
}

// Fetch all companies
$companies_list = $conn->query("SELECT c.*, u.login_id, u.status, u.created_at,
                                (SELECT COUNT(*) FROM shortlists WHERE company_id = c.id) as shortlist_count,
                                (SELECT COUNT(*) FROM recruiter_searches WHERE company_id = c.id) as search_count
                                FROM companies c 
                                JOIN users u ON c.user_id = u.id 
                                ORDER BY c.id ASC");

$page_title = "Manage Companies";
include '../header.php';
?>

<div class="app-container">
    <?php include '../sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../navbar.php'; ?>
        
        <main class="page-content">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h3 class="fw-bold text-dark mb-1">Manage Corporate Recruiters</h3>
                    <p class="text-muted small mb-0">Manage company partnerships, recruiter accounts, and hiring activity tracking.</p>
                </div>
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addCompanyModal">
                    <i class="bi bi-building-add me-1"></i> Register New Company
                </button>
            </div>

            <?php if (!empty($msg)): ?>
                <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show small" role="alert">
                    <?php echo $msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="custom-card">
                <div class="custom-card-header">
                    <span><i class="bi bi-buildings text-warning me-2"></i>Corporate Partners List (<?php echo $companies_list->num_rows; ?>)</span>
                </div>
                <div class="table-responsive">
                    <table class="table custom-table">
                        <thead>
                            <tr>
                                <th>Company Name & Industry</th>
                                <th>Login ID</th>
                                <th>Contact Information</th>
                                <th>Recruiter Activity</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($companies_list->num_rows > 0): ?>
                                <?php while ($comp = $companies_list->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($comp['company_name']); ?></div>
                                            <span class="small text-muted"><?php echo htmlspecialchars($comp['industry']); ?></span>
                                            <?php if (!empty($comp['website'])): ?>
                                                <a href="<?php echo htmlspecialchars($comp['website']); ?>" target="_blank" class="small d-block text-decoration-none">
                                                    <i class="bi bi-box-arrow-up-right me-1"></i> <?php echo htmlspecialchars($comp['website']); ?>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <code class="fw-semibold text-primary"><?php echo htmlspecialchars($comp['login_id']); ?></code>
                                        </td>
                                        <td>
                                            <div><?php echo htmlspecialchars($comp['contact_person'] ?? 'N/A'); ?></div>
                                            <span class="small text-muted"><?php echo htmlspecialchars($comp['contact_email'] ?? 'N/A'); ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary-subtle text-primary me-1">
                                                <i class="bi bi-search"></i> <?php echo $comp['search_count']; ?> Searches
                                            </span>
                                            <span class="badge bg-warning-subtle text-dark">
                                                <i class="bi bi-bookmark-star"></i> <?php echo $comp['shortlist_count']; ?> Shortlisted
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($comp['status'] === 'active'): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <div class="btn-group btn-group-sm">
                                                <a href="companies.php?toggle_status=<?php echo $comp['status']; ?>&user_id=<?php echo $comp['user_id']; ?>" class="btn btn-outline-secondary" title="Toggle Active/Inactive">
                                                    <?php if ($comp['status'] === 'active'): ?>
                                                        <i class="bi bi-pause-circle text-warning"></i>
                                                    <?php else: ?>
                                                        <i class="bi bi-play-circle text-success"></i>
                                                    <?php endif; ?>
                                                </a>
                                                <a href="companies.php?delete_id=<?php echo $comp['user_id']; ?>" class="btn btn-outline-danger" onclick="return confirmDelete('Are you sure you want to remove <?php echo addslashes($comp['company_name']); ?>?');" title="Delete Company">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No companies registered yet.</td>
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

<!-- Modal: Add Company -->
<div class="modal fade" id="addCompanyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="companies.php" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-building-add text-warning me-2"></i>Register New Company</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Login ID <span class="text-danger">*</span></label>
                        <input type="text" name="login_id" class="form-control" placeholder="e.g. COMP004" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Temporary Password</label>
                        <input type="text" name="temp_password" class="form-control" value="company123" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Company Name <span class="text-danger">*</span></label>
                        <input type="text" name="company_name" class="form-control" placeholder="e.g. Wipro Technologies" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Industry / Domain <span class="text-danger">*</span></label>
                        <input type="text" name="industry" class="form-control" placeholder="e.g. IT Services & Cloud Consulting" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Company Website</label>
                        <input type="url" name="website" class="form-control" placeholder="https://www.company.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Contact Person Name</label>
                        <input type="text" name="contact_person" class="form-control" placeholder="e.g. Ramesh Kulkarni">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Contact Email</label>
                        <input type="email" name="contact_email" class="form-control" placeholder="e.g. hr@company.com">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_company_btn" class="btn btn-primary btn-sm px-3">Create Company Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>script.js"></script>
</body>
</html>
