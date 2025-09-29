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

// Fetch the order with product and seller info
$stmt = $pdo->prepare("SELECT o.*, p.name as product_name, u.name as seller_name FROM orders o 
                      JOIN products p ON o.product_id = p.id 
                      JOIN users u ON o.seller_id = u.id 
                      WHERE o.id = ? AND o.buyer_id = ? AND o.status = 'delivered'");
$stmt->execute([$order_id, $buyer_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header('Location: dashboard.php');
    exit();
}

// Check if review already exists
$stmt = $pdo->prepare("SELECT * FROM reviews WHERE buyer_id = ? AND order_id = ?");
$stmt->execute([$buyer_id, $order_id]);
$existing_review = $stmt->fetch(PDO::FETCH_ASSOC);

if ($existing_review) {
    header('Location: order-details.php?id=' . $order_id);
    exit();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $rating = $_POST['rating'] ?? null;
    $comment = trim($_POST['comment'] ?? '');

    // Validation
    if (empty($rating) || !is_numeric($rating) || $rating < 1 || $rating > 5) {
        $errors[] = "Please select a rating between 1 and 5 stars";
    }

    if (empty($comment)) {
        $errors[] = "Comment is required";
    }

    // Create review if no errors
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO reviews (buyer_id, seller_id, product_id, order_id, rating, comment) 
                                  VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $buyer_id, 
                $order['seller_id'], 
                $order['product_id'], 
                $order_id, 
                $rating, 
                $comment
            ]);

            $_SESSION['message'] = "Thank you for your review!";
            $_SESSION['message_type'] = "success";
            header("Location: order-details.php?id=$order_id");
            exit();
        } catch (Exception $e) {
            $errors[] = "Error submitting review. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leave a Review - Marketplace</title>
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
                    <div class="card-header">
                        <h3><i class="fas fa-star"></i> Leave a Review</h3>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?php echo htmlspecialchars($error); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <div class="mb-4">
                            <h5><?php echo htmlspecialchars($order['product_name']); ?></h5>
                            <p>Sold by: <?php echo htmlspecialchars($order['seller_name']); ?></p>
                        </div>

                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Rating</label>
                                <div>
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <span class="star-rating">
                                            <input type="radio" id="rating<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>" <?php echo (isset($_POST['rating']) && $_POST['rating'] == $i) ? 'checked' : ''; ?> required>
                                            <label for="rating<?php echo $i; ?>">
                                                <i class="fas fa-star"></i>
                                            </label>
                                        </span>
                                    <?php endfor; ?>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="comment" class="form-label">Your Review</label>
                                <textarea class="form-control" id="comment" name="comment" rows="5" placeholder="Share your experience with this product and seller..." required><?php echo isset($_POST['comment']) ? htmlspecialchars($_POST['comment']) : ''; ?></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary">Submit Review</button>
                            <a href="order-details.php?id=<?php echo $order_id; ?>" class="btn btn-secondary">Cancel</a>
                        </form>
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
    
    <style>
        .star-rating {
            display: inline-block;
            margin-right: 5px;
        }
        
        .star-rating input {
            display: none;
        }
        
        .star-rating label {
            color: #ddd;
            font-size: 2rem;
            cursor: pointer;
        }
        
        .star-rating input:checked ~ label,
        .star-rating label:hover,
        .star-rating label:hover ~ label {
            color: #ffc107;
        }
    </style>
</body>
</html>