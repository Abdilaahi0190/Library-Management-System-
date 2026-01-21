<?php
/**
 * Borrow Request Interface
 * - Detail view for a specific book selected for borrowing
 * - Allows users to specify a requested return date
 * - Displays book metadata including cover image and description
 */
session_start();
include '../StartUp/db.php';

if (!isset($_GET['book_id'])) {
    header("Location: Dashbaord.php");
    exit();
}

$book_id = mysqli_real_escape_string($conn, $_GET['book_id']);
$query = mysqli_query($conn, "SELECT * FROM books WHERE book_id = '$book_id'");
$book = mysqli_fetch_assoc($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../Components/heading.php'; ?>
    <style>
        :root { --nav-height: 75px; --sidebar-width: 280px; }
        .main-content { 
            margin-left: var(--sidebar-width); 
            margin-top: 0; 
            padding: 30px; 
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .simple-card { 
            max-width: 500px; 
            width: 100%;
            background: var(--card-bg); 
            border-radius: 20px; 
            border: 1px solid var(--border-color); 
            overflow: hidden;
            box-shadow: var(--card-shadow);
        }
        .card-header-img {
            background: rgba(0,0,0,0.02);
            padding: 30px;
            text-align: center;
            border-bottom: 1px solid var(--border-color);
        }
        .book-thumb {
            width: 140px;
            height: 200px;
            object-fit: cover;
            border-radius: 12px;
            box-shadow: 0 8px 16px rgba(0,0,0,0.1);
        }
        .card-body { padding: 35px; color: var(--text-color); }
        .form-label { font-weight: 700; color: var(--text-muted); font-size: 0.85rem; letter-spacing: 0.5px; }
        .form-control {
            background: rgba(0,0,0,0.02);
            border: 1.5px solid var(--border-color);
            border-radius: 12px;
            color: var(--text-color);
        }
        .form-control:focus {
            background: transparent;
            color: var(--text-color);
            border-color: var(--primary-color);
        }
        .btn-confirm {
            background: var(--primary-color);
            border: none;
            padding: 14px;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.2s;
            color: white;
        }
        .btn-confirm:hover { transform: translateY(-1px); box-shadow: 0 5px 15px rgba(59, 130, 246, 0.4); }

        @media (max-width: 992px) {
            .main-content { margin-left: 0; padding: 20px; }
        }
    </style>
</head>
<body>
    <?php include '../Components/sidebar.php'; ?>

    <div class="main-content">
        <div class="card simple-card">
            <div class="card-header-img">
                <?php if (!empty($book['image'])): ?>
                    <img src="data:image/jpeg;base64,<?php echo base64_encode($book['image']); ?>" class="book-thumb mb-3">
                <?php else: ?>
                    <div class="mx-auto bg-light rounded-3 d-flex align-items-center justify-content-center" style="width:140px; height:200px;">
                        <i class="bi bi-book display-4 text-muted opacity-25"></i>
                    </div>
                <?php endif; ?>
                <h4 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($book['title']); ?></h4>
                <p class="text-muted small mb-0">By <?php echo htmlspecialchars($book['author']); ?></p>
            </div>
            
            <div class="card-body">
                <?php if (!empty($book['description'])): ?>
                    <div class="mb-4">
                        <label class="form-label text-uppercase mb-1">Description</label>
                        <p class="text-muted small mb-0" style="line-height: 1.6;">
                            <?php echo nl2br(htmlspecialchars($book['description'])); ?>
                        </p>
                    </div>
                    <hr class="mb-4 opacity-25">
                <?php else: ?>
                    <div class="mb-4">
                        <label class="form-label text-uppercase mb-1">Description</label>
                        <p class="text-muted small mb-0 italic">No description available for this book.</p>
                    </div>
                <?php endif; ?>

                <form action="borrow_process.php" method="POST">
                    <input type="hidden" name="book_id" value="<?php echo $book['book_id']; ?>">
                    
                    <div class="mb-4">
                        <label class="form-label text-uppercase mb-2">Request Return Date</label>
                        <input type="date" name="return_date" class="form-control form-control-lg" 
                               required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                        <div class="small text-muted mt-2 ps-1">
                            Current Date: <b><?php echo date('M d, Y'); ?></b>
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" name="confirm_borrow" class="btn btn-primary btn-confirm shadow-sm">
                            Submit Borrow Request
                        </button>
                        <a href="Dashbaord.php" class="btn btn-link text-muted text-decoration-none small mt-1">
                            Cancel & Go Back
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>