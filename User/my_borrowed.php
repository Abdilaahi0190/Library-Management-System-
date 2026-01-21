<?php
/**
 * Personal Library Tracker
 * - Displays active books currently in the user's possession
 * - Tracks pending borrow requests awaiting admin approval
 * - Features a self-return mechanism that triggers automated stock updates
 */
include '../StartUp/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'User') { 
    header("Location: ../StartUp/login.php"); 
    exit(); 
}

$current_user_id = $_SESSION['user_id']; 

// SELF-RETURN LOGIC
if (isset($_GET['return_id'])) {
    $loan_id = mysqli_real_escape_string($conn, $_GET['return_id']);
    
    // Get the book ID first to increase quantity back
    $find_book = mysqli_query($conn, "SELECT BookId FROM transactions WHERE id = '$loan_id'");
    $b_data = mysqli_fetch_assoc($find_book);
    $book_id = $b_data['BookId'];

    mysqli_begin_transaction($conn);
    try {
        mysqli_query($conn, "UPDATE transactions SET status = 'returned', return_date = NOW() WHERE id = '$loan_id'");
        mysqli_query($conn, "UPDATE books SET Quantity = Quantity + 1 WHERE ID = '$book_id'");
        mysqli_commit($conn);
        header("Location: my_borrowed.php?msg=returned");
    } catch (Exception $e) {
        mysqli_rollback($conn);
    }
}

$query = "SELECT t.id, b.title, b.author, b.image, t.issue_date, t.return_date 
          FROM transactions t 
          JOIN books b ON t.BookId = b.book_id 
          WHERE t.UserId = '$current_user_id' AND t.status = 'borrowed'";
$borrowed_books = mysqli_query($conn, $query);

if (!$borrowed_books) {
    echo '<div class="alert alert-danger m-4">Error loading borrowed books: ' . mysqli_error($conn) . '</div>';
    $borrowed_books = false;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../Components/heading.php'; ?>
    <style>
        :root { --nav-height: 75px; --sidebar-width: 280px; }
        .user-content { 
            margin-left: var(--sidebar-width); 
            margin-top: 0; 
            padding: 40px; 
            width: calc(100% - var(--sidebar-width)); 
            min-height: 100vh;
        }
        .loan-card { 
            border: none; 
            border-radius: 20px; 
            background: var(--card-bg);
            box-shadow: var(--card-shadow);
        }
        .book-icon-sm { width: 45px; height: 60px; object-fit: cover; border-radius: 8px; }
        .table { color: inherit; }
        .text-dark { color: var(--text-color) !important; }
        @media (max-width: 992px) { .user-content { margin-left: 0; width: 100%; } }
    </style>
</head>
<body>
    <?php include '../Components/sidebar.php'; ?>

    <div class="user-content">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <h2 class="fw-bold mb-0">My Library Activity</h2>
                <p class="text-muted">Track your borrowed books and requests</p>
            </div>
            
        </div>

        <?php if(isset($_GET['msg'])): ?>
            <div class="alert alert-success border-0 shadow-sm alert-dismissible fade show">
                <i class="bi bi-check-circle-fill me-2"></i> Action completed successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- PENDING REQUESTS -->
        <?php
        $pending_query = "SELECT t.id, b.title, b.author, b.image, t.issue_date, t.return_date 
                          FROM transactions t 
                          JOIN books b ON t.BookId = b.book_id 
                          WHERE t.UserId = '$current_user_id' AND t.status = 'pending'";
        $pending_books = mysqli_query($conn, $pending_query);
        ?>
        
        <?php if ($pending_books && mysqli_num_rows($pending_books) > 0): ?>
        <h5 class="fw-bold mb-3 text-warning"><i class="bi bi-hourglass-split me-2"></i> Pending Requests</h5>
        <div class="card loan-card shadow-sm p-4 mb-5">
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr class="text-muted small text-uppercase">
                            <th>Book Details</th>
                            <th>Request Date</th>
                            <th class="text-end">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($pending_books)): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <img src="data:image/jpeg;base64,<?php echo base64_encode($row['image']); ?>" class="book-icon-sm me-3 shadow-sm">
                                    <div>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($row['title']); ?></div>
                                        <div class="small text-muted"><?php echo htmlspecialchars($row['author']); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($row['issue_date'])); ?></td>
                            <td class="text-end"><span class="badge bg-warning text-dark rounded-pill px-3">Pending Approval</span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- ACTIVE LOANS -->
        <h5 class="fw-bold mb-3 text-primary"><i class="bi bi-book-half me-2"></i> Active Loans</h5>
        <div class="card loan-card shadow-sm p-4">
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr class="text-muted small text-uppercase">
                            <th>Book Details</th>
                            <th>Borrowed Date</th>
                            <th>Expected Return</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($borrowed_books && mysqli_num_rows($borrowed_books) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($borrowed_books)): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="data:image/jpeg;base64,<?php echo base64_encode($row['image']); ?>" class="book-icon-sm me-3 shadow-sm">
                                        <div>
                                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($row['title']); ?></div>
                                            <div class="small text-muted"><?php echo htmlspecialchars($row['author']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><i class="bi bi-calendar-check me-1"></i> <?php echo date('M d, Y', strtotime($row['issue_date'])); ?></td>
                                <td><span class="text-danger fw-semibold"><?php echo date('M d, Y', strtotime($row['return_date'])); ?></span></td>
                                <td class="text-end">
                                    <a href="my_borrowed.php?return_id=<?php echo $row['id']; ?>" 
                                       class="btn btn-outline-danger btn-sm px-4 rounded-pill"
                                       onclick="return confirm('Confirm book return?')">
                                        Return Book
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center py-5">
                                    <i class="bi bi-journal-x display-1 text-muted opacity-25 mb-3"></i>
                                    <p class="text-muted">You don't have any borrowed books right now.</p>
                                    <a href="Dashbaord.php" class="btn btn-primary rounded-pill">Browse Library</a>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php include '../Components/footer.php'; ?>
</body>
</html>