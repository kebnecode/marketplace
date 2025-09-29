<?php
session_start();
include 'config/database.php';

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

// Handle form submission for settings update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_notifications'])) {
        // In a real application, you would update notification preferences here
        $_SESSION['message'] = "Notification settings updated!";
        $_SESSION['message_type'] = "success";
    } elseif (isset($_POST['update_privacy'])) {
        // In a real application, you would update privacy settings here
        $_SESSION['message'] = "Privacy settings updated!";
        $_SESSION['message_type'] = "success";
    } elseif (isset($_POST['deactivate_account'])) {
        // In a real application, you would handle account deactivation here
        $_SESSION['message'] = "Account deactivation requested. We'll process your request shortly.";
        $_SESSION['message_type'] = "info";
    }
    
    header('Location: settings.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Marketplace</title>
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
                    <h1 class="h2">Settings</h1>
                </div>

                <div class="row">
                    <div class="col-md-8">
                        <!-- Notification Settings -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5><i class="fas fa-bell"></i> Notification Settings</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="email_notifications" name="email_notifications" checked>
                                            <label class="form-check-label" for="email_notifications">
                                                Email Notifications
                                            </label>
                                        </div>
                                        <small class="form-text text-muted">Receive email notifications for important updates.</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="order_updates" name="order_updates" checked>
                                            <label class="form-check-label" for="order_updates">
                                                Order Updates
                                            </label>
                                        </div>
                                        <small class="form-text text-muted">Get notified about order status changes.</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="message_notifications" name="message_notifications" checked>
                                            <label class="form-check-label" for="message_notifications">
                                                Message Notifications
                                            </label>
                                        </div>
                                        <small class="form-text text-muted">Receive notifications when you receive new messages.</small>
                                    </div>
                                    
                                    <button type="submit" name="update_notifications" class="btn btn-primary">Update Notifications</button>
                                </form>
                            </div>
                        </div>
                        
                        <!-- Privacy Settings -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5><i class="fas fa-user-secret"></i> Privacy Settings</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="profile_visibility" name="profile_visibility" checked>
                                            <label class="form-check-label" for="profile_visibility">
                                                Public Profile
                                            </label>
                                        </div>
                                        <small class="form-text text-muted">Make your profile visible to other users.</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="show_email" name="show_email">
                                            <label class="form-check-label" for="show_email">
                                                Show Email Address
                                            </label>
                                        </div>
                                        <small class="form-text text-muted">Display your email address on your profile.</small>
                                    </div>
                                    
                                    <button type="submit" name="update_privacy" class="btn btn-primary">Update Privacy Settings</button>
                                </form>
                            </div>
                        </div>
                        
                        <!-- Account Deactivation -->
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-user-slash"></i> Account Management</h5>
                            </div>
                            <div class="card-body">
                                <p>Deactivating your account will temporarily hide your profile and listings. You can reactivate at any time by logging in.</p>
                                <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deactivateModal">
                                    Deactivate Account
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h5>Account Information</h5>
                            </div>
                            <div class="card-body">
                                <p><strong>Account Type:</strong> <?php echo ucfirst($user['user_type']); ?></p>
                                <p><strong>Member Since:</strong> <?php echo date('M j, Y', strtotime($user['created_at'])); ?></p>
                                <p><strong>Last Login:</strong> <?php echo date('M j, Y g:i A', strtotime($user['updated_at'])); ?></p>
                                
                                <div class="mt-3">
                                    <a href="profile.php" class="btn btn-outline-primary w-100 mb-2">
                                        <i class="fas fa-user"></i> Edit Profile
                                    </a>
                                    <a href="change-password.php" class="btn btn-outline-primary w-100">
                                        <i class="fas fa-key"></i> Change Password
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Deactivate Account Modal -->
    <div class="modal fade" id="deactivateModal" tabindex="-1" aria-labelledby="deactivateModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deactivateModalLabel">Deactivate Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to deactivate your account?</p>
                    <p>This will:</p>
                    <ul>
                        <li>Hide your profile from other users</li>
                        <li>Remove your products from listings</li>
                        <li>Cancel any pending orders</li>
                        <li>Preserve your account data for future reactivation</li>
                    </ul>
                    <p>You can reactivate your account at any time by logging in.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" class="d-inline">
                        <button type="submit" name="deactivate_account" class="btn btn-danger">Deactivate Account</button>
                    </form>
                </div>
            </div>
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