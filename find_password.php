<?php
// Script to find the correct MySQL password

echo "<h2>Attempting to find correct MySQL password...</h2>";

$host = 'localhost';
$username = 'root';
$password_options = ['123qwe', 'root', 'password', '123456', 'admin', 'xampp'];

foreach ($password_options as $password) {
    echo "Trying password: '" . ($password === '' ? '(empty)' : $password) . "'... ";
    
    try {
        $conn = new mysqli($host, $username, $password);
        
        if ($conn->connect_error) {
            echo "<span style='color: red;'>Failed</span><br>\n";
        } else {
            echo "<span style='color: green;'>SUCCESS!</span><br>\n";
            echo "<h3>Use this configuration in config.php:</h3>\n";
            echo "<pre>define('DB_HOST', 'localhost');\ndefine('DB_USER', 'root');\ndefine('DB_PASS', '$password');\ndefine('DB_NAME', 'restaurant_booking');</pre>\n";
            
            // Test if database exists
            $dbname = 'restaurant_booking';
            $db_exists = $conn->query("SHOW DATABASES LIKE '$dbname'");
            
            if ($db_exists && $db_exists->num_rows > 0) {
                echo "<p style='color: green;'>Database '$dbname' exists!</p>\n";
            } else {
                echo "<p style='color: orange;'>Database '$dbname' does not exist. Run init_database.php to create it.</p>\n";
            }
            
            $conn->close();
            exit;
        }
    } catch (Exception $e) {
        echo "<span style='color: red;'>Exception: " . $e->getMessage() . "</span><br>\n";
    }
}

echo "<h3>None of the common passwords worked.</h3>\n";
echo "<p>You may need to reset your MySQL password or check your XAMPP configuration.</p>\n";
echo "<p>In XAMPP Control Panel:</p>\n";
echo "<ul>\n";
echo "<li>Click 'Admin' for MySQL</li>\n";
echo "<li>This will open phpMyAdmin where you can check/reset your MySQL credentials</li>\n";
echo "</ul>\n";
?>