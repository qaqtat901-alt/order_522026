<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch user's booking history
$bookings_result = $conn->query("
    SELECT b.*, t.table_number, t.capacity, u.full_name
    FROM bookings b
    JOIN tables t ON b.table_id = t.id
    JOIN users u ON b.user_id = u.id
    WHERE b.user_id = $user_id
    ORDER BY b.booking_date DESC, b.booking_time DESC
");

// Fetch user's order history
$orders_result = $conn->query("
    SELECT o.*, COUNT(oi.id) as items_count
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE o.user_id = $user_id
    GROUP BY o.id
    ORDER BY o.created_at DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>History - Restaurant Booking System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .history-container {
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
        .history-tab {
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
        .status-delivered { background-color: #17a2b8; color: white; }
        .status-cancelled-order { background-color: #dc3545; color: white; }
    </style>
</head>
<body>
    <div class="history-container">
        <div class="header">
            <h2><i class="fas fa-history me-2"></i>History Records</h2>
            <p>Review your past bookings and orders</p>
        </div>

        <ul class="nav nav-tabs" id="historyTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="bookings-tab" data-bs-toggle="tab" data-bs-target="#bookings" type="button" role="tab">Bookings</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="orders-tab" data-bs-toggle="tab" data-bs-target="#orders" type="button" role="tab">Orders</button>
            </li>
        </ul>

        <div class="tab-content" id="historyTabContent">
            <!-- Bookings Tab -->
            <div class="tab-pane fade show active" id="bookings" role="tabpanel">
                <h3 class="mt-4 mb-3">Booking History</h3>
                
                <?php if ($bookings_result && $bookings_result->num_rows > 0): ?>
                    <?php while($booking = $bookings_result->fetch_assoc()): ?>
                        <div class="history-tab">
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
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                        <h4>No booking history found</h4>
                        <p class="text-muted">You don't have any booking history yet.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Orders Tab -->
            <div class="tab-pane fade" id="orders" role="tabpanel">
                <h3 class="mt-4 mb-3">Order History</h3>
                
                <?php if ($orders_result && $orders_result->num_rows > 0): ?>
                    <?php while($order = $orders_result->fetch_assoc()): ?>
                        <div class="history-tab">
                            <div class="row">
                                <div class="col-md-8">
                                    <h5>
                                        Order #<?php echo $order['id']; ?>
                                        <span class="status-badge status-<?php echo str_replace(' ', '-', strtolower($order['order_status'])); ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $order['order_status'])); ?>
                                        </span>
                                    </h5>
                                    <p class="mb-1">
                                        <i class="fas fa-shopping-bag me-2"></i>
                                        Items: <?php echo $order['items_count']; ?>
                                    </p>
                                    <p class="mb-1">
                                        <i class="fas fa-dollar-sign me-2"></i>
                                        Total: $<?php echo number_format($order['total_amount'], 2); ?>
                                    </p>
                                    <p class="mb-1">
                                        <i class="fas fa-info-circle me-2"></i>
                                        Status: <?php echo ucfirst(str_replace('_', ' ', $order['order_status'])); ?>
                                    </p>
                                </div>
                                <div class="col-md-4 d-flex flex-column justify-content-center">
                                    <p class="text-muted">
                                        <small>
                                            Ordered on: <?php echo date('M j, Y \a\t g:i A', strtotime($order['created_at'])); ?>
                                        </small>
                                    </p>
                                    
                                    <a href="view_order_details.php?id=<?php echo $order['id']; ?>" 
                                       class="btn btn-outline-primary btn-sm mt-2">
                                        View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-shopping-bag fa-3x text-muted mb-3"></i>
                        <h4>No order history found</h4>
                        <p class="text-muted">You don't have any order history yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="mt-3 text-center">
            <a href="dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>