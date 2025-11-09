<?php
// === Database connection ===

// Change these values according to your local setup
$host = "localhost";      // Usually "localhost"
$user = "root";           // Default for XAMPP
$pass = "";               // Leave empty if no password
$dbname = "kb_cinema";    // Your database name

// Create connection
$conn = new mysqli($host, $user, $pass, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Optional: set timezone
date_default_timezone_set('Asia/Kuala_Lumpur');

// Optional: set character set (for UTF-8 support)
$conn->set_charset("utf8mb4");
?>
