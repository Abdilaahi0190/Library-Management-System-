<?php
/**
 * Reporting System
 * - Consolidates Transactions, Books, and Users into a tabbed interface
 * - Enables Excel exportation using dynamic HTML-to-XLS headers
 * - Integrates html2pdf.js for professional PDF report generation
 */
include '../StartUp/db.php'; 

// --- EXPORT LOGIC ---
if (isset($_GET['action']) && $_GET['action'] == 'export') {
    $type = $_GET['tab'] ?? 'transactions';
    $filename = $type . "_report_" . date('Y-m-d') . ".csv";
    
    // Clear any previous output
    if (ob_get_level()) ob_end_clean();

    // Set headers for CSV download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '";');
    
    $output = fopen('php://output', 'w');
    
    // Add BOM for Excel UTF-8 compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    if ($type == 'transactions') {
        fputcsv($output, ['User', 'Book', 'Usage', 'Issue Date', 'Return Date', 'Status']);
        $query = "SELECT u.Name, b.title, MAX(t.issue_date) as issue_date, MAX(t.return_date) as return_date, 
                  (SELECT status FROM transactions t3 WHERE t3.id = MAX(t.id)) as status,
                  COUNT(*) as times_used
                  FROM transactions t 
                  JOIN users u ON t.UserId = u.UserId 
                  JOIN books b ON t.BookId = b.book_id 
                  GROUP BY u.Name, b.title
                  ORDER BY MAX(t.id) DESC";
        $res = mysqli_query($conn, $query);
        while($row = mysqli_fetch_assoc($res)) {
            fputcsv($output, [
                $row['Name'],
                $row['title'],
                $row['times_used'] . 'x',
                $row['issue_date'],
                $row['return_date'] ?: '-',
                ucfirst($row['status'])
            ]);
        }
    } elseif ($type == 'books') {
        fputcsv($output, ['Title', 'Author', 'Category', 'Qty', 'Rating']);
        $query = "SELECT b.title, b.author, c.category_name, b.quantity, AVG(r.rating) as avg_rating
          FROM books b 
          LEFT JOIN categories c ON b.category_id = c.category_id 
          LEFT JOIN reviews r ON b.book_id = r.book_id
          GROUP BY b.book_id
          ORDER BY b.title ASC";

        $res = mysqli_query($conn, $query);
        while($row = mysqli_fetch_assoc($res)) {
             fputcsv($output, [
                $row['title'],
                $row['author'],
                $row['category_name'],
                $row['quantity'],
                number_format($row['avg_rating'], 1)
             ]);
        }
    } elseif ($type == 'users') {
        fputcsv($output, ['Name', 'Email', 'Role']);
        $query = "SELECT Name, Email, Role FROM users ORDER BY Name ASC";
        $res = mysqli_query($conn, $query);
        while($row = mysqli_fetch_assoc($res)) {
            fputcsv($output, [
                $row['Name'],
                $row['Email'],
                $row['Role']
            ]);
        }
    }
    
    fclose($output);
    exit();
}

// --- VIEW LOGIC ---
$activeTab = $_GET['tab'] ?? 'transactions';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../Components/heading.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root { --sidebar-width: 280px; --nav-height: 70px; }
        body { font-family: 'Inter', sans-serif; background-color: var(--page-bg); }
        .main-content { margin-left: var(--sidebar-width); padding: 40px; width: calc(100% - var(--sidebar-width)); min-height: 100vh; }
        .nav-tabs .nav-link { color: var(--text-muted); border: none; padding: 1rem 1.5rem; font-weight: 500; }
        .nav-tabs .nav-link.active { color: #2563eb; border-bottom: 2px solid #2563eb; background: none; font-weight: 700; }
        .table-custom th { background: var(--nav-hover); font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px; padding: 15px; }
        .table-custom td { padding: 15px; vertical-align: middle; }
        
        .badge-pending { background: rgba(245, 158, 11, 0.1); color: #d97706; padding: 7px 15px; border-radius: 50px; }
        .badge-borrowed { background: rgba(59, 130, 246, 0.1); color: #2563eb; padding: 7px 15px; border-radius: 50px; }
        .badge-returned { background: rgba(16, 185, 129, 0.1); color: #059669; padding: 7px 15px; border-radius: 50px; }

        @media (max-width: 992px) {
            .main-content { margin-left: 0; width: 100%; padding: 20px; }
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <?php include '../Components/sidebar.php'; ?>
        <div class="main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold m-0">System Reports</h2>
                <div class="d-flex gap-2">
                    <a href="?action=export&tab=<?php echo $activeTab; ?>" class="btn btn-success d-flex align-items-center gap-2">
                        <i class="bi bi-file-earmark-spreadsheet"></i> Export CSV
                    </a>
                    <button onclick="generatePDF()" class="btn btn-danger d-flex align-items-center gap-2">
                        <i class="bi bi-file-earmark-pdf"></i> PDF
                    </button>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header border-bottom">
                    <ul class="nav nav-tabs card-header-tabs">
                        <li class="nav-item">
                            <a class="nav-link <?php echo $activeTab == 'transactions' ? 'active' : ''; ?>" href="?tab=transactions">Transactions</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $activeTab == 'books' ? 'active' : ''; ?>" href="?tab=books">Books Inventory</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $activeTab == 'users' ? 'active' : ''; ?>" href="?tab=users">Users List</a>
                        </li>
                    </ul>
                </div>
                
                <div class="card-body p-0" id="report-content">
                    <div class="table-responsive">
                        <table class="table table-custom table-hover align-middle mb-0">
                            <?php if ($activeTab == 'transactions'): ?>
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Book Details</th>
                                        <th>Issue Date</th>
                                        <th>Return Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $query = "SELECT u.Name, b.title, b.image, MAX(t.issue_date) as issue_date, MAX(t.return_date) as return_date, 
                                              (SELECT status FROM transactions t3 WHERE t3.id = MAX(t.id)) as status,
                                              COUNT(*) as times_used
                                              FROM transactions t 
                                              JOIN users u ON t.UserId = u.UserId 
                                              JOIN books b ON t.BookId = b.book_id 
                                              GROUP BY u.Name, b.title
                                              ORDER BY MAX(t.id) DESC LIMIT 100";
                                    $res = mysqli_query($conn, $query);
                                    if(mysqli_num_rows($res) > 0) {
                                        while($row = mysqli_fetch_assoc($res)) {
                                            $statusBadge = '<span class="badge badge-'.$row['status'].'">'.ucfirst($row['status']).'</span>';
                                            $times_badge = ($row['times_used'] > 1) ? "<span class='badge bg-secondary ms-1' style='font-size:0.65rem;'>{$row['times_used']}x</span>" : "";
                                    ?>
                                    <tr>
                                        <td class="fw-bold"><?php echo htmlspecialchars($row['Name']); ?></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <?php if($row['image']): ?>
                                                    <img src="data:image/jpeg;base64,<?php echo base64_encode($row['image']); ?>" class="rounded me-2" style="width: 30px; height: 40px; object-fit: cover;">
                                                <?php endif; ?>
                                                <?php echo htmlspecialchars($row['title']); ?> <?= $times_badge ?>
                                            </div>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($row['issue_date'])); ?></td>
                                        <td><?php echo $row['return_date'] ? date('M d, Y', strtotime($row['return_date'])) : '-'; ?></td>
                                        <td><?php echo $statusBadge; ?></td>
                                    </tr>
                                    <?php } } else { echo "<tr><td colspan='5' class='text-center py-4'>No transactions found</td></tr>"; } ?>
                                </tbody>

                            <?php elseif ($activeTab == 'books'): ?>
                                <thead>
                                    <tr>
                                        <th>Book Title</th>
                                        <th>Category</th>
                                        <th>Stock</th>
                                        <th>Rating</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Fixed Query to Left Join Reviews table to get the Average Rating
                                    $query = "SELECT b.title, b.author, b.image, c.category_name, b.quantity, AVG(r.rating) as avg_rating, COUNT(r.review_id) as review_count
                                              FROM books b 
                                              LEFT JOIN categories c ON b.category_id = c.category_id 
                                              LEFT JOIN reviews r ON b.book_id = r.book_id
                                              GROUP BY b.book_id
                                              ORDER BY b.title ASC";
                                    $res = mysqli_query($conn, $query);
                                    while($row = mysqli_fetch_assoc($res)) {
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <?php if($row['image']): ?>
                                                    <img src="data:image/jpeg;base64,<?php echo base64_encode($row['image']); ?>" class="rounded me-2" style="width: 30px; height: 40px; object-fit: cover;">
                                                <?php endif; ?>
                                                <div>
                                                    <div class="fw-bold"><?php echo htmlspecialchars($row['title']); ?></div>
                                                    <small class="text-muted"><?php echo htmlspecialchars($row['author']); ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><span class="badge bg-secondary-subtle text-secondary"><?php echo htmlspecialchars($row['category_name']); ?></span></td>
                                        <td class="fw-bold"><?php echo $row['quantity']; ?></td>
                                        <td>
                                            <span class="text-warning">
                                                <i class="bi bi-star-fill"></i> <?php echo number_format($row['avg_rating'], 1); ?>
                                            </span>
                                            <small class="text-muted ms-1">(<?php echo $row['review_count']; ?>)</small>
                                        </td>
                                    </tr>
                                    <?php } ?>
                                </tbody>

                            <?php elseif ($activeTab == 'users'): ?>
                                <thead>
                                    <tr>
                                        <th>Member Name</th>
                                        <th>Email Address</th>
                                        <th>Role</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $query = "SELECT * FROM users ORDER BY Name ASC";
                                    $res = mysqli_query($conn, $query);
                                    while($row = mysqli_fetch_assoc($res)) {
                                        $roleBadge = ($row['Role'] == 'Admin') ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary';
                                    ?>
                                    <tr>
                                        <td class="fw-bold"><?php echo htmlspecialchars($row['Name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['Email']); ?></td>
                                        <td><span class="badge <?php echo $roleBadge; ?>"><?php echo $row['Role']; ?></span></td>
                                    </tr>
                                    <?php } ?>
                                </tbody>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script>
        function generatePDF() {
            const element = document.getElementById('report-content');
            const opt = {
                margin:       0.3,
                filename:     'library_report.pdf',
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2 },
                jsPDF:        { unit: 'in', format: 'letter', orientation: 'landscape' }
            };
            html2pdf().set(opt).from(element).save();
        }
    </script>
</body>
</html>