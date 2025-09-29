<?php
session_start();
include 'config/database.php';

// Check if user is logged in and is a seller
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'seller') {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$errors = [];
$success = false;

// Fetch categories for the dropdown
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $category_id = $_POST['category_id'];
    $description = trim($_POST['description']);
    $price = $_POST['price'];
    $quantity = $_POST['quantity'] ?? 1;

    // Validation
    if (empty($name)) {
        $errors[] = "Product name is required";
    }

    if (empty($category_id)) {
        $errors[] = "Category is required";
    }

    if (empty($description)) {
        $errors[] = "Description is required";
    }

    if (empty($price) || !is_numeric($price) || $price <= 0) {
        $errors[] = "Valid price is required";
    }

    if (empty($quantity) || !is_numeric($quantity) || $quantity <= 0) {
        $errors[] = "Valid quantity is required";
    }

    // Handle file uploads
    $image_paths = [];
    if (empty($errors)) {
        if (!empty($_FILES['images']['name'][0])) {
            $upload_dir = 'uploads/products/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $total_images = count($_FILES['images']['name']);
            $max_images = 5; // Limit to 5 images

            for ($i = 0; $i < $total_images && $i < $max_images; $i++) {
                if ($_FILES['images']['error'][$i] == 0) {
                    $file_name = time() . '_' . uniqid() . '_' . basename($_FILES['images']['name'][$i]);
                    $target_file = $upload_dir . $file_name;
                    
                    // Check if image file is actual image
                    $check = getimagesize($_FILES['images']['tmp_name'][$i]);
                    if ($check !== false) {
                        if (move_uploaded_file($_FILES['images']['tmp_name'][$i], $target_file)) {
                            $image_paths[] = $target_file;
                        } else {
                            $errors[] = "Sorry, there was an error uploading image " . ($i + 1);
                        }
                    } else {
                        $errors[] = "File " . ($i + 1) . " is not an image";
                    }
                }
            }

            if (empty($image_paths)) {
                $errors[] = "At least one valid image is required";
            }
        } else {
            $errors[] = "At least one image is required";
        }
    }

    // Insert product if no errors
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Insert product
            $stmt = $pdo->prepare("INSERT INTO products (seller_id, category_id, name, description, price, quantity) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $category_id, $name, $description, $price, $quantity]);
            $product_id = $pdo->lastInsertId();

            // Insert images
            foreach ($image_paths as $index => $image_path) {
                $is_primary = ($index == 0) ? 1 : 0;
                $stmt = $pdo->prepare("INSERT INTO product_images (product_id, image_path, is_primary) VALUES (?, ?, ?)");
                $stmt->execute([$product_id, $image_path, $is_primary]);
            }

            $pdo->commit();

            $_SESSION['message'] = "Product listed successfully!";
            $_SESSION['message_type'] = "success";
            header('Location: my-products.php');
            exit();
        } catch (Exception $e) {
            $pdo->rollback();
            $errors[] = "Error listing product. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sell Item - Marketplace</title>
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
                    <h1 class="h2">List New Product</h1>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label for="name" class="form-label">Product Name</label>
                                <input type="text" class="form-control" id="name" name="name" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="category_id" class="form-label">Category</label>
                                <select class="form-control" id="category_id" name="category_id" required>
                                    <option value="">Select a category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>" <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="5" required><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="price" class="form-label">Price (₦)</label>
                                        <input type="number" class="form-control" id="price" name="price" step="0.01" min="0" value="<?php echo isset($_POST['price']) ? htmlspecialchars($_POST['price']) : ''; ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="quantity" class="form-label">Quantity</label>
                                        <input type="number" class="form-control" id="quantity" name="quantity" min="1" value="<?php echo isset($_POST['quantity']) ? htmlspecialchars($_POST['quantity']) : '1'; ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="images" class="form-label">Product Images (Max 5)</label>
                                <input type="file" class="form-control" id="images" name="images[]" multiple accept="image/*" required>
                                <div class="form-text">Select up to 5 images for your product. First image will be used as the primary image.</div>
                            </div>

                            <button type="submit" class="btn btn-primary">List Product</button>
                            <a href="my-products.php" class="btn btn-secondary">Cancel</a>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>