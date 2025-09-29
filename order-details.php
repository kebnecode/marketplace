<?php
session_start();
include 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];
$order_id = $_GET['id'] ?? null;

if (!$order_id || !is_numeric($order_id)) {
    header('Location: dashboard.php');
    exit();
}

// Fetch the order with details
if ($user_type == 'seller') {
    $stmt = $pdo->prepare("SELECT o.*, p.name as product_name, u.name as buyer_name FROM orders o 
                          JOIN products p ON o.product_id = p.id 
                          JOIN users u ON o.buyer_id = u.id 
                          WHERE o.id = ? AND o.seller_id = ?");
    $stmt->execute([$order_id, $user_id]);
} else {
    $stmt = $pdo->prepare("SELECT o.*, p.name as product_name, u.name as seller_name FROM orders o 
                          JOIN products p ON o.product_id = p.id 
                          JOIN users u ON o.seller_id = u.id 
                          WHERE o.id = ? AND o.buyer_id = ?");
    $stmt->execute([$order_id, $user_id]);
}

$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header('Location: dashboard.php');
    exit();
}

// Fetch payment details
$stmt = $pdo->prepare("SELECT * FROM payments WHERE order_id = ?");
$stmt->execute([$order_id]);
$payment = $stmt->fetch(PDO::FETCH_ASSOC);

// Fetch delivery details
$stmt = $pdo->prepare("SELECT od.*, do.name as delivery_name, do.description as delivery_description FROM order_deliveries od 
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
    <title>Order Details - Marketplace</title>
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
                <h2>Order Details</h2>
                <p class="lead">Order #<?php echo $order['id']; ?></p>
            </div>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Order Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Order Date:</strong> <?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></p>
                                <p><strong>Status:</strong> 
                                    <span class="badge bg-<?php 
                                        echo $order['status'] == 'pending' ? 'warning' : 
                                             ($order['status'] == 'paid' ? 'info' : 
                                             ($order['status'] == 'shipped' ? 'primary' : 
                                             ($order['status'] == 'delivered' ? 'success' : 'danger'))); ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </p>
                                <p><strong>Product:</strong> <?php echo htmlspecialchars($order['product_name']); ?></p>
                                <p><strong>Quantity:</strong> <?php echo $order['quantity']; ?></p>
                            </div>
                            <div class="col-md-6">
                                <?php if ($user_type == 'seller'): ?>
                                    <p><strong>Buyer:</strong> <?php echo htmlspecialchars($order['buyer_name']); ?></p>
                                <?php else: ?>
                                    <p><strong>Seller:</strong> <?php echo htmlspecialchars($order['seller_name']); ?></p>
                                <?php endif; ?>
                                <p><strong>Payment Method:</strong> 
                                    <?php 
                                    echo $order['payment_method'] == 'paystack' ? 'Paystack' : 
                                         ($order['payment_method'] == 'flutterwave' ? 'Flutterwave' : 'Escrow');
                                    ?>
                                </p>
                                <?php if ($payment && $payment['transaction_id']): ?>
                                    <p><strong>Transaction ID:</strong> <?php echo htmlspecialchars($payment['transaction_id']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Delivery Information</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Delivery Method:</strong> <?php echo htmlspecialchars($delivery['delivery_name']); ?></p>
                        <p><strong>Description:</strong> <?php echo htmlspecialchars($delivery['delivery_description']); ?></p>
                        <?php if ($delivery['tracking_number']): ?>
                            <p><strong>Tracking Number:</strong> <?php echo htmlspecialchars($delivery['tracking_number']); ?></p>
                        <?php endif; ?>
                        <?php if ($delivery['shipped_at']): ?>
                            <p><strong>Shipped Date:</strong> <?php echo date('M j, Y g:i A', strtotime($delivery['shipped_at'])); ?></p>
                        <?php endif; ?>
                        <?php if ($delivery['delivered_at']): ?>
                            <p><strong>Delivered Date:</strong> <?php echo date('M j, Y g:i A', strtotime($delivery['delivered_at'])); ?></p>
                        <?php endif; ?>
                        <p><strong>Status:</strong> 
                            <span class="badge bg-<?php 
                                echo $delivery['status'] == 'pending' ? 'warning' : 
                                     ($delivery['status'] == 'shipped' ? 'info' : 
                                     ($delivery['status'] == 'in_transit' ? 'primary' : 
                                     ($delivery['status'] == 'delivered' ? 'success' : 'danger'))); ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $delivery['status'])); ?>
                            </span>
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5>Order Summary</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Product Price:</span>
                                <span>₦<?php echo number_format($order['total_amount'] - 500, 2); ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Delivery Fee:</span>
                                <span>₦500.00</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <strong>Total:</strong>
                                <strong>₦<?php echo number_format($order['total_amount'], 2); ?></strong>
                            </li>
                        </ul>
                        
                        <?php if ($user_type == 'buyer' && $order['status'] == 'delivered'): ?>
                            <div class="mt-3">
                                <a href="review.php?order=<?php echo $order['id']; ?>" class="btn btn-primary w-100">
                                    <i class="fas fa-star"></i> Leave a Review
                                </a>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($user_type == 'seller'): ?>
                            <div class="mt-3">
                                <?php if ($order['status'] == 'paid'): ?>
                                    <button class="btn btn-success w-100 mb-2" onclick="updateOrderStatus('shipped')">
                                        <i class="fas fa-truck"></i> Mark as Shipped
                                    </button>
                                <?php elseif ($order['status'] == 'shipped'): ?>
                                    <button class="btn btn-success w-100 mb-2" onclick="updateOrderStatus('delivered')">
                                        <i class="fas fa-check-circle"></i> Mark as Delivered
                                    </button>
                                <?php endif; ?>
                                
                                <!-- Contact Buyer Button -->
                                <a href="messages.php?to=<?php echo $order['buyer_id']; ?>&subject=<?php echo urlencode('Regarding Order #' . $order['id']); ?>" class="btn btn-outline-primary w-100">
                                    <i class="fas fa-envelope"></i> Contact Buyer
                                </a>
                            </div>
                        <?php elseif ($user_type == 'buyer'): ?>
                            <!-- Contact Seller Button -->
                            <div class="mt-2">
                                <a href="messages.php?to=<?php echo $order['seller_id']; ?>&subject=<?php echo urlencode('Regarding Order #' . $order['id']); ?>" class="btn btn-outline-primary w-100">
                                    <i class="fas fa-envelope"></i> Contact Seller
                                </a>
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
        function updateOrderStatus(status) {
            Swal.fire({
                title: 'Update Order Status',
                text: `Are you sure you want to mark this order as ${status}?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, Update',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    // In a real application, this would be an AJAX call to update the order status
                    Swal.fire({
                        title: 'Status Updated!',
                        text: `Order has been marked as ${status}.`,
                        icon: 'success',
                        confirmButtonText: 'OK'
                    }).then(() => {
                        location.reload();
                    });
                }
            });
        }
    </script>
</body>
</html>