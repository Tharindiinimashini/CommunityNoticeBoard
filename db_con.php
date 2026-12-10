<?php
// Database connection settings for XAMPP's default MySQL setup
$host = "localhost";
$user = "root";
$pass = "";
$db   = "notice_board";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
?>
