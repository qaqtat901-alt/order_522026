<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $table_id = $_POST['table_id'];
    $booking_date = $_POST['booking_date'];
    $booking_time = $_POST['booking_time'];
    $num_guests = $_POST['num_guests'];
    $special_requests = trim($_POST['special_requests']);

    // Validate input
    if (empty($table_id) || empty($booking_date) || empty($booking_time) || empty($num_guests)) {
        $message = "Please fill in all required fields.";
    } else {
        // Check if table is available at the given time
        $check_stmt = $conn->prepare("SELECT id FROM bookings WHERE table_id = ? AND booking_date = ? AND booking_time = ? AND status != 'cancelled'");
        $check_stmt->bind_param("iss", $table_id, $booking_date, $booking_time);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $message = "Sorry, this table is already booked at the selected date and time.";
        } else {
            // Get table capacity to verify number of guests
            $table_stmt = $conn->prepare("SELECT capacity FROM tables WHERE id = ?");
            $table_stmt->bind_param("i", $table_id);
            $table_stmt->execute();
            $table_result = $table_stmt->get_result();
            $table = $table_result->fetch_assoc();

            if ($num_guests > $table['capacity']) {
                $message = "Number of guests exceeds table capacity ({$table['capacity']} people).";
            } else {
                // Insert booking into database
                $insert_stmt = $conn->prepare("INSERT INTO bookings (user_id, table_id, booking_date, booking_time, num_guests, special_requests, status) VALUES (?, ?, ?, ?, ?, ?, 'confirmed')");
                $insert_stmt->bind_param("iisiss", $user_id, $table_id, $booking_date, $booking_time, $num_guests, $special_requests);

                if ($insert_stmt->execute()) {
                    $message = "Table booked successfully!";
                } else {
                    $message = "Error: Could not book table. Please try again.";
                }

                $insert_stmt->close();
            }

            $table_stmt->close();
        }

        $check_stmt->close();
    }
}

// Fetch available tables
$tables_result = $conn->query("SELECT * FROM tables WHERE status = 'available' ORDER BY capacity");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book a Table - Restaurant Booking System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .booking-container {
            max-width: 800px;
            margin: 30px auto;
            padding: 30px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .table-option {
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 15px;
        }
        .table-capacity {
            background-color: #e9ecef;
            padding: 5px 10px;
            border-radius: 3px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="booking-container">
        <div class="header">
            <h2><i class="fas fa-table me-2"></i>Book a Table</h2>
            <p>Reserve your preferred table for dining</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <form method="post" action="">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="booking_date" class="form-label">Date</label>
                    <input type="date" class="form-control" id="booking_date" name="booking_date" required min="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="booking_time" class="form-label">Time</label>
                    <input type="time" class="form-control" id="booking_time" name="booking_time" required min="10:00" max="22:00">
                </div>
            </div>

            <div class="mb-3">
                <label for="num_guests" class="form-label">Number of Guests</label>
                <select class="form-select" id="num_guests" name="num_guests" required>
                    <option value="">Select number of guests</option>
                    <option value="1">1 person</option>
                    <option value="2">2 people</option>
                    <option value="3">3 people</option>
                    <option value="4">4 people</option>
                    <option value="5">5 people</option>
                    <option value="6">6 people</option>
                    <option value="7">7 people</option>
                    <option value="8">8 people</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Available Tables</label>
                <?php if ($tables_result && $tables_result->num_rows > 0): ?>
                    <?php while($table = $tables_result->fetch_assoc()): ?>
                        <div class="table-option">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="table_id" id="table_<?php echo $table['id']; ?>" value="<?php echo $table['id']; ?>" required>
                                <label class="form-check-label fw-bold" for="table_<?php echo $table['id']; ?>">
                                    <?php echo htmlspecialchars($table['table_number']); ?>
                                    <span class="table-capacity ms-2"><?php echo $table['capacity']; ?> seats</span>
                                </label>
                            </div>
                            <small class="text-muted"><?php echo htmlspecialchars($table['description']); ?></small>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p>No tables available at this moment.</p>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label for="special_requests" class="form-label">Special Requests</label>
                <textarea class="form-control" id="special_requests" name="special_requests" rows="3" placeholder="Any special requests? (e.g., window seat, high chair, etc.)"></textarea>
            </div>

            <button type="submit" class="btn btn-success w-100">Confirm Booking</button>
        </form>

        <div class="mt-3 text-center">
            <a href="dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Set minimum date to today
        document.getElementById('booking_date').min = new Date().toISOString().split('T')[0];
    </script>
</body>
</html>