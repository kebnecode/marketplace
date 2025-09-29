<?php
session_start();
include 'config/database.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - Marketplace</title>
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
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">About Us</li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <h1 class="text-center mb-5">About Marketplace</h1>
            </div>
        </div>

        <div class="row mb-5">
            <div class="col-md-6">
                <h2>Our Mission</h2>
                <p>Marketplace is Nigeria's trusted platform designed specifically for individuals and small to medium enterprises (SMEs) to buy and sell goods and services. Our mission is to empower Nigerian entrepreneurs by providing them with a reliable, secure, and easy-to-use online marketplace.</p>
                
                <h2>Our Vision</h2>
                <p>We envision a Nigeria where every individual and business, regardless of size, has equal access to economic opportunities through digital commerce. We aim to become the leading marketplace platform that connects buyers and sellers across all states of Nigeria.</p>
            </div>
            <div class="col-md-6">
                <img src="assets/images/about-image.jpg" alt="About Marketplace" class="img-fluid rounded">
            </div>
        </div>

        <div class="row mb-5">
            <div class="col-12">
                <h2 class="text-center mb-4">Why Choose Marketplace?</h2>
                <div class="row">
                    <div class="col-md-4 mb-4">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fas fa-shield-alt fa-3x text-primary mb-3"></i>
                                <h5 class="card-title">Secure Transactions</h5>
                                <p class="card-text">Our platform ensures safe transactions with multiple payment options including Escrow, Paystack, and Flutterwave.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fas fa-users fa-3x text-primary mb-3"></i>
                                <h5 class="card-title">Community Focused</h5>
                                <p class="card-text">Built specifically for Nigerian individuals and SMEs with local payment methods and delivery options.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fas fa-chart-line fa-3x text-primary mb-3"></i>
                                <h5 class="card-title">Business Growth</h5>
                                <p class="card-text">Help sellers grow their businesses with analytics, premium listings, and promotional tools.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-5">
            <div class="col-12">
                <h2 class="text-center mb-4">Our Features</h2>
                <div class="row">
                    <div class="col-md-6">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item"><i class="fas fa-check-circle text-success me-2"></i> Easy product listing for sellers</li>
                            <li class="list-group-item"><i class="fas fa-check-circle text-success me-2"></i> Secure payment processing</li>
                            <li class="list-group-item"><i class="fas fa-check-circle text-success me-2"></i> Buyer-seller messaging system</li>
                            <li class="list-group-item"><i class="fas fa-check-circle text-success me-2"></i> Review and rating system</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item"><i class="fas fa-check-circle text-success me-2"></i> Multiple delivery options</li>
                            <li class="list-group-item"><i class="fas fa-check-circle text-success me-2"></i> Analytics dashboard for sellers</li>
                            <li class="list-group-item"><i class="fas fa-check-circle text-success me-2"></i> Subscription plans for premium features</li>
                            <li class="list-group-item"><i class="fas fa-check-circle text-success me-2"></i> Admin fraud detection system</li>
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
</body>
</html>