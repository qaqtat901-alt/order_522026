<?php
// Test script to diagnose and fix database connection issues

// Initial configuration
$host = 'localhost';
$username = 'root';
$password = '123qwe'; // Currently empty, will try to connect and report results

echo "<h2>Testing Database Connection</h2>\n";

// Try to connect with empty password
echo "<p>Attempting connection with empty password...</p>\n";

try {
    $conn = new mysqli($host, $username, $password);
    
    if ($conn->connect_error) {
        echo "<p style='color: red;'>Connection failed: " . $conn->connect_error . "</p>\n";
        
        // Suggest common fixes
        echo "<h3>Possible Solutions:</h3>\n";
        echo "<ol>\n";
        echo "<li>If you have set a password for MySQL root user, update the DB_PASS constant in config.php</li>\n";
        echo "<li>In XAMPP, open phpMyAdmin and check your MySQL root user settings</li>\n";
        echo "<li>Default XAMPP installation usually has no password for root user</li>\n";
        echo "<li>If you've forgotten your MySQL password, you may need to reset it</li>\n";
        echo "</ol>\n";
        
        // Try with common passwords
        echo "<h3>Trying common default passwords:</h3>\n";
        $common_passwords = ['', 'root', 'password', '123456'];
        
        foreach ($common_passwords as $pwd) {
            if ($pwd === '') continue; // Skip empty as we already tried
            
            echo "<p>Trying password: '$pwd'... ";
            try {
                $test_conn = new mysqli($host, $username, $pwd);
                if ($test_conn->connect_error) {
                    echo "<span style='color: red;'>Failed</span></p>\n";
                } else {
                    echo "<span style='color: green;'>Success!</span></p>\n";
                    echo "<p><strong>Update your config.php file with:</strong> define('DB_PASS', '$pwd');</p>\n";
                    $test_conn->close();
                    break;
                }
            } catch (Exception $e) {
                echo "<span style='color: red;'>Failed</span></p>\n";
            }
        }
    } else {
        echo "<p style='color: green;'>Connection successful with empty password!</p>\n";
        
        // Check if database exists
        $dbname = 'restaurant_booking';
        $db_exists = $conn->query("SHOW DATABASES LIKE '$dbname'");
        
        if ($db_exists && $db_exists->num_rows > 0) {
            echo "<p style='color: green;'>Database '$dbname' exists!</p>\n";
            
            // Select the database
            $conn->select_db($dbname);
            
            // Check if tables exist
            $tables = ['users', 'tables', 'menu_items', 'bookings', 'orders', 'order_items'];
            echo "<h3>Checking tables:</h3>\n";
            
            foreach ($tables as $table) {
                $result = $conn->query("SHOW TABLES LIKE '$table'");
                if ($result && $result->num_rows > 0) {
                    echo "<p style='color: green;'>✓ Table '$table' exists</p>\n";
                } else {
                    echo "<p style='color: orange;'>✗ Table '$table' missing - you may need to run init_database.php</p>\n";
                }
            }
        } else {
            echo "<p style='color: orange;'>Database '$dbname' does not exist.</p>\n";
            echo "<p>Run <a href='init_database.php'>init_database.php</a> to create the database and tables.</p>\n";
        }
        
        $conn->close();
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>Exception occurred: " . $e->getMessage() . "</p>\n";
}

echo "<h3>How to fix the connection:</h3>\n";
echo "<p>Open <code>config.php</code> and update the DB_PASS definition:</p>\n";
echo "<pre>define('DB_PASS', 'your_actual_password_here');</pre>\n";

echo "<p>Alternatively, if you want to reset your MySQL root password to empty (no password):</p>\n";
echo "<ol>\n";
echo "<li>Stop Apache and MySQL in XAMPP Control Panel</li>\n";
echo "<li>Open Command Prompt as Administrator</li>\n";
echo "<li>Navigate to MySQL bin directory: <code>cd C:\\xampp\\mysql\\bin</code></li>\n";
echo "<li>Start MySQL in safe mode: <code>mysqld --skip-grant-tables</code></li>\n";
echo "<li>Open another Command Prompt and run: <code>mysql -u root</code></li>\n";
echo "<li>Execute: <code>FLUSH PRIVILEGES;</code></li>\n";
echo "<li>Execute: <code>ALTER USER 'root'@'localhost' IDENTIFIED BY '';</code></li>\n";
echo "<li>Exit MySQL: <code>EXIT;</code></li>\n";
echo "<li>Stop the mysqld process (Ctrl+C)</li>\n";
echo "<li>Restart Apache and MySQL in XAMPP Control Panel</li>\n";
echo "</ol>\n";
?>