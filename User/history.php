<?php
/**
 * User Reading History
 * - Accessible archive of all books previously borrowed and returned
 * - Displays precise timestamps for both issuance and return
 * - Provides a clean tabular layout with book thumbnails for visual recognition
 */
include '../StartUp/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'User') {
    header("Location: ../StartUp/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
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
            padding: 30px; 
            min-height: 100vh;
        }

        .book-thumb { 
            width: 45px; 
            height: 60px; 
            object-fit: cover; 
            border-radius: 6px; 
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .history-badge { 
            font-size: 0.75rem; 
            padding: 6px 12px; 
            border-radius: 50px; 
            background-color: rgba(22, 101, 52, 0.1); 
            color: #10b981; 
            font-weight: 600;
            border: 1px solid rgba(16, 185, 129, 0.2);
        }

        .table-card { 
            border-radius: 20px; 
            border: none; 
            box-shadow: var(--card-shadow);
            background: var(--card-bg);
            overflow: hidden;
        }

        .table thead th {
            background-color: rgba(0,0,0,0.02);
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.05em;
            color: var(--text-muted);
            padding: 15px 20px;
            border-bottom: 1px solid var(--border-color);
        }

        .text-dark { color: var(--text-color) !important; }

        @media (max-width: 992px) {
            .main-content { margin-left: 0; padding: 20px; }
        }
    </style>
</head>
<body>

    <?php include '../Components/sidebar.php'; ?>

    <div class="main-content">
        <div class="mb-4">
            <h2 class="fw-bold text-dark mb-1">Reading History</h2>
            <p class="text-muted">Everything you've borrowed and returned so far.</p>
        </div>
        
        <div class="card table-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Book Details</th>
                            <th>Date Borrowed</th>
                            <th>Date Returned</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $history_query = "SELECT t.*, b.title, b.image 
                                         FROM transactions t 
                                         JOIN books b ON t.BookId = b.book_id 
                                         WHERE t.UserId = '$user_id' AND t.status = 'returned'
                                         ORDER BY t.return_date DESC";
                                         
                        if (!$conn) {
                             echo '<tr><td colspan="4" class="text-danger text-center p-3">Database connection error.</td></tr>';
                        }
                        
                        $history_result = mysqli_query($conn, $history_query);

                        if($history_result && mysqli_num_rows($history_result) > 0):
                            while($row = mysqli_fetch_assoc($history_result)):
                        ?>
                        <tr>
                            <td class="ps-4 py-3">
                                <div class="d-flex align-items-center">
                                    <img src="data:image/jpeg;base64,<?php echo base64_encode($row['image']); ?>" 
                                         class="book-thumb me-3">
                                    <div>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($row['title']); ?></div>
                                        <div class="text-muted small">ID: #<?php echo $row['BookId']; ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-muted">
                                <i class="bi bi-calendar-event me-1"></i>
                                <?php echo date('M d, Y', strtotime($row['issue_date'])); ?>
                            </td>
                            <td class="fw-bold text-dark">
                                <i class="bi bi-calendar-check me-1 text-success"></i>
                                <?php echo date('M d, Y', strtotime($row['return_date'])); ?>
                            </td>
                            <td class="text-center">
                                <span class="history-badge">
                                    <i class="bi bi-check2-all me-1"></i> Returned
                                </span>
                            </td>
                        </tr>
                        <?php 
                            endwhile;
                        else: 
                        ?>
                        <tr>
                            <td colspan="4" class="text-center py-5">
                                <div class="py-4">
                                    <i class="bi bi-clock-history display-1 text-light"></i>
                                    <p class="text-muted mt-3">No return history found. Your completed readings will appear here.</p>
                                    <a href="Dashboard.php" class="btn btn-primary btn-sm rounded-pill px-4">Browse Books</a>
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php include "../Components/footer.php"; ?>
</body>
</html>