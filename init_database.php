<?php
// Database configuration - will try common password options
$host = 'localhost';
$username = 'root';
$password_options = ['', 'root', 'password', '123456', 'admin', 'xampp'];

$conn = null;
$found_password = false;

foreach ($password_options as $password) {
    echo "Trying password: '" . ($password === '' ? '(empty)' : $password) . "'... ";
    
    try {
        $temp_conn = new mysqli($host, $username, $password);
        
        if ($temp_conn->connect_error) {
            echo "<span style='color: red;'>Failed</span><br>\n";
        } else {
            echo "<span style='color: green;'>SUCCESS!</span><br>\n";
            $conn = $temp_conn;
            $found_password = true;
            
            // Update config.php with correct password
            $config_content = "<?php\n";
            $config_content .= "// Database configuration\n";
            $config_content .= "define('DB_HOST', 'localhost');\n";
            $config_content .= "define('DB_USER', 'root');\n";
            $config_content .= "define('DB_PASS', '$password');\n";
            $config_content .= "define('DB_NAME', 'restaurant_booking');\n";
            $config_content .= "\n";
            $config_content .= "// Create connection\n";
            $config_content .= "\$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);\n";
            $config_content .= "\n";
            $config_content .= "// Check connection\n";
            $config_content .= "if (\$conn->connect_error) {\n";
            $config_content .= "    die(\"Connection failed: \" . \$conn->connect_error);\n";
            $config_content .= "}\n";
            $config_content .= "\n";
            $config_content .= "// Set charset to utf8\n";
            $config_content .= "\$conn->set_charset(\"utf8\");\n";
            $config_content .= "\n";
            $config_content .= "// Base URL for the application\n";
            $config_content .= "define('BASE_URL', 'http://' . \$_SERVER['HTTP_HOST'] . dirname(\$_SERVER['SCRIPT_NAME']));\n";
            $config_content .= "?>\n";
            
            file_put_contents('config.php', $config_content);
            echo "<p style='color: green;'>Updated config.php with correct password.</p>\n";
            break;
        }
    } catch (Exception $e) {
        echo "<span style='color: red;'>Exception: " . $e->getMessage() . "</span><br>\n";
    }
}

if (!$found_password) {
    die("<p style='color: red;'>Could not connect with any common password. Please check your MySQL configuration.</p>");
}

if ($conn) {
    // Create database if it doesn't exist
    $sql = "CREATE DATABASE IF NOT EXISTS restaurant_booking";
    if ($conn->query($sql) === TRUE) {
        echo "Database created successfully or already exists<br>";
    } else {
        echo "Error creating database: " . $conn->error . "<br>";
    }

    // Select the database
    $conn->select_db('restaurant_booking');

    // Set charset to utf8
    $conn->set_charset("utf8");

    // SQL to create tables
    $sql = "
-- Users table for storing user accounts
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tables for restaurant seating
CREATE TABLE IF NOT EXISTS tables (
    id INT AUTO_INCREMENT PRIMARY KEY,
    table_number VARCHAR(10) UNIQUE NOT NULL,
    capacity INT NOT NULL,
    status ENUM('available', 'occupied', 'reserved') DEFAULT 'available',
    description TEXT
);

-- Menu items table
CREATE TABLE IF NOT EXISTS menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    category VARCHAR(50),
    image_url VARCHAR(255),
    is_available BOOLEAN DEFAULT TRUE
);

-- Bookings table
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    table_id INT NOT NULL,
    booking_date DATE NOT NULL,
    booking_time TIME NOT NULL,
    duration_minutes INT DEFAULT 120,
    num_guests INT NOT NULL,
    special_requests TEXT,
    status ENUM('pending', 'confirmed', 'cancelled', 'completed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (table_id) REFERENCES tables(id)
);

-- Orders table (for pre-ordering food)
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    booking_id INT,
    order_status ENUM('pending', 'confirmed', 'preparing', 'ready', 'delivered', 'cancelled') DEFAULT 'pending',
    total_amount DECIMAL(10, 2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (booking_id) REFERENCES bookings(id)
);

-- Order items table (for linking menu items to orders)
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    menu_item_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    price_at_order DECIMAL(10, 2) NOT NULL,
    special_instructions TEXT,
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (menu_item_id) REFERENCES menu_items(id)
);

-- Sample data for tables
INSERT IGNORE INTO tables (table_number, capacity, description) VALUES
('T01', 2, 'Window seat for two'),
('T02', 2, 'Window seat for two'),
('T03', 4, 'Standard table for four'),
('T04', 4, 'Standard table for four'),
('T05', 4, 'Standard table for four'),
('T06', 6, 'Large table for six'),
('T07', 6, 'Large table for six'),
('T08', 8, 'Banquet table for eight');

-- Sample menu items
INSERT IGNORE INTO menu_items (name, description, price, category) VALUES
('Margherita Pizza', 'Classic pizza with tomato sauce and mozzarella', 12.99, 'Main Course'),
('Caesar Salad', 'Fresh romaine lettuce with Caesar dressing and croutons', 8.99, 'Salad'),
('Grilled Salmon', 'Atlantic salmon with herbs and lemon', 18.99, 'Main Course'),
('Beef Steak', '8oz beef steak cooked to order with vegetables', 22.99, 'Main Course'),
('Garlic Bread', 'Toasted bread with garlic butter', 4.99, 'Appetizer'),
('Chocolate Cake', 'Rich chocolate cake with vanilla ice cream', 6.99, 'Dessert'),
('Fresh Lemonade', 'Homemade lemonade with fresh lemons', 3.99, 'Beverage'),
('Coffee', 'Freshly brewed coffee', 2.99, 'Beverage');
";

    if ($conn->multi_query($sql) === TRUE) {
        echo "Tables created successfully or already exist<br>";
    } else {
        echo "Error creating tables: " . $conn->error . "<br>";
    }

    // Close connection
    $conn->close();

    echo "Database initialization completed!<br>";
    echo "Now you can use the restaurant booking system.<br>";
    echo "<a href='index.php'>Go to Home Page</a>";
}
?>