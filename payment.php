<?php
session_start();
include 'config/database.php';

// Check if user is logged in as buyer
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'buyer') {
    header('Location: login.php');
    exit();
}

$buyer_id = $_SESSION['user_id'];
$order_id = $_GET['order'] ?? null;

if (!$order_id || !is_numeric($order_id)) {
    header('Location: dashboard.php');
    exit();
}

// Fetch the order with details
$stmt = $pdo->prepare("SELECT o.*, p.name as product_name, u.name as seller_name FROM orders o 
                      JOIN products p ON o.product_id = p.id 
                      JOIN users u ON o.seller_id = u.id 
                      WHERE o.id = ? AND o.buyer_id = ?");
$stmt->execute([$order_id, $buyer_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header('Location: dashboard.php');
    exit();
}

// Fetch payment details
$stmt = $pdo->prepare("SELECT * FROM payments WHERE order_id = ?");
$stmt->execute([$order_id]);
$payment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$payment) {
    header('Location: dashboard.php');
    exit();
}

// Fetch delivery details
$stmt = $pdo->prepare("SELECT od.*, do.name as delivery_name FROM order_deliveries od 
                      JOIN delivery_options do ON od.delivery_option_id = do.id 
                      WHERE od.order_id = ?");
$stmt->execute([$order_id]);
$delivery = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/navbar.php'; ?>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header text-center">
                        <h3>Complete Your Payment</h3>
                        <p>Order #<?php echo $order['id']; ?></p>
                    </div>
                    <div class="card-body">
                        <?php if ($payment['status'] == 'completed'): ?>
                            <div class="alert alert-success text-center">
                                <h4><i class="fas fa-check-circle"></i> Payment Successful!</h4>
                                <p>Your payment has been processed successfully.</p>
                                <a href="order-details.php?id=<?php echo $order['id']; ?>" class="btn btn-primary">View Order Details</a>
                            </div>
                        <?php elseif ($payment['status'] == 'failed'): ?>
                            <div class="alert alert-danger text-center">
                                <h4><i class="fas fa-exclamation-circle"></i> Payment Failed</h4>
                                <p>There was an issue processing your payment. Please try again.</p>
                                <button class="btn btn-primary" onclick="retryPayment()">Retry Payment</button>
                            </div>
                        <?php else: ?>
                            <div class="text-center mb-4">
                                <h4>Order Summary</h4>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-sm-3"><strong>Product:</strong></div>
                                <div class="col-sm-9"><?php echo htmlspecialchars($order['product_name']); ?></div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-sm-3"><strong>Seller:</strong></div>
                                <div class="col-sm-9"><?php echo htmlspecialchars($order['seller_name']); ?></div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-sm-3"><strong>Quantity:</strong></div>
                                <div class="col-sm-9"><?php echo $order['quantity']; ?></div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-sm-3"><strong>Delivery:</strong></div>
                                <div class="col-sm-9"><?php echo htmlspecialchars($delivery['delivery_name']); ?></div>
                            </div>
                            
                            <div class="row mb-4">
                                <div class="col-sm-3"><strong>Total Amount:</strong></div>
                                <div class="col-sm-9">
                                    <h4 class="text-primary">₦<?php echo number_format($order['total_amount'], 2); ?></h4>
                                </div>
                            </div>
                            
                            <div class="text-center">
                                <h5>Choose Payment Method</h5>
                                <div class="row justify-content-center">
                                    <div class="col-md-4 mb-3">
                                        <button class="btn btn-outline-primary w-100 py-3" onclick="processPayment('paystack')">
                                            <i class="fab fa-cc-visa fa-2x"></i><br>
                                            Paystack
                                        </button>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <button class="btn btn-outline-primary w-100 py-3" onclick="processPayment('flutterwave')">
                                            <i class="fab fa-cc-mastercard fa-2x"></i><br>
                                            Flutterwave
                                        </button>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <button class="btn btn-outline-primary w-100 py-3" onclick="processPayment('escrow')">
                                            <i class="fas fa-shield-alt fa-2x"></i><br>
                                            Escrow
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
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
        function processPayment(method) {
            Swal.fire({
                title: 'Processing Payment',
                text: 'Please wait while we process your payment...',
                icon: 'info',
                showConfirmButton: false,
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                    
                    // Simulate payment processing
                    setTimeout(() => {
                        // In a real application, this would be an AJAX call to your payment processor
                        completePayment(method);
                    }, 3000);
                }
            });
        }
        
        function completePayment(method) {
            // In a real application, this would be handled by your payment processor
            // For demo purposes, we'll just show a success message
            Swal.fire({
                title: 'Payment Successful!',
                text: `Your payment via ${method.charAt(0).toUpperCase() + method.slice(1)} has been processed successfully.`,
                icon: 'success',
                confirmButtonText: 'Continue'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Update payment status in database (in a real app, this would be done via AJAX)
                    window.location.href = `payment-success.php?order=<?php echo $order_id; ?>`;
                }
            });
        }
        
        function retryPayment() {
            Swal.fire({
                title: 'Retry Payment',
                text: 'You will be redirected to select a payment method again.',
                icon: 'info',
                confirmButtonText: 'OK'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.reload();
                }
            });
        }
    </script>
</body>
</html>