/*
  Skill Certificate Tracker
  Main JavaScript file
  Purpose: Client-side utilities (responsive sidebar drawer, modal backdrop, delete confirmation)
*/

document.addEventListener('DOMContentLoaded', function () {
    // Responsive sidebar toggle for mobile & tablet devices
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('sidebarBackdrop');

    function toggleSidebar() {
        if (sidebar) {
            sidebar.classList.toggle('active');
            if (backdrop) {
                backdrop.classList.toggle('show');
            }
        }
    }

    function closeSidebar() {
        if (sidebar) {
            sidebar.classList.remove('active');
            if (backdrop) {
                backdrop.classList.remove('show');
            }
        }
    }

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', toggleSidebar);
    }

    if (backdrop) {
        backdrop.addEventListener('click', closeSidebar);
    }

    // Auto-hide alert boxes after 5 seconds if specified
    const alerts = document.querySelectorAll('.alert-auto-dismiss');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
});

// Simple confirmation prompt before deleting records
function confirmDelete(message) {
    return confirm(message || 'Are you sure you want to delete this item? This action cannot be undone.');
}
