<?php
session_start();
include 'config/database.php';

// Check if user is logged in and is a seller
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'seller') {
    header('Location: login.php');
    exit();
}

$seller_id = $_SESSION['user_id'];

// Fetch current subscription
$stmt = $pdo->prepare("SELECT * FROM subscriptions WHERE seller_id = ? AND is_active = 1 ORDER BY end_date DESC LIMIT 1");
$stmt->execute([$seller_id]);
$current_subscription = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle subscription purchase
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['plan'])) {
    $plan_type = $_POST['plan'];
    
    // Validate plan type
    if (!in_array($plan_type, ['basic', 'premium', 'enterprise'])) {
        $error = "Invalid plan selected";
    } else {
        // Define plan prices (in Naira)
        $prices = [
            'basic' => 5000,
            'premium' => 10000,
            'enterprise' => 20000
        ];
        
        $amount = $prices[$plan_type];
        
        // In a real application, you would integrate with a payment gateway here
        // For this demo, we'll just create the subscription directly
        
        try {
            $pdo->beginTransaction();
            
            // Deactivate current subscription if exists
            if ($current_subscription) {
                $stmt = $pdo->prepare("UPDATE subscriptions SET is_active = 0 WHERE id = ?");
                $stmt->execute([$current_subscription['id']]);
            }
            
            // Create new subscription
            $start_date = date('Y-m-d');
            $end_date = date('Y-m-d', strtotime('+30 days'));
            
            $stmt = $pdo->prepare("INSERT INTO subscriptions (seller_id, plan_type, start_date, end_date, is_active) 
                                  VALUES (?, ?, ?, ?, 1)");
            $stmt->execute([$seller_id, $plan_type, $start_date, $end_date]);
            
            $pdo->commit();
            
            $_SESSION['message'] = "Subscription upgraded to " . ucfirst($plan_type) . " plan!";
            $_SESSION['message_type'] = "success";
            header('Location: subscription.php');
            exit();
        } catch (Exception $e) {
            $pdo->rollback();
            $error = "Error processing subscription. Please try again.";
        }
    }
}

// Plan features
$plans = [
    'basic' => [
        'name' => 'Basic',
        'price' => 5000,
        'features' => [
            'List up to 10 products',
            'Basic analytics',
            'Email support',
            'Standard visibility'
        ]
    ],
    'premium' => [
        'name' => 'Premium',
        'price' => 10000,
        'features' => [
            'List up to 50 products',
            'Advanced analytics',
            'Priority support',
            'Featured listings',
            'Promotional tools'
        ]
    ],
    'enterprise' => [
        'name' => 'Enterprise',
        'price' => 20000,
        'features' => [
            'Unlimited product listings',
            'Premium analytics dashboard',
            '24/7 dedicated support',
            'Top placement in search',
            'Advanced promotional tools',
            'Custom branding options'
        ]
    ]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Plans - Marketplace</title>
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
                    <h1 class="h2">Subscription Plans</h1>
                </div>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <?php if ($current_subscription): ?>
                    <div class="alert alert-info">
                        <h4>Current Subscription</h4>
                        <p>You are currently on the <strong><?php echo ucfirst($current_subscription['plan_type']); ?></strong> plan.</p>
                        <p>Start Date: <?php echo date('M j, Y', strtotime($current_subscription['start_date'])); ?></p>
                        <p>End Date: <?php echo date('M j, Y', strtotime($current_subscription['end_date'])); ?></p>
                        <p>Status: 
                            <?php if (strtotime($current_subscription['end_date']) > time()): ?>
                                <span class="badge bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Expired</span>
                            <?php endif; ?>
                        </p>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <?php foreach ($plans as $plan_key => $plan): ?>
                        <div class="col-md-4 mb-4">
                            <div class="card h-100 <?php echo ($current_subscription && $current_subscription['plan_type'] == $plan_key) ? 'border-primary border-2' : ''; ?>">
                                <div class="card-header text-center <?php echo ($plan_key == 'premium') ? 'bg-primary text-white' : 'bg-light'; ?>">
                                    <h3><?php echo $plan['name']; ?></h3>
                                    <h1>₦<?php echo number_format($plan['price'], 2); ?><small class="fs-6">/month</small></h1>
                                </div>
                                <div class="card-body">
                                    <ul class="list-unstyled">
                                        <?php foreach ($plan['features'] as $feature): ?>
                                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i> <?php echo $feature; ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                                <div class="card-footer text-center">
                                    <?php if ($current_subscription && $current_subscription['plan_type'] == $plan_key): ?>
                                        <button class="btn btn-success w-100" disabled>
                                            <i class="fas fa-check"></i> Current Plan
                                        </button>
                                    <?php else: ?>
                                        <form method="POST">
                                            <input type="hidden" name="plan" value="<?php echo $plan_key; ?>">
                                            <button type="submit" class="btn <?php echo ($plan_key == 'premium') ? 'btn-primary' : 'btn-outline-primary'; ?> w-100">
                                                <?php echo $current_subscription ? 'Upgrade to' : 'Choose'; ?> <?php echo $plan['name']; ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="row mt-5">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5>Plan Comparison</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Feature</th>
                                                <th>Basic</th>
                                                <th>Premium</th>
                                                <th>Enterprise</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>Product Listings</td>
                                                <td>10</td>
                                                <td>50</td>
                                                <td>Unlimited</td>
                                            </tr>
                                            <tr>
                                                <td>Analytics</td>
                                                <td>Basic</td>
                                                <td>Advanced</td>
                                                <td>Premium</td>
                                            </tr>
                                            <tr>
                                                <td>Support</td>
                                                <td>Email</td>
                                                <td>Priority</td>
                                                <td>24/7 Dedicated</td>
                                            </tr>
                                            <tr>
                                                <td>Visibility</td>
                                                <td>Standard</td>
                                                <td>Featured</td>
                                                <td>Top Placement</td>
                                            </tr>
                                            <tr>
                                                <td>Promotional Tools</td>
                                                <td>No</td>
                                                <td>Yes</td>
                                                <td>Advanced</td>
                                            </tr>
                                            <tr>
                                                <td>Custom Branding</td>
                                                <td>No</td>
                                                <td>No</td>
                                                <td>Yes</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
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