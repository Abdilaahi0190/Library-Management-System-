<?php
/**
 * Logout Page
 * - Clears all session data
 * - Redirects user to the login page
 * - Primary session termination point
 */
session_start();
session_unset(); 
session_destroy(); 

header("Location: index.php");
exit();
?>
