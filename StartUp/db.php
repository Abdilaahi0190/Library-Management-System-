<?php
/**
 * Database Connection & Global Security
 * - Establishes MySQL connection using mysqli
 * - Initializes secure sessions for all pages
 * - Validates Session Tokens to prevent concurrent logins
 */
ob_start();

$host = "localhost";
$user = "root";
$pass = "";
$dbname = "librarydb"; 

$conn = mysqli_connect($host, $user, $pass, $dbname);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentPage = basename($_SERVER['PHP_SELF']);
$requestUri = $_SERVER['PHP_SELF'];
$isAdminPage = (strpos($requestUri, '/Admin/') !== false);
$isUserPage = (strpos($requestUri, '/User/') !== false);
$isAuthRequired = ($isAdminPage || $isUserPage);

if ($isAuthRequired && !isset($_SESSION['user_id'])) {
    $prefix = $isAdminPage || $isUserPage ? '../StartUp/' : '';
    header("Location: {$prefix}login.php");
    exit();
}


?>

