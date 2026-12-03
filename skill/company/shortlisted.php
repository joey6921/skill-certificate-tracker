<?php
/*
  File: company/shortlisted.php
  Purpose: Manage corporate talent shortlist and candidate notes for campus placement drives.
  Database Tables: shortlists, student_profiles, student_skills, certifications, projects, internships, companies
  Operations: Displays shortlisted candidates, displays internal recruiter evaluation notes, and allows removal from shortlist.
*/

require_once '../database.php';
check_auth(['company']);

$user_id = $_SESSION['user_id'];

// Fetch Company Profile ID
$c_stmt = $conn->prepare("SELECT id FROM companies WHERE user_id = ?");
$c_stmt->bind_param("i", $user_id);
$c_stmt->execute();
$company_id = $c_stmt->get_result()->fetch_assoc()['id'];

$msg = '';
$msg_type = '';

// Handle Remove from Shortlist
if (isset($_GET['remove_id'])) {
    $del_student_id = (int)$_GET['remove_id'];
    $del = $conn->prepare("DELETE FROM shortlists WHERE company_id = ? AND student_id = ?");
    $del->bind_param("ii", $company_id, $del_student_id);
    $del->execute();
    header("Location: shortlisted.php?msg=Candidate+removed+from+shortlist");
    exit;
}

if (isset($_GET['msg'])) {
    $msg = $_GET['msg'];
    $msg_type = "success";
}

// Fetch Shortlisted Students
$query = "SELECT s.id as shortlist_id, s.notes, s.shortlisted_at, 
          sp.id as student_id, sp.full_name, sp.roll_no, sp.department, sp.semester, sp.cgpa, sp.graduation_year,
          (SELECT COUNT(*) FROM student_skills WHERE student_id = sp.id) as skill_count,
          (SELECT COUNT(*) FROM certifications WHERE student_id = sp.id AND status = 'Verified') as cert_count,
          (SELECT COUNT(*) FROM projects WHERE student_id = sp.id) as project_count,
          (SELECT COUNT(*) FROM internships WHERE student_id = sp.id) as internship_count
          FROM shortlists s 
          JOIN student_profiles sp ON s.student_id = sp.id 
          WHERE s.company_id = $company_id 
          ORDER BY s.shortlisted_at DESC";
$shortlisted_res = $conn->query($query);

$page_title = "Shortlisted Candidates";
include '../header.php';
?>

<div class="app-container">
    <?php include '../sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../navbar.php'; ?>
        
        <main class="page-content">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h3 class="fw-bold text-dark mb-1">Shortlisted Campus Talent</h3>
                    <p class="text-muted small mb-0">Manage candidates selected for technical rounds, interviews, and offer rollouts.</p>
                </div>
                <a href="search.php" class="btn btn-primary btn-sm">
                    <i class="bi bi-search me-1"></i> Search More Talent
                </a>
            </div>

            <?php if (!empty($msg)): ?>
                <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show small" role="alert">
                    <?php echo $msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="custom-card">
                <div class="custom-card-header">
                    <span><i class="bi bi-bookmark-star text-warning me-2"></i>My Shortlisted Candidates (<?php echo $shortlisted_res->num_rows; ?>)</span>
                </div>
                <div class="table-responsive">
                    <table class="table custom-table">
                        <thead>
                            <tr>
                                <th>Candidate Details</th>
                                <th>Department & CGPA</th>
                                <th>Skill Score</th>
                                <th>Recruiter Notes</th>
                                <th>Shortlisted Date</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($shortlisted_res->num_rows > 0): ?>
                                <?php while ($st = $shortlisted_res->fetch_assoc()): ?>
                                    <?php 
                                    $score = min(30, $st['skill_count'] * 4) + min(25, $st['cert_count'] * 10) + min(25, $st['project_count'] * 8) + min(20, $st['internship_count'] * 10);
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark fs-6"><?php echo htmlspecialchars($st['full_name']); ?></div>
                                            <span class="small text-muted"><?php echo htmlspecialchars($st['roll_no']); ?> &bull; Class of <?php echo $st['graduation_year']; ?></span>
                                        </td>
                                        <td>
                                            <div><?php echo htmlspecialchars($st['department']); ?></div>
                                            <span class="badge bg-light text-dark border">CGPA: <?php echo number_format($st['cgpa'], 2); ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary fs-6"><?php echo $score; ?> / 100</span>
                                        </td>
                                        <td class="small text-secondary" style="max-width: 250px;">
                                            <?php echo htmlspecialchars($st['notes'] ?? 'No notes added.'); ?>
                                        </td>
                                        <td class="small text-muted">
                                            <?php echo date('d M Y, h:i A', strtotime($st['shortlisted_at'])); ?>
                                        </td>
                                        <td class="text-end">
                                            <div class="btn-group btn-group-sm">
                                                <a href="student-profile.php?student_id=<?php echo $st['student_id']; ?>" class="btn btn-outline-primary" title="Inspect Profile">
                                                    <i class="bi bi-eye"></i> View Profile
                                                </a>
                                                <a href="shortlisted.php?remove_id=<?php echo $st['student_id']; ?>" class="btn btn-outline-danger" onclick="return confirmDelete('Remove <?php echo addslashes($st['full_name']); ?> from shortlist?');" title="Remove">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-5">
                                        <i class="bi bi-bookmark-x fs-2 d-block mb-2 text-secondary"></i>
                                        <h6>No candidates currently in your shortlist.</h6>
                                        <p class="small mb-0">Use the <a href="search.php">Skill Search</a> tool to discover and shortlist campus talent.</p>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>script.js"></script>
</body>
</html>
