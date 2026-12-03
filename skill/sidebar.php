<?php
/*
  File: sidebar.php
  Purpose: Role-based navigation sidebar for Skill Certificate Tracker.
*/
$current_page = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? 'guest';
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <a href="<?php echo BASE_URL; ?>" class="brand">
            <div class="brand-icon-wrapper">
                <i class="bi bi-mortarboard-fill"></i>
            </div>
            <div class="brand-title">
                <span class="main-title">Skill Tracker</span>
                <span class="sub-title">Certificate & Talent</span>
            </div>
        </a>
    </div>
    
    <div class="sidebar-nav-container">
        <ul class="sidebar-nav">
            <!-- STUDENT NAVIGATION -->
            <?php if ($role === 'student'): ?>
                <li class="nav-header">Main Menu</li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>student/dashboard.php" class="nav-link <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
                        <i class="bi bi-speedometer2"></i> <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>student/profile.php" class="nav-link <?php echo ($current_page == 'profile.php') ? 'active' : ''; ?>">
                        <i class="bi bi-person-badge"></i> <span>My Profile</span>
                    </a>
                </li>
                
                <li class="nav-header">Talent Portfolio</li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>student/skills.php" class="nav-link <?php echo ($current_page == 'skills.php') ? 'active' : ''; ?>">
                        <i class="bi bi-tools"></i> <span>My Skills</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>student/certifications.php" class="nav-link <?php echo ($current_page == 'certifications.php') ? 'active' : ''; ?>">
                        <i class="bi bi-patch-check"></i> <span>Certifications</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>student/projects.php" class="nav-link <?php echo ($current_page == 'projects.php') ? 'active' : ''; ?>">
                        <i class="bi bi-code-square"></i> <span>Projects</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>student/internships.php" class="nav-link <?php echo ($current_page == 'internships.php') ? 'active' : ''; ?>">
                        <i class="bi bi-briefcase"></i> <span>Internships</span>
                    </a>
                </li>
                
                <li class="nav-header">Skill Analytics</li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>student/skill-analysis.php" class="nav-link <?php echo ($current_page == 'skill-analysis.php') ? 'active' : ''; ?>">
                        <i class="bi bi-graph-up-arrow"></i> <span>Skill Gap Analysis</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>student/recommendations.php" class="nav-link <?php echo ($current_page == 'recommendations.php') ? 'active' : ''; ?>">
                        <i class="bi bi-lightbulb"></i> <span>Recommendations</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>student/visibility.php" class="nav-link <?php echo ($current_page == 'visibility.php') ? 'active' : ''; ?>">
                        <i class="bi bi-eye"></i> <span>Recruiter Visibility</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>student/change-password.php" class="nav-link <?php echo ($current_page == 'change-password.php') ? 'active' : ''; ?>">
                        <i class="bi bi-shield-lock"></i> <span>Change Password</span>
                    </a>
                </li>

            <!-- FACULTY NAVIGATION -->
            <?php elseif ($role === 'faculty'): ?>
                <li class="nav-header">Faculty Workspace</li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>faculty/dashboard.php" class="nav-link <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
                        <i class="bi bi-speedometer2"></i> <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>faculty/students.php" class="nav-link <?php echo ($current_page == 'students.php') ? 'active' : ''; ?>">
                        <i class="bi bi-people"></i> <span>Department Students</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>faculty/certifications.php" class="nav-link <?php echo ($current_page == 'certifications.php' || $current_page == 'verify.php') ? 'active' : ''; ?>">
                        <i class="bi bi-patch-check"></i> <span>Verify Certificates</span>
                    </a>
                </li>

            <!-- COMPANY NAVIGATION -->
            <?php elseif ($role === 'company'): ?>
                <li class="nav-header">Recruiter Portal</li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>company/dashboard.php" class="nav-link <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
                        <i class="bi bi-speedometer2"></i> <span>Overview</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>company/search.php" class="nav-link <?php echo ($current_page == 'search.php' || $current_page == 'student-profile.php') ? 'active' : ''; ?>">
                        <i class="bi bi-search"></i> <span>Find Students</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>company/shortlisted.php" class="nav-link <?php echo ($current_page == 'shortlisted.php') ? 'active' : ''; ?>">
                        <i class="bi bi-bookmark-star"></i> <span>Shortlisted Talent</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>company/profile.php" class="nav-link <?php echo ($current_page == 'profile.php') ? 'active' : ''; ?>">
                        <i class="bi bi-building"></i> <span>Company Profile</span>
                    </a>
                </li>

            <!-- ADMIN NAVIGATION -->
            <?php elseif ($role === 'admin'): ?>
                <li class="nav-header">Administration</li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>admin/dashboard.php" class="nav-link <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
                        <i class="bi bi-speedometer2"></i> <span>Analytics Dashboard</span>
                    </a>
                </li>
                <li class="nav-header">User Management</li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>admin/students.php" class="nav-link <?php echo ($current_page == 'students.php') ? 'active' : ''; ?>">
                        <i class="bi bi-mortarboard"></i> <span>Manage Students</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>admin/faculty.php" class="nav-link <?php echo ($current_page == 'faculty.php') ? 'active' : ''; ?>">
                        <i class="bi bi-person-badge"></i> <span>Manage Faculty</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>admin/companies.php" class="nav-link <?php echo ($current_page == 'companies.php') ? 'active' : ''; ?>">
                        <i class="bi bi-buildings"></i> <span>Manage Companies</span>
                    </a>
                </li>
                <li class="nav-header">System Data</li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>admin/skills.php" class="nav-link <?php echo ($current_page == 'skills.php') ? 'active' : ''; ?>">
                        <i class="bi bi-tags"></i> <span>Master Skills List</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>admin/certifications.php" class="nav-link <?php echo ($current_page == 'certifications.php') ? 'active' : ''; ?>">
                        <i class="bi bi-patch-check"></i> <span>All Certifications</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>admin/reset-password.php" class="nav-link <?php echo ($current_page == 'reset-password.php') ? 'active' : ''; ?>">
                        <i class="bi bi-key"></i> <span>Reset Passwords</span>
                    </a>
                </li>
            <?php endif; ?>

            <li class="nav-header">Account</li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>logout.php" class="nav-link text-danger">
                    <i class="bi bi-box-arrow-right"></i> <span>Sign Out</span>
                </a>
            </li>
        </ul>
    </div>
</aside>
