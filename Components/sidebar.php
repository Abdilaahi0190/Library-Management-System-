<?php
/**
 * Shared Sidebar Layout
 * - Adaptive navigation menu for both Admin and User roles
 * - Implements custom CSS variables for cohesive theme integration
 * - Features sticky positioning and scrollable menu sections
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_id']) && isset($_SESSION['session_token'])) {
    $uid = $_SESSION['user_id'];
    $stoken = $_SESSION['session_token'];
    
    if (isset($conn)) {
        $checkRes = mysqli_query($conn, "SELECT SessionToken FROM users WHERE UserId = $uid");
        if ($checkRes && $dbUser = mysqli_fetch_assoc($checkRes)) {
            if ($dbUser['SessionToken'] !== $stoken) {
                session_unset();
                session_destroy();
                header("Location: ../StartUp/login.php?error=Session expired. You logged in from another Place!");
                exit();
            }
        }
    }
}

$role = $_SESSION['role'] ?? 'User';
$baseUrl = "/Library";
$currentPage = $_SERVER['PHP_SELF'];
?>


<style>
    /* Sidebar specific styles using global variables */
    .sidebar {
        width: 280px;
        height: 100vh;
        background: linear-gradient(180deg, var(--sidebar-bg-start) 0%, var(--sidebar-bg-end) 100%);
        position: fixed;
        left: 0;
        top: 0;
        bottom: 0;
        overflow: hidden;
        transition: all 0.3s ease;
        z-index: 1040;
        border-right: 1px solid var(--border-color);
        display: flex;
        flex-direction: column;
        padding-top: 25px;
        color: var(--sidebar-text);
    }

    .sidebar-menu {
        overflow-y: auto;
        flex-grow: 1;
        scrollbar-width: thin;
        scrollbar-color: var(--text-muted) transparent;
    }
    
    .sidebar-menu::-webkit-scrollbar { width: 4px; }
    .sidebar-menu::-webkit-scrollbar-thumb { background: var(--text-muted); border-radius: 10px; opacity: 0.3; }

    .sidebar .nav-link {
        color: var(--sidebar-text) !important;
        opacity: 0.8;
        padding: 12px 18px;
        border-radius: 12px;
        margin-bottom: 4px;
        transition: all 0.2s ease-in-out;
        display: flex;
        align-items: center;
        font-weight: 500;
        text-decoration: none;
    }

    .sidebar .nav-link:hover {
        background: var(--nav-hover);
        opacity: 1;
        color: var(--sidebar-text) !important;
        transform: translateX(4px);
    }

    .sidebar .nav-link.active {
        background: var(--sidebar-accent) !important;
        color: #ffffff !important;
        opacity: 1;
        box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
    }

    .sidebar .nav-link i {
        font-size: 1.2rem;
        transition: transform 0.2s;
    }

    .sidebar .nav-link:hover i {
        transform: scale(1.1);
    }

    .section-label {
        font-size: 0.72rem;
        text-transform: uppercase;
        font-weight: 700;
        color: var(--sidebar-text);
        opacity: 0.5;
        margin: 25px 0 12px 10px;
        letter-spacing: 1.2px;
    }

    .role-badge {
        font-size: 0.7rem;
        letter-spacing: 1px;
        padding: 5px 12px;
        border-radius: 50px;
        font-weight: 700;
        background: rgba(59, 130, 246, 0.1);
        color: #60a5fa;
        border: 1px solid rgba(59, 130, 246, 0.2);
    }

    .logo-text {
        background: linear-gradient(to right, var(--sidebar-text), var(--text-muted));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    /* Theme Toggle Button */
    .theme-toggle {
        background: var(--nav-hover);
        border: 1px solid var(--border-color);
        border-radius: 12px;
        padding: 10px;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--text-muted);
        margin: 10px 0;
    }

    .theme-toggle:hover {
        background: var(--sidebar-accent);
        color: #ffffff;
        transform: scale(1.05);
    }

    .sidebar::-webkit-scrollbar { width: 4px; }
    .sidebar::-webkit-scrollbar-thumb { background: var(--text-muted); border-radius: 10px; opacity: 0.3; }
</style>

<div class="sidebar shadow-lg">
    
    <!-- Fixed Header Section -->
    <div class="p-4 pb-0">
        <div class="mb-4 d-flex align-items-center">
            <a class="navbar-brand fw-bold text-primary fs-3 d-flex align-items-center text-decoration-none" href="<?= $baseUrl ?>/StartUp/index.php">
                <i class="bi bi-book-half me-2"></i> LMS
            </a>
        </div>
        <div class="ps-1">
            <span class="role-badge">
                <i class="bi bi-shield-check me-1"></i> <?= strtoupper($role); ?> PANEL
            </span>
        </div>
        <hr style="opacity: 0.1; margin: 15px 0 5px 0; border-color: var(--border-color);">
    </div>

    <!-- Scrollable Menu Section -->
    <div class="sidebar-menu p-4 pt-2">
        <ul class="nav nav-pills flex-column mb-auto">
            <div class="section-label">Main Menu</div>

            <?php if ($role === 'Admin'): ?>
                <li>
                    <a href="<?= $baseUrl ?>/Admin/Admindashboard.php" class="nav-link <?= strpos($currentPage, 'Admindashboard.php') !== false ? 'active' : '' ?>">
                        <i class="bi bi-grid-1x2-fill me-3"></i> Dashboard
                    </a>
                </li>
                <li>
                    <a href="<?= $baseUrl ?>/Admin/add_book.php" class="nav-link <?= strpos($currentPage, 'add_book.php') !== false ? 'active' : '' ?>">
                        <i class="bi bi-plus-square-dotted me-3"></i> Add New Book
                    </a>
                </li>
                <li>
                    <a href="<?= $baseUrl ?>/Admin/manage_books.php" class="nav-link <?= strpos($currentPage, 'manage_books.php') !== false ? 'active' : '' ?>">
                        <i class="bi bi-collection me-3"></i> Manage Books
                    </a>
                </li>
                <li>
                    <a href="<?= $baseUrl ?>/Admin/manage_loans.php" class="nav-link <?= strpos($currentPage, 'manage_loans.php') !== false ? 'active' : '' ?>">
                        <i class="bi bi-arrow-left-right me-3"></i> Manage Loans
                    </a>
                </li>
                <li>
                    <a href="<?= $baseUrl ?>/Admin/manage_users.php" class="nav-link <?= strpos($currentPage, 'manage_users.php') !== false ? 'active' : '' ?>">
                        <i class="bi bi-people-fill me-3"></i> Manage Users
                    </a>
                </li>
                <li>
                    <a href="<?= $baseUrl ?>/Admin/reports.php" class="nav-link <?= strpos($currentPage, 'reports.php') !== false ? 'active' : '' ?>">
                        <i class="bi bi-bar-chart-line-fill me-3"></i> Reports
                    </a>
                </li>
                <li>
                    <a href="<?= $baseUrl ?>/Admin/book_reviews.php" class="nav-link <?= strpos($currentPage, 'book_reviews.php') !== false ? 'active' : '' ?>">
                        <i class="bi bi-star-fill me-3"></i> Book Reviews
                    </a>
                </li>

            <?php else: ?>
                <li>
                    <a href="<?= $baseUrl ?>/User/Dashbaord.php" class="nav-link <?= strpos($currentPage, 'Dashbaord.php') !== false ? 'active' : '' ?>">
                        <i class="bi bi-house-door-fill me-3"></i> Dashboard
                    </a>
                </li>
                <li>
                    <a href="<?= $baseUrl ?>/User/my_borrowed.php" class="nav-link <?= strpos($currentPage, 'my_borrowed.php') !== false ? 'active' : '' ?>">
                        <i class="bi bi-bookmark-star-fill me-3"></i> My Borrowed
                    </a>
                </li>
                <li>
                    <a href="<?= $baseUrl ?>/User/history.php" class="nav-link <?= strpos($currentPage, 'history.php') !== false ? 'active' : '' ?>">
                        <i class="bi bi-clock-history me-3"></i> My History
                    </a>
                </li>
                
                <div class="section-label">Account Settings</div>
                <li>
                    <a href="<?= $baseUrl ?>/User/profile.php" class="nav-link <?= strpos($currentPage, 'profile.php') !== false ? 'active' : '' ?>">
                        <i class="bi bi-person-circle me-3"></i> My Profile
                    </a>
                </li>
            
            <?php endif; ?> 
            
            <div class="mt-4 pt-3 border-top" style="border-color: var(--border-color) !important;">
                <!-- Theme Toggle -->
                <?php echo renderThemeToggle(true); ?>
                
                <a href="<?= $baseUrl ?>/StartUp/logout.php" class="nav-link text-danger-emphasis" style="background: rgba(239, 68, 68, 0.12);">
                    <i class="bi bi-box-arrow-right me-3 text-danger"></i> 
                    <span class="fw-bold text-danger">Logout</span>
                </a>
            </div>
        </ul>
    </div>
</div>
