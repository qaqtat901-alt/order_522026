<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Restaurant Booking System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .dashboard-header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 20px 0;
            margin-bottom: 30px;
        }
        .feature-card {
            transition: transform 0.3s, box-shadow 0.3s;
            height: 100%;
        }
        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .feature-icon {
            font-size: 2.5em;
            margin-bottom: 15px;
            color: #667eea;
        }
        .logout-btn {
            position: absolute;
            top: 20px;
            right: 20px;
        }
    </style>
</head>
<body>
    <div class="dashboard-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <h1>Welcome, <?php echo htmlspecialchars($full_name); ?>!</h1>
                <a href="logout.php" class="btn btn-light logout-btn">Logout</a>
            </div>
            <p class="lead">Manage your restaurant bookings and orders</p>
        </div>
    </div>

    <div class="container">
        <div class="row">
            <!-- Book a Table -->
            <div class="col-md-4 mb-4">
                <div class="card feature-card h-100">
                    <div class="card-body text-center">
                        <div class="feature-icon">
                            <i class="fas fa-table"></i>
                        </div>
                        <h5 class="card-title">Book a Table</h5>
                        <p class="card-text">Reserve your preferred table for dining</p>
                        <a href="book_table.php" class="btn btn-primary">Book Now</a>
                    </div>
                </div>
            </div>

            <!-- Pre-order Food -->
            <div class="col-md-4 mb-4">
                <div class="card feature-card h-100">
                    <div class="card-body text-center">
                        <div class="feature-icon">
                            <i class="fas fa-utensils"></i>
                        </div>
                        <h5 class="card-title">Pre-order Food</h5>
                        <p class="card-text">Order your favorite dishes in advance</p>
                        <a href="pre_order.php" class="btn btn-success">Order Now</a>
                    </div>
                </div>
            </div>

            <!-- View Bookings -->
            <div class="col-md-4 mb-4">
                <div class="card feature-card h-100">
                    <div class="card-body text-center">
                        <div class="feature-icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <h5 class="card-title">View Bookings</h5>
                        <p class="card-text">Check your upcoming reservations</p>
                        <a href="view_bookings.php" class="btn btn-info">View All</a>
                    </div>
                </div>
            </div>

            <!-- History Records -->
            <div class="col-md-4 mb-4">
                <div class="card feature-card h-100">
                    <div class="card-body text-center">
                        <div class="feature-icon">
                            <i class="fas fa-history"></i>
                        </div>
                        <h5 class="card-title">History Records</h5>
                        <p class="card-text">Review your past bookings and orders</p>
                        <a href="history.php" class="btn btn-secondary">View History</a>
                    </div>
                </div>
            </div>

            <!-- My Profile -->
            <div class="col-md-4 mb-4">
                <div class="card feature-card h-100">
                    <div class="card-body text-center">
                        <div class="feature-icon">
                            <i class="fas fa-user"></i>
                        </div>
                        <h5 class="card-title">My Profile</h5>
                        <p class="card-text">Manage your account details</p>
                        <a href="profile.php" class="btn btn-warning">Manage</a>
                    </div>
                </div>
            </div>

            <!-- Admin Panel (only for admin users) -->
            <?php
            // Check if user is admin (in a real system, you'd have an admin role in the database)
            if ($_SESSION['username'] === 'admin') {
            ?>
            <div class="col-md-4 mb-4">
                <div class="card feature-card h-100">
                    <div class="card-body text-center">
                        <div class="feature-icon">
                            <i class="fas fa-cog"></i>
                        </div>
                        <h5 class="card-title">Admin Panel</h5>
                        <p class="card-text">Manage restaurant operations</p>
                        <a href="admin_panel.php" class="btn btn-danger">Access Panel</a>
                    </div>
                </div>
            </div>
            <?php } ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>