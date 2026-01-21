<?php
/**
 * Admin Dashboard
 * - High-level overview of library statistics (Books, Users, Loans)
 * - Visual "Library Health" chart using Chart.js
 * - Real-time tracking of recent student activity and loan requests
 */
include '../StartUp/db.php'; 

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'Admin') {
    header("Location: ../StartUp/login.php");
    exit();
}

$adminName = $_SESSION['user_name'] ?? 'Admin';

// 1. Total Books
$bookQuery = mysqli_query($conn, "SELECT COUNT(*) as total FROM books");
$total_books = mysqli_fetch_assoc($bookQuery)['total'] ?? 0;

// 2. Total Users
$userQuery = mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE Role='User'");
$total_users = mysqli_fetch_assoc($userQuery)['total'] ?? 0;

// 3. Stats based on NEW STATUS system
// Currently Loaned (Approved books out with students)
$loan_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM transactions WHERE status='borrowed'");
$currently_loaned = mysqli_fetch_assoc($loan_query)['total'] ?? 0;

// Pending Approvals (Requests waiting for admin)
$pending_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM transactions WHERE status='pending'");
$pending_approvals = mysqli_fetch_assoc($pending_query)['total'] ?? 0;

// Returned Books
$returned_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM transactions WHERE status='returned'");
$total_returned = mysqli_fetch_assoc($returned_query)['total'] ?? 0;

// Total Transactions History
$total_history = mysqli_query($conn, "SELECT COUNT(*) as total FROM transactions");
$total_history_count = mysqli_fetch_assoc($total_history)['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../Components/heading.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background-color: var(--page-bg); font-family: 'Inter', sans-serif; color: var(--text-color); }
        .main-wrapper { margin-left: 280px; padding: 40px; transition: all 0.3s; }
        
        .welcome-card {
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            border-radius: 24px;
            padding: 50px;
            color: white;
            box-shadow: 0 15px 35px rgba(37, 99, 235, 0.2);
            position: relative;
            overflow: hidden;
        }
        .welcome-card::after {
            content: '';
            position: absolute;
            top: -50px;
            right: -50px;
            width: 200px;
            height: 200px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
        }

        .stat-card {
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 25px;
            background: var(--card-bg);
            box-shadow: var(--card-shadow);
            transition: transform 0.3s ease;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-icon {
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
        }

        .table-card {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 30px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
        }

        .badge-pending { background: rgba(245, 158, 11, 0.1); color: #d97706; padding: 7px 15px; }
        .badge-borrowed { background: rgba(59, 130, 246, 0.1); color: #2563eb; padding: 7px 15px; }
        .badge-returned { background: rgba(16, 185, 129, 0.1); color: #059669; padding: 7px 15px; }

        @media (max-width: 992px) {
            .main-wrapper { margin-left: 0; padding: 20px; }
        }
    </style>
</head>
<body>

    <?php include '../Components/sidebar.php'; ?>

    <div class="main-wrapper">
        <div class="welcome-card mb-5">
            <h1 class="display-5 fw-bold mb-2">Welcome Back, <?php echo $adminName; ?>!</h1>
            <p class="fs-5 opacity-75 mb-0">The library system is performing well with <?php echo $total_books; ?> cataloged titles.</p>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-book fs-4"></i>
                    </div>
                    <small class="text-muted fw-bold text-uppercase small ls-1">Total Books</small>
                    <h2 class="fw-bold mt-1"><?php echo $total_books; ?></h2>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card border-start border-4 border-warning">
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-clock-history fs-4"></i>
                    </div>
                    <small class="text-muted fw-bold text-uppercase small ls-1">Pending Approvals</small>
                    <h2 class="fw-bold mt-1 text-warning"><?php echo $pending_approvals; ?></h2>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon bg-info bg-opacity-10 text-info">
                        <i class="bi bi-box-arrow-up fs-4"></i>
                    </div>
                    <small class="text-muted fw-bold text-uppercase small ls-1">Currently Loaned</small>
                    <h2 class="fw-bold mt-1"><?php echo $currently_loaned; ?></h2>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-journal-check fs-4"></i>
                    </div>
                    <small class="text-muted fw-bold text-uppercase small ls-1">Total History</small>
                    <h2 class="fw-bold mt-1"><?php echo $total_history_count; ?></h2>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="table-card h-100">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="fw-bold mb-0">Recent Activity & Loans</h5>
                        <a href="manage_loans.php" class="btn btn-link text-decoration-none small fw-bold">Manage All <i class="bi bi-arrow-right"></i></a>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle table-hover">
                            <thead class="text-muted small text-uppercase">
                                <tr>
                                    <th>Student</th>
                                    <th>Book</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $activity_sql = "SELECT u.Name, b.title, MAX(t.issue_date) as last_date, 
                                              (SELECT status FROM transactions t3 WHERE t3.id = MAX(t.id)) as status,
                                              COUNT(t.id) as times_used
                                             FROM transactions t 
                                             JOIN users u ON t.UserId = u.UserId 
                                             JOIN books b ON t.BookId = b.book_id 
                                             WHERE t.status IN ('pending', 'borrowed', 'returned')
                                             GROUP BY u.Name, b.title
                                             ORDER BY MAX(t.id) DESC LIMIT 10";
                                $res = mysqli_query($conn, $activity_sql);
                                if(mysqli_num_rows($res) > 0) {
                                    while($row = mysqli_fetch_assoc($res)) {
                                        $statusClass = "badge-".$row['status'];
                                        $statusLabel = ucfirst($row['status']);
                                        $times_badge = ($row['times_used'] > 1) ? "<span class='badge bg-secondary ms-1' style='font-size:0.65rem;'>{$row['times_used']}x</span>" : "";
                                        
                                        echo "<tr>
                                                <td class='fw-bold'>".htmlspecialchars($row['Name'])."</td>
                                                <td>".htmlspecialchars($row['title'])." $times_badge</td>
                                                <td class='text-muted'>".date('M d, Y', strtotime($row['last_date']))."</td>
                                                <td><span class='badge rounded-pill $statusClass'>$statusLabel</span></td>
                                              </tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='4' class='text-center py-4 text-muted'>No recent activity found</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4">
                <div class="table-card h-100 text-center">
                    <h5 class="fw-bold mb-4">Library Health</h5>
                    <div style="height: 300px; position: relative;">
                        <canvas id="loanChart"></canvas>
                    </div>
                    <div class="mt-4 row g-2">
                        <div class="col-6">
                            <div class="p-2 border border-secondary border-opacity-25 rounded-3 bg-page-alt" style="background: var(--page-bg);">
                                <small class="text-muted d-block">Borrowed</small>
                                <span class="fw-bold"> <?php echo $currently_loaned; ?></span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 border border-secondary border-opacity-25 rounded-3 bg-page-alt" style="background: var(--page-bg);">
                                <small class="text-muted d-block">Returned</small>
                                <span class="fw-bold"> <?php echo $total_returned; ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        new Chart(document.getElementById('loanChart'), {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'Borrowed', 'Returned'],
                datasets: [{
                    data: [<?php echo $pending_approvals; ?>, <?php echo $currently_loaned; ?>, <?php echo $total_returned; ?>],
                    backgroundColor: ['#f59e0b', '#3b82f6', '#10b981'],
                    borderWidth: 0,
                    hoverOffset: 10
                }]
            },
            options: { 
                maintainAspectRatio: false,
                plugins: { 
                    legend: { display: false } 
                }, 
                cutout: '75%' 
            }
        });
    </script>
</body>
</html>