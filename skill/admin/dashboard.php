<?php
/*
  File: admin/dashboard.php
  Purpose: Main administrative dashboard displaying college-wide statistics and Chart.js analytics.
  Database Tables: users, student_profiles, faculty_profiles, companies, skills, certifications, shortlists, recruiter_searches, student_skills, projects, internships
  Operations: Aggregates counts, calculates average student skill score, and builds charts for skill supply vs recruiter demand.
*/

require_once '../database.php';
check_auth(['admin']);

// 1. Total counts
$total_students = $conn->query("SELECT COUNT(*) as c FROM student_profiles")->fetch_assoc()['c'] ?? 0;
$total_faculty  = $conn->query("SELECT COUNT(*) as c FROM faculty_profiles")->fetch_assoc()['c'] ?? 0;
$total_companies= $conn->query("SELECT COUNT(*) as c FROM companies")->fetch_assoc()['c'] ?? 0;
$total_skills   = $conn->query("SELECT COUNT(*) as c FROM skills")->fetch_assoc()['c'] ?? 0;

// 2. Certificate counts
$pending_certs  = $conn->query("SELECT COUNT(*) as c FROM certifications WHERE status = 'Pending'")->fetch_assoc()['c'] ?? 0;
$verified_certs = $conn->query("SELECT COUNT(*) as c FROM certifications WHERE status = 'Verified'")->fetch_assoc()['c'] ?? 0;
$rejected_certs = $conn->query("SELECT COUNT(*) as c FROM certifications WHERE status = 'Rejected'")->fetch_assoc()['c'] ?? 0;

// 3. Shortlists count
$total_shortlists = $conn->query("SELECT COUNT(*) as c FROM shortlists")->fetch_assoc()['c'] ?? 0;

// 4. Calculate Average College Skill Score across all students
// Skill Score Formula:
// Skills (max 30): Count of skills * 4 (capped at 30)
// Certs (max 25): Verified certs * 10, Pending * 2 (capped at 25)
// Projects (max 25): Projects * 8 (capped at 25)
// Internships (max 20): Internships * 10 (capped at 20)
$students_res = $conn->query("SELECT id FROM student_profiles");
$total_score_sum = 0;
$student_count_for_avg = 0;

while ($st = $students_res->fetch_assoc()) {
    $st_id = $st['id'];
    
    // Skills pts
    $sk_cnt = $conn->query("SELECT COUNT(*) as c FROM student_skills WHERE student_id = $st_id")->fetch_assoc()['c'] ?? 0;
    $sk_pts = min(30, $sk_cnt * 4);
    
    // Certs pts
    $v_cert = $conn->query("SELECT COUNT(*) as c FROM certifications WHERE student_id = $st_id AND status = 'Verified'")->fetch_assoc()['c'] ?? 0;
    $p_cert = $conn->query("SELECT COUNT(*) as c FROM certifications WHERE student_id = $st_id AND status = 'Pending'")->fetch_assoc()['c'] ?? 0;
    $cert_pts = min(25, ($v_cert * 10) + ($p_cert * 2));
    
    // Projects pts
    $pr_cnt = $conn->query("SELECT COUNT(*) as c FROM projects WHERE student_id = $st_id")->fetch_assoc()['c'] ?? 0;
    $pr_pts = min(25, $pr_cnt * 8);
    
    // Internships pts
    $in_cnt = $conn->query("SELECT COUNT(*) as c FROM internships WHERE student_id = $st_id")->fetch_assoc()['c'] ?? 0;
    $in_pts = min(20, $in_cnt * 10);
    
    $score = $sk_pts + $cert_pts + $pr_pts + $in_pts;
    $total_score_sum += $score;
    $student_count_for_avg++;
}

$avg_skill_score = ($student_count_for_avg > 0) ? round($total_score_sum / $student_count_for_avg, 1) : 0;

// 5. Chart 1: Skills by Category
$cat_query = "SELECT s.category, COUNT(ss.id) as total_count 
              FROM skills s 
              LEFT JOIN student_skills ss ON s.id = ss.skill_id 
              GROUP BY s.category";
$cat_res = $conn->query($cat_query);
$cat_labels = [];
$cat_data   = [];
while ($row = $cat_res->fetch_assoc()) {
    $cat_labels[] = $row['category'];
    $cat_data[]   = (int)$row['total_count'];
}

// 6. Chart 2: Top 5 Most Popular Student Skills
$top_skills_query = "SELECT s.skill_name, COUNT(ss.id) as student_count 
                     FROM skills s 
                     JOIN student_skills ss ON s.id = ss.skill_id 
                     GROUP BY s.id, s.skill_name 
                     ORDER BY student_count DESC LIMIT 5";
$top_skills_res = $conn->query($top_skills_query);
$top_skill_labels = [];
$top_skill_data   = [];
while ($row = $top_skills_res->fetch_assoc()) {
    $top_skill_labels[] = $row['skill_name'];
    $top_skill_data[]   = (int)$row['student_count'];
}

// 7. Chart 3: Top 5 Most Requested Skills by Recruiters (from recruiter_searches)
$demand_query = "SELECT searched_skill, COUNT(*) as search_count 
                 FROM recruiter_searches 
                 GROUP BY searched_skill 
                 ORDER BY search_count DESC LIMIT 5";
$demand_res = $conn->query($demand_query);
$demand_labels = [];
$demand_data   = [];
while ($row = $demand_res->fetch_assoc()) {
    $demand_labels[] = $row['searched_skill'];
    $demand_data[]   = (int)$row['search_count'];
}

// Recent Recruiter Searches Table
$recent_searches_res = $conn->query("SELECT rs.*, c.company_name 
                                    FROM recruiter_searches rs 
                                    LEFT JOIN companies c ON rs.company_id = c.id 
                                    ORDER BY rs.searched_at DESC LIMIT 5");

$page_title = "Admin Dashboard & College Analytics";
include '../header.php';
?>

<div class="app-container">
    <?php include '../sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../navbar.php'; ?>
        
        <main class="page-content">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h3 class="fw-bold text-dark mb-1">Campus Skill & Recruitment Intelligence</h3>
                    <p class="text-muted small mb-0">Overview of institutional talent pool, certification verification, and corporate recruiter demand.</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="students.php" class="btn btn-primary btn-sm"><i class="bi bi-person-plus me-1"></i> Add Student</a>
                    <a href="reset-password.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-key me-1"></i> Reset Password</a>
                </div>
            </div>

            <!-- Top KPI Cards -->
            <div class="row g-3 mb-4">
                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card border-start border-4 border-primary">
                        <div>
                            <div class="stat-label">Total Students</div>
                            <div class="stat-val"><?php echo $total_students; ?></div>
                            <span class="small text-muted">Registered learners</span>
                        </div>
                        <div class="stat-icon-wrapper bg-primary bg-opacity-10 text-primary">
                            <i class="bi bi-mortarboard"></i>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card border-start border-4 border-success">
                        <div>
                            <div class="stat-label">Average Skill Score</div>
                            <div class="stat-val"><?php echo $avg_skill_score; ?><span class="fs-6 text-muted">/100</span></div>
                            <span class="small text-success fw-medium">College-wide readiness</span>
                        </div>
                        <div class="stat-icon-wrapper bg-success bg-opacity-10 text-success">
                            <i class="bi bi-graph-up-arrow"></i>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card border-start border-4 border-warning">
                        <div>
                            <div class="stat-label">Pending Verifications</div>
                            <div class="stat-val"><?php echo $pending_certs; ?></div>
                            <span class="small text-warning fw-medium">Requires faculty review</span>
                        </div>
                        <div class="stat-icon-wrapper bg-warning bg-opacity-10 text-warning">
                            <i class="bi bi-hourglass-split"></i>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card border-start border-4 border-info">
                        <div>
                            <div class="stat-label">Recruiter Shortlists</div>
                            <div class="stat-val"><?php echo $total_shortlists; ?></div>
                            <span class="small text-info fw-medium">Candidate selections</span>
                        </div>
                        <div class="stat-icon-wrapper bg-info bg-opacity-10 text-info">
                            <i class="bi bi-bookmark-star"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Second Row of Mini KPIs -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="p-3 bg-white rounded-3 border d-flex align-items-center justify-content-between shadow-sm">
                        <div>
                            <span class="text-muted small d-block">Faculty Evaluators</span>
                            <span class="fw-bold fs-5"><?php echo $total_faculty; ?> Active Staff</span>
                        </div>
                        <a href="faculty.php" class="btn btn-sm btn-outline-primary">View</a>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 bg-white rounded-3 border d-flex align-items-center justify-content-between shadow-sm">
                        <div>
                            <span class="text-muted small d-block">Partner Companies</span>
                            <span class="fw-bold fs-5"><?php echo $total_companies; ?> Registered</span>
                        </div>
                        <a href="companies.php" class="btn btn-sm btn-outline-primary">View</a>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 bg-white rounded-3 border d-flex align-items-center justify-content-between shadow-sm">
                        <div>
                            <span class="text-muted small d-block">Master Skills Defined</span>
                            <span class="fw-bold fs-5"><?php echo $total_skills; ?> Skills</span>
                        </div>
                        <a href="skills.php" class="btn btn-sm btn-outline-primary">Manage</a>
                    </div>
                </div>
            </div>

            <!-- Visual Analytics Charts with Chart.js -->
            <div class="row g-4 mb-4">
                <!-- Chart 1: Student Skill Distribution by Category -->
                <div class="col-lg-6">
                    <div class="custom-card h-100">
                        <div class="custom-card-header">
                            <span><i class="bi bi-pie-chart text-primary me-2"></i>Skills Acquired by Category</span>
                        </div>
                        <div class="custom-card-body">
                            <canvas id="categoryChart" height="230"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Chart 2: Certification Verification Status Breakdown -->
                <div class="col-lg-6">
                    <div class="custom-card h-100">
                        <div class="custom-card-header">
                            <span><i class="bi bi-patch-check text-success me-2"></i>Certification Verification Status</span>
                        </div>
                        <div class="custom-card-body">
                            <canvas id="certStatusChart" height="230"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Chart 3: Most Popular Student Skills -->
                <div class="col-lg-6">
                    <div class="custom-card h-100">
                        <div class="custom-card-header">
                            <span><i class="bi bi-bar-chart text-info me-2"></i>Top 5 Skills in Student Pool (Supply)</span>
                        </div>
                        <div class="custom-card-body">
                            <canvas id="popularSkillsChart" height="220"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Chart 4: Recruiter Demand Insights -->
                <div class="col-lg-6">
                    <div class="custom-card h-100">
                        <div class="custom-card-header">
                            <span><i class="bi bi-graph-up text-danger me-2"></i>Top 5 Recruiter-Demanded Skills (Demand)</span>
                        </div>
                        <div class="custom-card-body">
                            <canvas id="recruiterDemandChart" height="220"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Recruiter Search Trends -->
            <div class="custom-card">
                <div class="custom-card-header">
                    <span><i class="bi bi-search text-primary me-2"></i>Recent Corporate Recruiter Search Queries</span>
                    <span class="badge bg-primary-subtle text-primary">Live Recruiter Feed</span>
                </div>
                <div class="table-responsive">
                    <table class="table custom-table">
                        <thead>
                            <tr>
                                <th>Recruiter / Company</th>
                                <th>Searched Skill</th>
                                <th>Minimum Level Required</th>
                                <th>Verified Only Filter</th>
                                <th>Search Timestamp</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recent_searches_res->num_rows > 0): ?>
                                <?php while ($s = $recent_searches_res->fetch_assoc()): ?>
                                    <tr>
                                        <td class="fw-semibold text-dark">
                                            <i class="bi bi-building me-1 text-secondary"></i>
                                            <?php echo htmlspecialchars($s['company_name'] ?? 'Guest Recruiter'); ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary"><?php echo htmlspecialchars($s['searched_skill']); ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($s['minimum_level']); ?></span>
                                        </td>
                                        <td>
                                            <?php if ($s['verified_only']): ?>
                                                <span class="badge bg-success-subtle text-success"><i class="bi bi-check2"></i> Yes</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary-subtle text-secondary">No</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-muted small">
                                            <?php echo date('d M Y, h:i A', strtotime($s['searched_at'])); ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-3">No recruiter searches recorded yet.</td>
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

<!-- Chart.js Configuration Scripts -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Category Chart (Doughnut)
    const catCtx = document.getElementById('categoryChart').getContext('2d');
    new Chart(catCtx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($cat_labels); ?>,
            datasets: [{
                data: <?php echo json_encode($cat_data); ?>,
                backgroundColor: ['#3b82f6', '#10b981', '#f59e0b', '#8b5cf6', '#ef4444', '#06b6d4', '#ec4899', '#64748b'],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, padding: 15 } }
            }
        }
    });

    // 2. Certificate Status Chart (Pie)
    const certCtx = document.getElementById('certStatusChart').getContext('2d');
    new Chart(certCtx, {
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
                legend: { position: 'bottom', labels: { boxWidth: 12, padding: 15 } }
            }
        }
    });

    // 3. Top Popular Student Skills (Bar)
    const popCtx = document.getElementById('popularSkillsChart').getContext('2d');
    new Chart(popCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($top_skill_labels); ?>,
            datasets: [{
                label: 'Students Possessing Skill',
                data: <?php echo json_encode($top_skill_data); ?>,
                backgroundColor: '#3b82f6',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1 } }
            },
            plugins: {
                legend: { display: false }
            }
        }
    });

    // 4. Recruiter Demand Chart (Bar)
    const demCtx = document.getElementById('recruiterDemandChart').getContext('2d');
    new Chart(demCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($demand_labels); ?>,
            datasets: [{
                label: 'Search Frequency by Recruiters',
                data: <?php echo json_encode($demand_data); ?>,
                backgroundColor: '#f59e0b',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1 } }
            },
            plugins: {
                legend: { display: false }
            }
        }
    });
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>script.js"></script>
</body>
</html>
