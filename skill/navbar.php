<?php
/*
  File: navbar.php
  Purpose: Top navigation header for logged-in users across all roles.
  Displays institutional branding, current user info, role badge, and quick actions.
*/
$user_name = $_SESSION['user_name'] ?? 'User';
$user_role = $_SESSION['role'] ?? 'guest';
$login_id  = $_SESSION['login_id'] ?? '';

// Role display badges
$role_badge_class = 'badge-primary-soft';
$role_icon = 'bi-person';
if ($user_role === 'faculty') {
    $role_badge_class = 'badge-verified';
    $role_icon = 'bi-patch-check';
} elseif ($user_role === 'company') {
    $role_badge_class = 'badge-pending';
    $role_icon = 'bi-buildings';
} elseif ($user_role === 'admin') {
    $role_badge_class = 'badge-rejected';
    $role_icon = 'bi-shield-check';
}
?>
<header class="top-navbar">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-light btn-sm d-lg-none border" id="sidebarToggle" type="button" aria-label="Toggle Navigation">
            <i class="bi bi-list fs-5"></i>
        </button>
        <span class="navbar-date-badge d-none d-md-inline-flex align-items-center">
            <i class="bi bi-calendar3 me-1 text-primary"></i> <?php echo date('l, d M Y'); ?>
        </span>
    </div>
    
    <div class="d-flex align-items-center gap-2 gap-md-3">
        <span class="badge-status <?php echo $role_badge_class; ?> text-uppercase">
            <i class="bi <?php echo $role_icon; ?>"></i>
            <span><?php echo htmlspecialchars($user_role); ?></span>
        </span>
        
        <div class="dropdown">
            <button class="user-profile-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="user-avatar">
                    <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                </span>
                <span class="fw-semibold text-dark d-none d-sm-inline"><?php echo htmlspecialchars($user_name); ?></span>
                <span class="text-muted small d-none d-md-inline">(<?php echo htmlspecialchars($login_id); ?>)</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li class="px-3 py-2 border-bottom mb-1 bg-light rounded-top">
                    <span class="d-block fw-bold text-dark small"><?php echo htmlspecialchars($user_name); ?></span>
                    <span class="d-block text-muted small"><?php echo htmlspecialchars($login_id); ?> &bull; <strong class="text-capitalize text-primary"><?php echo htmlspecialchars($user_role); ?></strong></span>
                </li>
                <?php if ($user_role === 'student'): ?>
                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>student/profile.php"><i class="bi bi-person me-2 text-primary"></i>My Profile</a></li>
                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>student/change-password.php"><i class="bi bi-key me-2 text-secondary"></i>Change Password</a></li>
                <?php elseif ($user_role === 'faculty'): ?>
                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>faculty/dashboard.php"><i class="bi bi-speedometer2 me-2 text-primary"></i>Faculty Workspace</a></li>
                <?php elseif ($user_role === 'company'): ?>
                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>company/profile.php"><i class="bi bi-building me-2 text-primary"></i>Company Profile</a></li>
                <?php elseif ($user_role === 'admin'): ?>
                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>admin/reset-password.php"><i class="bi bi-key me-2 text-primary"></i>Reset Passwords</a></li>
                <?php endif; ?>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="<?php echo BASE_URL; ?>logout.php"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</a></li>
            </ul>
        </div>
    </div>
</header>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
