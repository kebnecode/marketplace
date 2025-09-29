<?php
session_start();
include 'config/database.php';

// Check if user is logged in as buyer
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'buyer') {
    header('Location: login.php');
    exit();
}

$buyer_id = $_SESSION['user_id'];
$product_id = $_GET['product'] ?? null;

if (!$product_id || !is_numeric($product_id)) {
    header('Location: categories.php');
    exit();
}

// Fetch the product with seller info
$stmt = $pdo->prepare("SELECT p.*, u.name as seller_name, u.id as seller_id FROM products p 
                      JOIN users u ON p.seller_id = u.id 
                      WHERE p.id = ? AND p.status = 'active' AND p.quantity > 0");
$stmt->execute([$product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    header('Location: categories.php');
    exit();
}

// Fetch delivery options
$stmt = $pdo->query("SELECT * FROM delivery_options WHERE is_active = 1 ORDER BY cost ASC");
$delivery_options = $stmt->fetchAll(PDO::FETCH_ASSOC);

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $quantity = $_POST['quantity'] ?? 1;
    $delivery_option_id = $_POST['delivery_option'] ?? null;
    $payment_method = $_POST['payment_method'] ?? null;

    // Validation
    if (empty($quantity) || !is_numeric($quantity) || $quantity <= 0) {
        $errors[] = "Valid quantity is required";
    } elseif ($quantity > $product['quantity']) {
        $errors[] = "Requested quantity exceeds available stock";
    }

    if (empty($delivery_option_id)) {
        $errors[] = "Delivery option is required";
    }

    if (empty($payment_method) || !in_array($payment_method, ['paystack', 'flutterwave', 'escrow'])) {
        $errors[] = "Valid payment method is required";
    }

    // Validate delivery option
    $delivery_option = null;
    if (empty($errors)) {
        foreach ($delivery_options as $option) {
            if ($option['id'] == $delivery_option_id) {
                $delivery_option = $option;
                break;
            }
        }
        if (!$delivery_option) {
            $errors[] = "Invalid delivery option selected";
        }
    }

    // Create order if no errors
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Calculate total amount
            $subtotal = $product['price'] * $quantity;
            $delivery_cost = $delivery_option['cost'];
            $total_amount = $subtotal + $delivery_cost;

            // Create order
            $stmt = $pdo->prepare("INSERT INTO orders (buyer_id, seller_id, product_id, quantity, total_amount, payment_method) 
                                  VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$buyer_id, $product['seller_id'], $product_id, $quantity, $total_amount, $payment_method]);
            $order_id = $pdo->lastInsertId();

            // Create payment record
            $stmt = $pdo->prepare("INSERT INTO payments (order_id, amount, payment_method, status) 
                                  VALUES (?, ?, ?, 'pending')");
            $stmt->execute([$order_id, $total_amount, $payment_method]);

            // Create delivery record
            $stmt = $pdo->prepare("INSERT INTO order_deliveries (order_id, delivery_option_id) 
                                  VALUES (?, ?)");
            $stmt->execute([$order_id, $delivery_option_id]);

            // Update product quantity
            $new_quantity = $product['quantity'] - $quantity;
            $stmt = $pdo->prepare("UPDATE products SET quantity = ? WHERE id = ?");
            $stmt->execute([$new_quantity, $product_id]);

            $pdo->commit();

            $_SESSION['message'] = "Order placed successfully! Please proceed with payment.";
            $_SESSION['message_type'] = "success";
            header("Location: payment.php?order=$order_id");
            exit();
        } catch (Exception $e) {
            $pdo->rollback();
            $errors[] = "Error placing order. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/navbar.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <h2>Checkout</h2>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Order Summary -->
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Order Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex">
                            <?php
                            // Get primary image
                            $stmt = $pdo->prepare("SELECT image_path FROM product_images WHERE product_id = ? AND is_primary = 1");
                            $stmt->execute([$product_id]);
                            $image = $stmt->fetch(PDO::FETCH_ASSOC);
                            ?>
                            <?php if ($image): ?>
                                <img src="<?php echo htmlspecialchars($image['image_path']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" width="100" class="me-3">
                            <?php else: ?>
                                <div class="bg-light border me-3" style="width: 100px; height: 100px;"></div>
                            <?php endif; ?>
                            <div>
                                <h5><?php echo htmlspecialchars($product['name']); ?></h5>
                                <p class="mb-1">Seller: <?php echo htmlspecialchars($product['seller_name']); ?></p>
                                <p class="mb-1">Price: ₦<?php echo number_format($product['price'], 2); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Delivery Options</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label for="quantity" class="form-label">Quantity</label>
                                <input type="number" class="form-control" id="quantity" name="quantity" min="1" max="<?php echo $product['quantity']; ?>" value="1" required>
                                <div class="form-text">Available quantity: <?php echo $product['quantity']; ?></div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Select Delivery Method</label>
                                <?php foreach ($delivery_options as $option): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="delivery_option" id="delivery_<?php echo $option['id']; ?>" value="<?php echo $option['id']; ?>" required>
                                        <label class="form-check-label" for="delivery_<?php echo $option['id']; ?>">
                                            <?php echo htmlspecialchars($option['name']); ?> - ₦<?php echo number_format($option['cost'], 2); ?>
                                            <?php if ($option['estimated_days']): ?>
                                                <small class="text-muted">(Est. <?php echo $option['estimated_days']; ?> days)</small>
                                            <?php endif; ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Payment Method</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="paystack" value="paystack" required>
                                    <label class="form-check-label" for="paystack">
                                        <i class="fab fa-cc-visa"></i> Paystack
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="flutterwave" value="flutterwave" required>
                                    <label class="form-check-label" for="flutterwave">
                                        <i class="fab fa-cc-mastercard"></i> Flutterwave
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="escrow" value="escrow" required>
                                    <label class="form-check-label" for="escrow">
                                        <i class="fas fa-shield-alt"></i> Escrow (Secure Payment)
                                    </label>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary btn-lg">Proceed to Payment</button>
                            <a href="product.php?id=<?php echo $product_id; ?>" class="btn btn-secondary">Cancel</a>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Order Total -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5>Order Total</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Subtotal:</span>
                                <span>₦<?php echo number_format($product['price'], 2); ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Delivery:</span>
                                <span id="delivery-cost">₦0.00</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <strong>Total:</strong>
                                <strong id="total-amount">₦<?php echo number_format($product['price'], 2); ?></strong>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Update total when delivery option changes
        document.querySelectorAll('input[name="delivery_option"]').forEach(option => {
            option.addEventListener('change', function() {
                const selectedOption = Array.from(document.querySelectorAll('input[name="delivery_option"]'))
                    .find(opt => opt.checked);
                
                if (selectedOption) {
                    const optionLabel = selectedOption.nextElementSibling;
                    const costText = optionLabel.textContent.match(/₦([0-9,]+\.?[0-9]*)/);
                    if (costText) {
                        const cost = parseFloat(costText[1].replace(/,/g, ''));
                        const quantity = parseInt(document.getElementById('quantity').value) || 1;
                        const subtotal = <?php echo $product['price']; ?> * quantity;
                        const total = subtotal + cost;
                        
                        document.getElementById('delivery-cost').textContent = '₦' + cost.toLocaleString('en-NG', {minimumFractionDigits: 2});
                        document.getElementById('total-amount').textContent = '₦' + total.toLocaleString('en-NG', {minimumFractionDigits: 2});
                    }
                }
            });
        });

        // Update total when quantity changes
        document.getElementById('quantity').addEventListener('change', function() {
            const quantity = parseInt(this.value) || 1;
            const selectedOption = Array.from(document.querySelectorAll('input[name="delivery_option"]'))
                .find(opt => opt.checked);
            
            let deliveryCost = 0;
            if (selectedOption) {
                const optionLabel = selectedOption.nextElementSibling;
                const costText = optionLabel.textContent.match(/₦([0-9,]+\.?[0-9]*)/);
                if (costText) {
                    deliveryCost = parseFloat(costText[1].replace(/,/g, ''));
                }
            }
            
            const subtotal = <?php echo $product['price']; ?> * quantity;
            const total = subtotal + deliveryCost;
            
            document.getElementById('total-amount').textContent = '₦' + total.toLocaleString('en-NG', {minimumFractionDigits: 2});
        });
    </script>
</body>
</html>