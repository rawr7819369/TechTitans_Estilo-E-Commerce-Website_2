<?php
/**
 * Logout Page
 * 
 * This file handles user logout by destroying the session.
 */

// Include session management
require_once '../includes/session.php';

// Clear user session
clearUserSession();

// Redirect to home page with success message
header('Location: index.php?logout=success');
exit();
?>
