<?php
/*
  File: company/search.php
  Purpose: Search campus talent by specific skills, minimum proficiency, and verification status.
  Database Tables: recruiter_searches, student_profiles, student_skills, skills, shortlists, certifications, projects, internships
  Operations: Logs recruiter search queries for admin demand analytics and matches recruiter-visible students based on requested skill criteria.
*/

require_once '../database.php';
check_auth(['company']);

$user_id = $_SESSION['user_id'];

// Fetch Company Profile
$c_stmt = $conn->prepare("SELECT id FROM companies WHERE user_id = ?");
$c_stmt->bind_param("i", $user_id);
$c_stmt->execute();
$company_id = $c_stmt->get_result()->fetch_assoc()['id'];

$msg = '';
$msg_type = '';

// Handle Shortlist Action directly from search results
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['shortlist_btn'])) {
    $target_student_id = (int)$_POST['student_id'];
    $notes             = trim($_POST['notes'] ?? 'Shortlisted from candidate search.');

    // Check if already shortlisted
    $chk = $conn->prepare("SELECT id FROM shortlists WHERE company_id = ? AND student_id = ?");
    $chk->bind_param("ii", $company_id, $target_student_id);
    $chk->execute();
    if ($chk->get_result()->num_rows > 0) {
        $msg = "Candidate is already in your shortlist.";
        $msg_type = "warning";
    } else {
        $ins = $conn->prepare("INSERT INTO shortlists (company_id, student_id, notes) VALUES (?, ?, ?)");
        $ins->bind_param("iis", $company_id, $target_student_id, $notes);
        if ($ins->execute()) {
            $msg = "Candidate added to your shortlist successfully!";
            $msg_type = "success";
        }
    }
}

// Search Parameters
$skill_1        = trim($_GET['skill_1'] ?? ($_GET['skill_query'] ?? ''));
$skill_2        = trim($_GET['skill_2'] ?? '');
$skill_3        = trim($_GET['skill_3'] ?? '');
$min_level      = trim($_GET['min_level'] ?? 'Any');
$verified_only  = isset($_GET['verified_only']) ? 1 : 0;

$search_skills = array_values(array_filter([$skill_1, $skill_2, $skill_3]));

// If search performed, log each searched skill into recruiter_searches
if (!empty($search_skills)) {
    $log_stmt = $conn->prepare("INSERT INTO recruiter_searches (company_id, searched_skill, minimum_level, verified_only) VALUES (?, ?, ?, ?)");
    foreach ($search_skills as $s_skill) {
        $log_stmt->bind_param("issi", $company_id, $s_skill, $min_level, $verified_only);
        $log_stmt->execute();
    }
}

// Build Search Query for Candidates
// ONLY students with is_recruiter_visible = 1
$matched_students = [];

if (!empty($search_skills)) {
    // Level ordering: Beginner (1), Intermediate (2), Advanced (3)
    $level_filter_sql = "";
    if ($min_level === 'Intermediate') {
        $level_filter_sql = " AND ss.skill_level IN ('Intermediate', 'Advanced') ";
    } elseif ($min_level === 'Advanced') {
        $level_filter_sql = " AND ss.skill_level = 'Advanced' ";
    }

    $verified_filter_sql = $verified_only ? " AND ss.is_verified = 1 " : "";

    // Find students matching any/all of the search skills
    $placeholders = implode(',', array_fill(0, count($search_skills), '?'));
    $types = str_repeat('s', count($search_skills));

    $sql = "SELECT DISTINCT sp.id as student_id, sp.full_name, sp.roll_no, sp.department, sp.semester, sp.cgpa, sp.graduation_year, sp.bio,
            (SELECT COUNT(*) FROM shortlists WHERE company_id = $company_id AND student_id = sp.id) as is_shortlisted,
            (SELECT COUNT(*) FROM projects WHERE student_id = sp.id) as project_count,
            (SELECT COUNT(*) FROM certifications WHERE student_id = sp.id AND status = 'Verified') as verified_cert_count,
            (SELECT COUNT(*) FROM internships WHERE student_id = sp.id) as internship_count,
            (SELECT COUNT(*) FROM student_skills WHERE student_id = sp.id) as total_skills_count
            FROM student_profiles sp 
            JOIN student_skills ss ON sp.id = ss.student_id 
            JOIN skills s ON ss.skill_id = s.id 
            WHERE sp.is_recruiter_visible = 1 
            AND s.skill_name IN ($placeholders)
            $level_filter_sql 
            $verified_filter_sql
            ORDER BY sp.cgpa DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$search_skills);
    $stmt->execute();
    $res = $stmt->get_result();

    while ($row = $res->fetch_assoc()) {
        $st_id = $row['student_id'];

        // Calculate explainable Skill Score for this student
        $sk_pts   = min(30, $row['total_skills_count'] * 4);
        $cert_pts = min(25, $row['verified_cert_count'] * 10);
        $pr_pts   = min(25, $row['project_count'] * 8);
        $in_pts   = min(20, $row['internship_count'] * 10);
        $score    = $sk_pts + $cert_pts + $pr_pts + $in_pts;
        $row['skill_score'] = $score;

        // Fetch this student's skills specifically matching the search
        $m_skills_res = $conn->query("SELECT s.skill_name, ss.skill_level, ss.is_verified 
                                      FROM student_skills ss 
                                      JOIN skills s ON ss.skill_id = s.id 
                                      WHERE ss.student_id = $st_id");
        $all_st_skills = [];
        while ($msk = $m_skills_res->fetch_assoc()) {
            $all_st_skills[] = $msk;
        }
        $row['skills_list'] = $all_st_skills;

        $matched_students[] = $row;
    }
}

// Fetch Master Skills for dropdown hints
$all_master_skills = $conn->query("SELECT skill_name FROM skills ORDER BY skill_name ASC");
$master_skill_options = [];
while ($m = $all_master_skills->fetch_assoc()) {
    $master_skill_options[] = $m['skill_name'];
}

$page_title = "Search Students by Skill";
include '../header.php';
?>

<div class="app-container">
    <?php include '../sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../navbar.php'; ?>
        
        <main class="page-content">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h3 class="fw-bold text-dark mb-1">Search Candidates by Technical Skills</h3>
                    <p class="text-muted small mb-0">Match verified campus talent with specific skill requirements (up to 3 skills).</p>
                </div>
            </div>

            <?php if (!empty($msg)): ?>
                <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show small" role="alert">
                    <?php echo $msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Search Filter Card -->
            <div class="custom-card mb-4">
                <div class="custom-card-header bg-light">
                    <span><i class="bi bi-sliders text-primary me-2"></i>Multi-Skill Search Filters</span>
                </div>
                <div class="custom-card-body">
                    <form action="search.php" method="GET">
                        <div class="row g-3 mb-3">
                            <!-- Skill 1 -->
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Primary Skill <span class="text-danger">*</span></label>
                                <select name="skill_1" class="form-select" required>
                                    <option value="">-- Select Skill 1 --</option>
                                    <?php foreach ($master_skill_options as $ms): ?>
                                        <option value="<?php echo htmlspecialchars($ms); ?>" <?php echo ($skill_1 === $ms) ? 'selected' : ''; ?>><?php echo htmlspecialchars($ms); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Skill 2 -->
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Secondary Skill (Optional)</label>
                                <select name="skill_2" class="form-select">
                                    <option value="">-- None --</option>
                                    <?php foreach ($master_skill_options as $ms): ?>
                                        <option value="<?php echo htmlspecialchars($ms); ?>" <?php echo ($skill_2 === $ms) ? 'selected' : ''; ?>><?php echo htmlspecialchars($ms); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Skill 3 -->
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Tertiary Skill (Optional)</label>
                                <select name="skill_3" class="form-select">
                                    <option value="">-- None --</option>
                                    <?php foreach ($master_skill_options as $ms): ?>
                                        <option value="<?php echo htmlspecialchars($ms); ?>" <?php echo ($skill_3 === $ms) ? 'selected' : ''; ?>><?php echo htmlspecialchars($ms); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Minimum Level -->
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Minimum Proficiency Level</label>
                                <select name="min_level" class="form-select">
                                    <option value="Any" <?php echo ($min_level === 'Any') ? 'selected' : ''; ?>>Any Level</option>
                                    <option value="Intermediate" <?php echo ($min_level === 'Intermediate') ? 'selected' : ''; ?>>Intermediate or Advanced</option>
                                    <option value="Advanced" <?php echo ($min_level === 'Advanced') ? 'selected' : ''; ?>>Advanced Only</option>
                                </select>
                            </div>

                            <!-- Verified Only Checkbox -->
                            <div class="col-md-4 d-flex align-items-end">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="verified_only" value="1" id="vChk" <?php echo $verified_only ? 'checked' : ''; ?>>
                                    <label class="form-check-label fw-semibold small" for="vChk">
                                        <i class="bi bi-patch-check text-success me-1"></i> Require Verified Skills Only
                                    </label>
                                </div>
                            </div>

                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold shadow-sm">
                                    <i class="bi bi-search me-1"></i> Search Matching Students
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Search Results Section -->
            <?php if (!empty($search_skills)): ?>
                <div class="custom-card">
                    <div class="custom-card-header">
                        <span>
                            <i class="bi bi-people text-primary me-2"></i>
                            Matching Candidates Found: <strong><?php echo count($matched_students); ?></strong>
                            <span class="text-muted small ms-2">(Searching: <?php echo implode(', ', array_map('htmlspecialchars', $search_skills)); ?>)</span>
                        </span>
                    </div>
                    <div class="table-responsive">
                        <table class="table custom-table">
                            <thead>
                                <tr>
                                    <th>Student Details</th>
                                    <th>Department & Grad Year</th>
                                    <th>Skill Score & CGPA</th>
                                    <th>Matching Skills Profile</th>
                                    <th>Portfolio Counters</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($matched_students)): ?>
                                    <?php foreach ($matched_students as $st): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold text-dark fs-6"><?php echo htmlspecialchars($st['full_name']); ?></div>
                                                <span class="small text-muted"><?php echo htmlspecialchars($st['roll_no']); ?></span>
                                            </td>
                                            <td>
                                                <div><?php echo htmlspecialchars($st['department']); ?></div>
                                                <span class="badge bg-light text-dark border">Class of <?php echo $st['graduation_year']; ?></span>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2 mb-1">
                                                    <span class="badge bg-primary fs-6"><?php echo $st['skill_score']; ?> / 100</span>
                                                </div>
                                                <span class="small text-muted">CGPA: <strong><?php echo number_format($st['cgpa'], 2); ?></strong></span>
                                            </td>
                                            <td style="max-width: 280px;">
                                                <?php foreach ($st['skills_list'] as $sk): ?>
                                                    <?php 
                                                    $is_match = in_array(strtolower($sk['skill_name']), array_map('strtolower', $search_skills));
                                                    $badge_cls = $is_match ? 'bg-primary text-white' : 'bg-light text-dark border';
                                                    ?>
                                                    <span class="badge <?php echo $badge_cls; ?> me-1 mb-1 small">
                                                        <?php echo htmlspecialchars($sk['skill_name']); ?> (<?php echo substr($sk['skill_level'], 0, 3); ?>)
                                                        <?php if ($sk['is_verified']): ?>
                                                            <i class="bi bi-patch-check-fill text-success" title="Verified by Faculty"></i>
                                                        <?php endif; ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </td>
                                            <td class="small">
                                                <div><i class="bi bi-code-square text-primary me-1"></i><?php echo $st['project_count']; ?> Projects</div>
                                                <div><i class="bi bi-patch-check text-success me-1"></i><?php echo $st['verified_cert_count']; ?> Verified Certs</div>
                                            </td>
                                            <td class="text-end">
                                                <div class="d-flex justify-content-end gap-1">
                                                    <a href="student-profile.php?student_id=<?php echo $st['student_id']; ?>" class="btn btn-sm btn-outline-primary" title="View Full Profile">
                                                        <i class="bi bi-eye"></i> View
                                                    </a>
                                                    
                                                    <?php if ($st['is_shortlisted']): ?>
                                                        <button class="btn btn-sm btn-success disabled" title="Already Shortlisted">
                                                            <i class="bi bi-check-lg"></i>
                                                        </button>
                                                    <?php else: ?>
                                                        <form action="search.php?<?php echo http_build_query($_GET); ?>" method="POST" class="d-inline">
                                                            <input type="hidden" name="student_id" value="<?php echo $st['student_id']; ?>">
                                                            <button type="submit" name="shortlist_btn" class="btn btn-sm btn-warning text-dark" title="Shortlist Candidate">
                                                                <i class="bi bi-bookmark-plus"></i> Shortlist
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-5">
                                            <i class="bi bi-search fs-2 d-block mb-2 text-secondary"></i>
                                            <h6>No candidates match the specified skill and level filters.</h6>
                                            <p class="small mb-0">Try selecting "Any Level" or clearing the "Verified Skills Only" checkbox.</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php else: ?>
                <div class="custom-card p-5 text-center text-muted">
                    <i class="bi bi-binoculars fs-1 d-block mb-2 text-primary"></i>
                    <h5>Discover Campus Talent by Skills</h5>
                    <p class="small mb-0">Select one or more skills from the filters above and click <strong>Search Matching Students</strong>.</p>
                </div>
            <?php endif; ?>

        </main>
        
        <?php include '../footer.php'; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>script.js"></script>
</body>
</html>
