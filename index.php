<?php
session_start();

// If user is already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant Booking System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea, #764ba2);
            min-height: 100vh;
            display: flex;
            align-items: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .hero-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 40px;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        .logo i {
            font-size: 4em;
            color: #667eea;
            margin-bottom: 15px;
        }
        .features {
            margin: 30px 0;
        }
        .feature-item {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        .feature-item i {
            font-size: 1.2em;
            width: 30px;
            color: #667eea;
            margin-right: 10px;
        }
        .btn-login, .btn-register {
            padding: 12px 30px;
            font-size: 1.1em;
            border-radius: 50px;
            margin: 0 10px;
        }
        .btn-login {
            background-color: #667eea;
            border: none;
        }
        .btn-register {
            background-color: transparent;
            border: 2px solid #667eea;
            color: #667eea;
        }
        .btn-login:hover {
            background-color: #5a6fd8;
        }
        .btn-register:hover {
            background-color: #667eea;
            color: white;
        }
    </style>
</head>
<body>
    <div class="hero-container">
        <div class="logo">
            <i class="fas fa-utensils"></i>
            <h1>Restaurant Booking System</h1>
            <p class="lead">Reserve your table and order your meals in advance</p>
        </div>

        <div class="features">
            <h3>Features:</h3>
            <div class="feature-item">
                <i class="fas fa-check-circle"></i>
                <span>Easy table reservation</span>
            </div>
            <div class="feature-item">
                <i class="fas fa-check-circle"></i>
                <span>Pre-order your favorite dishes</span>
            </div>
            <div class="feature-item">
                <i class="fas fa-check-circle"></i>
                <span>View and manage your bookings</span>
            </div>
            <div class="feature-item">
                <i class="fas fa-check-circle"></i>
                <span>Track your order status</span>
            </div>
            <div class="feature-item">
                <i class="fas fa-check-circle"></i>
                <span>Manage your dining history</span>
            </div>
        </div>

        <div class="text-center mt-4">
            <a href="login.php" class="btn btn-login">
                <i class="fas fa-sign-in-alt me-2"></i>Login
            </a>
            <a href="register.php" class="btn btn-register">
                <i class="fas fa-user-plus me-2"></i>Register
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>