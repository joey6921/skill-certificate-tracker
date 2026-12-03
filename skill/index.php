<?php
/*
  File: index.php
  Purpose: Main landing page for Skill Certificate Tracker.
  Provides platform introduction, role overviews, and direct access to the unified login portal.
*/
require_once 'database.php';
$page_title = "Welcome | Student Skill Certificate Tracker";
include 'header.php';
?>

<!-- Public Navigation Bar -->
<nav class="navbar navbar-expand-lg public-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
            <div class="brand-icon-wrapper" style="width: 34px; height: 34px; font-size: 1.1rem;">
                <i class="bi bi-mortarboard-fill"></i>
            </div>
            <span class="fw-bold text-dark fs-5">Student Skill Certificate <span class="text-primary">Tracker</span></span>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav">
            <i class="bi bi-list fs-3"></i>
        </button>
        <div class="collapse navbar-collapse" id="publicNav">
            <ul class="navbar-nav ms-auto align-items-center gap-2 gap-lg-3 mt-3 mt-lg-0">
                <li class="nav-item"><a class="nav-link text-secondary fw-medium px-2" href="#roles">Four Roles</a></li>
                <li class="nav-item"><a class="nav-link text-secondary fw-medium px-2" href="#features">Core Features</a></li>
                <li class="nav-item"><a class="nav-link text-secondary fw-medium px-2" href="#credentials">Demo Accounts</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item">
                        <a class="btn btn-outline-primary btn-sm px-3" href="<?php echo BASE_URL . $_SESSION['role'] . '/dashboard.php'; ?>">
                            <i class="bi bi-speedometer2 me-1"></i> Go to Dashboard
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="btn btn-primary btn-sm px-4 fw-semibold shadow-sm" href="login.php">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Portal Login
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<section class="landing-hero text-center">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <div class="hero-pill">
                    <i class="bi bi-patch-check-fill text-primary"></i>
                    <span>Academic Skill & Certification Management Platform</span>
                </div>
                <h1 class="display-5 fw-bold mb-3 text-dark">
                    Bridging Student Potential with <br><span class="text-primary">Verified Skill Intelligence</span>
                </h1>
                <p class="lead text-muted mb-4 mx-auto" style="max-width: 720px; font-size: 1.1rem;">
                    A unified academic portal connecting <strong>Students</strong>, <strong>Faculty</strong>, <strong>Corporate Recruiters</strong>, and <strong>Administrators</strong>. Track certified competencies, evaluate skill readiness, and match talent with industry hiring demand.
                </p>
                <div class="d-flex justify-content-center gap-3 flex-wrap">
                    <a href="login.php" class="btn btn-primary btn-lg px-4 fw-semibold shadow-sm">
                        <i class="bi bi-person-lock me-2"></i> Access Portal Login
                    </a>
                    <a href="#roles" class="btn btn-outline-primary btn-lg px-4 fw-medium">
                        Explore User Roles
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 4 Key User Roles Section -->
<section id="roles" class="py-5 bg-white border-bottom">
    <div class="container py-4">
        <div class="text-center mb-5">
            <span class="badge-status badge-primary-soft text-uppercase mb-2">Stakeholder Architecture</span>
            <h2 class="fw-bold mt-1">Four Integrated User Roles</h2>
            <p class="text-muted">Dedicated dashboards and workflows crafted for every member of the academic ecosystem.</p>
        </div>

        <div class="row g-4">
            <!-- Student Card -->
            <div class="col-md-6 col-lg-3">
                <div class="role-feature-card border-top border-3 border-primary">
                    <div class="role-icon-box bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-mortarboard-fill"></i>
                    </div>
                    <h5 class="fw-bold mb-2">1. Student</h5>
                    <p class="text-muted small mb-3 flex-grow-1">
                        Build a comprehensive portfolio with skills, projects, internships, and certificates. Track dynamic Skill Score and receive learning recommendations.
                    </p>
                    <span class="badge bg-light text-primary border">Demo ID: STU001</span>
                </div>
            </div>

            <!-- Faculty Card -->
            <div class="col-md-6 col-lg-3">
                <div class="role-feature-card border-top border-3 border-success">
                    <div class="role-icon-box bg-success bg-opacity-10 text-success">
                        <i class="bi bi-patch-check-fill"></i>
                    </div>
                    <h5 class="fw-bold mb-2">2. Faculty</h5>
                    <p class="text-muted small mb-3 flex-grow-1">
                        Review, verify, or reject student certificates with constructive remarks to ensure authenticated and trustworthy credentials.
                    </p>
                    <span class="badge bg-light text-success border">Demo ID: FAC001</span>
                </div>
            </div>

            <!-- Company Card -->
            <div class="col-md-6 col-lg-3">
                <div class="role-feature-card border-top border-3 border-warning">
                    <div class="role-icon-box bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-buildings-fill"></i>
                    </div>
                    <h5 class="fw-bold mb-2">3. Recruiter</h5>
                    <p class="text-muted small mb-3 flex-grow-1">
                        Search candidates by specific skills and minimum proficiency levels. View verified talent profiles and shortlist candidate dossiers.
                    </p>
                    <span class="badge bg-light text-warning border">Demo ID: COMP001</span>
                </div>
            </div>

            <!-- Admin Card -->
            <div class="col-md-6 col-lg-3">
                <div class="role-feature-card border-top border-3 border-danger">
                    <div class="role-icon-box bg-danger bg-opacity-10 text-danger">
                        <i class="bi bi-shield-lock-fill"></i>
                    </div>
                    <h5 class="fw-bold mb-2">4. Admin</h5>
                    <p class="text-muted small mb-3 flex-grow-1">
                        Manage user accounts, maintain master skill catalogs, reset credentials, and analyze institutional skill supply vs recruiter search demand.
                    </p>
                    <span class="badge bg-light text-danger border">Demo ID: ADMIN001</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Core Platform Intelligence Section -->
<section id="features" class="py-5" style="background-color: var(--surface-color);">
    <div class="container py-4">
        <div class="text-center mb-5">
            <span class="badge-status badge-primary-soft text-uppercase mb-2">Platform Capabilities</span>
            <h2 class="fw-bold mt-1">Explainable Skill Intelligence</h2>
            <p class="text-muted">Transparent, rule-based analytics designed for clarity and academic defense.</p>
        </div>

        <div class="row g-4 align-items-stretch">
            <!-- Skill Score Pillar -->
            <div class="col-md-6 col-lg-4">
                <div class="custom-card h-100 p-4 mb-0">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="rounded-3 bg-primary text-white p-3 d-flex align-items-center justify-content-center" style="width:48px;height:48px;">
                            <i class="bi bi-speedometer2 fs-5"></i>
                        </div>
                        <h5 class="fw-bold mb-0">Skill Score (0-100)</h5>
                    </div>
                    <p class="text-muted small mb-3">
                        Calculates an aggregate competency score based on four verified components:
                    </p>
                    <ul class="list-unstyled small text-secondary mb-0">
                        <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Skills Proficiency (30% Weight)</li>
                        <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Verified Certificates (25% Weight)</li>
                        <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Project Portfolio (25% Weight)</li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Internships & Experience (20% Weight)</li>
                    </ul>
                </div>
            </div>

            <!-- Skill Gap Analysis Pillar -->
            <div class="col-md-6 col-lg-4">
                <div class="custom-card h-100 p-4 mb-0">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="rounded-3 bg-success text-white p-3 d-flex align-items-center justify-content-center" style="width:48px;height:48px;">
                            <i class="bi bi-diagram-3-fill fs-5"></i>
                        </div>
                        <h5 class="fw-bold mb-0">Skill Gap Analysis</h5>
                    </div>
                    <p class="text-muted small mb-3">
                        Benchmarks acquired competencies against standardized industry career pathways:
                    </p>
                    <ul class="list-unstyled small text-secondary mb-0">
                        <li class="mb-2"><i class="bi bi-arrow-right-short text-primary fs-5 align-middle"></i>Web Application Development</li>
                        <li class="mb-2"><i class="bi bi-arrow-right-short text-primary fs-5 align-middle"></i>AI & Machine Learning Engineering</li>
                        <li class="mb-2"><i class="bi bi-arrow-right-short text-primary fs-5 align-middle"></i>Cybersecurity & SIEM Analysis</li>
                        <li><i class="bi bi-arrow-right-short text-primary fs-5 align-middle"></i>Cloud Architecture & DevOps</li>
                    </ul>
                </div>
            </div>

            <!-- Recruiter Demand Pillar -->
            <div class="col-md-6 col-lg-4">
                <div class="custom-card h-100 p-4 mb-0">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="rounded-3 bg-warning text-dark p-3 d-flex align-items-center justify-content-center" style="width:48px;height:48px;">
                            <i class="bi bi-bar-chart-line-fill fs-5"></i>
                        </div>
                        <h5 class="fw-bold mb-0">Recruiter Demand Analytics</h5>
                    </div>
                    <p class="text-muted small mb-3">
                        Logs and aggregates every recruiter search query to provide actionable analytics for administrators:
                    </p>
                    <ul class="list-unstyled small text-secondary mb-0">
                        <li class="mb-2"><i class="bi bi-check-circle-fill text-warning me-2"></i>Multi-Skill candidate filtering</li>
                        <li class="mb-2"><i class="bi bi-check-circle-fill text-warning me-2"></i>Recruiter search trend monitoring</li>
                        <li><i class="bi bi-check-circle-fill text-warning me-2"></i>Curriculum gap discovery</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Demo Credentials Section -->
<section id="credentials" class="py-5 bg-white border-top">
    <div class="container py-2">
        <div class="custom-card bg-light border-0 p-4 mb-0">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h4 class="fw-bold text-dark mb-1">
                        <i class="bi bi-key-fill text-primary me-2"></i>Sample Demo Login Accounts
                    </h4>
                    <p class="text-muted small mb-3">
                        Use the pre-configured credentials below to immediately test and evaluate each role:
                    </p>
                    <div class="table-responsive rounded-3 border">
                        <table class="table custom-table table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Role</th>
                                    <th>Login ID</th>
                                    <th>Default Password</th>
                                    <th>Primary Purpose</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><span class="badge-status badge-rejected">Admin</span></td>
                                    <td><code>ADMIN001</code></td>
                                    <td><code>admin123</code></td>
                                    <td>Manage users, view college analytics & supply/demand</td>
                                </tr>
                                <tr>
                                    <td><span class="badge-status badge-verified">Faculty</span></td>
                                    <td><code>FAC001</code></td>
                                    <td><code>faculty123</code></td>
                                    <td>Review and verify student certificates with audit remarks</td>
                                </tr>
                                <tr>
                                    <td><span class="badge-status badge-pending">Company</span></td>
                                    <td><code>COMP001</code></td>
                                    <td><code>company123</code></td>
                                    <td>Search students by skill, view profiles & shortlist</td>
                                </tr>
                                <tr>
                                    <td><span class="badge-status badge-primary-soft">Student</span></td>
                                    <td><code>STU001</code></td>
                                    <td><code>student123</code></td>
                                    <td>Track Skill Score, manage skills/certificates & gap analysis</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="col-lg-4 text-center mt-4 mt-lg-0">
                    <div class="p-3 bg-white rounded-3 border shadow-sm">
                        <h6 class="fw-bold mb-2">Ready to explore?</h6>
                        <p class="text-muted small mb-3">Sign in using any of the demo roles above.</p>
                        <a href="login.php" class="btn btn-primary w-100 py-2 fw-semibold shadow-sm">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Sign In to Portal
                        </a>
                        <div class="mt-2">
                            <a href="setup.php" class="text-muted small text-decoration-none">
                                <i class="bi bi-database-gear me-1"></i> Re-initialize sample database
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="app-footer text-center py-4 bg-white border-top">
    <div class="container">
        <p class="mb-1 fw-semibold text-dark">Student Skill Certificate Tracker</p>
        <p class="small text-muted mb-0">Built with PHP, MySQL, Bootstrap 5, and Chart.js &bull; Academic Management Platform</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>script.js"></script>
</body>
</html>
