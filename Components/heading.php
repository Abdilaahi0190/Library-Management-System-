<?php
/**
 * Global Header Component
 * - Configures HTML meta tags and multi-role page titles
 * - Loads core dependencies: Bootstrap 5, BI Icons, and Theme Manager
 * - Ensures session consistency across all sub-directories
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start(); 
}

$role = isset($_SESSION['role']) ? $_SESSION['role'] : 'User';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Management System || <?php echo ($role === 'Admin') ? 'Admin Panel' : 'User Panel'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <?php include_once __DIR__ . '/../StartUp/theme.php'; ?>
</head>
