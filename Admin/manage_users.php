<?php
/**
 * User Accounts Management
 * - Administrative console for creating, updating, and deleting users
 * - Role-based privilege management (Admin vs. User)
 * - Includes a dynamic modal interface for seamless profile editing
 */
include '../StartUp/db.php';


// 1. ADD NEW USER LOGIC
if (isset($_POST['save_user'])) {
    $name  = mysqli_real_escape_string($conn, $_POST['fullname']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $hashed_pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role  = $_POST['role'];

    $sql = "INSERT INTO users (Name, Email, PassWord, Role) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $name, $email, $hashed_pass, $role);
    $stmt->execute();
    header("Location: manage_users.php?msg=added");
    exit();
}

// 2. UPDATE USER LOGIC 
if (isset($_POST['update_user'])) {
    $id    = $_POST['userId'];
    $name  = mysqli_real_escape_string($conn, $_POST['fullname']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $role  = $_POST['role'];
    $pass  = $_POST['password'];

    if (!empty($pass)) {
        $hashed_pass = password_hash($pass, PASSWORD_DEFAULT);
        $sql = "UPDATE users SET Name=?, Email=?, PassWord=?, Role=? WHERE UserId=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssi", $name, $email, $hashed_pass, $role, $id);
    } else {
        $sql = "UPDATE users SET Name=?, Email=?, Role=? WHERE UserId=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssi", $name, $email, $role, $id);
    }
    $stmt->execute();
    header("Location: manage_users.php?msg=updated");
    exit();
}

// 3. DELETE LOGIC
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    if ($id != $_SESSION['user_id']) {
        mysqli_query($conn, "DELETE FROM users WHERE UserId = $id");
        header("Location: manage_users.php?msg=deleted");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../Components/heading.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root { --sidebar-width: 260px; --primary-color: #4f46e5; }
        body { background-color: #f8fafc; font-family: 'Inter', sans-serif; }
        .main-content { margin-left: var(--sidebar-width); padding: 40px; }
        .user-card { border: none; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.04); background: white; }
        .role-badge { padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 600; }
        .role-admin { background: #eef2ff; color: #4338ca; }
        .role-user { background: #f0fdf4; color: #166534; }
        .modal-content { border-radius: 20px; border: none; }
        .form-control, .form-select { border-radius: 10px; padding: 12px; border: 1px solid #e2e8f0; }
    </style>
</head>
<body>

<?php include '../Components/sidebar.php'; ?>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">User Management</h3>
            <p class="text-muted small">Add, Edit or Remove system users</p>
        </div>
        <button class="btn btn-primary shadow-sm" onclick="openAddModal()">
            <i class="bi bi-person-plus-fill me-2"></i> Add New User
        </button>
    </div>

    <div class="user-card card">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4">User Details</th>
                        <th>Role</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $users = mysqli_query($conn, "SELECT * FROM users ORDER BY UserId DESC");
                    while ($row = mysqli_fetch_assoc($users)) {
                        $roleClass = ($row['Role'] == 'Admin') ? 'role-admin' : 'role-user';
                    ?>
                    <tr>
                        <td class="ps-4">
                            <div class="d-flex align-items-center">
                                <div class="bg-light rounded-circle d-flex align-items-center justify-content-center me-3" style="width:40px; height:40px;">
                                    <i class="bi bi-person text-primary"></i>
                                </div>
                                <div>
                                    <div class="fw-bold"><?php echo $row['Name']; ?></div>
                                    <div class="text-muted small"><?php echo $row['Email']; ?></div>
                                </div>
                            </div>
                        </td>
                        <td><span class="role-badge <?php echo $roleClass; ?>"><?php echo $row['Role']; ?></span></td>
                        <td class="text-end pe-4">
                            <button class="btn btn-sm btn-light border me-1" 
                                    onclick="openEditModal('<?php echo $row['UserId']; ?>', '<?php echo addslashes($row['Name']); ?>', '<?php echo $row['Email']; ?>', '<?php echo $row['Role']; ?>')">
                                <i class="bi bi-pencil-square text-primary"></i> Edit
                            </button>
                            <a href="?delete=<?php echo $row['UserId']; ?>" class="btn btn-sm btn-light border text-danger" onclick="return confirm('Tirtir qofkan?')">
                                <i class="bi bi-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content p-3 shadow">
            <div class="modal-header border-0">
                <h5 class="fw-bold" id="modalTitle">Register New Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="POST" id="userForm">
                    <input type="hidden" name="userId" id="userIdField">
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Full Name</label>
                        <input type="text" name="fullname" id="fullname" class="form-control" placeholder="Ahmed Ali" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Email Address</label>
                        <input type="email" name="email" id="email" class="form-control" placeholder="ahmed@example.com" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold" id="passLabel">Password</label>
                        <input type="password" name="password" id="password" class="form-control" placeholder="••••••••">
                        <small class="text-muted" id="passHint" style="display:none;">Leave blank to keep current password</small>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-bold">Access Role</label>
                        <select name="role" id="role" class="form-select">
                            <option value="User"> User</option>
                            <option value="Admin"> Admin</option>
                        </select>
                    </div>
                    <button type="submit" name="save_user" id="submitBtn" class="btn btn-primary w-100 py-2 fw-bold">Create Account</button>
                </form>
            </div>
        </div>
    </div>
</div>



<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    const userModal = new bootstrap.Modal(document.getElementById('userModal'));

    // 1. Shaqada Furitaanka Modal-ka cusub (Add)
    function openAddModal() {
        document.getElementById('modalTitle').innerText = "Register New Member";
        document.getElementById('submitBtn').name = "save_user";
        document.getElementById('submitBtn').innerText = "Create Account";
        document.getElementById('password').required = true;
        document.getElementById('passHint').style.display = "none";
        document.getElementById('userIdField').value = "";
        document.getElementById('userForm').reset();
        userModal.show();
    }

    // 2. Shaqada Edit-ka (Waxay buuxinaysaa form-ka)
    function openEditModal(id, name, email, role) {
        document.getElementById('modalTitle').innerText = "Edit User Details";
        document.getElementById('submitBtn').name = "update_user";
        document.getElementById('submitBtn').innerText = "Update User Info";
        
        document.getElementById('userIdField').value = id;
        document.getElementById('fullname').value = name;
        document.getElementById('email').value = email;
        document.getElementById('role').value = role;
        
        document.getElementById('password').required = false; // Edit-ka khasab maaha password-ku
        document.getElementById('passHint').style.display = "block";
        
        userModal.show();
    }
</script>

</body>
</html>