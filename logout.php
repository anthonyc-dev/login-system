<?php
require_once 'auth.php';

// Delete remember me token if exists
if (isset($_COOKIE['remember_token'])) {
    deleteRememberToken($_COOKIE['remember_token']);
}

// Destroy session
session_unset();
session_destroy();

// Redirect to login
header("Location: login.php");
exit();
?>
