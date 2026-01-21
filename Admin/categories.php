<?php
/**
 * Category Management
 * - Handles the creation, editing, and deletion of book categories
 * - Provides a clean tabular interface for browsing categories
 * - Prevents duplicate category names during insertion
 */

include '../StartUp/db.php'; 
 

$message = "";
$editMode = false;
$editId = "";
$editName = "";

// 2. LOGIC: ADD NEW CATEGORY
if (isset($_POST['add_category'])) {
    $cat_name = mysqli_real_escape_string($conn, $_POST['category_name']);
    if (!empty($cat_name)) {
        $check = mysqli_query($conn, "SELECT * FROM categories WHERE category_name = '$cat_name'");
        if (mysqli_num_rows($check) > 0) {
            $message = "<div class='alert alert-warning'>Category-gan hore ayuu u jiray!</div>";
        } else {
            if (mysqli_query($conn, "INSERT INTO categories (category_name) VALUES ('$cat_name')")) {
                $message = "<div class='alert alert-success'>Category cusub waa la daray!</div>";
            }
        }
    }
}

// 3. LOGIC: DELETE CATEGORY
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM categories WHERE category_id = $del_id");
    header("Location: categories.php?msg=deleted");
    exit();
}

// 4. LOGIC: FETCH FOR EDITING
if (isset($_GET['edit'])) {
    $editMode = true;
    $editId = intval($_GET['edit']);
    $res = mysqli_query($conn, "SELECT * FROM categories WHERE category_id = $editId");
    $data = mysqli_fetch_assoc($res);
    $editName = $data['category_name'];
}

// 5. LOGIC: UPDATE CATEGORY
if (isset($_POST['update_category'])) {
    $id = intval($_POST['cat_id']);
    $name = mysqli_real_escape_string($conn, $_POST['category_name']);
    if (mysqli_query($conn, "UPDATE categories SET category_name = '$name' WHERE category_id = $id")) {
        header("Location: categories.php?msg=updated");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../Components/heading.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8fafc; font-family: 'Inter', sans-serif; }
        .main-content { margin-left: 280px; padding: 40px; }
        .form-card, .table-card { border: none; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); background: white; }
        @media (max-width: 992px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include '../Components/sidebar.php'; ?>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-5">
            <div>
                <h2 class="fw-bold mb-1">Manage Categories</h2>
                <p class="text-muted">Create, Edit or Delete book categories.</p>
            </div>
            <a href="add_book.php" class="btn btn-primary rounded-pill px-4">
                <i class="bi bi-plus-lg me-1"></i> Back To New Book
            </a>
        </div>

        <?php echo $message; ?>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="form-card p-4">
                    <h5 class="fw-bold mb-4"><?php echo $editMode ? "Edit Category" : "New Category"; ?></h5>
                    <form method="POST">
                        <input type="hidden" name="cat_id" value="<?php echo $editId; ?>">
                        <div class="mb-4">
                            <label class="form-label small fw-bold text-muted">CATEGORY NAME</label>
                            <input type="text" name="category_name" class="form-control" value="<?php echo $editName; ?>" required>
                        </div>
                        <?php if($editMode): ?>
                            <button type="submit" name="update_category" class="btn btn-success w-100 mb-2">Update Category</button>
                            <a href="categories.php" class="btn btn-light w-100">Cancel</a>
                        <?php else: ?>
                            <button type="submit" name="add_category" class="btn btn-primary w-100">Save Category</button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <div class="col-md-8">
                <div class="table-card p-0 overflow-hidden">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4 py-3">ID</th>
                                <th class="py-3">CATEGORY NAME</th>
                                <th class="text-end pe-4 py-3">ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $res = mysqli_query($conn, "SELECT * FROM categories ORDER BY category_id DESC");
                            while($row = mysqli_fetch_assoc($res)) {
                                echo "<tr>
                                    <td class='ps-4 text-muted'>#{$row['category_id']}</td>
                                    <td><span class='fw-semibold'>{$row['category_name']}</span></td>
                                    <td class='text-end pe-4'>
                                        <a href='?edit={$row['category_id']}' class='btn btn-sm btn-outline-primary me-2'><i class='bi bi-pencil'></i></a>
                                        <a href='?delete={$row['category_id']}' class='btn btn-sm btn-outline-danger' onclick='return confirm(\"Are you sure?\")'><i class='bi bi-trash'></i></a>
                                    </td>
                                </tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>