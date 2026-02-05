<?php
// Alternative database configuration options
// Uncomment the appropriate line for your MySQL setup

// Option 1: Default XAMPP (no password)
// define('DB_HOST', 'localhost');
// define('DB_USER', 'root');
// define('DB_PASS', '');
// define('DB_NAME', 'restaurant_booking');

// Option 2: XAMPP with 'root' as password
// define('DB_HOST', 'localhost');
// define('DB_USER', 'root');
// define('DB_PASS', 'root');
// define('DB_NAME', 'restaurant_booking');

// Option 3: XAMPP with 'password' as password
// define('DB_HOST', 'localhost');
// define('DB_USER', 'root');
// define('DB_PASS', 'password');
// define('DB_NAME', 'restaurant_booking');

// Option 4: XAMPP with '123456' as password
// define('DB_HOST', 'localhost');
// define('DB_USER', 'root');
// define('DB_PASS', '123456');
// define('DB_NAME', 'restaurant_booking');

// Current active configuration (default)
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // You'll need to update this based on your MySQL setup
define('DB_NAME', 'restaurant_booking');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error . 
        "<br><br><b>Solution:</b> Update the DB_PASS constant in config.php based on your MySQL root password." .
        "<br>Run test_connection.php to diagnose your connection issue.");
}

// Set charset to utf8
$conn->set_charset("utf8");

// Base URL for the application
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']));
?>