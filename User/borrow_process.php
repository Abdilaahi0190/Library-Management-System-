<?php
/**
 * Borrowing Processor
 * - Receives borrow requests and logs them into the transactions table
 * - Sets the initial status to "pending" for administrator review
 * - Utilizes MySQL transactions for secure and concurrent requests
 */
include '../StartUp/db.php';

if (isset($_POST['confirm_borrow'])) {
    $user_id = $_SESSION['user_id'];
    $book_id = mysqli_real_escape_string($conn, $_POST['book_id']);
    $return_date = mysqli_real_escape_string($conn, $_POST['return_date']);
    $issue_date = date('Y-m-d H:i:s');

    // Start transaction to ensure both queries succeed together
    mysqli_begin_transaction($conn);

    try {
        // 1. Insert Transaction Record with status 'pending'
        // We do NOT decrease quantity here anymore. That happens on Admin approval.
        $insert = "INSERT INTO transactions (UserId, BookId, issue_date, return_date, status) 
                   VALUES ('$user_id', '$book_id', '$issue_date', '$return_date', 'pending')";
        mysqli_query($conn, $insert);

        mysqli_commit($conn);
        header("Location: my_borrowed.php?msg=borrow_success");
    } catch (Exception $e) {
        mysqli_rollback($conn);
        header("Location: Dashbaord.php?msg=error");
    }
}
?>