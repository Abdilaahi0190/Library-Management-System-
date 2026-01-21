<?php
/**
 * Loan Management Interface
 * - Segregates "Pending Requests" from "Active Loans"
 * - Provides quick action buttons for approvals and returns
 * - Error handling for database inconsistencies and stock shortages
 */
include '../StartUp/db.php'; 

// Hubi inuu qofku Admin yahay
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'Admin') {
    header("Location: ../StartUp/login.php");
    exit();
}

// PENDING LOANS (Waiting for Approval)
$query_pending = "SELECT 
            t.id, 
            u.Name, 
            b.title, 
            t.issue_date
          FROM transactions t 
          INNER JOIN users u ON t.UserId = u.UserId 
          INNER JOIN books b ON t.BookId = b.book_id 
          WHERE t.status = 'pending'"; 
$pending_loans = mysqli_query($conn, $query_pending);

// ACTIVE LOANS (Approved & Borrowed)
$query_active = "SELECT 
            t.id, 
            u.Name, 
            b.title, 
            b.book_id,
            t.return_date
          FROM transactions t 
          INNER JOIN users u ON t.UserId = u.UserId 
          INNER JOIN books b ON t.BookId = b.book_id 
          WHERE t.status = 'borrowed'"; 

$active_loans = mysqli_query($conn, $query_active);

if (!$pending_loans || !$active_loans) {
    $error = mysqli_error($conn);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../Components/heading.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root { --sidebar-width: 280px; --bg-body: #f4f7fe; }
        body { background-color: var(--bg-body); font-family: 'Inter', sans-serif; }
        .main-container { margin-left: var(--sidebar-width); padding: 40px; width: calc(100% - var(--sidebar-width)); min-height: 100vh; }
        .table-card { background: white; border-radius: 20px; padding: 35px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        @media (max-width: 992px) { .main-container { margin-left: 0; width: 100%; } }
    </style>
</head>
<body>

    <?php include '../Components/sidebar.php'; ?>

    <div class="main-container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold text-dark mb-1"><i class="bi bi-arrow-repeat text-primary me-2"></i> Manage Loans</h2>
                <p class="text-muted mb-0">Approve requests and manage active loans</p>
            </div>
            <a href="Admindashboard.php" class="btn btn-outline-secondary rounded-pill px-4">Back</a>
        </div>

        <?php 
        if (isset($_GET['msg'])) {
            $msg = $_GET['msg'];
            $alertClass = ($msg == 'error' || $msg == 'nostock') ? 'alert-danger' : 'alert-success';
            $msgText = '';
            switch($msg) {
                case 'approved': $msgText = 'Loan request approved successfully.'; break;
                case 'rejected': $msgText = 'Loan request rejected.'; break;
                case 'nostock': $msgText = 'Cannot approve: Book out of stock.'; break;
                default: $msgText = 'Action completed.';
            }
            echo "<div class='alert $alertClass'>$msgText</div>";
        }
        
        if (isset($error)): ?>
            <div class='alert alert-danger'>
                <i class="bi bi-exclamation-octagon me-2"></i>
                <strong>Database Error:</strong> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- PENDING REQUESTS -->
        <h4 class="fw-bold mb-3 text-warning">Pending Requests</h4>
        <div class="table-card mb-5">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Book</th>
                            <th>Requested Date</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($pending_loans && mysqli_num_rows($pending_loans) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($pending_loans)): ?>
                            <tr>
                                <td><span class="fw-bold"><?php echo htmlspecialchars($row['Name']); ?></span></td>
                                <td><?php echo htmlspecialchars($row['title']); ?></td>
                                <td><?php echo htmlspecialchars($row['issue_date']); ?></td>
                                <td class="text-end">
                                    <a href="loan_response.php?action=approve&loan_id=<?php echo $row['id']; ?>" class="btn btn-success btn-sm rounded-pill px-3 me-1">Approve</a>
                                    <a href="loan_response.php?action=reject&loan_id=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm rounded-pill px-3" onclick="return confirm('Reject this request?')">Reject</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="text-center text-muted">No pending requests.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ACTIVE LOANS -->
        <h4 class="fw-bold mb-3 text-primary">Active Loans</h4>
        <div class="table-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Student Name</th>
                            <th>Book Title</th>
                            <th>Due Date</th>
                            <th class="text-end">Return Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($active_loans && mysqli_num_rows($active_loans) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($active_loans)): ?>
                            <tr>
                                <td><span class="fw-bold"><?php echo htmlspecialchars($row['Name']); ?></span></td>
                                <td><span class="badge bg-info-subtle text-info px-3 py-2 rounded-pill"><?php echo htmlspecialchars($row['title']); ?></span></td>
                                <td><?php echo htmlspecialchars($row['return_date']); ?></td>
                                <td class="text-end">
                                    <a href="return_logic.php?loan_id=<?php echo $row['id']; ?>&book_id=<?php echo $row['book_id']; ?>" 
                                       class="btn btn-secondary btn-sm px-4 rounded-pill text-white shadow-sm">
                                       <i class="bi bi-check-lg me-1"></i> Receive Book
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="text-center py-5 text-muted">No active loans found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>