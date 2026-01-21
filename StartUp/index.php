<?php 
/**
 * Public Home Page
 * - Displays library features and call-to-action buttons
 * - Serves as the main entry point for guests
 */
include 'db.php'; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../Components/heading.php'; ?>
    <style>
        body { min-height: 100vh; display: flex; flex-direction: column; }
        .main-wrapper { flex: 1; }
        .hero { 
            padding: 120px 0; 
            background: var(--card-bg); 
            border-bottom: 1px solid var(--border-color); 
        }
        .section-padding { padding: 80px 0; }
        .card { 
            border: none; 
            border-radius: 15px; 
            box-shadow: var(--card-shadow); 
            transition: 0.3s; 
            background: var(--card-bg);
            color: var(--text-color);
        }
        .card:hover { transform: translateY(-5px); box-shadow: var(--card-hover-shadow); }
        .text-secondary { color: var(--text-muted) !important; }
        .text-muted { color: var(--text-muted) !important; }
    </style>
</head>
<body>
    <?php echo renderPublicNavbar('home'); ?>
    <div class="main-wrapper">
        <section class="hero text-center">
            <div class="container">
                <h1 class="display-4 fw-bold">A World of Knowledge</h1>
                <p class="lead text-secondary">Your modern gateway to thousands of resources.</p>
                <div class="mt-4">
                    <a href="register.php" class="btn btn-primary btn-lg rounded-pill px-5 me-2">Get Started</a>
                    <a href="login.php" class="btn btn-outline-primary btn-lg rounded-pill px-5">Login</a>
                </div>
            </div>
        </section>

        <section class="section-padding">
            <div class="container text-center">
                <h2 class="fw-bold mb-5">Why Choose Our Library?</h2>
                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="card p-4">
                            <i class="bi bi-lightning-charge text-primary display-5 mb-3"></i>
                            <h4>Fast Access</h4>
                            <p class="text-muted">Borrow and return books in seconds with our digital system.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card p-4">
                            <i class="bi bi-shield-check text-success display-5 mb-3"></i>
                            <h4>Secure</h4>
                            <p class="text-muted">Your records and personal data are always protected.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card p-4">
                            <i class="bi bi-people text-info display-5 mb-3"></i>
                            <h4>Community</h4>
                            <p class="text-muted">Join a growing network of students and avid readers.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
    <?php include '../Components/footer.php'; ?>
</body>
</html>

