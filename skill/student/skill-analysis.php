<?php
/*
  File: student/skill-analysis.php
  Purpose: Rule-Based Skill Gap Analysis comparing student competencies against standardized industry career tracks.
  Database Tables: student_skills, skills, student_profiles
  Operations: Evaluates student's skill portfolio against predefined industry tracks (Web Dev, AI/ML, Cybersecurity, Software Dev, Cloud) and computes Match %.
*/

require_once '../database.php';
check_auth(['student']);

$user_id = $_SESSION['user_id'];

$p_stmt = $conn->prepare("SELECT id FROM student_profiles WHERE user_id = ?");
$p_stmt->bind_param("i", $user_id);
$p_stmt->execute();
$student_id = $p_stmt->get_result()->fetch_assoc()['id'];

// 1. Fetch all skills acquired by this student
$my_skills_res = $conn->query("SELECT s.skill_name 
                               FROM student_skills ss 
                               JOIN skills s ON ss.skill_id = s.id 
                               WHERE ss.student_id = $student_id");
$acquired_skills = [];
while ($row = $my_skills_res->fetch_assoc()) {
    $acquired_skills[] = strtolower(trim($row['skill_name']));
}

// 2. Define Standard Predefined Industry Career Tracks
$career_tracks = [
    'Web Development' => [
        'icon' => 'bi-code-slash',
        'color' => 'primary',
        'description' => 'Frontend & backend development for scalable web applications.',
        'required_skills' => ['HTML', 'CSS', 'JavaScript', 'PHP', 'SQL', 'Git']
    ],
    'AI / Machine Learning' => [
        'icon' => 'bi-cpu-fill',
        'color' => 'success',
        'description' => 'Data engineering, statistical modeling, and machine learning pipelines.',
        'required_skills' => ['Python', 'Statistics', 'Machine Learning', 'SQL', 'Data Analysis']
    ],
    'Cybersecurity & Defense' => [
        'icon' => 'bi-shield-check',
        'color' => 'danger',
        'description' => 'System hardening, network traffic defense, and security analytics.',
        'required_skills' => ['Networking', 'Linux', 'Cybersecurity', 'Web Security', 'SIEM']
    ],
    'Software Development' => [
        'icon' => 'bi-laptop',
        'color' => 'info',
        'description' => 'Core programming, algorithmic problem solving, and software systems.',
        'required_skills' => ['Python', 'SQL', 'Git', 'Data Structures', 'Linux', 'Cloud']
    ],
    'Cloud & DevOps' => [
        'icon' => 'bi-cloud-check-fill',
        'color' => 'warning',
        'description' => 'Infrastructure management, containerized microservices, and deployments.',
        'required_skills' => ['Linux', 'Docker', 'Cloud', 'Networking', 'Git']
    ]
];

// 3. Compute Gap Analysis for each track
$analysis_results = [];
foreach ($career_tracks as $track_name => $track_info) {
    $total_req = count($track_info['required_skills']);
    $matched = [];
    $missing = [];

    foreach ($track_info['required_skills'] as $req) {
        if (in_array(strtolower($req), $acquired_skills)) {
            $matched[] = $req;
        } else {
            $missing[] = $req;
        }
    }

    $match_count = count($matched);
    $match_percentage = ($total_req > 0) ? round(($match_count / $total_req) * 100) : 0;

    $analysis_results[$track_name] = [
        'info' => $track_info,
        'total' => $total_req,
        'match_count' => $match_count,
        'percentage' => $match_percentage,
        'matched' => $matched,
        'missing' => $missing
    ];
}

$page_title = "Skill Gap Analysis";
include '../header.php';
?>

<div class="app-container">
    <?php include '../sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../navbar.php'; ?>
        
        <main class="page-content">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h3 class="fw-bold text-dark mb-1">Rule-Based Skill Gap Analysis</h3>
                    <p class="text-muted small mb-0">Evaluate your current skills against industry career tracks to pinpoint missing competencies.</p>
                </div>
                <a href="recommendations.php" class="btn btn-primary btn-sm">
                    <i class="bi bi-lightbulb me-1"></i> View Learning Recommendations
                </a>
            </div>

            <!-- Algorithm Explanation Banner for Faculty Viva -->
            <div class="alert alert-info border-0 shadow-sm rounded-3 mb-4 p-3 small">
                <div class="d-flex align-items-start gap-2">
                    <i class="bi bi-info-circle-fill fs-5 text-primary mt-1"></i>
                    <div>
                        <strong class="text-dark d-block mb-1">How Skill Gap Analysis is Calculated:</strong>
                        <span class="text-secondary">
                            The platform compares your acquired skills in the <code>student_skills</code> table with industry standard requirements for each track. 
                            <strong>Formula:</strong> <code>Skill Match % = (Acquired Required Skills / Total Track Skills) &times; 100</code>.
                        </span>
                    </div>
                </div>
            </div>

            <!-- Track Analysis Cards -->
            <div class="row g-4">
                <?php foreach ($analysis_results as $track_name => $res): ?>
                    <?php 
                    $pct = $res['percentage'];
                    $prog_class = 'bg-danger';
                    if ($pct >= 75) $prog_class = 'bg-success';
                    elseif ($pct >= 50) $prog_class = 'bg-primary';
                    elseif ($pct >= 25) $prog_class = 'bg-warning';
                    ?>
                    <div class="col-lg-6">
                        <div class="custom-card h-100 d-flex flex-column">
                            <div class="custom-card-header">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi <?php echo $res['info']['icon']; ?> text-<?php echo $res['info']['color']; ?> fs-5"></i>
                                    <span class="fw-bold"><?php echo htmlspecialchars($track_name); ?></span>
                                </div>
                                <span class="badge <?php echo $prog_class; ?> fs-6 px-3 py-1"><?php echo $pct; ?>% Match</span>
                            </div>
                            
                            <div class="custom-card-body flex-grow-1">
                                <p class="text-muted small mb-3"><?php echo htmlspecialchars($res['info']['description']); ?></p>
                                
                                <!-- Progress Bar -->
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between small text-muted mb-1">
                                        <span>Track Readiness</span>
                                        <strong><?php echo $res['match_count']; ?> of <?php echo $res['total']; ?> Skills Acquired</strong>
                                    </div>
                                    <div class="progress" style="height: 10px;">
                                        <div class="progress-bar <?php echo $prog_class; ?>" role="progressbar" style="width: <?php echo $pct; ?>%;" aria-valuenow="<?php echo $pct; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                </div>

                                <!-- Acquired Skills -->
                                <div class="mb-3">
                                    <span class="small fw-bold text-success d-block mb-1">
                                        <i class="bi bi-check-circle-fill me-1"></i>Acquired Skills (<?php echo count($res['matched']); ?>):
                                    </span>
                                    <?php if (!empty($res['matched'])): ?>
                                        <?php foreach ($res['matched'] as $m): ?>
                                            <span class="badge bg-success-subtle text-success me-1 mb-1">
                                                <i class="bi bi-check2"></i> <?php echo htmlspecialchars($m); ?>
                                            </span>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="small text-muted italic">None acquired yet.</span>
                                    <?php endif; ?>
                                </div>

                                <!-- Missing Skills Gaps -->
                                <div>
                                    <span class="small fw-bold text-danger d-block mb-1">
                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>Missing Skill Gaps (<?php echo count($res['missing']); ?>):
                                    </span>
                                    <?php if (!empty($res['missing'])): ?>
                                        <?php foreach ($res['missing'] as $mis): ?>
                                            <span class="badge bg-danger-subtle text-danger me-1 mb-1">
                                                <i class="bi bi-plus-lg"></i> <?php echo htmlspecialchars($mis); ?>
                                            </span>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="badge bg-success text-white small">
                                            <i class="bi bi-trophy"></i> 100% Complete Track Mastery!
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="card-footer bg-light border-top p-3 text-end">
                                <a href="recommendations.php" class="btn btn-sm btn-outline-primary">
                                    Learning Roadmap &rarr;
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        </main>
        
        <?php include '../footer.php'; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>script.js"></script>
</body>
</html>
