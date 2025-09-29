<?php
session_start();
include 'config/database.php';
include 'includes/message_functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

// Fetch user information
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get unread message count
$unread_count = getUnreadMessageCount($pdo, $user_id);

// Fetch relevant data based on user type
if ($user_type == 'seller') {
    // Fetch seller's products
    $stmt = $pdo->prepare("SELECT * FROM products WHERE seller_id = ? ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$user_id]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch seller's orders
    $stmt = $pdo->prepare("SELECT o.*, p.name as product_name, u.name as buyer_name FROM orders o 
                          JOIN products p ON o.product_id = p.id 
                          JOIN users u ON o.buyer_id = u.id 
                          WHERE o.seller_id = ? ORDER BY o.created_at DESC LIMIT 5");
    $stmt->execute([$user_id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch seller's reviews
    $stmt = $pdo->prepare("SELECT r.*, u.name as buyer_name, p.name as product_name FROM reviews r 
                          JOIN users u ON r.buyer_id = u.id 
                          JOIN products p ON r.product_id = p.id 
                          WHERE r.seller_id = ? ORDER BY r.created_at DESC LIMIT 5");
    $stmt->execute([$user_id]);
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Fetch buyer's orders
    $stmt = $pdo->prepare("SELECT o.*, p.name as product_name, u.name as seller_name FROM orders o 
                          JOIN products p ON o.product_id = p.id 
                          JOIN users u ON o.seller_id = u.id 
                          WHERE o.buyer_id = ? ORDER BY o.created_at DESC LIMIT 5");
    $stmt->execute([$user_id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch buyer's messages
    $stmt = $pdo->prepare("SELECT m.*, u.name as sender_name FROM messages m 
                          JOIN users u ON m.sender_id = u.id 
                          WHERE m.receiver_id = ? ORDER BY m.created_at DESC LIMIT 5");
    $stmt->execute([$user_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/navbar.php'; ?>
    
    <script>
        // Update message count in navbar
        document.addEventListener('DOMContentLoaded', function() {
            const messageLink = document.querySelector('a[href="messages.php"]');
            if (messageLink && <?php echo $unread_count; ?> > 0) {
                const badge = document.createElement('span');
                badge.className = 'position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger';
                badge.innerHTML = '<?php echo $unread_count; ?><span class="visually-hidden">unread messages</span>';
                messageLink.style.position = 'relative';
                messageLink.appendChild(badge);
            }
        });
    </script>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'includes/sidebar.php'; ?>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Dashboard</h1>
                </div>

                <?php if ($user_type == 'seller'): ?>
                    <!-- Seller Dashboard -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="card text-white bg-primary mb-3">
                                <div class="card-header">Total Products</div>
                                <div class="card-body">
                                    <h5 class="card-title">
                                        <?php 
                                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE seller_id = ?");
                                        $stmt->execute([$user_id]);
                                        echo $stmt->fetchColumn();
                                        ?>
                                    </h5>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card text-white bg-success mb-3">
                                <div class="card-header">Total Sales</div>
                                <div class="card-body">
                                    <h5 class="card-title">
                                        <?php 
                                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE seller_id = ? AND status = 'delivered'");
                                        $stmt->execute([$user_id]);
                                        echo $stmt->fetchColumn();
                                        ?>
                                    </h5>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card text-white bg-info mb-3">
                                <div class="card-header">Pending Orders</div>
                                <div class="card-body">
                                    <h5 class="card-title">
                                        <?php 
                                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE seller_id = ? AND status IN ('pending', 'paid')");
                                        $stmt->execute([$user_id]);
                                        echo $stmt->fetchColumn();
                                        ?>
                                    </h5>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5>Recent Products</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (!empty($products)): ?>
                                        <div class="table-responsive">
                                            <table class="table">
                                                <thead>
                                                    <tr>
                                                        <th>Product</th>
                                                        <th>Price</th>
                                                        <th>Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($products as $product): ?>
                                                        <tr>
                                                            <td><?php echo htmlspecialchars($product['name']); ?></td>
                                                            <td>₦<?php echo number_format($product['price'], 2); ?></td>
                                                            <td>
                                                                <span class="badge bg-<?php echo $product['status'] == 'active' ? 'success' : ($product['status'] == 'sold' ? 'secondary' : 'warning'); ?>">
                                                                    <?php echo ucfirst($product['status']); ?>
                                                                </span>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php else: ?>
                                        <p>No products listed yet.</p>
                                    <?php endif; ?>
                                    <a href="sell.php" class="btn btn-primary">Add New Product</a>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5>Recent Orders</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (!empty($orders)): ?>
                                        <div class="table-responsive">
                                            <table class="table">
                                                <thead>
                                                    <tr>
                                                        <th>Product</th>
                                                        <th>Buyer</th>
                                                        <th>Amount</th>
                                                        <th>Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($orders as $order): ?>
                                                        <tr>
                                                            <td><?php echo htmlspecialchars($order['product_name']); ?></td>
                                                            <td><?php echo htmlspecialchars($order['buyer_name']); ?></td>
                                                            <td>₦<?php echo number_format($order['total_amount'], 2); ?></td>
                                                            <td>
                                                                <span class="badge bg-<?php 
                                                                echo $order['status'] == 'pending' ? 'warning' : 
                                                                     ($order['status'] == 'paid' ? 'info' : 
                                                                     ($order['status'] == 'shipped' ? 'primary' : 
                                                                     ($order['status'] == 'delivered' ? 'success' : 'danger'))); ?>">
                                                                    <?php echo ucfirst($order['status']); ?>
                                                                </span>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php else: ?>
                                        <p>No orders yet.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Buyer Dashboard -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="card text-white bg-primary mb-3">
                                <div class="card-header">Total Orders</div>
                                <div class="card-body">
                                    <h5 class="card-title">
                                        <?php 
                                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE buyer_id = ?");
                                        $stmt->execute([$user_id]);
                                        echo $stmt->fetchColumn();
                                        ?>
                                    </h5>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card text-white bg-success mb-3">
                                <div class="card-header">Delivered Orders</div>
                                <div class="card-body">
                                    <h5 class="card-title">
                                        <?php 
                                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE buyer_id = ? AND status = 'delivered'");
                                        $stmt->execute([$user_id]);
                                        echo $stmt->fetchColumn();
                                        ?>
                                    </h5>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card text-white bg-warning mb-3">
                                <div class="card-header">Pending Orders</div>
                                <div class="card-body">
                                    <h5 class="card-title">
                                        <?php 
                                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE buyer_id = ? AND status IN ('pending', 'paid', 'shipped')");
                                        $stmt->execute([$user_id]);
                                        echo $stmt->fetchColumn();
                                        ?>
                                    </h5>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5>Recent Orders</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (!empty($orders)): ?>
                                        <div class="table-responsive">
                                            <table class="table">
                                                <thead>
                                                    <tr>
                                                        <th>Product</th>
                                                        <th>Seller</th>
                                                        <th>Amount</th>
                                                        <th>Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($orders as $order): ?>
                                                        <tr>
                                                            <td><?php echo htmlspecialchars($order['product_name']); ?></td>
                                                            <td><?php echo htmlspecialchars($order['seller_name']); ?></td>
                                                            <td>₦<?php echo number_format($order['total_amount'], 2); ?></td>
                                                            <td>
                                                                <span class="badge bg-<?php 
                                                                echo $order['status'] == 'pending' ? 'warning' : 
                                                                     ($order['status'] == 'paid' ? 'info' : 
                                                                     ($order['status'] == 'shipped' ? 'primary' : 
                                                                     ($order['status'] == 'delivered' ? 'success' : 'danger'))); ?>">
                                                                    <?php echo ucfirst($order['status']); ?>
                                                                </span>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php else: ?>
                                        <p>No orders yet.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5>Recent Messages</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (!empty($messages)): ?>
                                        <div class="table-responsive">
                                            <table class="table">
                                                <thead>
                                                    <tr>
                                                        <th>From</th>
                                                        <th>Message</th>
                                                        <th>Date</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($messages as $message): ?>
                                                        <tr>
                                                            <td><?php echo htmlspecialchars($message['sender_name']); ?></td>
                                                            <td><?php echo htmlspecialchars(substr($message['message'], 0, 30)) . '...'; ?></td>
                                                            <td><?php echo date('M j, Y', strtotime($message['created_at'])); ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php else: ?>
                                        <p>No messages yet.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Display alerts if set -->
    <?php if (isset($_SESSION['message'])): ?>
        <script>
            Swal.fire({
                icon: '<?php echo $_SESSION['message_type']; ?>',
                title: '<?php echo $_SESSION['message']; ?>',
                showConfirmButton: false,
                timer: 3000
            });
        </script>
        <?php 
        unset($_SESSION['message']);
        unset($_SESSION['message_type']);
        ?>
    <?php endif; ?>
</body>
</html>