<?php
/**
 * Book Reviews Management
 * - Allows admins to view, delete, and manually add book ratings
 * - Implements a "Quick Add" feature for rapid data entry
 * - Handles the review database schema updates automatically
 */

include '../StartUp/db.php'; 

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'Admin') {
    header("Location: ../StartUp/login.php");
    exit();
}

// Ensure table exists
$sql_create = "CREATE TABLE IF NOT EXISTS reviews (
    review_id INT AUTO_INCREMENT PRIMARY KEY,
    book_id INT NOT NULL,
    user_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES books(book_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(UserId) ON DELETE CASCADE,
    UNIQUE KEY unique_review (book_id, user_id)
)";
mysqli_query($conn, $sql_create);

// 1. QUICK ADD LOGIC
if (isset($_POST['quick_add'])) {
    $book_id = intval($_POST['book_id']);
    $user_id = intval($_POST['user_id']);
    $rating = intval($_POST['rating']);
    
    if ($book_id > 0 && $user_id > 0 && $rating >= 1 && $rating <= 5) {
        $stmt = $conn->prepare("INSERT INTO reviews (book_id, user_id, rating) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE rating = ?");
        $stmt->bind_param("iiii", $book_id, $user_id, $rating, $rating);
        $stmt->execute();
        header("Location: book_reviews.php?msg=added");
        exit();
    }
}

// 2. DELETE LOGIC
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM reviews WHERE review_id = $id");
    header("Location: book_reviews.php?msg=deleted");
    exit();
}

// 3. FETCH DATA FOR FORM
$books_list = mysqli_query($conn, "SELECT book_id, title FROM books ORDER BY title ASC");
$users_list = mysqli_query($conn, "SELECT UserId, Name FROM users WHERE Role='User' ORDER BY Name ASC");

// 4. FETCH ALL REVIEWS
$query = "SELECT r.*, b.title, u.Name as user_name 
          FROM reviews r 
          JOIN books b ON r.book_id = b.book_id 
          JOIN users u ON r.user_id = u.UserId 
          ORDER BY r.created_at DESC";
$reviews = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../Components/heading.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: var(--page-bg); font-family: 'Inter', sans-serif; color: var(--text-color); }
        .main-wrapper { margin-left: 280px; padding: 40px; transition: all 0.3s; }
        
        .table-card {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 30px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
        }

        .star-rating {
            color: #f59e0b !important;
        }

        .quick-add-card {
            background: linear-gradient(135deg, var(--primary-color) 0%, #1e40af 100%);
            border-radius: 24px;
            padding: 35px;
            color: white;
            margin-bottom: 35px;
            box-shadow: 0 15px 35px rgba(59, 130, 246, 0.2);
            position: relative;
            overflow: hidden;
        }

        .quick-add-card::after {
            content: '';
            position: absolute;
            top: -50px;
            right: -50px;
            width: 150px;
            height: 150px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
        }

        .form-select, .form-control {
            border-radius: 12px;
            border: 1px solid rgba(255,255,255,0.2) !important;
            background: rgba(255,255,255,0.1) !important;
            color: white !important;
            padding: 12px;
        }
        .form-select option {
            color: #333;
            background: white;
        }
        .form-select:focus {
            background: rgba(255,255,255,0.2) !important;
            border-color: white !important;
        }
        
        .btn-light-custom {
            background: white;
            color: var(--primary-color);
            border-radius: 12px;
            font-weight: 700;
            padding: 12px 25px;
            border: none;
            transition: 0.3s;
        }
        .btn-light-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            background: #f8fafc;
        }

        .table thead th {
            border-bottom: 2px solid var(--border-color);
            letter-spacing: 0.5px;
        }

        .table tbody td {
            color: var(--text-color);
            border-bottom: 1px solid var(--border-color);
        }

        [data-theme="dark"] .form-select option {
            background: #1e293b;
            color: white;
        }

        @media (max-width: 992px) {
            .main-wrapper { margin-left: 0; padding: 20px; }
        }
    </style>
</head>
<body>

    <?php include '../Components/sidebar.php'; ?>

    <div class="main-wrapper">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold mb-0">Book Reviews & Ratings</h2>
            <?php if(isset($_GET['msg'])): ?>
                <div class="alert alert-success py-2 px-4 rounded-pill mb-0 border-0 shadow-sm">
                    <i class="bi bi-check-circle-fill me-2"></i> 
                    <?php 
                        if($_GET['msg'] == 'added') echo "Review added successfully!";
                        if($_GET['msg'] == 'deleted') echo "Review removed successfully!";
                    ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Quick Add Section -->
        <div class="quick-add-card">
            <h5 class="fw-bold mb-4"><i class="bi bi-plus-circle me-2"></i> Quick Add Rating</h5>
            <form action="" method="POST">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="small text-uppercase fw-bold opacity-75 mb-2 d-block">Select Book</label>
                        <select name="book_id" class="form-select" required>
                            <option value="">Choose a book...</option>
                            <?php while($b = mysqli_fetch_assoc($books_list)): ?>
                                <option value="<?= $b['book_id'] ?>"><?= htmlspecialchars($b['title']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="small text-uppercase fw-bold opacity-75 mb-2 d-block">Select User</label>
                        <select name="user_id" class="form-select" required>
                            <option value="">Choose a user...</option>
                            <?php while($u = mysqli_fetch_assoc($users_list)): ?>
                                <option value="<?= $u['UserId'] ?>"><?= htmlspecialchars($u['Name']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="small text-uppercase fw-bold opacity-75 mb-2 d-block">Rating (1-5)</label>
                        <div class="d-flex gap-2">
                            <?php for($i=1; $i<=5; $i++): ?>
                                <input type="radio" class="btn-check" name="rating" id="q_star<?= $i ?>" value="<?= $i ?>" required>
                                <label class="btn btn-outline-light rounded-circle p-0 d-flex align-items-center justify-content-center" 
                                       for="q_star<?= $i ?>" style="width: 38px; height: 38px;">
                                    <?= $i ?>
                                </label>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" name="quick_add" class="btn btn-light-custom w-100">
                            Add Review
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <div class="table-card">
            <div class="table-responsive">
                <table class="table align-middle table-hover">
                    <thead class="text-muted small text-uppercase">
                        <tr>
                            <th>Book Title</th>
                            <th>User Name</th>
                            <th class="text-center">Rating</th>
                            <th>Date Added</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($reviews) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($reviews)): ?>
                                <tr>
                                    <td class="fw-bold"><?= htmlspecialchars($row['title']) ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="bg-primary bg-opacity-10 text-primary rounded-circle me-3 d-flex align-items-center justify-content-center" style="width: 35px; height: 35px; font-size: 0.8rem; font-weight: 700;">
                                                <?= strtoupper(substr($row['user_name'], 0, 1)) ?>
                                            </div>
                                            <span><?= htmlspecialchars($row['user_name']) ?></span>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <div class="star-rating">
                                            <?php 
                                            for($i=1; $i<=5; $i++) {
                                                echo ($i <= $row['rating']) ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star"></i>';
                                            }
                                            ?>
                                            <span class="ms-1 fw-bold text-muted small">(<?= $row['rating'] ?>)</span>
                                        </div>
                                    </td>
                                    <td class="text-muted small">
                                        <?= date('M d, Y', strtotime($row['created_at'])) ?>
                                    </td>
                                    <td class="text-end">
                                        <a href="?delete=<?= $row['review_id'] ?>" 
                                           class="btn btn-sm btn-outline-danger rounded-circle" 
                                           onclick="return confirm('Delete this review?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="bi bi-star-half display-1 opacity-25 mb-3 d-block"></i>
                                    No reviews yet. Use the form above to add one!
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
