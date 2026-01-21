<?php
/**
 * Loan Approval Logic
 * - Processes "Approve" and "Reject" actions for book requests
 * - Manages book inventory levels (decrements quantity on approval)
 * - Uses MySQL transactions for data integrity during updates
 */

include '../StartUp/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'Admin') {
    header("Location: ../StartUp/login.php");
    exit();
}

if (isset($_GET['action']) && isset($_GET['loan_id'])) {
    $action = $_GET['action'];
    $loan_id = intval($_GET['loan_id']);
    
    // Get Book ID for this loan
    $res = mysqli_query($conn, "SELECT BookId FROM transactions WHERE id = '$loan_id'");
    $row = mysqli_fetch_assoc($res);
    $book_id = $row['BookId'];

    if ($action == 'approve') {
        // 1. Check if quantity is available (extra safety)
        $q_check = mysqli_query($conn, "SELECT quantity FROM books WHERE book_id = '$book_id'");
        $book = mysqli_fetch_assoc($q_check);
        
        if ($book['quantity'] > 0) {
            mysqli_begin_transaction($conn);
            try {
                // Update status to borrowed
                mysqli_query($conn, "UPDATE transactions SET status = 'borrowed' WHERE id = '$loan_id'");
                // Decrease quantity
                mysqli_query($conn, "UPDATE books SET quantity = quantity - 1 WHERE book_id = '$book_id'");
                
                mysqli_commit($conn);
                header("Location: manage_loans.php?msg=approved");
            } catch (Exception $e) {
                mysqli_rollback($conn);
                header("Location: manage_loans.php?msg=error");
            }
        } else {
            // Out of stock
            header("Location: manage_loans.php?msg=nostock");
        }

    } elseif ($action == 'reject') {
        // Just update status to rejected
        mysqli_query($conn, "UPDATE transactions SET status = 'rejected' WHERE id = '$loan_id'");
        header("Location: manage_loans.php?msg=rejected");
    }
} else {
    header("Location: manage_loans.php");
}
?>
