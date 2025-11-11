<?php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "persistent_login_db";

// Create connection
$conn = new mysqli($host, $user, $pass, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>

