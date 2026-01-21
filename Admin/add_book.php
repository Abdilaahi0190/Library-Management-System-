<?php
/**
 * Add & Edit Books
 * - Multi-functional file for adding new titles or updating existing ones
 * - Handles image binary uploads to the MySQL database
 * - Dynamic category assignment from the categories table
 */

include '../StartUp/db.php'; 

$isEdit = false;
$bookData = ['title' => '', 'author' => '', 'quantity' => 1, 'category_id' => '', 'status' => 'available'];

if (isset($_GET['edit'])) {
    $isEdit = true;
    $id = intval($_GET['edit']);
    $res = mysqli_query($conn, "SELECT * FROM books WHERE book_id = $id");
    if ($res) { $bookData = mysqli_fetch_assoc($res); }
}

if (isset($_POST['save_book'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $author = mysqli_real_escape_string($conn, $_POST['author']);
    $desc = mysqli_real_escape_string($conn, $_POST['description']);
    $qty = intval($_POST['quantity']);
    $cat_id = intval($_POST['category_id']);
    $stat = mysqli_real_escape_string($conn, $_POST['status']);

    if ($isEdit) {
        $updateId = $_POST['book_id'];
        $sql = "UPDATE books SET title='$title', author='$author', description='$desc', quantity='$qty', category_id='$cat_id', status='$stat' WHERE book_id=$updateId";
        mysqli_query($conn, $sql);
        
        if (!empty($_FILES['book_image']['tmp_name'])) {
            $imgData = file_get_contents($_FILES['book_image']['tmp_name']);
            // MUHIIM: mysqli_real_escape_string ayaa loo isticmaalaa binary data
            $img = mysqli_real_escape_string($conn, $imgData);
            mysqli_query($conn, "UPDATE books SET image='$img' WHERE book_id=$updateId");
        }
    } else {
        $img = '';
        if (!empty($_FILES['book_image']['tmp_name'])) {
            $imgData = file_get_contents($_FILES['book_image']['tmp_name']);
            $img = mysqli_real_escape_string($conn, $imgData);
        }
        $sql = "INSERT INTO books (title, author, description, quantity, image, category_id, status) VALUES ('$title', '$author', '$desc', '$qty', '$img', '$cat_id', '$stat')";
        mysqli_query($conn, $sql);
    }

    header("Location: manage_books.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../Components/heading.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: var(--page-bg); font-family: 'Inter', sans-serif; color: var(--text-color); }
        .main-wrapper { margin-left: 280px; padding: 40px; }
        .form-card { border: 1px solid var(--border-color); border-radius: 20px; box-shadow: var(--card-shadow); background: var(--card-bg); max-width: 900px; margin: 0 auto; }
        .image-upload-box { border: 2px dashed var(--border-color); background-color: var(--page-bg); padding: 30px; border-radius: 15px; }
        .form-label { color: var(--text-color) !important; opacity: 0.8; }
        .text-muted { color: var(--text-muted) !important; }
        .form-control, .form-select { background-color: var(--card-bg) !important; color: var(--text-color) !important; border-color: var(--border-color) !important; }
        .form-control:focus, .form-select:focus { background-color: var(--card-bg) !important; color: var(--text-color) !important; border-color: var(--primary-color) !important; }
    </style>
</head>
<body>
    <?php include '../Components/sidebar.php'; ?>
    <div class="main-wrapper">
        <div class="d-flex justify-content-between align-items-center mb-5 mt-3">
            <h2 class="fw-bold"><i class="bi bi-book-half text-primary me-2"></i><?php echo $isEdit ? "Edit Book" : "Add New Book"; ?></h2>
            <a href="manage_books.php" class="btn btn-outline-secondary rounded-pill px-4">Back to List</a>
        </div>
        <div class="form-card p-5">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="book_id" value="<?php echo $id ?? ''; ?>">
                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-muted small">BOOK TITLE</label>
                        <input type="text" name="title" class="form-control p-3" value="<?php echo htmlspecialchars($bookData['title']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-muted small">AUTHOR NAME</label>
                        <input type="text" name="author" class="form-control p-3" value="<?php echo htmlspecialchars($bookData['author']); ?>" required>
                    </div>
                    
                    <div class="col-12">
                        <label class="form-label fw-bold text-muted small">DESCRIPTION</label>
                        <textarea name="description" class="form-control p-3" rows="3"><?php echo htmlspecialchars($bookData['description'] ?? ''); ?></textarea>
                    </div>

                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold text-muted small mb-0">CATEGORY</label>
                            <a href="categories.php" class="small text-decoration-none">+ New Category</a>
                        </div>
                        <select name="category_id" class="form-select p-3" required>
                            <?php
                            $cats = mysqli_query($conn, "SELECT * FROM categories ORDER BY category_name ASC");
                            while($c = mysqli_fetch_assoc($cats)) {
                                $sel = ($c['category_id'] == $bookData['category_id']) ? "selected" : "";
                                echo "<option value='{$c['category_id']}' $sel>{$c['category_name']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold text-muted small">QUANTITY</label>
                        <input type="number" name="quantity" class="form-control p-3" value="<?php echo $bookData['quantity']; ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold text-muted small">STATUS</label>
                        <select name="status" class="form-select p-3">
                            <option value="available" <?php if($bookData['status'] == 'available') echo 'selected'; ?>>Available</option>
                            <option value="Not available" <?php if($bookData['status'] == 'Not available') echo 'selected'; ?>>Not Available</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold text-muted small">BOOK COVER IMAGE</label>
                        <div class="image-upload-box text-center">
                            <input type="file" name="book_image" class="form-control" accept="image/*" <?php echo $isEdit ? "" : "required"; ?>>
                        </div>
                    </div>
                    <div class="col-12 text-end mt-4">
                        <button type="submit" name="save_book" class="btn btn-primary px-5 py-3 fw-bold rounded-pill shadow-sm">
                            <?php echo $isEdit ? "Update Changes" : "Save Book Details"; ?>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</body>
</html>