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

// Fetch menu items
$menu_result = $conn->query("SELECT * FROM menu_items WHERE is_available = 1 ORDER BY category, name");

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['place_order'])) {
    // Get cart items
    $cart = json_decode($_POST['cart'], true);
    
    if (!empty($cart)) {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Calculate total amount
            $total_amount = 0;
            foreach ($cart as $item) {
                $total_amount += $item['price'] * $item['quantity'];
            }
            
            // Insert order
            $stmt = $conn->prepare("INSERT INTO orders (user_id, order_status, total_amount) VALUES (?, 'pending', ?)");
            $stmt->bind_param("id", $user_id, $total_amount);
            $stmt->execute();
            $order_id = $conn->insert_id;
            
            // Insert order items
            foreach ($cart as $item) {
                $stmt = $conn->prepare("INSERT INTO order_items (order_id, menu_item_id, quantity, price_at_order) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("iiid", $order_id, $item['id'], $item['quantity'], $item['price']);
                $stmt->execute();
            }
            
            // Commit transaction
            $conn->commit();
            $message = "Order placed successfully! Order ID: " . $order_id;
        } catch (Exception $e) {
            // Rollback transaction
            $conn->rollback();
            $message = "Error placing order. Please try again.";
        }
    } else {
        $message = "Your cart is empty. Please select items to order.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pre-order Food - Restaurant Booking System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .menu-container {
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
        .menu-category {
            border-bottom: 2px solid #dee2e6;
            margin-bottom: 20px;
            padding-bottom: 10px;
        }
        .menu-item {
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 15px;
            transition: box-shadow 0.3s;
        }
        .menu-item:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .cart-item {
            border-bottom: 1px solid #dee2e6;
            padding: 10px 0;
        }
        .cart-total {
            font-weight: bold;
            font-size: 1.2em;
        }
        .quantity-controls {
            display: flex;
            align-items: center;
        }
        .quantity-btn {
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            background: #e9ecef;
            border: 1px solid #ced4da;
            border-radius: 3px;
        }
        .quantity-input {
            width: 40px;
            text-align: center;
            border: 1px solid #ced4da;
            border-left: none;
            border-right: none;
            height: 30px;
        }
    </style>
</head>
<body>
    <div class="menu-container">
        <div class="header">
            <h2><i class="fas fa-utensils me-2"></i>Pre-order Food</h2>
            <p>Order your favorite dishes in advance</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-8">
                <h3>Menu</h3>
                
                <?php
                $current_category = '';
                if ($menu_result && $menu_result->num_rows > 0):
                    while($item = $menu_result->fetch_assoc()):
                        if ($current_category !== $item['category']):
                            if ($current_category !== ''): // Close previous category if exists
                                echo '</div>';
                            endif;
                            $current_category = $item['category'];
                            echo '<div class="menu-category"><h4>' . htmlspecialchars($item['category']) . '</h4></div>';
                            echo '<div class="menu-items">';
                        endif;
                ?>
                        <div class="menu-item" data-id="<?php echo $item['id']; ?>" data-name="<?php echo htmlspecialchars($item['name']); ?>" data-price="<?php echo $item['price']; ?>">
                            <div class="row">
                                <div class="col-md-8">
                                    <h5><?php echo htmlspecialchars($item['name']); ?></h5>
                                    <p class="text-muted"><?php echo htmlspecialchars($item['description']); ?></p>
                                    <p class="fw-bold">$<?php echo number_format($item['price'], 2); ?></p>
                                </div>
                                <div class="col-md-4 d-flex align-items-center justify-content-end">
                                    <div class="quantity-controls">
                                        <span class="quantity-btn minus" onclick="decreaseQuantity(<?php echo $item['id']; ?>)">-</span>
                                        <input type="number" class="quantity-input" id="qty_<?php echo $item['id']; ?>" value="0" min="0" onchange="updateCart(<?php echo $item['id']; ?>)">
                                        <span class="quantity-btn plus" onclick="increaseQuantity(<?php echo $item['id']; ?>)">+</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                <?php 
                    endwhile;
                    echo '</div>'; // Close last category div
                else:
                    echo '<p>No menu items available at this moment.</p>';
                endif;
                ?>
            </div>
            
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h4>Your Order</h4>
                    </div>
                    <div class="card-body">
                        <div id="cart-items">
                            <p class="text-muted">Your cart is empty</p>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between cart-total">
                            <span>Total:</span>
                            <span id="cart-total">$0.00</span>
                        </div>
                        
                        <form method="post" action="" id="order-form">
                            <input type="hidden" name="cart" id="cart-data" value="">
                            <button type="submit" name="place_order" class="btn btn-success w-100 mt-3" id="place-order-btn" disabled>Place Order</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-3 text-center">
            <a href="dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let cart = {};
        
        function increaseQuantity(itemId) {
            const qtyInput = document.getElementById(`qty_${itemId}`);
            let currentQty = parseInt(qtyInput.value) || 0;
            qtyInput.value = currentQty + 1;
            updateCart(itemId);
        }
        
        function decreaseQuantity(itemId) {
            const qtyInput = document.getElementById(`qty_${itemId}`);
            let currentQty = parseInt(qtyInput.value) || 0;
            if (currentQty > 0) {
                qtyInput.value = currentQty - 1;
                updateCart(itemId);
            }
        }
        
        function updateCart(itemId) {
            const qtyInput = document.getElementById(`qty_${itemId}`);
            const itemDiv = document.querySelector(`.menu-item[data-id="${itemId}"]`);
            const itemName = itemDiv.getAttribute('data-name');
            const itemPrice = parseFloat(itemDiv.getAttribute('data-price'));
            const quantity = parseInt(qtyInput.value) || 0;
            
            if (quantity > 0) {
                cart[itemId] = {
                    id: itemId,
                    name: itemName,
                    price: itemPrice,
                    quantity: quantity
                };
            } else {
                delete cart[itemId];
            }
            
            updateCartDisplay();
        }
        
        function updateCartDisplay() {
            const cartItemsDiv = document.getElementById('cart-items');
            let cartTotal = 0;
            let cartHtml = '';
            
            if (Object.keys(cart).length === 0) {
                cartHtml = '<p class="text-muted">Your cart is empty</p>';
            } else {
                for (const itemId in cart) {
                    const item = cart[itemId];
                    const itemTotal = item.price * item.quantity;
                    cartTotal += itemTotal;
                    
                    cartHtml += `
                        <div class="cart-item">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <strong>${item.name}</strong><br>
                                    <small>Qty: ${item.quantity} × $${item.price.toFixed(2)}</small>
                                </div>
                                <div class="text-end">
                                    <strong>$${itemTotal.toFixed(2)}</strong>
                                </div>
                            </div>
                        </div>
                    `;
                }
            }
            
            cartItemsDiv.innerHTML = cartHtml;
            document.getElementById('cart-total').textContent = '$' + cartTotal.toFixed(2);
            document.getElementById('cart-data').value = JSON.stringify(Object.values(cart));
            
            // Enable/disable place order button based on cart contents
            document.getElementById('place-order-btn').disabled = Object.keys(cart).length === 0;
        }
        
        // Initialize cart display
        updateCartDisplay();
    </script>
</body>
</html>