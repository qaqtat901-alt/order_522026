<?php
session_start();
require_once 'config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['username'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Fetch statistics
$stats = [];
$stats['total_users'] = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$stats['total_bookings'] = $conn->query("SELECT COUNT(*) as count FROM bookings")->fetch_assoc()['count'];
$stats['today_bookings'] = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE booking_date = CURDATE()")->fetch_assoc()['count'];
$stats['pending_orders'] = $conn->query("SELECT COUNT(*) as count FROM orders WHERE order_status IN ('pending', 'confirmed', 'preparing')")->fetch_assoc()['count'];

// Fetch recent bookings
$recent_bookings = $conn->query("
    SELECT b.*, u.username, t.table_number
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN tables t ON b.table_id = t.id
    ORDER BY b.created_at DESC
    LIMIT 10
");

// Fetch recent orders
$recent_orders = $conn->query("
    SELECT o.*, u.username, COUNT(oi.id) as items_count
    FROM orders o
    JOIN users u ON o.user_id = u.id
    LEFT JOIN order_items oi ON o.id = oi.order_id
    GROUP BY o.id
    ORDER BY o.created_at DESC
    LIMIT 10
");

// Handle booking status updates
if (isset($_POST['update_booking_status']) && isset($_POST['booking_id']) && isset($_POST['new_status'])) {
    $booking_id = intval($_POST['booking_id']);
    $new_status = $_POST['new_status'];
    
    $update_stmt = $conn->prepare("UPDATE bookings SET status = ? WHERE id = ?");
    $update_stmt->bind_param("si", $new_status, $booking_id);
    
    if ($update_stmt->execute()) {
        $message = "Booking status updated successfully.";
        // Refresh stats
        $stats['total_bookings'] = $conn->query("SELECT COUNT(*) as count FROM bookings")->fetch_assoc()['count'];
        $recent_bookings = $conn->query("
            SELECT b.*, u.username, t.table_number
            FROM bookings b
            JOIN users u ON b.user_id = u.id
            JOIN tables t ON b.table_id = t.id
            ORDER BY b.created_at DESC
            LIMIT 10
        ");
    } else {
        $message = "Error updating booking status.";
    }
    
    $update_stmt->close();
}

// Handle order status updates
if (isset($_POST['update_order_status']) && isset($_POST['order_id']) && isset($_POST['new_order_status'])) {
    $order_id = intval($_POST['order_id']);
    $new_status = $_POST['new_order_status'];
    
    $update_stmt = $conn->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
    $update_stmt->bind_param("si", $new_status, $order_id);
    
    if ($update_stmt->execute()) {
        $message = "Order status updated successfully.";
        // Refresh stats
        $stats['pending_orders'] = $conn->query("SELECT COUNT(*) as count FROM orders WHERE order_status IN ('pending', 'confirmed', 'preparing')")->fetch_assoc()['count'];
        $recent_orders = $conn->query("
            SELECT o.*, u.username, COUNT(oi.id) as items_count
            FROM orders o
            JOIN users u ON o.user_id = u.id
            LEFT JOIN order_items oi ON o.id = oi.order_id
            GROUP BY o.id
            ORDER BY o.created_at DESC
            LIMIT 10
        ");
    } else {
        $message = "Error updating order status.";
    }
    
    $update_stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Restaurant Booking System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .admin-container {
            max-width: 1200px;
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
        .stat-card {
            text-align: center;
            padding: 20px;
            border-radius: 8px;
            color: white;
            margin-bottom: 20px;
        }
        .bg-stat-1 { background: linear-gradient(135deg, #667eea, #764ba2); }
        .bg-stat-2 { background: linear-gradient(135deg, #f093fb, #f5576c); }
        .bg-stat-3 { background: linear-gradient(135deg, #4facfe, #00f2fe); }
        .bg-stat-4 { background: linear-gradient(135deg, #43e97b, #38f9d7); }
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
        .status-preparing { background-color: #fd7e14; color: white; }
        .status-ready { background-color: #20c997; color: white; }
        .status-delivered { background-color: #17a2b8; color: white; }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="header">
            <h2><i class="fas fa-cog me-2"></i>Admin Panel</h2>
            <p>Manage restaurant operations</p>
        </div>

        <?php if (isset($message)): ?>
            <div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card bg-stat-1">
                    <h3><?php echo $stats['total_users']; ?></h3>
                    <p>Total Users</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card bg-stat-2">
                    <h3><?php echo $stats['total_bookings']; ?></h3>
                    <p>Total Bookings</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card bg-stat-3">
                    <h3><?php echo $stats['today_bookings']; ?></h3>
                    <p>Today's Bookings</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card bg-stat-4">
                    <h3><?php echo $stats['pending_orders']; ?></h3>
                    <p>Pending Orders</p>
                </div>
            </div>
        </div>

        <!-- Recent Bookings -->
        <div class="card mb-4">
            <div class="card-header">
                <h4><i class="fas fa-calendar-alt me-2"></i>Recent Bookings</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>User</th>
                                <th>Table</th>
                                <th>Date & Time</th>
                                <th>Guests</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recent_bookings && $recent_bookings->num_rows > 0): ?>
                                <?php while($booking = $recent_bookings->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?php echo $booking['id']; ?></td>
                                        <td><?php echo htmlspecialchars($booking['username']); ?></td>
                                        <td><?php echo htmlspecialchars($booking['table_number']); ?></td>
                                        <td>
                                            <?php echo date('M j, Y \a\t g:i A', strtotime($booking['booking_date'] . ' ' . $booking['booking_time'])); ?>
                                        </td>
                                        <td><?php echo $booking['num_guests']; ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $booking['status']; ?>">
                                                <?php echo ucfirst($booking['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to update this booking status?');">
                                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                <select name="new_status" class="form-select form-select-sm d-inline w-auto me-2">
                                                    <option value="pending" <?php echo $booking['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="confirmed" <?php echo $booking['status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                                    <option value="cancelled" <?php echo $booking['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                    <option value="completed" <?php echo $booking['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                </select>
                                                <button type="submit" name="update_booking_status" class="btn btn-sm btn-outline-primary">Update</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">No recent bookings</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Recent Orders -->
        <div class="card mb-4">
            <div class="card-header">
                <h4><i class="fas fa-shopping-bag me-2"></i>Recent Orders</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>User</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recent_orders && $recent_orders->num_rows > 0): ?>
                                <?php while($order = $recent_orders->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?php echo $order['id']; ?></td>
                                        <td><?php echo htmlspecialchars($order['username']); ?></td>
                                        <td><?php echo $order['items_count']; ?> items</td>
                                        <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo str_replace(' ', '-', strtolower($order['order_status'])); ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $order['order_status'])); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M j, Y \a\t g:i A', strtotime($order['created_at'])); ?></td>
                                        <td>
                                            <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to update this order status?');">
                                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                <select name="new_order_status" class="form-select form-select-sm d-inline w-auto me-2">
                                                    <option value="pending" <?php echo $order['order_status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="confirmed" <?php echo $order['order_status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                                    <option value="preparing" <?php echo $order['order_status'] === 'preparing' ? 'selected' : ''; ?>>Preparing</option>
                                                    <option value="ready" <?php echo $order['order_status'] === 'ready' ? 'selected' : ''; ?>>Ready</option>
                                                    <option value="delivered" <?php echo $order['order_status'] === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                                    <option value="cancelled" <?php echo $order['order_status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                </select>
                                                <button type="submit" name="update_order_status" class="btn btn-sm btn-outline-primary">Update</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">No recent orders</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="text-center">
            <a href="dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>