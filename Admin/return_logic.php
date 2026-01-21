<?php
/**
 * Book Return Processor
 * - Marks active loans as "returned" in the transactions table
 * - Automatically increments book stock levels upon successful return
 * - Captures the current date as the official return timestamp
 */
 include '../StartUp/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'Admin') {
    header("Location: ../StartUp/index.php");
    exit();
}

if (isset($_GET['loan_id']) && isset($_GET['book_id'])) {
    $loan_id = mysqli_real_escape_string($conn, $_GET['loan_id']);
    $book_id = mysqli_real_escape_string($conn, $_GET['book_id']);
    $return_date = date('Y-m-d');

    // 1. Update transaction to set return_date (this means it's returned)
    // 1. Update transaction to set return_date and status
    $update_query = "UPDATE transactions 
                     SET return_date = '$return_date', status = 'returned' 
                     WHERE id = '$loan_id'";

    // 2. Increase the book quantity back in stock
    $stock_query = "UPDATE books SET quantity = quantity + 1 WHERE book_id = '$book_id'";

    if (mysqli_query($conn, $update_query) && mysqli_query($conn, $stock_query)) {
        header("Location: manage_loans.php?status=success");
        exit();
    } else {
        echo "Database Error: " . mysqli_error($conn);
    }
} else {
    echo "Invalid Request: Missing loan or book ID.";
}
?>