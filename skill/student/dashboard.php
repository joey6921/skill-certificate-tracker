<?php
/*
  File: student/dashboard.php
  Purpose: Primary dashboard for students displaying Skill Score (0-100), talent readiness, portfolio counters, shortlists, and Chart.js analytics.
  Database Tables: student_profiles, student_skills, skills, certifications, projects, internships, shortlists, companies
  Operations: Computes explainable 4-pillar Skill Score, determines readiness tier, checks company shortlists, and supplies chart data.
*/

require_once '../database.php';
check_auth(['student']);

$user_id = $_SESSION['user_id'];

// 1. Fetch Student Profile
$p_stmt = $conn->prepare("SELECT * FROM student_profiles WHERE user_id = ?");
$p_stmt->bind_param("i", $user_id);
$p_stmt->execute();
$student = $p_stmt->get_result()->fetch_assoc();

if (!$student) {
    die("Student profile not found. Please contact Administrator.");
}

$student_id = $student['id'];

// 2. Fetch Portfolio Counts
// Skills Count
$skills_res = $conn->query("SELECT ss.*, s.skill_name, s.category 
                            FROM student_skills ss 
                            JOIN skills s ON ss.skill_id = s.id 
                            WHERE ss.student_id = $student_id");
$total_skills = $skills_res->num_rows;

// Verified vs Pending Certifications
$cert_all = $conn->query("SELECT * FROM certifications WHERE student_id = $student_id");
$total_certs = $cert_all->num_rows;
$verified_certs = 0;
$pending_certs = 0;
$rejected_certs = 0;
while ($c = $cert_all->fetch_assoc()) {
    if ($c['status'] === 'Verified') $verified_certs++;
    elseif ($c['status'] === 'Pending') $pending_certs++;
    elseif ($c['status'] === 'Rejected') $rejected_certs++;
}

// Projects Count
$total_projects = $conn->query("SELECT COUNT(*) as c FROM projects WHERE student_id = $student_id")->fetch_assoc()['c'] ?? 0;

// Internships Count
$total_internships = $conn->query("SELECT COUNT(*) as c FROM internships WHERE student_id = $student_id")->fetch_assoc()['c'] ?? 0;

// 3. Calculate 4-Pillar Skill Score (Max 100)
// - Skills (Max 30 pts): 4 pts per skill (capped at 30)
$skill_score_pts = min(30, $total_skills * 4);

// - Certifications (Max 25 pts): 10 pts per verified cert, 2 pts per pending cert (capped at 25)
$cert_score_pts = min(25, ($verified_certs * 10) + ($pending_certs * 2));

// - Projects (Max 25 pts): 8 pts per project (capped at 25)
$project_score_pts = min(25, $total_projects * 8);

// - Internships (Max 20 pts): 10 pts per internship (capped at 20)
$internship_score_pts = min(20, $total_internships * 10);

$total_skill_score = $skill_score_pts + $cert_score_pts + $project_score_pts + $internship_score_pts;

// Classification:
if ($total_skill_score >= 80) {
    $classification = "Excellent";
    $class_badge = "badge-verified";
    $score_color = "#10b981";
} elseif ($total_skill_score >= 60) {
    $classification = "Good";
    $class_badge = "badge-primary-soft";
    $score_color = "#1d4ed8";
} elseif ($total_skill_score >= 40) {
    $classification = "Developing";
    $class_badge = "badge-pending";
    $score_color = "#f59e0b";
} else {
    $classification = "Beginner";
    $class_badge = "badge-rejected";
    $score_color = "#ef4444";
}

// Student Skill Readiness (Rule-Based AI/Intelligence component):
if ($total_skill_score >= 80 && $total_projects >= 3 && $verified_certs >= 2) {
    $readiness = "High Readiness";
    $readiness_badge = "badge-verified";
    $readiness_desc = "Campus recruitment ready with strong project portfolio & verified certifications.";
} elseif ($total_skill_score >= 50 && $total_projects >= 1) {
    $readiness = "Medium Readiness";
    $readiness_badge = "badge-primary-soft";
    $readiness_desc = "Good foundational knowledge; add more verified projects/certifications to reach High tier.";
} else {
    $readiness = "Low Readiness";
    $readiness_badge = "badge-secondary-soft";
    $readiness_desc = "Early stage; focus on adding technical skills, projects, and completing certifications.";
}

// 4. Strongest Skill (Advanced or highest verified skill)
$strongest_skill = "Not evaluated yet";
$s_res = $conn->query("SELECT s.skill_name, ss.skill_level 
                       FROM student_skills ss 
                       JOIN skills s ON ss.skill_id = s.id 
                       WHERE ss.student_id = $student_id 
                       ORDER BY FIELD(ss.skill_level, 'Advanced', 'Intermediate', 'Beginner'), ss.is_verified DESC 
                       LIMIT 1");
if ($row = $s_res->fetch_assoc()) {
    $strongest_skill = $row['skill_name'] . " (" . $row['skill_level'] . ")";
}

// 5. Shortlist Notifications
$shortlists_res = $conn->query("SELECT s.*, c.company_name 
                                FROM shortlists s 
                                JOIN companies c ON s.company_id = c.id 
                                WHERE s.student_id = $student_id 
                                ORDER BY s.shortlisted_at DESC");

// 6. Chart 1: Skill Distribution by Category
$cat_res = $conn->query("SELECT s.category, COUNT(ss.id) as count 
                         FROM student_skills ss 
                         JOIN skills s ON ss.skill_id = s.id 
                         WHERE ss.student_id = $student_id 
                         GROUP BY s.category");
$cat_labels = [];
$cat_data = [];
while ($cr = $cat_res->fetch_assoc()) {
    $cat_labels[] = $cr['category'];
    $cat_data[] = (int)$cr['count'];
}

$page_title = "Student Dashboard";
include '../header.php';
?>

<div class="app-container">
    <?php include '../sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../navbar.php'; ?>
        
        <main class="page-content">
            
            <!-- Recruiter Shortlist Alert Banner -->
            <?php if ($shortlists_res->num_rows > 0): ?>
                <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 d-flex align-items-center gap-3 mb-4" role="alert">
                    <div class="fs-2 text-success"><i class="bi bi-trophy-fill"></i></div>
                    <div>
                        <h6 class="fw-bold mb-1 text-success">Congratulations! You have been shortlisted by corporate recruiters:</h6>
                        <div class="small">
                            <?php 
                            $shortlists_res->data_seek(0);
                            while ($sl = $shortlists_res->fetch_assoc()): ?>
                                <span class="badge bg-white text-success border me-2 mb-1">
                                    <i class="bi bi-building me-1"></i><?php echo htmlspecialchars($sl['company_name']); ?>
                                </span>
                            <?php endwhile; ?>
                        </div>
                    </div>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Student Profile Header Card -->
            <div class="custom-card mb-4 bg-white">
                <div class="custom-card-body p-4">
                    <div class="row align-items-center">
                        <div class="col-lg-8">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold fs-3 shadow-sm flex-shrink-0" style="width: 58px; height: 58px;">
                                    <?php echo strtoupper(substr($student['full_name'], 0, 1)); ?>
                                </div>
                                <div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <h4 class="fw-bold text-dark mb-0"><?php echo htmlspecialchars($student['full_name']); ?></h4>
                                        <span class="badge-status <?php echo $readiness_badge; ?>"><?php echo $readiness; ?></span>
                                    </div>
                                    <div class="text-muted small mt-1">
                                        <span class="fw-semibold text-primary"><?php echo htmlspecialchars($student['roll_no']); ?></span> &bull; 
                                        <span><?php echo htmlspecialchars($student['department']); ?> (Sem <?php echo $student['semester']; ?>)</span> &bull; 
                                        <span>CGPA: <strong class="text-dark"><?php echo number_format($student['cgpa'], 2); ?></strong></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                            <span class="small text-muted d-block mb-1">Recruiter Profile Visibility:</span>
                            <?php if ($student['is_recruiter_visible']): ?>
                                <a href="visibility.php" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye-fill text-success me-1"></i> Visible to Recruiters
                                </a>
                            <?php else: ?>
                                <a href="visibility.php" class="btn btn-sm btn-light border">
                                    <i class="bi bi-eye-slash-fill text-muted me-1"></i> Hidden from Recruiters
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Primary Score & KPI Section -->
            <div class="row g-4 mb-4">
                <!-- Skill Score Card (0-100) -->
                <div class="col-lg-4">
                    <div class="custom-card h-100 text-center mb-0">
                        <div class="custom-card-header justify-content-center">
                            <span><i class="bi bi-speedometer2 text-primary me-2"></i>Institutional Skill Score</span>
                        </div>
                        <div class="custom-card-body p-4 d-flex flex-column justify-content-center">
                            <div class="score-badge-circle" style="border-color: <?php echo $score_color; ?>; color: <?php echo $score_color; ?>;">
                                <span class="score-num"><?php echo $total_skill_score; ?></span>
                                <span class="score-max">/ 100</span>
                            </div>
                            
                            <div class="mb-3">
                                <span class="badge-status <?php echo $class_badge; ?> px-3 py-1"><?php echo $classification; ?> Level</span>
                            </div>
                            
                            <div class="text-start small border-top pt-3">
                                <div class="d-flex justify-content-between mb-1 text-muted">
                                    <span>Skills Proficiency (30 max):</span>
                                    <strong class="text-dark"><?php echo $skill_score_pts; ?> / 30</strong>
                                </div>
                                <div class="d-flex justify-content-between mb-1 text-muted">
                                    <span>Certifications (25 max):</span>
                                    <strong class="text-dark"><?php echo $cert_score_pts; ?> / 25</strong>
                                </div>
                                <div class="d-flex justify-content-between mb-1 text-muted">
                                    <span>Projects (25 max):</span>
                                    <strong class="text-dark"><?php echo $project_score_pts; ?> / 25</strong>
                                </div>
                                <div class="d-flex justify-content-between text-muted">
                                    <span>Internships (20 max):</span>
                                    <strong class="text-dark"><?php echo $internship_score_pts; ?> / 20</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Talent Readiness & Portfolio Counters -->
                <div class="col-lg-8">
                    <!-- Readiness Banner -->
                    <div class="p-3 bg-white rounded-3 border mb-3 shadow-sm d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="small text-muted fw-bold text-uppercase">Skill Readiness Tier:</span>
                                <span class="badge-status <?php echo $readiness_badge; ?>"><?php echo $readiness; ?></span>
                            </div>
                            <p class="small text-muted mb-0"><?php echo $readiness_desc; ?></p>
                        </div>
                        <a href="skill-analysis.php" class="btn btn-sm btn-primary">
                            <i class="bi bi-graph-up-arrow me-1"></i> Analyze Gaps
                        </a>
                    </div>

                    <!-- 4 Counter Grid -->
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="stat-card">
                                <div>
                                    <div class="stat-label">Acquired Skills</div>
                                    <div class="stat-val"><?php echo $total_skills; ?></div>
                                    <a href="skills.php" class="small text-primary text-decoration-none">Manage Skills &rarr;</a>
                                </div>
                                <div class="stat-icon-wrapper bg-primary bg-opacity-10 text-primary">
                                    <i class="bi bi-tools"></i>
                                </div>
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="stat-card">
                                <div>
                                    <div class="stat-label">Certifications</div>
                                    <div class="stat-val"><?php echo $total_certs; ?></div>
                                    <span class="small text-success fw-medium"><?php echo $verified_certs; ?> Verified</span>
                                </div>
                                <div class="stat-icon-wrapper bg-success bg-opacity-10 text-success">
                                    <i class="bi bi-patch-check"></i>
                                </div>
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="stat-card">
                                <div>
                                    <div class="stat-label">Projects Built</div>
                                    <div class="stat-val"><?php echo $total_projects; ?></div>
                                    <a href="projects.php" class="small text-primary text-decoration-none">View Projects &rarr;</a>
                                </div>
                                <div class="stat-icon-wrapper bg-warning bg-opacity-10 text-warning">
                                    <i class="bi bi-code-square"></i>
                                </div>
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="stat-card">
                                <div>
                                    <div class="stat-label">Internships</div>
                                    <div class="stat-val"><?php echo $total_internships; ?></div>
                                    <a href="internships.php" class="small text-primary text-decoration-none">View Experiences &rarr;</a>
                                </div>
                                <div class="stat-icon-wrapper bg-info bg-opacity-10 text-info">
                                    <i class="bi bi-briefcase"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Highlights Banner -->
                    <div class="p-3 bg-white rounded-3 border mt-3 d-flex justify-content-between align-items-center flex-wrap gap-2 shadow-sm">
                        <div>
                            <span class="small text-muted d-block">Strongest Evaluated Competency:</span>
                            <strong class="text-dark fs-6"><i class="bi bi-award-fill text-warning me-1"></i><?php echo htmlspecialchars($strongest_skill); ?></strong>
                        </div>
                        <a href="recommendations.php" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-lightbulb me-1"></i> Next Steps
                        </a>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="row g-4">
                <!-- Skill Category Breakdown Chart -->
                <div class="col-lg-6">
                    <div class="custom-card h-100 mb-0">
                        <div class="custom-card-header">
                            <span><i class="bi bi-pie-chart text-primary me-2"></i>My Skills by Category</span>
                        </div>
                        <div class="custom-card-body" style="height: 280px; position: relative;">
                            <?php if (empty($cat_labels)): ?>
                                <div class="empty-state py-4">
                                    <div class="empty-state-icon"><i class="bi bi-pie-chart"></i></div>
                                    <div class="empty-state-title">No Skills Added Yet</div>
                                    <p class="empty-state-desc">Add your technical skills to generate category breakdown charts.</p>
                                    <a href="skills.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i> Add Skills</a>
                                </div>
                            <?php else: ?>
                                <canvas id="studentSkillCategoryChart"></canvas>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Certificate Status Breakdown Chart -->
                <div class="col-lg-6">
                    <div class="custom-card h-100 mb-0">
                        <div class="custom-card-header">
                            <span><i class="bi bi-patch-check text-success me-2"></i>Certificates Verification Breakdown</span>
                        </div>
                        <div class="custom-card-body" style="height: 280px; position: relative;">
                            <?php if ($total_certs == 0): ?>
                                <div class="empty-state py-4">
                                    <div class="empty-state-icon"><i class="bi bi-patch-check"></i></div>
                                    <div class="empty-state-title">No Certificates Uploaded</div>
                                    <p class="empty-state-desc">Upload certificates from accredited courses for faculty verification.</p>
                                    <a href="certifications.php" class="btn btn-primary btn-sm"><i class="bi bi-cloud-arrow-up me-1"></i> Upload Certificate</a>
                                </div>
                            <?php else: ?>
                                <canvas id="studentCertStatusChart"></canvas>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        </main>
        
        <?php include '../footer.php'; ?>
    </div>
</div>

<!-- Chart.js Scripts -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    <?php if (!empty($cat_labels)): ?>
    const ctx1 = document.getElementById('studentSkillCategoryChart').getContext('2d');
    new Chart(ctx1, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($cat_labels); ?>,
            datasets: [{
                data: <?php echo json_encode($cat_data); ?>,
                backgroundColor: ['#1d4ed8', '#10b981', '#f59e0b', '#8b5cf6', '#ef4444', '#0284c7', '#ec4899', '#64748b'],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, padding: 15, font: { family: 'Inter', size: 12 } } }
            }
        }
    });
    <?php endif; ?>

    <?php if ($total_certs > 0): ?>
    const ctx2 = document.getElementById('studentCertStatusChart').getContext('2d');
    new Chart(ctx2, {
        type: 'pie',
        data: {
            labels: ['Verified', 'Pending', 'Rejected'],
            datasets: [{
                data: [<?php echo $verified_certs; ?>, <?php echo $pending_certs; ?>, <?php echo $rejected_certs; ?>],
                backgroundColor: ['#10b981', '#f59e0b', '#ef4444'],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, padding: 15, font: { family: 'Inter', size: 12 } } }
            }
        }
    });
    <?php endif; ?>
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>script.js"></script>
</body>
</html>
