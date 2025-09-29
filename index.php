<?php
session_start();
include 'config/database.php';

// Check if user is logged in
$logged_in = isset($_SESSION['user_id']);
$user_type = $logged_in ? $_SESSION['user_type'] : null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marketplace - Buy and Sell in Nigeria</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-store"></i> Marketplace
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="categories.php">Categories</a>
                    </li>
                    <?php if ($logged_in && $user_type == 'seller'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="sell.php">Sell Item</a>
                    </li>
                    <?php endif; ?>
                </ul>
                
                <ul class="navbar-nav">
                    <?php if ($logged_in): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['name']); ?>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="dashboard.php">Dashboard</a></li>
                                <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="register.php">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-section bg-light py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="display-4 fw-bold">Buy and Sell Anything</h1>
                    <p class="lead">Nigeria's trusted marketplace for individuals and SMEs to buy and sell goods and services.</p>
                    <div class="mt-4">
                        <?php if (!$logged_in): ?>
                            <a href="register.php" class="btn btn-primary btn-lg me-2">Get Started</a>
                        <?php else: ?>
                            <a href="sell.php" class="btn btn-primary btn-lg me-2">Sell Now</a>
                        <?php endif; ?>
                        <a href="categories.php" class="btn btn-outline-primary btn-lg">Browse Items</a>
                    </div>
                </div>
                <div class="col-md-6">
                    <img src="assets/images/hero-image.jpg" alt="Marketplace" class="img-fluid rounded">
                </div>
            </div>
        </div>
    </div>

    <!-- Categories Section -->
    <div class="container py-5">
        <h2 class="text-center mb-4">Popular Categories</h2>
        <div class="row">
            <?php
            // Fetch categories
            $stmt = $pdo->query("SELECT * FROM categories LIMIT 6");
            while ($category = $stmt->fetch(PDO::FETCH_ASSOC)):
            ?>
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <i class="fas fa-<?php echo strtolower(str_replace(' ', '-', $category['name'])); ?> fa-3x text-primary mb-3"></i>
                        <h5 class="card-title"><?php echo htmlspecialchars($category['name']); ?></h5>
                        <a href="category.php?id=<?php echo $category['id']; ?>" class="btn btn-outline-primary">View Items</a>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>

    <!-- Features Section -->
    <div class="bg-light py-5">
        <div class="container">
            <h2 class="text-center mb-4">Why Choose Our Marketplace</h2>
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-shield-alt fa-2x text-primary mb-3"></i>
                            <h5 class="card-title">Secure Payments</h5>
                            <p class="card-text">Safe transactions with Escrow, Paystack, and Flutterwave integration.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-truck fa-2x text-primary mb-3"></i>
                            <h5 class="card-title">Delivery Options</h5>
                            <p class="card-text">Multiple delivery methods to get your items to buyers quickly.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-star fa-2x text-primary mb-3"></i>
                            <h5 class="card-title">Verified Sellers</h5>
                            <p class="card-text">Trustworthy sellers with reviews and ratings system.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-light py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5>Marketplace</h5>
                    <p>Nigeria's trusted platform for individuals and SMEs to buy and sell goods and services.</p>
                </div>
                <div class="col-md-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="text-light">Home</a></li>
                        <li><a href="categories.php" class="text-light">Categories</a></li>
                        <li><a href="about.php" class="text-light">About Us</a></li>
                        <li><a href="contact.php" class="text-light">Contact</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5>Contact Info</h5>
                    <p><i class="fas fa-envelope"></i> info@marketplace.com</p>
                    <p><i class="fas fa-phone"></i> +234 123 456 7890</p>
                </div>
            </div>
            <hr>
            <div class="text-center">
                <p>&copy; 2025 Marketplace. All rights reserved.</p>
            </div>
        </div>
    </footer>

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