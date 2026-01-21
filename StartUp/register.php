<?php
/**
 * Registration & User Management
 * - Handles new user account creation and data hashing
 * - Supports administrative user updates and role assignment
 * - Integrates with the global session and database system
 */
include 'db.php';


$userId = $name = $email = $password = $role = ""; 
$isUpdate = false;
$isAdmin = (isset($_SESSION['role']) && $_SESSION['role'] === 'Admin');

if ($isAdmin && isset($_GET['edit_id'])) {
    $isUpdate = true;
    $id = $_GET['edit_id'];
    $stmt = $conn->prepare("SELECT * FROM users WHERE UserId = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $userId   = $row['UserId'];
        $name     = $row['Name'];
        $email    = $row['Email'];
        $role     = $row['Role'];
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $formName  = mysqli_real_escape_string($conn, $_POST['name']);
    $formEmail = mysqli_real_escape_string($conn, $_POST['email']);
    $formRole  = ($isAdmin && isset($_POST['role'])) ? $_POST['role'] : 'User';
    $passInput = $_POST['password'];

    if (isset($_POST['update']) && $isAdmin) {
        $id = $_POST['userId'];
        if(!empty($passInput)){
            $hashedPassword = password_hash($passInput, PASSWORD_DEFAULT);
            $sql = "UPDATE users SET Name=?, Email=?, Password=?, Role=? WHERE UserId=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssi", $formName, $formEmail, $hashedPassword, $formRole, $id);
        } else {
            $sql = "UPDATE users SET Name=?, Email=?, Role=? WHERE UserId=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssi", $formName, $formEmail, $formRole, $id);
        }
        $stmt->execute();
        header("Location: ../Admin/manage_users.php");
        exit();

    } else {
        $hashedPassword = password_hash($passInput, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (Name, Email, Password, Role) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $formName, $formEmail, $hashedPassword, $formRole);
        
        if ($stmt->execute()) {
            if ($isAdmin) {
                header("Location: ../Admin/manage_users.php");
            } else {
                $_SESSION['success_msg'] = "Registration successful! Please login.";
                header("Location: login.php");
            }
            exit();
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
        .register-card { 
            width: 100%; 
            max-width: 450px; 
            background: var(--card-bg); 
            padding: 40px; 
            border-radius: 20px; 
            box-shadow: var(--card-hover-shadow); 
            transition: all 0.3s ease;
            border: 1px solid var(--border-color);
        }
        .register-card:hover {
            transform: translateY(-5px);
        }
        .password-wrapper { position: relative; }
        .password-wrapper i { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); cursor: pointer; color: var(--text-muted); }
        .form-control, .form-select {
            padding: 12px 15px;
            border-radius: 10px;
            background: rgba(0,0,0,0.02);
            border: 1.5px solid var(--border-color);
            color: var(--text-color);
        }
        .form-control:focus, .form-select:focus {
            background: transparent;
            color: var(--text-color);
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(59, 130, 246, 0.1);
        }
        [data-theme="dark"] .form-control, [data-theme="dark"] .form-select {
            background: rgba(255,255,255,0.05);
        }
    </style>
</head>
<body>
    <?php echo renderPublicNavbar(); ?>
    <div class="content-grow">
        <div class="register-card">
            <div class="text-center mb-4">
                <div class="d-inline-block p-3 rounded-circle bg-primary bg-opacity-10 mb-3">
                    <i class="bi bi-person-plus fs-1 text-primary"></i>
                </div>
                <h2 class="fw-bold text-primary">Library Management System</h2>
                <p class="text-muted"><?php echo $isUpdate ? "Update user details" : "Create a new account"; ?></p>
            </div>
            <form action="" method="POST">
                <input type="hidden" name="userId" value="<?php echo $userId; ?>">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Full Name</label>
                    <input type="text" name="name" class="form-control" value="<?php echo $name; ?>" placeholder="John Doe" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Email Address</label>
                    <input type="email" name="email" class="form-control" value="<?php echo $email; ?>" placeholder="john@example.com" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Password <?php echo $isUpdate ? '(Leave blank to keep current)' : ''; ?></label>
                    <div class="password-wrapper">
                        <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" <?php echo $isUpdate ? '' : 'required'; ?>>
                        <i class="bi bi-eye" id="toggleIcon" onclick="togglePassword()"></i>
                    </div>
                </div>
                <?php if ($isAdmin): ?>
                <div class="mb-3">
                    <label class="form-label fw-semibold">User Role</label>
                    <select name="role" class="form-select">
                        <option value="User" <?php if($role == 'User') echo 'selected'; ?>>User</option>
                        <option value="Admin" <?php if($role == 'Admin') echo 'selected'; ?>>Admin</option>
                    </select>
                </div>
                <?php endif; ?>
                <button type="submit" name="<?php echo $isUpdate ? 'update' : 'register'; ?>" class="btn btn-primary w-100 fw-bold py-3 rounded-pill shadow-sm transition-all mt-2">
                    <?php echo $isUpdate ? "Update User" : "Register Account"; ?>
                </button>
            </form>
            <div class="text-center mt-4">
                <a href="<?php echo $isAdmin ? '../Admin/manage_users.php' : 'login.php'; ?>" class="text-decoration-none small text-primary fw-bold">
                    <?php echo $isAdmin ? "← Back to Users" : "Already have an account? Login"; ?>
                </a>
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