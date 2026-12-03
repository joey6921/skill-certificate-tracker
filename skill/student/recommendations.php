<?php
/*
  File: student/recommendations.php
  Purpose: Rule-based learning suggestions and course pathways mapped to student skill gaps.
  Database Tables: student_skills, skills, learning_resources, student_profiles
  Operations: Identifies missing skills across industry tracks and recommends curated study resources.
*/

require_once '../database.php';
check_auth(['student']);

$user_id = $_SESSION['user_id'];

$p_stmt = $conn->prepare("SELECT id FROM student_profiles WHERE user_id = ?");
$p_stmt->bind_param("i", $user_id);
$p_stmt->execute();
$student_id = $p_stmt->get_result()->fetch_assoc()['id'];

// 1. Fetch student's acquired skills
$my_skills_res = $conn->query("SELECT s.skill_name 
                               FROM student_skills ss 
                               JOIN skills s ON ss.skill_id = s.id 
                               WHERE ss.student_id = $student_id");
$acquired_skills = [];
while ($row = $my_skills_res->fetch_assoc()) {
    $acquired_skills[] = strtolower(trim($row['skill_name']));
}

// 2. Identify missing skills from the institutional catalog
$all_resources_res = $conn->query("SELECT * FROM learning_resources ORDER BY skill_name ASC");

$recommendations = [];
$mastered_resources = [];

while ($res = $all_resources_res->fetch_assoc()) {
    $skill_name = $res['skill_name'];
    if (!in_array(strtolower($skill_name), $acquired_skills)) {
        $recommendations[] = $res;
    } else {
        $mastered_resources[] = $res;
    }
}

$page_title = "Learning Recommendations";
include '../header.php';
?>

<div class="app-container">
    <?php include '../sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../navbar.php'; ?>
        
        <main class="page-content">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h3 class="fw-bold text-dark mb-1">Tailored Learning Recommendations</h3>
                    <p class="text-muted small mb-0">Rule-based recommendations automatically suggested based on your detected skill gaps.</p>
                </div>
                <a href="skill-analysis.php" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-graph-up-arrow me-1"></i> View Gap Analysis
                </a>
            </div>

            <!-- Priority Recommendations (Based on Gaps) -->
            <div class="custom-card mb-4">
                <div class="custom-card-header bg-white">
                    <span>
                        <i class="bi bi-lightbulb-fill text-warning me-2"></i>
                        Priority Upskilling Pathways (Missing Skills)
                    </span>
                    <span class="badge bg-danger-subtle text-danger"><?php echo count($recommendations); ?> Suggested Courses</span>
                </div>
                <div class="custom-card-body">
                    <?php if (!empty($recommendations)): ?>
                        <div class="row g-3">
                            <?php foreach ($recommendations as $rec): ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="p-3 bg-light rounded-3 border h-100 d-flex flex-column justify-content-between shadow-sm">
                                        <div>
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <span class="badge bg-danger-subtle text-danger">Missing: <?php echo htmlspecialchars($rec['skill_name']); ?></span>
                                                <span class="badge bg-white text-secondary border small"><?php echo htmlspecialchars($rec['level']); ?></span>
                                            </div>
                                            <h6 class="fw-bold text-dark mb-2"><?php echo htmlspecialchars($rec['title']); ?></h6>
                                            <div class="small text-muted mb-3">
                                                <i class="bi bi-collection-play text-primary me-1"></i>
                                                Platform: <strong><?php echo htmlspecialchars($rec['platform']); ?></strong>
                                            </div>
                                        </div>
                                        <div>
                                            <a href="<?php echo htmlspecialchars($rec['resource_url']); ?>" target="_blank" class="btn btn-sm btn-primary w-100">
                                                <i class="bi bi-box-arrow-up-right me-1"></i> Start Learning
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4 text-success">
                            <i class="bi bi-check-circle-fill fs-1 d-block mb-2"></i>
                            <h5>Outstanding! No major skill gaps detected.</h5>
                            <p class="small text-muted">You have acquired foundational proficiencies across all core domain catalog skills.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Mastered Skill Refresher Resources -->
            <?php if (!empty($mastered_resources)): ?>
                <div class="custom-card">
                    <div class="custom-card-header">
                        <span><i class="bi bi-check-all text-success me-2"></i>Advanced References for Acquired Skills</span>
                    </div>
                    <div class="custom-card-body">
                        <div class="row g-3">
                            <?php foreach ($mastered_resources as $mrec): ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="p-3 bg-white rounded-3 border h-100 d-flex flex-column justify-content-between">
                                        <div>
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <span class="badge bg-success-subtle text-success">Acquired: <?php echo htmlspecialchars($mrec['skill_name']); ?></span>
                                                <span class="badge bg-light text-secondary border small"><?php echo htmlspecialchars($mrec['level']); ?></span>
                                            </div>
                                            <h6 class="fw-bold text-dark mb-2"><?php echo htmlspecialchars($mrec['title']); ?></h6>
                                            <div class="small text-muted mb-3">
                                                <i class="bi bi-collection-play text-success me-1"></i>
                                                Provider: <strong><?php echo htmlspecialchars($mrec['platform']); ?></strong>
                                            </div>
                                        </div>
                                        <div>
                                            <a href="<?php echo htmlspecialchars($mrec['resource_url']); ?>" target="_blank" class="btn btn-sm btn-outline-secondary w-100">
                                                <i class="bi bi-box-arrow-up-right me-1"></i> Advanced Reference
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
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
