<?php
session_start();
include 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// In a real application, you would have a wishlist table
// For now, we'll simulate an empty wishlist
$wishlist_items = [];

// If you want to implement a real wishlist feature, you would need to:
// 1. Create a wishlist table in the database
// 2. Add functionality to add/remove items from wishlist
// 3. Fetch actual wishlist items here
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wishlist - Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/navbar.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'includes/sidebar.php'; ?>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Wishlist</h1>
                </div>

                <div class="alert alert-info">
                    <h4>Wishlist Feature Coming Soon</h4>
                    <p>The wishlist feature is not yet implemented in this version of the marketplace. This is where you'll be able to save products you're interested in for later.</p>
                    <p>For now, you can browse products and add them directly to your cart when you're ready to purchase.</p>
                    <a href="index.php" class="btn btn-primary">Continue Shopping</a>
                </div>

                <?php if (!empty($wishlist_items)): ?>
                    <!-- This section would display actual wishlist items when implemented -->
                    <div class="row">
                        <?php foreach ($wishlist_items as $item): ?>
                            <div class="col-md-4 mb-4">
                                <div class="card">
                                    <div class="card-body">
                                        <h5 class="card-title">Product Name</h5>
                                        <p class="card-text">Product description would go here...</p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="price">₦0.00</span>
                                            <div>
                                                <button class="btn btn-sm btn-outline-secondary">
                                                    <i class="fas fa-shopping-cart"></i> Add to Cart
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>