<?php
/**
 * Book Inventory Management
 * - Displays all books in a grid layout with search functionality
 * - Shows real-time statistics like average ratings and stock levels
 * - Includes direct links for editing or deleting cataloged items
 */

include '../StartUp/db.php'; 

// 1. DELETE LOGIC
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM books WHERE book_id = $id");
    header("Location: manage_books.php");
    exit();
}

// 2. SEARCH LOGIC
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$query = "SELECT b.*, c.category_name, AVG(r.rating) as avg_rating, COUNT(r.review_id) as review_count
          FROM books b 
          LEFT JOIN categories c ON b.category_id = c.category_id 
          LEFT JOIN reviews r ON b.book_id = r.book_id
          WHERE b.title LIKE '%$search%' OR b.author LIKE '%$search%' 
          GROUP BY b.book_id
          ORDER BY b.book_id DESC";
$books = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../Components/heading.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: var(--page-bg); color: var(--text-color); }
        .main-content { margin-left: 280px; padding: 40px; }
        .book-card { transition: 0.3s; border: 1px solid var(--border-color); border-radius: 15px; overflow: hidden; height: 100%; background: var(--card-bg); }
        .book-card:hover { transform: translateY(-10px); box-shadow: var(--card-hover-shadow); }
        .card-img-container { height: 280px; width: 100%; overflow: hidden; background-color: var(--page-bg); position: relative; }
        .card-img-container img { width: 100%; height: 100%; object-fit: cover; }
    </style>
</head>
<body>
    <?php include '../Components/sidebar.php'; ?>
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-5">
            <h2 class="fw-bold"><i class="bi bi-collection me-2 text-primary"></i> Inventory</h2>
            <a href="add_book.php" class="btn btn-primary rounded-pill px-4 shadow">Add New Book</a>
        </div>

        <form method="GET" class="mb-5">
            <div class="input-group shadow-sm rounded-pill overflow-hidden" style="background: var(--card-bg); border: 1px solid var(--border-color);">
                <input type="text" name="search" class="form-control border-0 p-3 px-4" style="background: transparent !important; color: var(--text-color) !important;" placeholder="Search by title or author..." value="<?php echo htmlspecialchars($search); ?>">
                <button class="btn btn-primary px-4" type="submit"><i class="bi bi-search"></i></button>
            </div>
        </form>

        <div class="row g-4">
            <?php while($row = mysqli_fetch_assoc($books)): ?>
            <div class="col-md-4 col-lg-3">
                <div class="card book-card shadow-sm">
                    <div class="position-absolute top-0 end-0 m-2" style="z-index: 10;">
                        <span class="badge <?php echo ($row['status'] == 'available') ? 'bg-success' : 'bg-danger'; ?> rounded-pill">
                            <?php echo htmlspecialchars($row['status']); ?>
                        </span>
                    </div>
                    
                    <div class="card-img-container">
                        <?php if(!empty($row['image'])): ?>
                            <img src="data:image/jpeg;base64,<?php echo base64_encode($row['image']); ?>" alt="Book Cover">
                        <?php else: ?>
                            <div class="h-100 d-flex align-items-center justify-content-center">
                                <i class="bi bi-book display-1 text-muted opacity-25"></i>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <small class="text-primary fw-bold text-uppercase"><?php echo htmlspecialchars($row['category_name'] ?? 'Uncategorized'); ?></small>
                            <div class="text-warning small" title="<?php echo number_format($row['avg_rating'], 1); ?> Stars">
                                <?php 
                                $rating = round($row['avg_rating']); 
                                for($i=1; $i<=5; $i++) {
                                    echo ($i <= $rating) ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star"></i>';
                                }
                                ?>
                                <span class="text-muted ms-1">(<?php echo $row['review_count']; ?>)</span>
                            </div>
                        </div>
                        <h5 class="fw-bold mt-1 text-truncate"><?php echo htmlspecialchars($row['title']); ?></h5>
                        <p class="text-muted small mb-3">By <?php echo htmlspecialchars($row['author']); ?></p>
                        <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                            <span class="fw-bold">Qty: <?php echo intval($row['quantity']); ?></span>
                            <div class="btn-group">
                                <a href="add_book.php?edit=<?php echo $row['book_id']; ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 me-2">Edit</a>
                                <a href="?delete=<?php echo $row['book_id']; ?>" class="btn btn-sm btn-outline-danger rounded-circle" onclick="return confirm('Delete this book?')"><i class="bi bi-trash"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</body>
</html>