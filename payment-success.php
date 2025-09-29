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

// Update payment status to completed
$stmt = $pdo->prepare("UPDATE payments SET status = 'completed' WHERE order_id = ?");
$stmt->execute([$order_id]);

// Update order status to paid
$stmt = $pdo->prepare("UPDATE orders SET status = 'paid' WHERE id = ?");
$stmt->execute([$order_id]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful - Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/navbar.php'; ?>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-body text-center">
                        <div class="mb-4">
                            <i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>
                        </div>
                        
                        <h2 class="text-success">Payment Successful!</h2>
                        <p class="lead">Thank you for your purchase.</p>
                        
                        <div class="alert alert-info">
                            <h5>Order Details</h5>
                            <p><strong>Order ID:</strong> #<?php echo $order['id']; ?></p>
                            <p><strong>Product:</strong> <?php echo htmlspecialchars($order['product_name']); ?></p>
                            <p><strong>Amount Paid:</strong> ₦<?php echo number_format($order['total_amount'], 2); ?></p>
                        </div>
                        
                        <p>Your order has been placed successfully and payment has been processed.</p>
                        <p>The seller will be notified and will process your order shortly.</p>
                        
                        <div class="mt-4">
                            <a href="order-details.php?id=<?php echo $order['id']; ?>" class="btn btn-primary btn-lg">
                                <i class="fas fa-eye"></i> View Order Details
                            </a>
                            <a href="dashboard.php" class="btn btn-outline-primary btn-lg ms-2">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </div>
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
</body>
</html>