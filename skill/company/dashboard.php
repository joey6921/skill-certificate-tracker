<?php
/*
  File: company/dashboard.php
  Purpose: Corporate recruiter command center for talent discovery, skill matching, and shortlist management.
  Database Tables: companies, shortlists, student_profiles, recruiter_searches, skills
  Operations: Displays recent searches, shortlisted candidate count, and quick search navigation.
*/

require_once '../database.php';
check_auth(['company']);

$user_id = $_SESSION['user_id'];

// Fetch Company Profile
$c_stmt = $conn->prepare("SELECT * FROM companies WHERE user_id = ?");
$c_stmt->bind_param("i", $user_id);
$c_stmt->execute();
$company = $c_stmt->get_result()->fetch_assoc();

if (!$company) {
    die("Company profile not found. Please contact Administrator.");
}

$company_id = $company['id'];

// 1. KPI Counts
$total_shortlisted = $conn->query("SELECT COUNT(*) as c FROM shortlists WHERE company_id = $company_id")->fetch_assoc()['c'] ?? 0;
$total_searches    = $conn->query("SELECT COUNT(*) as c FROM recruiter_searches WHERE company_id = $company_id")->fetch_assoc()['c'] ?? 0;
$available_talent  = $conn->query("SELECT COUNT(*) as c FROM student_profiles WHERE is_recruiter_visible = 1")->fetch_assoc()['c'] ?? 0;

// 2. Recent Shortlisted Candidates
$shortlist_res = $conn->query("SELECT s.*, sp.full_name, sp.roll_no, sp.department, sp.cgpa, sp.graduation_year 
                              FROM shortlists s 
                              JOIN student_profiles sp ON s.student_id = sp.id 
                              WHERE s.company_id = $company_id 
                              ORDER BY s.shortlisted_at DESC LIMIT 5");

// 3. Recent Search History by this Company
$recent_searches = $conn->query("SELECT searched_skill, minimum_level, verified_only, searched_at 
                                FROM recruiter_searches 
                                WHERE company_id = $company_id 
                                ORDER BY searched_at DESC LIMIT 5");

$page_title = "Recruiter Dashboard";
include '../header.php';
?>

<div class="app-container">
    <?php include '../sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../navbar.php'; ?>
        
        <main class="page-content">
            <!-- Company Header Card -->
            <div class="custom-card mb-4 bg-white">
                <div class="custom-card-body p-4">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center fw-bold fs-3 shadow-sm" style="width: 60px; height: 60px;">
                                <i class="bi bi-buildings"></i>
                            </div>
                            <div>
                                <h4 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($company['company_name']); ?></h4>
                                <div class="text-muted small">
                                    <span class="fw-semibold text-primary"><?php echo htmlspecialchars($company['industry']); ?></span> &bull; 
                                    <span>Contact: <?php echo htmlspecialchars($company['contact_person'] ?? 'HR Desk'); ?></span> &bull; 
                                    <code><?php echo htmlspecialchars($_SESSION['login_id']); ?></code>
                                </div>
                            </div>
                        </div>
                        <a href="search.php" class="btn btn-primary px-4 fw-semibold shadow-sm">
                            <i class="bi bi-search me-1"></i> Search Campus Talent
                        </a>
                    </div>
                </div>
            </div>

            <!-- KPI Metric Cards -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="stat-card border-start border-4 border-warning">
                        <div>
                            <div class="stat-label">Shortlisted Candidates</div>
                            <div class="stat-val text-warning"><?php echo $total_shortlisted; ?></div>
                            <a href="shortlisted.php" class="small text-decoration-none">Manage Talent Pool &rarr;</a>
                        </div>
                        <div class="stat-icon-wrapper bg-warning bg-opacity-10 text-warning">
                            <i class="bi bi-bookmark-star"></i>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="stat-card border-start border-4 border-primary">
                        <div>
                            <div class="stat-label">Total Searches Run</div>
                            <div class="stat-val text-primary"><?php echo $total_searches; ?></div>
                            <span class="small text-muted">Skill queries analyzed</span>
                        </div>
                        <div class="stat-icon-wrapper bg-primary bg-opacity-10 text-primary">
                            <i class="bi bi-search"></i>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="stat-card border-start border-4 border-success">
                        <div>
                            <div class="stat-label">Recruiter-Visible Students</div>
                            <div class="stat-val text-success"><?php echo $available_talent; ?></div>
                            <span class="small text-muted">Available for campus hiring</span>
                        </div>
                        <div class="stat-icon-wrapper bg-success bg-opacity-10 text-success">
                            <i class="bi bi-people"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Skill Search Bar -->
            <div class="custom-card mb-4 bg-primary text-white">
                <div class="custom-card-body p-4">
                    <h5 class="fw-bold mb-2"><i class="bi bi-lightning-charge-fill text-warning me-2"></i>Quick Skill Search</h5>
                    <p class="small text-light text-opacity-75 mb-3">Instantly find campus talent with specific verified technical proficiencies.</p>
                    
                    <form action="search.php" method="GET" class="row g-2">
                        <div class="col-md-8">
                            <input type="text" name="skill_query" class="form-control" placeholder="Type a skill, e.g. Python, PHP, SQL, Linux, React..." required>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-warning text-dark fw-bold w-100">
                                <i class="bi bi-search me-1"></i> Find Students
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="row g-4">
                <!-- Shortlisted Talent List -->
                <div class="col-lg-7">
                    <div class="custom-card h-100">
                        <div class="custom-card-header">
                            <span><i class="bi bi-bookmark-star text-warning me-2"></i>Recently Shortlisted Candidates</span>
                            <a href="shortlisted.php" class="btn btn-sm btn-outline-secondary">View All</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table custom-table">
                                <thead>
                                    <tr>
                                        <th>Candidate</th>
                                        <th>Department</th>
                                        <th>CGPA</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($shortlist_res->num_rows > 0): ?>
                                        <?php while ($s = $shortlist_res->fetch_assoc()): ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($s['full_name']); ?></div>
                                                    <span class="small text-muted"><?php echo htmlspecialchars($s['roll_no']); ?></span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($s['department']); ?></span>
                                                </td>
                                                <td>
                                                    <strong><?php echo number_format($s['cgpa'], 2); ?></strong>
                                                </td>
                                                <td class="text-end">
                                                    <a href="student-profile.php?student_id=<?php echo $s['student_id']; ?>" class="btn btn-sm btn-outline-primary">
                                                        View Profile
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-4">No candidates shortlisted yet. Use the skill search to discover talent.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Recent Searches by Company -->
                <div class="col-lg-5">
                    <div class="custom-card h-100">
                        <div class="custom-card-header">
                            <span><i class="bi bi-clock-history text-primary me-2"></i>Your Recent Skill Searches</span>
                        </div>
                        <div class="custom-card-body p-0">
                            <?php if ($recent_searches->num_rows > 0): ?>
                                <ul class="list-group list-group-flush small">
                                    <?php while ($rs = $recent_searches->fetch_assoc()): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <div>
                                                <span class="badge bg-primary me-2"><?php echo htmlspecialchars($rs['searched_skill']); ?></span>
                                                <span class="text-muted">Min: <?php echo htmlspecialchars($rs['minimum_level']); ?></span>
                                            </div>
                                            <span class="text-muted small"><?php echo date('d M, h:i A', strtotime($rs['searched_at'])); ?></span>
                                        </li>
                                    <?php endwhile; ?>
                                </ul>
                            <?php else: ?>
                                <p class="text-muted text-center py-4 small">No searches recorded yet.</p>
                            <?php endif; ?>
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
