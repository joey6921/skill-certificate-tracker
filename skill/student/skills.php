<?php
/*
  File: student/skills.php
  Purpose: Manage individual student skills inventory and proficiency claims.
  Database Tables: student_skills, skills, student_profiles, faculty_profiles
  Operations: Adds new skills from master catalog, updates proficiency levels (Beginner, Intermediate, Advanced), and removes skills.
*/

require_once '../database.php';
check_auth(['student']);

$user_id = $_SESSION['user_id'];

// Fetch student profile ID
$p_stmt = $conn->prepare("SELECT id FROM student_profiles WHERE user_id = ?");
$p_stmt->bind_param("i", $user_id);
$p_stmt->execute();
$student_id = $p_stmt->get_result()->fetch_assoc()['id'];

$msg = '';
$msg_type = '';

// Handle Add Skill
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_skill_btn'])) {
    $skill_id    = (int)$_POST['skill_id'];
    $skill_level = trim($_POST['skill_level']);

    if (empty($skill_id) || empty($skill_level)) {
        $msg = "Please select a skill and proficiency level.";
        $msg_type = "danger";
    } else {
        // Check if student already added this skill
        $chk = $conn->prepare("SELECT id FROM student_skills WHERE student_id = ? AND skill_id = ?");
        $chk->bind_param("ii", $student_id, $skill_id);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            $msg = "You have already added this skill to your portfolio.";
            $msg_type = "warning";
        } else {
            $ins = $conn->prepare("INSERT INTO student_skills (student_id, skill_id, skill_level, is_verified) VALUES (?, ?, ?, 0)");
            $ins->bind_param("iis", $student_id, $skill_id, $skill_level);
            if ($ins->execute()) {
                $msg = "Skill added successfully to your portfolio!";
                $msg_type = "success";
            } else {
                $msg = "Error adding skill: " . $conn->error;
                $msg_type = "danger";
            }
        }
    }
}

// Handle Update Skill Level
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_skill_btn'])) {
    $student_skill_id = (int)$_POST['student_skill_id'];
    $new_level        = trim($_POST['skill_level']);

    $upd = $conn->prepare("UPDATE student_skills SET skill_level = ? WHERE id = ? AND student_id = ?");
    $upd->bind_param("sii", $new_level, $student_skill_id, $student_id);
    if ($upd->execute()) {
        $msg = "Skill proficiency level updated!";
        $msg_type = "success";
    }
}

// Handle Delete Skill
if (isset($_GET['delete_id'])) {
    $del_id = (int)$_GET['delete_id'];
    $del = $conn->prepare("DELETE FROM student_skills WHERE id = ? AND student_id = ?");
    $del->bind_param("ii", $del_id, $student_id);
    $del->execute();
    header("Location: skills.php?msg=Skill+removed+from+portfolio");
    exit;
}

if (isset($_GET['msg'])) {
    $msg = $_GET['msg'];
    $msg_type = "success";
}

// Fetch all available master skills for the dropdown (excluding already added)
$available_skills = $conn->query("SELECT * FROM skills WHERE id NOT IN (SELECT skill_id FROM student_skills WHERE student_id = $student_id) ORDER BY category, skill_name");

// Fetch student's current skills
$my_skills = $conn->query("SELECT ss.*, s.skill_name, s.category, fp.full_name as faculty_name 
                          FROM student_skills ss 
                          JOIN skills s ON ss.skill_id = s.id 
                          LEFT JOIN faculty_profiles fp ON ss.verified_by = fp.id 
                          WHERE ss.student_id = $student_id 
                          ORDER BY s.category ASC, s.skill_name ASC");

$page_title = "My Skills";
include '../header.php';
?>

<div class="app-container">
    <?php include '../sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../navbar.php'; ?>
        
        <main class="page-content">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div class="page-header mb-0">
                    <h3 class="page-title">My Skills Portfolio</h3>
                    <p class="page-subtitle">Record your technical and domain competencies to boost your Institutional Skill Score.</p>
                </div>
                <button type="button" class="btn btn-primary btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#addSkillModal">
                    <i class="bi bi-plus-circle me-1"></i> Add New Skill
                </button>
            </div>

            <?php if (!empty($msg)): ?>
                <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show small mb-4" role="alert">
                    <i class="bi bi-info-circle-fill me-1"></i>
                    <div><?php echo $msg; ?></div>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Skills List Table -->
            <div class="custom-card">
                <div class="custom-card-header">
                    <span><i class="bi bi-tools text-primary me-2"></i>My Acquired Skills (<?php echo $my_skills->num_rows; ?>)</span>
                </div>
                <div class="table-responsive">
                    <table class="table custom-table">
                        <thead>
                            <tr>
                                <th>Skill Name</th>
                                <th>Category</th>
                                <th>Proficiency Level</th>
                                <th>Faculty Verification</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($my_skills->num_rows > 0): ?>
                                <?php while ($sk = $my_skills->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <strong class="text-dark"><?php echo htmlspecialchars($sk['skill_name']); ?></strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-secondary border"><?php echo htmlspecialchars($sk['category']); ?></span>
                                        </td>
                                        <td>
                                            <?php 
                                            $lvl = $sk['skill_level'];
                                            $badge_class = 'badge-primary-soft';
                                            if ($lvl === 'Intermediate') $badge_class = 'badge-primary-soft text-primary';
                                            if ($lvl === 'Advanced') $badge_class = 'badge-verified text-success';
                                            ?>
                                            <span class="badge-status <?php echo $badge_class; ?>">
                                                <?php echo htmlspecialchars($lvl); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($sk['is_verified']): ?>
                                                <span class="badge-status badge-verified">
                                                    <i class="bi bi-patch-check-fill"></i> Verified <?php echo !empty($sk['faculty_name']) ? 'by ' . htmlspecialchars($sk['faculty_name']) : ''; ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge-status badge-secondary-soft text-muted">
                                                    <i class="bi bi-hourglass"></i> Self-Claimed
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <button class="btn btn-outline-primary btn-sm py-1 px-2 me-1" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $sk['id']; ?>">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <a href="skills.php?delete_id=<?php echo $sk['id']; ?>" class="btn btn-light text-danger btn-sm py-1 px-2 border" onclick="return confirmDelete('Remove this skill from your portfolio?');">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </td>
                                    </tr>

                                    <!-- Edit Skill Modal -->
                                    <div class="modal fade" id="editModal<?php echo $sk['id']; ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Update Proficiency: <?php echo htmlspecialchars($sk['skill_name']); ?></h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form action="skills.php" method="POST">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="student_skill_id" value="<?php echo $sk['id']; ?>">
                                                        <div class="mb-3">
                                                            <label class="form-label">Proficiency Level</label>
                                                            <select name="skill_level" class="form-select" required>
                                                                <option value="Beginner" <?php echo ($sk['skill_level'] === 'Beginner') ? 'selected' : ''; ?>>Beginner (Basic understanding)</option>
                                                                <option value="Intermediate" <?php echo ($sk['skill_level'] === 'Intermediate') ? 'selected' : ''; ?>>Intermediate (Practical project application)</option>
                                                                <option value="Advanced" <?php echo ($sk['skill_level'] === 'Advanced') ? 'selected' : ''; ?>>Advanced (Deep mastery & problem solving)</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" name="edit_skill_btn" class="btn btn-primary">Update Level</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5">
                                        <div class="empty-state py-5">
                                            <div class="empty-state-icon"><i class="bi bi-tools"></i></div>
                                            <div class="empty-state-title">No Skills Added Yet</div>
                                            <p class="empty-state-desc">Add programming languages, frameworks, and technical skills to your portfolio.</p>
                                            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addSkillModal">
                                                <i class="bi bi-plus-circle me-1"></i> Add Your First Skill
                                            </button>
                                        </div>
                                    </td>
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

<!-- Add Skill Modal -->
<div class="modal fade" id="addSkillModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-plus-circle text-primary me-2"></i>Add Skill to Portfolio</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="skills.php" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="skill_id" class="form-label">Select Master Skill</label>
                        <select name="skill_id" id="skill_id" class="form-select" required>
                            <option value="">-- Choose a skill from catalog --</option>
                            <?php 
                            $current_cat = '';
                            while ($askill = $available_skills->fetch_assoc()): 
                                if ($current_cat !== $askill['category']) {
                                    if ($current_cat !== '') echo '</optgroup>';
                                    $current_cat = $askill['category'];
                                    echo '<optgroup label="' . htmlspecialchars($current_cat) . '">';
                                }
                            ?>
                                <option value="<?php echo $askill['id']; ?>"><?php echo htmlspecialchars($askill['skill_name']); ?></option>
                            <?php endwhile; 
                            if ($current_cat !== '') echo '</optgroup>';
                            ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="skill_level" class="form-label">Proficiency Level</label>
                        <select name="skill_level" id="skill_level" class="form-select" required>
                            <option value="Beginner">Beginner (Foundational)</option>
                            <option value="Intermediate" selected>Intermediate (Applied in Projects)</option>
                            <option value="Advanced">Advanced (Extensive Knowledge)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_skill_btn" class="btn btn-primary">
                        <i class="bi bi-check-circle me-1"></i> Add Skill
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>script.js"></script>
</body>
</html>
