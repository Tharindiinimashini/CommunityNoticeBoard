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

// Auto-upgrade: make sure the users table has an email column.
// This only does work the first time; after that the column exists and nothing runs.
$check = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'email'");
if ($check && mysqli_num_rows($check) === 0) {
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN email VARCHAR(255) NULL AFTER username");

    // Give every existing account an email so it can still log in
    // (e.g. admin1 -> admin1@example.com)
    mysqli_query($conn, "UPDATE users SET email = CONCAT(LOWER(username), '@example.com') WHERE email IS NULL");

    mysqli_query($conn, "ALTER TABLE users ADD UNIQUE (email)");
}
?>
