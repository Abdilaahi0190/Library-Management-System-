<?php
/**
 * Login Page
 * - Authenticates users based on Email and Password
 * - Supports modern Bcrypt hashing and legacy plain-text (auto-upgrades)
 * - Assigns unique session tokens for security
 */
 include 'db.php';

 

$error = isset($_GET['error']) ? $_GET['error'] : null;

if (isset($_SESSION['lockout_time']) && time() < $_SESSION['lockout_time']) {
    $wait = $_SESSION['lockout_time'] - time();
    $error = "Too many failed attempts. Please wait $wait seconds.";
}

if (isset($_POST['login']) && !isset($wait)) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password']; 

    $sql = "SELECT * FROM users WHERE Email = '$email'";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        
        $passwordValid = false;
        if (strpos($user['Password'], '$2y$') === 0) {
            $passwordValid = password_verify($password, $user['Password']);
        } else {
            $passwordValid = ($password === $user['Password']);
            if ($passwordValid) {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                mysqli_query($conn, "UPDATE users SET Password = '$hashedPassword' WHERE UserId = {$user['UserId']}");
            }
        }
        
        if ($passwordValid) {
            // SUCCESS: Reset attempts and regenerate session
            session_regenerate_id(true);
            unset($_SESSION['login_attempts']);
            unset($_SESSION['lockout_time']);

            // Generate a unique session token for this specific login
            $session_token = bin2hex(random_bytes(32));
            
            $_SESSION['user_id'] = $user['UserId'];
            $_SESSION['role']    = $user['Role'];
            $_SESSION['user_name'] = $user['Name'];
            $_SESSION['session_token'] = $session_token;

            // Store the new token in the database to invalidate other concurrent sessions
            $userId = $user['UserId'];
            $updateToken = mysqli_query($conn, "UPDATE users SET SessionToken = '$session_token' WHERE UserId = $userId");

            if ($updateToken) {
                if ($user['Role'] === 'Admin') {
                    header("Location: ../Admin/Admindashboard.php");
                } else {
                    header("Location: ../User/Dashbaord.php");
                }
                exit();
            } else {
                $error = "Session initialization failed. Please try again.";
            }
        } else {
            $error = "Incorrect password.";
        }
    } else {
        $error = "No account found with that email.";
    }

    // HANDLE FAILED ATTEMPT
    if ($error) {
        $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
        if ($_SESSION['login_attempts'] >= 3) {
            $_SESSION['lockout_time'] = time() + 40;
            $error = "Too many failed attempts. Please wait 40 seconds.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../Components/heading.php'; ?>
    <style>
        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background: var(--page-bg);
        }
        .content-grow { 
            flex: 1; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            padding: 80px 20px; 
        }
        .login-card { 
            width: 100%; 
            max-width: 450px; 
            background: var(--card-bg); 
            padding: 40px; 
            border-radius: 20px; 
            box-shadow: var(--card-hover-shadow); 
            transition: all 0.3s ease;
            border: 1px solid var(--border-color);
        }
        .login-card:hover {
            transform: translateY(-5px);
        }
        .password-wrapper { position: relative; }
        .password-wrapper i { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); cursor: pointer; color: var(--text-muted); }
        .form-control {
            padding: 12px 15px;
            border-radius: 10px;
            background: rgba(0,0,0,0.02);
            border: 1.5px solid var(--border-color);
            color: var(--text-color);
        }
        .form-control:focus {
            background: transparent;
            color: var(--text-color);
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(59, 130, 246, 0.1);
        }
        [data-theme="dark"] .form-control {
            background: rgba(255,255,255,0.05);
        }
    </style>
</head>
<body>
    <?php echo renderPublicNavbar(); ?>
    <div class="content-grow">
        <div class="login-card">
            <div class="text-center mb-4">
                <div class="d-inline-block p-3 rounded-circle bg-primary bg-opacity-10 mb-3">
                    <i class="bi bi-person-lock fs-1 text-primary"></i>
                </div>
                <h2 class="fw-bold text-primary">Library Management System</h2>
                <p class="text-muted">Sign in to your account</p>
            </div>
            <?php if(isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-3 fs-5"></i>
                    <div><?php echo $error; ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <form action="" method="POST">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="name@example.com" required>
                </div>
                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <label class="form-label fw-semibold">Password</label>
                    </div>
                    <div class="password-wrapper">
                        <input type="password" name="password" id="password" class="form-control" placeholder="Enter password" required>
                        <i class="bi bi-eye" id="toggleIcon" onclick="togglePassword()"></i>
                    </div>
                </div>
                <button type="submit" name="login" class="btn btn-primary w-100 fw-bold py-3 rounded-pill shadow-sm transition-all mb-3">Login</button>
            </form>
            <div class="text-center">
                <p class="small text-muted mb-0">Don't have an account? <a href="register.php" class="text-primary fw-bold text-decoration-none">Register now</a></p>
            </div>
        </div>
    </div>
    <?php include '../Components/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePassword() {
            const passwordField = document.getElementById("password");
            const toggleIcon = document.getElementById("toggleIcon");
            passwordField.type = (passwordField.type === "password") ? "text" : "password";
            toggleIcon.classList.toggle("bi-eye");
            toggleIcon.classList.toggle("bi-eye-slash");
        }
        
    </script>
</body>
</html>

