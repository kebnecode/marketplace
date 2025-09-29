<?php
session_start();
include 'config/database.php';

// Check if user is logged in and is a seller
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'seller') {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$product_id = $_GET['id'] ?? null;

if (!$product_id || !is_numeric($product_id)) {
    header('Location: my-products.php');
    exit();
}

// Fetch the product
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND seller_id = ?");
$stmt->execute([$product_id, $user_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    header('Location: my-products.php');
    exit();
}

// Fetch categories for the dropdown
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch product images
$stmt = $pdo->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC");
$stmt->execute([$product_id]);
$product_images = $stmt->fetchAll(PDO::FETCH_ASSOC);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $category_id = $_POST['category_id'];
    $description = trim($_POST['description']);
    $price = $_POST['price'];
    $quantity = $_POST['quantity'] ?? 1;
    $status = $_POST['status'];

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

    // Handle file uploads for new images
    $new_image_paths = [];
    if (empty($errors) && !empty($_FILES['new_images']['name'][0])) {
        $upload_dir = 'uploads/products/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $total_images = count($_FILES['new_images']['name']);
        $max_images = 5; // Limit to 5 images

        for ($i = 0; $i < $total_images && $i < $max_images; $i++) {
            if ($_FILES['new_images']['error'][$i] == 0) {
                $file_name = time() . '_' . uniqid() . '_' . basename($_FILES['new_images']['name'][$i]);
                $target_file = $upload_dir . $file_name;
                
                // Check if image file is actual image
                $check = getimagesize($_FILES['new_images']['tmp_name'][$i]);
                if ($check !== false) {
                    if (move_uploaded_file($_FILES['new_images']['tmp_name'][$i], $target_file)) {
                        $new_image_paths[] = $target_file;
                    } else {
                        $errors[] = "Sorry, there was an error uploading image " . ($i + 1);
                    }
                } else {
                    $errors[] = "File " . ($i + 1) . " is not an image";
                }
            }
        }
    }

    // Handle image deletions
    $delete_images = $_POST['delete_images'] ?? [];
    if (empty($errors) && !empty($delete_images)) {
        foreach ($delete_images as $image_id) {
            // Verify the image belongs to this product
            $stmt = $pdo->prepare("SELECT * FROM product_images WHERE id = ? AND product_id = ?");
            $stmt->execute([$image_id, $product_id]);
            $image = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($image) {
                // Delete the file
                if (file_exists($image['image_path'])) {
                    unlink($image['image_path']);
                }
                
                // Delete from database
                $stmt = $pdo->prepare("DELETE FROM product_images WHERE id = ?");
                $stmt->execute([$image_id]);
            }
        }
    }

    // Update product if no errors
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Update product
            $stmt = $pdo->prepare("UPDATE products SET category_id = ?, name = ?, description = ?, price = ?, quantity = ?, status = ? WHERE id = ? AND seller_id = ?");
            $stmt->execute([$category_id, $name, $description, $price, $quantity, $status, $product_id, $user_id]);

            // Insert new images
            foreach ($new_image_paths as $index => $image_path) {
                // Check if we already have a primary image
                $has_primary = false;
                foreach ($product_images as $img) {
                    if ($img['is_primary']) {
                        $has_primary = true;
                        break;
                    }
                }
                
                $is_primary = (!$has_primary && $index == 0) ? 1 : 0;
                $stmt = $pdo->prepare("INSERT INTO product_images (product_id, image_path, is_primary) VALUES (?, ?, ?)");
                $stmt->execute([$product_id, $image_path, $is_primary]);
            }

            $pdo->commit();

            $_SESSION['message'] = "Product updated successfully!";
            $_SESSION['message_type'] = "success";
            header('Location: my-products.php');
            exit();
        } catch (Exception $e) {
            $pdo->rollback();
            $errors[] = "Error updating product. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - Marketplace</title>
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
                    <h1 class="h2">Edit Product</h1>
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
                                <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($product['name']); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="category_id" class="form-label">Category</label>
                                <select class="form-control" id="category_id" name="category_id" required>
                                    <option value="">Select a category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>" <?php echo ($product['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="5" required><?php echo htmlspecialchars($product['description']); ?></textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="price" class="form-label">Price (₦)</label>
                                        <input type="number" class="form-control" id="price" name="price" step="0.01" min="0" value="<?php echo htmlspecialchars($product['price']); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="quantity" class="form-label">Quantity</label>
                                        <input type="number" class="form-control" id="quantity" name="quantity" min="1" value="<?php echo htmlspecialchars($product['quantity']); ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-control" id="status" name="status" required>
                                    <option value="active" <?php echo ($product['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo ($product['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                    <option value="sold" <?php echo ($product['status'] == 'sold') ? 'selected' : ''; ?>>Sold</option>
                                </select>
                            </div>

                            <?php if (!empty($product_images)): ?>
                                <div class="mb-3">
                                    <label class="form-label">Current Images</label>
                                    <div class="row">
                                        <?php foreach ($product_images as $image): ?>
                                            <div class="col-md-3 mb-3">
                                                <div class="card">
                                                    <img src="<?php echo htmlspecialchars($image['image_path']); ?>" class="card-img-top" alt="Product Image" style="height: 150px; object-fit: cover;">
                                                    <div class="card-body">
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="checkbox" name="delete_images[]" value="<?php echo $image['id']; ?>" id="delete_<?php echo $image['id']; ?>">
                                                            <label class="form-check-label" for="delete_<?php echo $image['id']; ?>">
                                                                Delete
                                                            </label>
                                                        </div>
                                                        <?php if ($image['is_primary']): ?>
                                                            <span class="badge bg-primary">Primary</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="mb-3">
                                <label for="new_images" class="form-label">Add More Images (Max 5)</label>
                                <input type="file" class="form-control" id="new_images" name="new_images[]" multiple accept="image/*">
                                <div class="form-text">Select up to 5 additional images for your product.</div>
                            </div>

                            <button type="submit" class="btn btn-primary">Update Product</button>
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