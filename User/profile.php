<?php
/**
 * User Profile Management
 * - Allows users to update their personal information and email
 * - Secure password update functionality with Bcrypt hashing
 * - Responsive split-layout design for a premium user experience
 */
include '../StartUp/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../StartUp/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error_msg = "";
$success_msg = "";

if (isset($_POST['update_profile'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password']; 

    if (!empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET Name=?, Email=?, PassWord=? WHERE UserId=?");
        $stmt->bind_param("sssi", $name, $email, $hashed_password, $user_id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET Name=?, Email=? WHERE UserId=?");
        $stmt->bind_param("ssi", $name, $email, $user_id);
    }

    if ($stmt->execute()) {
        $_SESSION['user_name'] = $name;
        
        // REDIRECT TO DASHBOARD AFTER SUCCESS
        // We use a small delay or direct redirect. 
        // Direct redirect is cleaner:
        header("Location: Dashbaord.php?msg=Profile Updated");
        exit(); 
    } else {
        $error_msg = "Update failed: " . $conn->error;
    }
}

$stmt = $conn->prepare("SELECT * FROM users WHERE UserId = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../Components/heading.php'; ?>
    <style>
        :root {
            --nav-height: 70px;      
            --sidebar-width: 280px;  
        }

        .main-content { 
            margin-left: var(--sidebar-width); 
            margin-top: 0; 
            padding: 40px;  
            width: calc(100% - var(--sidebar-width)); 
            min-height: 100vh;
            box-sizing: border-box;
        }

        .profile-container { 
            max-width: 1000px; 
            background: var(--card-bg); 
            border-radius: 20px; 
            overflow: hidden; 
            box-shadow: var(--card-shadow); 
            display: flex; 
            border: 1px solid var(--border-color);
        }

        .profile-sidebar-card { 
            background: rgba(0,0,0,0.05); 
            color: var(--text-color); 
            padding: 40px; 
            width: 35%; 
            display: flex; 
            flex-direction: column; 
            align-items: center; 
            justify-content: center; 
            text-align: center; 
            border-right: 1px solid var(--border-color);
        }

        .avatar-circle { 
            width: 100px; 
            height: 100px; 
            background: rgba(59, 130, 246, 0.1); 
            border-radius: 50%; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-size: 3rem; 
            margin-bottom: 20px; 
            border: 2px solid rgba(59, 130, 246, 0.2); 
            color: var(--primary-color);
        }

        .profile-form-area { padding: 40px; width: 65%; }

        .form-label { 
            font-size: 0.75rem; 
            text-transform: uppercase; 
            letter-spacing: 1px; 
            color: var(--text-muted); 
            margin-bottom: 8px; 
            font-weight: bold; 
        }

        .form-control { 
            background: rgba(0,0,0,0.02);
            border: 1.5px solid var(--border-color); 
            border-radius: 12px; 
            padding: 12px 16px; 
            transition: all 0.3s; 
            color: var(--text-color);
        }
        
        .form-control:focus {
            background: transparent;
            border-color: var(--primary-color);
            color: var(--text-color);
        }

        .btn-save { 
            background: var(--primary-color); 
            color: white; 
            border-radius: 12px; 
            padding: 12px; 
            font-weight: 600; 
            border: none; 
            width: 100%; 
            margin-top: 20px; 
            transition: all 0.3s;
        }
        
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(59, 130, 246, 0.3);
            background: #2563eb;
        }

        .text-dark { color: var(--text-color) !important; }

        @media (max-width: 992px) {
            .main-content { margin-left: 0; width: 100%; }
            .profile-container { flex-direction: column; }
            .profile-sidebar-card, .profile-form-area { width: 100%; border-right: none; border-bottom: 1px solid var(--border-color); }
        }
    </style>
</head>
<body>

    <?php 
    include '../Components/sidebar.php'; 
    ?>

    <div class="main-content">
        <div class="mb-4">
            <h1 class="fw-bold h2 text-dark">Account Settings</h1>
            <p class="text-muted">Manage your profile and security preferences</p>
        </div>

        <div class="profile-container shadow-sm">
            <div class="profile-sidebar-card">
                <div class="avatar-circle">
                    <i class="bi bi-person-check"></i>
                </div>
                <h4 class="fw-bold mb-3"><?php echo htmlspecialchars($user['Name']); ?></h4>
                <div class="badge <?php echo ($_SESSION['role'] == 'Admin') ? 'bg-danger' : 'bg-primary'; ?> px-3 py-2 rounded-pill">
                    <?php echo ($_SESSION['role'] == 'Admin') ? 'Administrator' : 'Active Member'; ?>
                </div>
            </div>

            <div class="profile-form-area">
                <?php if($error_msg): ?>
                    <div class="alert alert-danger border-0 small mb-4"><?php echo $error_msg; ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user['Name']); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['Email']); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Change Password (optional)</label>
                        <input type="password" name="password" class="form-control" placeholder="Enter new password to change">
                        <small class="text-muted" style="font-size: 0.7rem;">Leave blank to keep your current password.</small>
                    </div>

                    <button type="submit" name="update_profile" class="btn btn-save shadow-sm">Save Changes</button>
                </form>
            </div>
        </div>
    </div>

    <?php include "../Components/footer.php"; ?>
</body>
</html> 