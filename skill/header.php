<?php
/*
  File: header.php
  Purpose: Global HTML head template for Skill Certificate Tracker.
  Includes Bootstrap 5 CSS, Bootstrap Icons, Google Fonts (Inter), Chart.js, and custom style.css.
*/
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$page_title = isset($page_title) ? $page_title . " | Skill Certificate Tracker" : "Skill Certificate Tracker | Academic Management Platform";
?>
<!DOCTYPE html>
<html lang="en" style="color-scheme: light;">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    
    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>style.css">
    
    <!-- Chart.js CDN (Loaded globally for analytics dashboards) -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body style="color-scheme: light;">
