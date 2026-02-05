<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch user bookings
$bookings_result = $conn->query("
    SELECT b.*, t.table_number, t.capacity, u.full_name
    FROM bookings b
    JOIN tables t ON b.table_id = t.id
    JOIN users u ON b.user_id = u.id
    WHERE b.user_id = $user_id
    ORDER BY b.booking_date DESC, b.booking_time DESC
");

// Handle cancellation
if (isset($_GET['cancel_booking']) && isset($_GET['id'])) {
    $booking_id = intval($_GET['id']);
    
    $cancel_stmt = $conn->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND user_id = ?");
    $cancel_stmt->bind_param("ii", $booking_id, $user_id);
    
    if ($cancel_stmt->execute() && $cancel_stmt->affected_rows > 0) {
        $message = "Booking cancelled successfully.";
    } else {
        $message = "Could not cancel booking. It might already be cancelled or completed.";
    }
    
    $cancel_stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Bookings - Restaurant Booking System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .bookings-container {
            max-width: 1000px;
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
        .booking-card {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: bold;
        }
        .status-pending { background-color: #ffc107; color: #856404; }
        .status-confirmed { background-color: #28a745; color: white; }
        .status-cancelled { background-color: #dc3545; color: white; }
        .status-completed { background-color: #6c757d; color: white; }
    </style>
</head>
<body>
    <div class="bookings-container">
        <div class="header">
            <h2><i class="fas fa-calendar-check me-2"></i>Your Bookings</h2>
            <p>Check your upcoming and past reservations</p>
        </div>

        <?php if (isset($message)): ?>
            <div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <?php if ($bookings_result && $bookings_result->num_rows > 0): ?>
            <?php while($booking = $bookings_result->fetch_assoc()): ?>
                <div class="booking-card">
                    <div class="row">
                        <div class="col-md-8">
                            <h5>
                                Booking #<?php echo $booking['id']; ?>
                                <span class="status-badge status-<?php echo $booking['status']; ?>">
                                    <?php echo ucfirst($booking['status']); ?>
                                </span>
                            </h5>
                            <p class="mb-1">
                                <i class="fas fa-calendar me-2"></i>
                                Date: <?php echo date('F j, Y', strtotime($booking['booking_date'])); ?>
                            </p>
                            <p class="mb-1">
                                <i class="fas fa-clock me-2"></i>
                                Time: <?php echo date('g:i A', strtotime($booking['booking_time'])); ?>
                            </p>
                            <p class="mb-1">
                                <i class="fas fa-table me-2"></i>
                                Table: <?php echo htmlspecialchars($booking['table_number']); ?> (<?php echo $booking['capacity']; ?> seats)
                            </p>
                            <p class="mb-1">
                                <i class="fas fa-users me-2"></i>
                                Guests: <?php echo $booking['num_guests']; ?>
                            </p>
                            <?php if (!empty($booking['special_requests'])): ?>
                                <p class="mb-1">
                                    <i class="fas fa-comment me-2"></i>
                                    Special Requests: <?php echo htmlspecialchars($booking['special_requests']); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-4 d-flex flex-column justify-content-center">
                            <p class="text-muted">
                                <small>
                                    Booked on: <?php echo date('M j, Y \a\t g:i A', strtotime($booking['created_at'])); ?>
                                </small>
                            </p>
                            
                            <?php if ($booking['status'] === 'pending' || $booking['status'] === 'confirmed'): ?>
                                <?php if (strtotime($booking['booking_date'] . ' ' . $booking['booking_time']) > time()): ?>
                                    <a href="?cancel_booking=true&id=<?php echo $booking['id']; ?>" 
                                       class="btn btn-outline-danger btn-sm mt-2" 
                                       onclick="return confirm('Are you sure you want to cancel this booking?');">
                                        Cancel Booking
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">Booking completed</span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                <h4>No bookings found</h4>
                <p class="text-muted">You don't have any bookings yet. Make a reservation to get started!</p>
                <a href="book_table.php" class="btn btn-primary">Book a Table Now</a>
            </div>
        <?php endif; ?>

        <div class="mt-3 text-center">
            <a href="dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>