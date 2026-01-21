<?php
/**
 * Theme Manager & CSS System
 * - Manages Light/Dark mode transitions using local storage
 * - Defines global CSS variables and specific theme overrides
 * - Provides shared UI components like the Public Navbar
 */

// Helper functions for theme rendering
function renderThemeToggle($isSidebar = false) {
    if ($isSidebar) {
        return '
        <div class="theme-toggle mb-2" onclick="toggleTheme()" title="Toggle Dark/Light Mode" style="cursor: pointer;">
            <i class="bi bi-moon-stars-fill theme-icon-toggle me-2" id="themeIcon"></i>
            <span class="fw-semibold" id="themeText">Dark Mode</span>
        </div>';
    } else {
        return '
        <button class="btn btn-link nav-link px-2 border-0" onclick="toggleTheme()" title="Toggle Dark/Light Mode">
            <i class="bi bi-moon-stars-fill theme-icon-toggle" id="navThemeIcon"></i>
        </button>';
    }
}

function renderPublicNavbar($activePage = '') {
    $baseUrl = "/Library";
    ob_start(); ?>
    <nav class="navbar navbar-expand-lg fixed-top shadow-sm border-bottom" style="z-index: 1100;">
        <div class="container px-4">
            <a class="navbar-brand fw-bold text-primary fs-3 d-flex align-items-center" href="<?= $baseUrl ?>/StartUp/index.php">
                <i class="bi bi-book-half me-2"></i> LMS
            </a>
            <div class="ms-auto d-flex align-items-center gap-3">
                <?= renderThemeToggle(); ?>
                <a href="<?= $baseUrl ?>/StartUp/index.php" class="nav-link fw-medium <?= $activePage == 'home' ? 'text-primary' : '' ?>">Home</a>
                <a href="<?= $baseUrl ?>/StartUp/login.php" class="btn btn-outline-primary rounded-pill px-4 btn-sm fw-bold">Sign In</a>
            </div>
        </div>
    </nav>
    <?php
    return ob_get_clean();
}
?>
<style>
    /* Theme Variables */
    :root {
        --primary-color: #3b82f6;
        --sidebar-accent: #3b82f6;
        --page-bg: #f8fafc;
        --card-bg: #ffffff;
        --text-color: #0f172a;
        --text-muted: #475569;
        --border-color: rgba(0, 0, 0, 0.08);
        --sidebar-bg-start: #f1f5f9;
        --sidebar-bg-end: #e2e8f0;
        --sidebar-text: #0f172a;
        --nav-hover: rgba(59, 130, 246, 0.1);
        --search-bg: #ffffff;
        --card-shadow: 0 10px 30px rgba(0,0,0,0.04);
        --card-hover-shadow: 0 20px 40px rgba(0,0,0,0.08);
        --nav-bg: #ffffff;
    }

    [data-theme="light"] {
        --page-bg: #f8fafc;
        --card-bg: #ffffff;
        --text-color: #0f172a;
        --text-muted: #475569;
        --border-color: rgba(0, 0, 0, 0.12);
        --sidebar-bg-start: #f1f5f9;
        --sidebar-bg-end: #e2e8f0;
        --sidebar-text: #0f172a;
        --nav-hover: rgba(59, 130, 246, 0.1);
        --search-bg: #ffffff;
        --card-shadow: 0 10px 30px rgba(0,0,0,0.04);
        --card-hover-shadow: 0 20px 40px rgba(0,0,0,0.08);
        --nav-bg: #ffffff;
    }

    [data-theme="dark"] {
        --page-bg: #0f172a;
        --card-bg: #1e293b;
        --text-color: #ffffff;
        --text-muted: #94a3b8;
        --border-color: rgba(255, 255, 255, 0.1);
        --sidebar-bg-start: #111827;
        --sidebar-bg-end: #0f172a;
        --sidebar-text: #ffffff;
        --nav-hover: rgba(255, 255, 255, 0.05);
        --search-bg: #334155;
        --card-shadow: 0 10px 30px rgba(0,0,0,0.4);
        --card-hover-shadow: 0 20px 40px rgba(0,0,0,0.6);
        --nav-bg: #1e293b;
    }

    /* Global Thematic Styles - High Specificity */
    body, html {
        background-color: var(--page-bg) !important;
        color: var(--text-color) !important;
        transition: background-color 0.3s, color 0.3s;
        margin: 0;
        padding: 0;
        min-height: 100vh;
    }

    /* Force text color on all basic elements but allow Bootstrap text colors */
    h1, h2, h3, h4, h5, h6, p, span, div:not(.sidebar-accent, [class*="text-"]) {
        color: inherit;
    }
    
    .text-warning { color: #f59e0b !important; }
    .text-success { color: #10b981 !important; }
    .text-danger { color: #ef4444 !important; }
    .text-primary { color: #3b82f6 !important; }
    .text-info { color: #06b6d4 !important; }

    .card, .table-card, .book-card, .login-card, .register-card, .welcome-card, .stat-card, .form-card, .user-card {
        background-color: var(--card-bg) !important;
        color: var(--text-color) !important;
        border: 1px solid var(--border-color) !important;
        box-shadow: var(--card-shadow) !important;
    }

    .sidebar {
        background: linear-gradient(180deg, var(--sidebar-bg-start) 0%, var(--sidebar-bg-end) 100%) !important;
        color: var(--sidebar-text) !important;
        border-right: 1px solid var(--border-color) !important;
    }

    .navbar { 
        background-color: var(--nav-bg) !important; 
        border-bottom: 1px solid var(--border-color) !important; 
    }

    .nav-link, .nav-item, .navbar-brand { color: var(--text-color) !important; }
    .text-muted { color: var(--text-muted) !important; }
    
    /* Global Card/Container override */
    .container, .container-fluid, .main-content, .user-content, .main-wrapper, .hero {
        color: var(--text-color);
    }

    /* Table Overrides */
    .table {
        --bs-table-bg: transparent !important;
        --bs-table-color: var(--text-color) !important;
        --bs-table-border-color: var(--border-color) !important;
        color: var(--text-color) !important;
    }

    .table thead th {
        background-color: var(--nav-hover) !important;
        color: var(--text-muted) !important;
        border-bottom-color: var(--border-color) !important;
    }

    .table-hover tbody tr:hover {
        background-color: var(--nav-hover) !important;
        color: var(--text-color) !important;
    }

    /* Override Bootstrap specific text classes for Dark Mode */
    [data-theme="dark"] .text-dark { color: #ffffff !important; }
    [data-theme="dark"] .text-muted { color: #94a3b8 !important; }
    [data-theme="dark"] .text-secondary { color: #cbd5e1 !important; }
    [data-theme="dark"] .bg-white { background-color: var(--card-bg) !important; }
    [data-theme="dark"] .nav-link.active { background-color: rgba(255,255,255,0.05) !important; color: #ffffff !important; }
    
    /* Subtle Background Overrides */
    [data-theme="dark"] .bg-secondary-subtle { background-color: rgba(148, 163, 184, 0.2) !important; }
    [data-theme="dark"] .bg-primary-subtle { background-color: rgba(59, 130, 246, 0.2) !important; }
    [data-theme="dark"] .bg-danger-subtle { background-color: rgba(239, 68, 68, 0.2) !important; }
    [data-theme="dark"] .bg-success-subtle { background-color: rgba(16, 185, 129, 0.2) !important; }
    [data-theme="dark"] .bg-warning-subtle { background-color: rgba(245, 158, 11, 0.2) !important; }
    [data-theme="dark"] .bg-info-subtle { background-color: rgba(6, 182, 212, 0.2) !important; }

    /* Form labels and readability */
    .form-label, label {
        color: var(--text-color) !important;
        opacity: 0.9;
        font-weight: 500;
    }
    
    .text-secondary, .text-muted {
        color: var(--text-muted) !important;
    }

    /* Form controls styles */
    .form-control, .form-select {
        background-color: var(--card-bg) !important;
        border-color: var(--border-color) !important;
        color: var(--text-color) !important;
    }

    [data-theme="dark"] .form-control, 
    [data-theme="dark"] .form-select {
        background-color: rgba(255,255,255,0.05) !important;
    }
    
    .form-control:focus, .form-select:focus {
        background-color: var(--card-bg) !important;
        color: var(--text-color) !important;
        border-color: var(--primary-color) !important;
        box-shadow: 0 0 0 0.25rem rgba(59, 130, 246, 0.25) !important;
    }

    /* Alert Overrides for Visibility */
    .alert {
        border: none !important;
        border-radius: 12px !important;
    }
    
    .alert-danger, .alert-danger i, .alert-danger div {
        color: #fca5a5 !important;
    }

    [data-theme="dark"] .alert-danger {
        background-color: rgba(239, 68, 68, 0.2) !important;
        border: 1px solid rgba(239, 68, 68, 0.3) !important;
    }
    
    [data-theme="light"] .alert-danger, [data-theme="light"] .alert-danger i, [data-theme="light"] .alert-danger div {
        background-color: #fee2e2 !important;
        color: #991b1b !important;
        border: 1px solid #fecaca !important;
    }

    .alert-success, .alert-success i, .alert-success div {
        color: #6ee7b7 !important;
    }

    [data-theme="dark"] .alert-success {
        background-color: rgba(16, 185, 129, 0.15) !important;
        border: 1px solid rgba(16, 185, 129, 0.2) !important;
    }
    
    [data-theme="light"] .alert-success, [data-theme="light"] .alert-success i, [data-theme="light"] .alert-success div {
        background-color: #d1fae5 !important;
        color: #065f46 !important;
        border: 1px solid #a7f3d0 !important;
    }
</style>

<script>
    /**
     * Set immediately to avoid flash of wrong theme
     */
    (function() {
        const savedTheme = localStorage.getItem('theme') || 'dark';
        document.documentElement.setAttribute('data-theme', savedTheme);
        
        // Apply theme-specific adjustments immediately if possible
        const style = document.createElement('style');
        style.textContent = `[data-theme="${savedTheme}"] #themeText { content: "${savedTheme === 'light' ? 'Light Mode' : 'Dark Mode'}"; }`;
        document.head.appendChild(style);
    })();

    document.addEventListener('DOMContentLoaded', function() {
        const savedTheme = localStorage.getItem('theme') || 'dark';
        updateThemeIcons(savedTheme);
    });

    /**
     * Primary Theme Toggle Function
     */
    function toggleTheme() {
        const currentTheme = document.documentElement.getAttribute('data-theme');
        const newTheme = currentTheme === 'light' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', newTheme);
        localStorage.setItem('theme', newTheme);
        updateThemeIcons(newTheme);
    }

    function updateThemeIcons(theme) {
        // Toggle icons for both sidebar and navbar
        const icons = document.querySelectorAll('.theme-icon-toggle');
        icons.forEach(icon => {
            if (theme === 'light') {
                icon.className = 'bi bi-sun-fill theme-icon-toggle';
            } else {
                icon.className = 'bi bi-moon-stars-fill theme-icon-toggle';
            }
            // Add margin if in sidebar
            if (icon.closest('.sidebar')) icon.classList.add('me-2');
        });
        
        // Update text labels if they exist
        const texts = document.querySelectorAll('#themeText');
        texts.forEach(text => {
            text.textContent = theme === 'light' ? 'Light Mode' : 'Dark Mode';
        });
    }
</script>
