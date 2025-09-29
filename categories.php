<?php
session_start();
include 'config/database.php';

// Fetch all categories
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get category filter if set
$category_id = $_GET['category'] ?? null;

// Build query for products
$sql = "SELECT p.*, u.name as seller_name FROM products p 
        JOIN users u ON p.seller_id = u.id 
        WHERE p.status = 'active'";

$params = [];

if ($category_id) {
    $sql .= " AND p.category_id = ?";
    $params[] = $category_id;
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories - Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/navbar.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar with categories -->
            <nav class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
                <div class="position-sticky pt-3">
                    <h6 class="sidebar-heading px-3 mt-4 mb-1 text-muted">
                        <span>Categories</span>
                    </h6>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link <?php echo !$category_id ? 'active' : ''; ?>" href="categories.php">
                                <i class="fas fa-th"></i> All Categories
                            </a>
                        </li>
                        <?php foreach ($categories as $category): ?>
                            <li class="nav-item">
                                <a class="nav-link <?php echo ($category_id == $category['id']) ? 'active' : ''; ?>" 
                                   href="categories.php?category=<?php echo $category['id']; ?>">
                                    <i class="fas fa-<?php echo strtolower(str_replace(' ', '-', $category['name'])); ?>"></i> 
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">
                        <?php 
                        if ($category_id) {
                            foreach ($categories as $cat) {
                                if ($cat['id'] == $category_id) {
                                    echo htmlspecialchars($cat['name']);
                                    break;
                                }
                            }
                        } else {
                            echo "All Categories";
                        }
                        ?>
                    </h1>
                </div>

                <?php if (empty($products)): ?>
                    <div class="alert alert-info">
                        <p>No products found in this category.</p>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($products as $product): ?>
                            <div class="col-md-4 mb-4">
                                <div class="card h-100">
                                    <?php
                                    // Get primary image
                                    $stmt = $pdo->prepare("SELECT image_path FROM product_images WHERE product_id = ? AND is_primary = 1");
                                    $stmt->execute([$product['id']]);
                                    $image = $stmt->fetch(PDO::FETCH_ASSOC);
                                    ?>
                                    <?php if ($image): ?>
                                        <img src="<?php echo htmlspecialchars($image['image_path']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($product['name']); ?>" style="height: 200px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="bg-light border" style="height: 200px;"></div>
                                    <?php endif; ?>
                                    <div class="card-body d-flex flex-column">
                                        <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                        <p class="card-text flex-grow-1"><?php echo substr(htmlspecialchars($product['description']), 0, 100) . '...'; ?></p>
                                        <div class="mt-auto">
                                            <p class="card-text">
                                                <strong>₦<?php echo number_format($product['price'], 2); ?></strong>
                                            </p>
                                            <p class="card-text">
                                                <small class="text-muted">By <?php echo htmlspecialchars($product['seller_name']); ?></small>
                                            </p>
                                            <a href="product.php?id=<?php echo $product['id']; ?>" class="btn btn-primary">View Details</a>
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