<?php
/*
  File: company/student-profile.php
  Purpose: Full talent dossier view for recruiters evaluating a student.
  Database Tables: student_profiles, student_skills, skills, certifications, projects, internships, shortlists
  Operations: Displays verified competencies, project repos, internship history, and allows candidate shortlisting.
*/

require_once '../database.php';
check_auth(['company']);

$user_id = $_SESSION['user_id'];

// Fetch Company Profile ID
$c_stmt = $conn->prepare("SELECT id FROM companies WHERE user_id = ?");
$c_stmt->bind_param("i", $user_id);
$c_stmt->execute();
$company_id = $c_stmt->get_result()->fetch_assoc()['id'];

$student_id = (int)($_GET['student_id'] ?? 0);
if ($student_id <= 0) {
    header("Location: search.php");
    exit;
}

$msg = '';
$msg_type = '';

// Handle Shortlist Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['shortlist_btn'])) {
    $notes = trim($_POST['notes'] ?? 'Shortlisted for campus interview.');
    $chk = $conn->prepare("SELECT id FROM shortlists WHERE company_id = ? AND student_id = ?");
    $chk->bind_param("ii", $company_id, $student_id);
    $chk->execute();
    if ($chk->get_result()->num_rows > 0) {
        $msg = "Candidate is already shortlisted.";
        $msg_type = "warning";
    } else {
        $ins = $conn->prepare("INSERT INTO shortlists (company_id, student_id, notes) VALUES (?, ?, ?)");
        $ins->bind_param("iis", $company_id, $student_id, $notes);
        if ($ins->execute()) {
            $msg = "Candidate added to your shortlist successfully!";
            $msg_type = "success";
        }
    }
}

// Fetch Student Profile (Must be recruiter visible)
$p_stmt = $conn->prepare("SELECT * FROM student_profiles WHERE id = ? AND is_recruiter_visible = 1");
$p_stmt->bind_param("i", $student_id);
$p_stmt->execute();
$student = $p_stmt->get_result()->fetch_assoc();

if (!$student) {
    die("<div class='container py-5 text-center'><h4>Student profile is either private or does not exist.</h4><a href='search.php' class='btn btn-primary mt-3'>Back to Search</a></div>");
}

// Fetch Check if Shortlisted
$s_chk = $conn->query("SELECT * FROM shortlists WHERE company_id = $company_id AND student_id = $student_id");
$is_shortlisted = ($s_chk->num_rows > 0);

// Fetch Skills
$skills_res = $conn->query("SELECT ss.*, s.skill_name, s.category, fp.full_name as faculty_name 
                            FROM student_skills ss 
                            JOIN skills s ON ss.skill_id = s.id 
                            LEFT JOIN faculty_profiles fp ON ss.verified_by = fp.id 
                            WHERE ss.student_id = $student_id 
                            ORDER BY s.category ASC, s.skill_name ASC");

// Fetch Certifications
$certs_res = $conn->query("SELECT c.*, fp.full_name as faculty_name 
                           FROM certifications c 
                           LEFT JOIN faculty_profiles fp ON c.verified_by = fp.id 
                           WHERE c.student_id = $student_id AND c.status = 'Verified' 
                           ORDER BY c.issue_date DESC");

// Fetch Projects
$projects_res = $conn->query("SELECT * FROM projects WHERE student_id = $student_id ORDER BY created_at DESC");

// Fetch Internships
$internships_res = $conn->query("SELECT * FROM internships WHERE student_id = $student_id ORDER BY start_date DESC");

// Calculate Score
$total_skills = $skills_res->num_rows;
$verified_certs = $certs_res->num_rows;
$total_projects = $projects_res->num_rows;
$total_internships = $internships_res->num_rows;

$skill_score = min(30, $total_skills * 4) + min(25, $verified_certs * 10) + min(25, $total_projects * 8) + min(20, $total_internships * 10);

$page_title = "Candidate Profile: " . htmlspecialchars($student['full_name']);
include '../header.php';
?>

<div class="app-container">
    <?php include '../sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../navbar.php'; ?>
        
        <main class="page-content">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <a href="search.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Back to Search
                </a>
                <div>
                    <?php if ($is_shortlisted): ?>
                        <span class="badge bg-success fs-6 py-2 px-3"><i class="bi bi-bookmark-check-fill me-1"></i>Shortlisted Candidate</span>
                    <?php else: ?>
                        <button type="button" class="btn btn-warning text-dark fw-bold px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#shortlistModal">
                            <i class="bi bi-bookmark-star me-1"></i> Add to Shortlist
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!empty($msg)): ?>
                <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show small" role="alert">
                    <?php echo $msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Student Top Banner -->
            <div class="custom-card mb-4 bg-white">
                <div class="custom-card-body p-4">
                    <div class="row align-items-center">
                        <div class="col-lg-8">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold fs-2 shadow-sm" style="width: 70px; height: 70px;">
                                    <?php echo strtoupper(substr($student['full_name'], 0, 1)); ?>
                                </div>
                                <div>
                                    <h3 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($student['full_name']); ?></h3>
                                    <div class="text-muted small">
                                        <span class="fw-semibold text-primary"><?php echo htmlspecialchars($student['roll_no']); ?></span> &bull; 
                                        <span><?php echo htmlspecialchars($student['department']); ?> (Sem <?php echo $student['semester']; ?>)</span> &bull; 
                                        <span>Class of <strong><?php echo $student['graduation_year']; ?></strong></span> &bull; 
                                        <span>CGPA: <strong><?php echo number_format($student['cgpa'], 2); ?></strong></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                            <div class="d-inline-block text-center p-2 rounded-3 border bg-light">
                                <span class="small text-muted d-block">Institutional Skill Score:</span>
                                <span class="fs-4 fw-bold text-primary"><?php echo $skill_score; ?> / 100</span>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($student['bio'])): ?>
                        <div class="mt-4 pt-3 border-top">
                            <h6 class="fw-bold text-secondary mb-1">Candidate Summary & Bio:</h6>
                            <p class="small text-dark mb-0"><?php echo nl2br(htmlspecialchars($student['bio'])); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Skills Section -->
            <div class="custom-card mb-4">
                <div class="custom-card-header">
                    <span><i class="bi bi-tools text-primary me-2"></i>Technical & Domain Competencies (<?php echo $skills_res->num_rows; ?>)</span>
                </div>
                <div class="custom-card-body">
                    <?php if ($skills_res->num_rows > 0): ?>
                        <div class="d-flex flex-wrap gap-2">
                            <?php while ($sk = $skills_res->fetch_assoc()): ?>
                                <div class="p-2 border rounded-3 bg-light d-flex align-items-center gap-2">
                                    <strong><?php echo htmlspecialchars($sk['skill_name']); ?></strong>
                                    <span class="badge bg-primary"><?php echo htmlspecialchars($sk['skill_level']); ?></span>
                                    <?php if ($sk['is_verified']): ?>
                                        <span class="badge bg-success-subtle text-success small" title="Verified by <?php echo htmlspecialchars($sk['faculty_name'] ?? 'Faculty'); ?>">
                                            <i class="bi bi-patch-check-fill"></i> Verified
                                        </span>
                                    <?php endif; ?>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted small mb-0">No skills listed.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Projects & Internships Row -->
            <div class="row g-4 mb-4">
                <!-- Projects -->
                <div class="col-lg-6">
                    <div class="custom-card h-100">
                        <div class="custom-card-header">
                            <span><i class="bi bi-code-square text-warning me-2"></i>Projects Portfolio (<?php echo $projects_res->num_rows; ?>)</span>
                        </div>
                        <div class="custom-card-body">
                            <?php if ($projects_res->num_rows > 0): ?>
                                <?php while ($p = $projects_res->fetch_assoc()): ?>
                                    <div class="border-bottom pb-3 mb-3">
                                        <h6 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($p['title']); ?></h6>
                                        <p class="text-secondary small mb-2"><?php echo nl2br(htmlspecialchars($p['description'])); ?></p>
                                        <div class="small mb-1">
                                            <span class="text-muted">Tech Stack:</span> <code><?php echo htmlspecialchars($p['technologies_used']); ?></code>
                                        </div>
                                        <?php if (!empty($p['project_url'])): ?>
                                            <a href="<?php echo htmlspecialchars($p['project_url']); ?>" target="_blank" class="small text-decoration-none">
                                                <i class="bi bi-link-45deg"></i> <?php echo htmlspecialchars($p['project_url']); ?>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <p class="text-muted small mb-0">No projects added.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Internships -->
                <div class="col-lg-6">
                    <div class="custom-card h-100">
                        <div class="custom-card-header">
                            <span><i class="bi bi-briefcase text-info me-2"></i>Internship Experiences (<?php echo $internships_res->num_rows; ?>)</span>
                        </div>
                        <div class="custom-card-body">
                            <?php if ($internships_res->num_rows > 0): ?>
                                <?php while ($in = $internships_res->fetch_assoc()): ?>
                                    <div class="border-bottom pb-3 mb-3">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <h6 class="fw-bold text-dark mb-0"><?php echo htmlspecialchars($in['company_name']); ?></h6>
                                            <span class="badge bg-light text-secondary border small">
                                                <?php echo date('M Y', strtotime($in['start_date'])); ?> - <?php echo !empty($in['end_date']) ? date('M Y', strtotime($in['end_date'])) : 'Ongoing'; ?>
                                            </span>
                                        </div>
                                        <div class="text-primary small fw-semibold mb-1"><?php echo htmlspecialchars($in['role_title']); ?></div>
                                        <p class="text-secondary small mb-0"><?php echo nl2br(htmlspecialchars($in['description'])); ?></p>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <p class="text-muted small mb-0">No internships recorded.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Verified Certifications -->
            <div class="custom-card">
                <div class="custom-card-header">
                    <span><i class="bi bi-patch-check text-success me-2"></i>Verified Accreditations (<?php echo $certs_res->num_rows; ?>)</span>
                </div>
                <div class="custom-card-body">
                    <?php if ($certs_res->num_rows > 0): ?>
                        <div class="row g-3">
                            <?php while ($c = $certs_res->fetch_assoc()): ?>
                                <div class="col-md-6">
                                    <div class="p-3 bg-light rounded-3 border d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong class="text-dark d-block"><?php echo htmlspecialchars($c['certificate_name']); ?></strong>
                                            <span class="small text-muted"><?php echo htmlspecialchars($c['issuing_organization']); ?> &bull; Issued <?php echo date('M Y', strtotime($c['issue_date'])); ?></span>
                                            <div class="small text-success mt-1"><i class="bi bi-check-circle me-1"></i>Verified by <?php echo htmlspecialchars($c['faculty_name'] ?? 'Faculty'); ?></div>
                                        </div>
                                        <?php if (!empty($c['certificate_file'])): ?>
                                            <a href="<?php echo BASE_URL . 'uploads/' . htmlspecialchars($c['certificate_file']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-file-earmark-pdf"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted small mb-0">No verified certificates available for this candidate.</p>
                    <?php endif; ?>
                </div>
            </div>

        </main>
        
        <?php include '../footer.php'; ?>
    </div>
</div>

<!-- Modal: Shortlist Candidate -->
<div class="modal fade" id="shortlistModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="student-profile.php?student_id=<?php echo $student_id; ?>" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-bookmark-plus text-warning me-2"></i>Shortlist <?php echo htmlspecialchars($student['full_name']); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Internal Notes / Target Role (Optional)</label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="e.g. Outstanding Python skills; invite for Graduate Trainee interview..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="shortlist_btn" class="btn btn-warning text-dark fw-bold btn-sm px-3">Confirm Shortlist</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>script.js"></script>
</body>
</html>
