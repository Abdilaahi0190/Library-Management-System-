<?php
/**
 * User Dashboard
 * - Main catalog view for students to browse and search for books
 * - Implements a sophisticated search engine (titles, authors, categories)
 * - Includes a modern star-rating system and direct borrowing interface
 */

include '../StartUp/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'User') {
    header("Location: ../StartUp/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// Handle Search logic: Split into words
$search_terms = explode(' ', trim($search));
$conditions = [];
foreach ($search_terms as $term) {
    if (!empty($term)) {
        $conditions[] = "(b.title LIKE '%$term%' OR b.author LIKE '%$term%' OR c.category_name LIKE '%$term%')";
    }
}
$where_clause = !empty($conditions) ? implode(' AND ', $conditions) : "1=1";

// Rating Submission
if (isset($_POST['submit_rating'])) {
    $book_id_rate = intval($_POST['book_id']);
    $rating = intval($_POST['rating']);
    if ($rating >= 1 && $rating <= 5) {
        $stmt = $conn->prepare("INSERT INTO reviews (book_id, user_id, rating) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE rating = ?");
        $stmt->bind_param("iiii", $book_id_rate, $user_id, $rating, $rating);
        $stmt->execute();
        header("Location: Dashbaord.php?msg=rated");
        exit();
    }
}

$query = "SELECT b.*, c.category_name 
          FROM books b
          LEFT JOIN categories c ON b.category_id = c.category_id
          WHERE $where_clause
          ORDER BY b.book_id DESC";

$books = mysqli_query($conn, $query);

if (!$books) {
    $error_msg = mysqli_error($conn);
    $books = false; 
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../Components/heading.php'; ?>
    <style>
        :root {
            --nav-height: 75px;
            --sidebar-width: 280px;
        }

        .main-content { 
            margin-left: var(--sidebar-width); 
            margin-top: 0;    
            padding: 40px; 
            transition: all 0.3s ease;
        }

        /* Modern Search bar */
        .search-area {
            background: var(--search-bg);
            border-radius: 20px;
            padding: 10px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            transition: all 0.3s;
        }
        .search-input {
            border: none;
            padding: 12px 20px;
            font-size: 1rem;
            width: 100%;
            outline: none;
            background: transparent;
            color: var(--text-color);
        }
        .search-input::placeholder {
            color: var(--text-muted);
        }
        
        /* Premium Card Design */
        .book-card { 
            border: none; 
            border-radius: 24px; 
            background: var(--card-bg);
            height: 100%;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
            box-shadow: var(--card-shadow);
            color: var(--text-color);
        }
        .book-card:hover { 
            transform: translateY(-10px); 
            box-shadow: var(--card-hover-shadow); 
        }
        
        .card-image-wrap {
            height: 240px;
            overflow: hidden;
            position: relative;
            padding: 15px;
            background: var(--page-bg);
        }
        .card-image-wrap img { 
            width: 100%; 
            height: 100%; 
            object-fit: cover; 
            border-radius: 16px;
            box-shadow: 0 8px 15px rgba(0,0,0,0.1);
        }
        
        .cat-badge {
            background: rgba(59, 130, 246, 0.1);
            color: var(--primary-color);
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-action {
            border-radius: 12px;
            padding: 8px 18px;
            font-weight: 600;
            font-size: 0.85rem;
            transition: all 0.2s;
        }
        
        .stock-label {
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            font-weight: 600;
        }

        .text-dark {
            color: var(--text-color) !important;
        }

        .text-muted {
            color: var(--text-muted) !important;
        }

        .badge {
            transition: all 0.3s;
        }

        @media (max-width: 992px) {
            .main-content { margin-left: 0; padding: 25px; }
        }
    </style>
</head>
<body>

    <?php include '../Components/sidebar.php'; ?>

    <div class="main-content">
        <div class="row align-items-center mb-5">
            <div class="col-lg-6 mb-4 mb-lg-0">
                <h2 class="fw-bold text-dark mb-1">Welcome back, <?php echo htmlspecialchars($user_name); ?>! 👋</h2>
                <div class="d-flex align-items-center text-muted">
                    <span class="me-2">Find your next favorite read today.</span>
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill px-3"><?php echo ($books) ? mysqli_num_rows($books) : 0; ?> Books Available</span>
                </div>
            </div>
            <div class="col-lg-6">
                <form action="" method="GET">
                    <div class="search-area shadow-sm">
                        <i class="bi bi-search ms-3 text-muted"></i>
                        <input type="text" name="search" class="search-input" 
                               placeholder=" 'Book Name', 'Author',or  'Category' '..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 fw-bold">Search</button>
                        <?php if(!empty($search)): ?>
                            <a href="Dashbaord.php" class="btn btn-link text-muted"><i class="bi bi-x-lg"></i></a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <div class="row g-4">
            <?php if ($books && mysqli_num_rows($books) > 0): ?>
                <?php while($row = mysqli_fetch_assoc($books)): 
                    $is_available = ($row['quantity'] > 0);
                ?>
                <div class="col-sm-6 col-md-4 col-xl-3">
                    <div class="card book-card">
                        <div class="card-image-wrap">
                            <?php if(!empty($row['image'])): ?>
                                <img src="data:image/jpeg;base64,<?php echo base64_encode($row['image']); ?>" alt="Book Cover">
                            <?php else: ?>
                                <div class="h-100 d-flex align-items-center justify-content-center bg-light rounded-3">
                                    <i class="bi bi-book display-4 text-secondary opacity-50"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="card-body p-4 pt-2">
                            <div class="mb-3">
                                <span class="cat-badge">
                                    <?php echo htmlspecialchars($row['category_name'] ?? 'General'); ?>
                                </span>
                            </div>
                            <h6 class="fw-bold text-dark mb-1 text-truncate" title="<?php echo htmlspecialchars($row['title']); ?>">
                                <?php echo htmlspecialchars($row['title']); ?>
                            </h6>
                            <p class="small text-muted mb-4">by <?php echo htmlspecialchars($row['author']); ?></p>
                            
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="stock-label <?php echo $is_available ? 'text-success' : 'text-danger'; ?>">
                                    <?php if($is_available): ?>
                                        <i class="bi bi-check2-circle me-1"></i> <?php echo $row['quantity']; ?> Units
                                    <?php else: ?>
                                        <i class="bi bi-x-circle me-1"></i> Out of Stock
                                    <?php endif; ?>
                                </div>
                                <button class="btn btn-link text-warning p-0 text-decoration-none fw-bold small" 
                                        onclick="openRatingModal(<?php echo $row['book_id']; ?>, '<?php echo addslashes($row['title']); ?>')">
                                    <i class="bi bi-star-fill me-1"></i> Rate
                                </button>
                            </div>

                            <a href="borrow.php?book_id=<?php echo $row['book_id']; ?>" 
                               class="btn btn-primary w-100 btn-action shadow-sm <?php echo !$is_available ? 'disabled' : ''; ?>">
                               <?php echo $is_available ? 'Borrow This Book' : 'Unavailable'; ?>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="text-center py-5 bg-white rounded-4 border border-dashed border-2">
                        <i class="bi bi-search display-1 text-muted opacity-25"></i>
                        <h4 class="mt-4 fw-bold">No results for "<?php echo htmlspecialchars($search); ?>"</h4>
                        <p class="text-muted">Oops! We couldn't find any books matching those keywords.</p>
                        <a href="Dashbaord.php" class="btn btn-primary rounded-pill px-5 mt-2">Browse All Books</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php include '../Components/footer.php'; ?>

    <!-- Rating Modal -->
    <div class="modal fade" id="ratingModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Rate Book</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center pt-0">
                    <p class="text-muted mb-4">How was your experience with <span id="ratingBookTitle" class="fw-bold"></span>?</p>
                    <form method="POST">
                        <input type="hidden" name="book_id" id="ratingBookId">
                        <div class="rating-stars mb-4 d-flex justify-content-center gap-2">
                            <?php for($i=1; $i<=5; $i++): ?>
                                <input type="radio" class="btn-check" name="rating" id="star<?php echo $i; ?>" value="<?php echo $i; ?>" required>
                                <label class="btn btn-outline-warning rounded-circle d-flex align-items-center justify-content-center" 
                                       for="star<?php echo $i; ?>" style="width: 50px; height: 50px;">
                                    <i class="bi bi-star-fill fs-4"></i>
                                </label>
                            <?php endfor; ?>
                        </div>
                        <button type="submit" name="submit_rating" class="btn btn-primary w-100 py-2 rounded-pill fw-bold">Submit Rating</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function openRatingModal(id, title) {
            document.getElementById('ratingBookId').value = id;
            document.getElementById('ratingBookTitle').innerText = title;
            new bootstrap.Modal(document.getElementById('ratingModal')).show();
        }
        
        // Simple star interaction script to highlight previous stars logic can be added here
        // For now, the radio buttons + Bootstrap styling provide basic selection feedback.
        // We can enhance style:
        const labels = document.querySelectorAll('.rating-stars label');
        labels.forEach((label, index) => {
            label.addEventListener('click', () => {
                // Reset all
                labels.forEach(l => {
                    l.classList.remove('btn-warning', 'text-white');
                    l.classList.add('btn-outline-warning');
                });
                // Highlight up to clicked
                for(let i=0; i<=index; i++) {
                    labels[i].classList.remove('btn-outline-warning');
                    labels[i].classList.add('btn-warning', 'text-white');
                }
            });
        });
    </script>
</body>
</html>