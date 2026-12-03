<?php
/*
  File: setup.php
  Purpose: One-Click Database Installer & Reset Tool for Skill Certificate Tracker.
  Description: Automatically connects to MySQL, creates the database 'skillconnect', builds all 12 tables, and populates all sample accounts and data with zero manual configuration.
*/

$host     = "localhost";
$username = "root";
$password = "";
$database = "skillconnect";

$installed = false;
$error = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['install_btn'])) {
    // 1. Connect to MySQL server without database first
    $conn = @new mysqli($host, $username, $password);
    
    if ($conn->connect_error) {
        $error = "Could not connect to MySQL server. Please ensure MySQL is started in XAMPP Control Panel. (Error: " . $conn->connect_error . ")";
    } else {
        // 2. Read database.sql (which contains all tables and seed data)
        $sql_file = __DIR__ . '/database/database.sql';
        
        if (!file_exists($sql_file)) {
            $error = "SQL file not found at: <code>$sql_file</code>";
        } else {
            $sql_content = file_get_contents($sql_file);
            
            // Execute multi-query
            if ($conn->multi_query($sql_content)) {
                // Flush all results
                do {
                    if ($result = $conn->store_result()) {
                        $result->free();
                    }
                } while ($conn->more_results() && $conn->next_result());

                $installed = true;
                $message = "Database <strong>skillconnect</strong> and all 12 tables with sample data have been initialized successfully!";
            } else {
                $error = "SQL execution error: " . $conn->error;
            }
        }
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en" style="color-scheme: light;">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title>One-Click Database Setup | Skill Certificate Tracker</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        body { background-color: #f8fafc !important; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .setup-card { max-width: 580px; width: 100%; border-radius: 12px; border: 1px solid #e2e8f0; }
    </style>
</head>
<body style="color-scheme: light;">

<div class="container py-4">
    <div class="card setup-card shadow-sm mx-auto p-4 p-md-5 bg-white">
        <div class="text-center mb-4">
            <div class="brand-icon-wrapper mx-auto mb-3" style="width: 52px; height: 52px; font-size: 1.6rem;">
                <i class="bi bi-database-fill-gear"></i>
            </div>
            <h4 class="fw-bold text-dark mb-1">One-Click Database Setup</h4>
            <p class="text-muted small">Skill Certificate Tracker &bull; Automated Installer</p>
        </div>

        <?php if ($installed): ?>
            <div class="alert alert-success border-0 shadow-sm p-4 text-center rounded-3 mb-4">
                <i class="bi bi-check-circle-fill text-success fs-1 d-block mb-2"></i>
                <h5 class="fw-bold text-success mb-2">Installation Complete!</h5>
                <p class="small text-dark mb-0"><?php echo $message; ?></p>
            </div>

            <div class="card bg-light border-0 p-3 mb-4 small">
                <h6 class="fw-bold text-dark mb-2"><i class="bi bi-key-fill text-primary me-1"></i>Sample Accounts Ready to Use:</h6>
                <ul class="list-unstyled mb-0">
                    <li class="mb-1"><span class="badge-status badge-rejected">Admin</span> &bull; ID: <code>ADMIN001</code> &bull; Pass: <code>admin123</code></li>
                    <li class="mb-1"><span class="badge-status badge-verified">Faculty</span> &bull; ID: <code>FAC001</code> &bull; Pass: <code>faculty123</code></li>
                    <li class="mb-1"><span class="badge-status badge-pending">Company</span> &bull; ID: <code>COMP001</code> &bull; Pass: <code>company123</code></li>
                    <li class="mb-1"><span class="badge-status badge-primary-soft">Student</span> &bull; ID: <code>STU001</code> &bull; Pass: <code>student123</code></li>
                </ul>
            </div>

            <a href="login.php" class="btn btn-primary btn-lg w-100 py-3 fw-bold shadow-sm">
                <i class="bi bi-box-arrow-in-right me-2"></i> Proceed to Portal Login
            </a>
        <?php else: ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show small mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="alert alert-info border-0 p-3 rounded-3 small mb-4">
                <div class="d-flex align-items-start gap-2">
                    <i class="bi bi-info-circle-fill text-primary fs-5 mt-1"></i>
                    <div>
                        <strong class="text-dark d-block">What this tool will do:</strong>
                        <ul class="mb-0 ps-3 mt-1 text-secondary">
                            <li>Create the MySQL database <code>skillconnect</code>.</li>
                            <li>Create all 12 normalized database tables.</li>
                            <li>Seed sample profiles for Students, Faculty, Companies, and Admins.</li>
                            <li>Populate real-world skills, courses, and certifications.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <form action="setup.php" method="POST">
                <button type="submit" name="install_btn" class="btn btn-primary btn-lg w-100 py-3 fw-bold shadow-sm mb-3">
                    <i class="bi bi-play-circle me-1"></i> Initialize / Reset Database Now
                </button>
            </form>

            <div class="text-center">
                <a href="login.php" class="text-muted small text-decoration-none">
                    <i class="bi bi-arrow-left me-1"></i> Return to Login Portal
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
