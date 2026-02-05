<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if (!isset($_GET['id'])) {
    header("Location: history.php");
    exit();
}

$order_id = intval($_GET['id']);

// Fetch order details
$order_result = $conn->query("
    SELECT o.*, u.full_name
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE o.id = $order_id AND o.user_id = $user_id
");

if (!$order_result || $order_result->num_rows === 0) {
    header("Location: history.php");
    exit();
}

$order = $order_result->fetch_assoc();

// Fetch order items
$order_items_result = $conn->query("
    SELECT oi.*, mi.name, mi.description, mi.category
    FROM order_items oi
    JOIN menu_items mi ON oi.menu_item_id = mi.id
    WHERE oi.order_id = $order_id
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details - Restaurant Booking System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .order-details-container {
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
        .order-summary {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .order-item {
            border-bottom: 1px solid #dee2e6;
            padding: 10px 0;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: bold;
        }
        .status-pending { background-color: #ffc107; color: #856404; }
        .status-confirmed { background-color: #28a745; color: white; }
        .status-preparing { background-color: #fd7e14; color: white; }
        .status-ready { background-color: #20c997; color: white; }
        .status-delivered { background-color: #17a2b8; color: white; }
        .status-cancelled { background-color: #dc3545; color: white; }
    </style>
</head>
<body>
    <div class="order-details-container">
        <div class="header">
            <h2><i class="fas fa-receipt me-2"></i>Order Details</h2>
            <p>Details for order #<?php echo $order['id']; ?></p>
        </div>

        <div class="order-summary">
            <div class="row">
                <div class="col-md-6">
                    <h5>Order Information</h5>
                    <p class="mb-1">
                        <strong>Order ID:</strong> <?php echo $order['id']; ?>
                    </p>
                    <p class="mb-1">
                        <strong>Status:</strong> 
                        <span class="status-badge status-<?php echo str_replace(' ', '-', strtolower($order['order_status'])); ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $order['order_status'])); ?>
                        </span>
                    </p>
                    <p class="mb-1">
                        <strong>Ordered on:</strong> <?php echo date('F j, Y \a\t g:i A', strtotime($order['created_at'])); ?>
                    </p>
                </div>
                <div class="col-md-6">
                    <h5>Summary</h5>
                    <p class="mb-1">
                        <strong>Total Items:</strong> 
                        <?php 
                        $items_count = $conn->query("SELECT COUNT(*) as count FROM order_items WHERE order_id = $order_id")->fetch_assoc()['count'];
                        echo $items_count; 
                        ?>
                    </p>
                    <p class="mb-1">
                        <strong>Total Amount:</strong> $<?php echo number_format($order['total_amount'], 2); ?>
                    </p>
                </div>
            </div>
        </div>

        <h4>Order Items</h4>
        <?php if ($order_items_result && $order_items_result->num_rows > 0): ?>
            <div class="order-items-list">
                <?php while($item = $order_items_result->fetch_assoc()): ?>
                    <div class="order-item">
                        <div class="row">
                            <div class="col-md-6">
                                <h6><?php echo htmlspecialchars($item['name']); ?></h6>
                                <p class="text-muted small mb-1"><?php echo htmlspecialchars($item['description']); ?></p>
                                <p class="text-muted small mb-0">Category: <?php echo htmlspecialchars($item['category']); ?></p>
                            </div>
                            <div class="col-md-3">
                                <p class="mb-0">Quantity: <?php echo $item['quantity']; ?></p>
                            </div>
                            <div class="col-md-3 text-end">
                                <p class="mb-0">$<?php echo number_format($item['price_at_order'], 2); ?> × <?php echo $item['quantity']; ?></p>
                                <p class="mb-0 fw-bold">$<?php echo number_format($item['price_at_order'] * $item['quantity'], 2); ?></p>
                            </div>
                        </div>
                        <?php if (!empty($item['special_instructions'])): ?>
                            <div class="mt-1">
                                <small class="text-muted">
                                    <i class="fas fa-sticky-note me-1"></i>
                                    <?php echo htmlspecialchars($item['special_instructions']); ?>
                                </small>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <p>No items in this order.</p>
        <?php endif; ?>

        <div class="mt-4 text-center">
            <a href="history.php" class="btn btn-outline-secondary">Back to History</a>
            <a href="dashboard.php" class="btn btn-primary">Back to Dashboard</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>