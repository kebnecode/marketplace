<?php
session_start();
include 'config/database.php';

$product_id = $_GET['id'] ?? null;

if (!$product_id || !is_numeric($product_id)) {
    header('Location: categories.php');
    exit();
}

// Fetch the product with seller info
$stmt = $pdo->prepare("SELECT p.*, u.name as seller_name, u.id as seller_id, c.name as category_name FROM products p 
                      JOIN users u ON p.seller_id = u.id 
                      JOIN categories c ON p.category_id = c.id 
                      WHERE p.id = ? AND p.status = 'active'");
$stmt->execute([$product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    header('Location: categories.php');
    exit();
}

// Fetch product images
$stmt = $pdo->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC");
$stmt->execute([$product_id]);
$product_images = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch seller's other products
$stmt = $pdo->prepare("SELECT * FROM products WHERE seller_id = ? AND id != ? AND status = 'active' LIMIT 4");
$stmt->execute([$product['seller_id'], $product_id]);
$other_products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch product reviews
$stmt = $pdo->prepare("SELECT r.*, u.name as buyer_name FROM reviews r 
                      JOIN users u ON r.buyer_id = u.id 
                      WHERE r.product_id = ? ORDER BY r.created_at DESC");
$stmt->execute([$product_id]);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate average rating
$avg_rating = 0;
if (!empty($reviews)) {
    $total_rating = array_sum(array_column($reviews, 'rating'));
    $avg_rating = round($total_rating / count($reviews), 1);
}

$logged_in = isset($_SESSION['user_id']);
$user_type = $logged_in ? $_SESSION['user_type'] : null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> - Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/navbar.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <!-- Product Images -->
            <div class="col-md-6">
                <div id="productCarousel" class="carousel slide" data-bs-ride="carousel">
                    <?php if (!empty($product_images)): ?>
                        <div class="carousel-inner">
                            <?php foreach ($product_images as $index => $image): ?>
                                <div class="carousel-item <?php echo $index == 0 ? 'active' : ''; ?>">
                                    <img src="<?php echo htmlspecialchars($image['image_path']); ?>" class="d-block w-100" alt="<?php echo htmlspecialchars($product['name']); ?>" style="height: 500px; object-fit: cover;">
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if (count($product_images) > 1): ?>
                            <button class="carousel-control-prev" type="button" data-bs-target="#productCarousel" data-bs-slide="prev">
                                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                <span class="visually-hidden">Previous</span>
                            </button>
                            <button class="carousel-control-next" type="button" data-bs-target="#productCarousel" data-bs-slide="next">
                                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                <span class="visually-hidden">Next</span>
                            </button>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="bg-light border" style="height: 500px;"></div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Product Details -->
            <div class="col-md-6">
                <h1><?php echo htmlspecialchars($product['name']); ?></h1>
                
                <div class="mb-3">
                    <span class="badge bg-primary"><?php echo htmlspecialchars($product['category_name']); ?></span>
                </div>
                
                <div class="mb-3">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="fas fa-star <?php echo $i <= $avg_rating ? 'text-warning' : 'text-muted'; ?>"></i>
                    <?php endfor; ?>
                    <span class="ms-2"><?php echo $avg_rating; ?> (<?php echo count($reviews); ?> reviews)</span>
                </div>
                
                <h3 class="text-primary">₦<?php echo number_format($product['price'], 2); ?></h3>
                
                <p class="mt-4"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                
                <div class="mt-4">
                    <p><strong>Seller:</strong> <?php echo htmlspecialchars($product['seller_name']); ?></p>
                    <p><strong>Quantity Available:</strong> <?php echo $product['quantity']; ?></p>
                </div>
                
                <?php if ($logged_in && $user_type == 'buyer'): ?>
                    <div class="mt-4">
                        <a href="checkout.php?product=<?php echo $product['id']; ?>" class="btn btn-primary btn-lg">
                            <i class="fas fa-shopping-cart"></i> Buy Now
                        </a>
                        <button class="btn btn-outline-primary btn-lg ms-2" onclick="contactSeller(<?php echo $product['seller_id']; ?>, '<?php echo urlencode('Question about ' . $product['name']); ?>')">
                            <i class="fas fa-envelope"></i> Contact Seller
                        </button>
                    </div>
                <?php elseif (!$logged_in): ?>
                    <div class="mt-4">
                        <a href="login.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-sign-in-alt"></i> Login to Buy
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Reviews Section -->
        <div class="row mt-5">
            <div class="col-12">
                <h3>Customer Reviews</h3>
                
                <?php if (!empty($reviews)): ?>
                    <?php foreach ($reviews as $review): ?>
                        <div class="card mb-3">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <h5 class="card-title"><?php echo htmlspecialchars($review['buyer_name']); ?></h5>
                                    <div>
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <p class="card-text"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                                <p class="card-text"><small class="text-muted"><?php echo date('M j, Y', strtotime($review['created_at'])); ?></small></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No reviews yet. Be the first to review this product!</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Other Products from Seller -->
        <?php if (!empty($other_products)): ?>
            <div class="row mt-5">
                <div class="col-12">
                    <h3>Other Products from this Seller</h3>
                    <div class="row">
                        <?php foreach ($other_products as $other_product): ?>
                            <div class="col-md-3 mb-4">
                                <div class="card h-100">
                                    <?php
                                    // Get primary image
                                    $stmt = $pdo->prepare("SELECT image_path FROM product_images WHERE product_id = ? AND is_primary = 1");
                                    $stmt->execute([$other_product['id']]);
                                    $image = $stmt->fetch(PDO::FETCH_ASSOC);
                                    ?>
                                    <?php if ($image): ?>
                                        <img src="<?php echo htmlspecialchars($image['image_path']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($other_product['name']); ?>" style="height: 150px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="bg-light border" style="height: 150px;"></div>
                                    <?php endif; ?>
                                    <div class="card-body d-flex flex-column">
                                        <h6 class="card-title"><?php echo htmlspecialchars($other_product['name']); ?></h6>
                                        <div class="mt-auto">
                                            <p class="card-text">
                                                <strong>₦<?php echo number_format($other_product['price'], 2); ?></strong>
                                            </p>
                                            <a href="product.php?id=<?php echo $other_product['id']; ?>" class="btn btn-sm btn-primary">View</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function contactSeller(sellerId, productName) {
            window.location.href = 'messages.php?to=' + sellerId + '&subject=' + encodeURIComponent('Question about ' + productName);
        }
    </script>
</body>
</html>