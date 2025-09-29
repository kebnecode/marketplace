<?php
session_start();
include 'config/database.php';

// Check if user is logged in and is a seller
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'seller') {
    header('Location: login.php');
    exit();
}

$seller_id = $_SESSION['user_id'];

// Fetch analytics data
// Total products
$stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE seller_id = ?");
$stmt->execute([$seller_id]);
$total_products = $stmt->fetchColumn();

// Total sales
$stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE seller_id = ? AND status = 'delivered'");
$stmt->execute([$seller_id]);
$total_sales = $stmt->fetchColumn();

// Total revenue
$stmt = $pdo->prepare("SELECT SUM(total_amount) FROM orders WHERE seller_id = ? AND status = 'delivered'");
$stmt->execute([$seller_id]);
$total_revenue = $stmt->fetchColumn() ?: 0;

// Pending orders
$stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE seller_id = ? AND status IN ('pending', 'paid')");
$stmt->execute([$seller_id]);
$pending_orders = $stmt->fetchColumn();

// Recent sales (last 30 days)
$stmt = $pdo->prepare("SELECT DATE(created_at) as sale_date, SUM(total_amount) as daily_revenue 
                      FROM orders 
                      WHERE seller_id = ? AND status = 'delivered' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                      GROUP BY DATE(created_at)
                      ORDER BY sale_date");
$stmt->execute([$seller_id]);
$daily_sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Top selling products
$stmt = $pdo->prepare("SELECT p.name, COUNT(o.id) as sales_count, SUM(o.total_amount) as product_revenue
                      FROM orders o
                      JOIN products p ON o.product_id = p.id
                      WHERE o.seller_id = ? AND o.status = 'delivered'
                      GROUP BY p.id, p.name
                      ORDER BY sales_count DESC
                      LIMIT 5");
$stmt->execute([$seller_id]);
$top_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics Dashboard - Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                    <h1 class="h2">Analytics Dashboard</h1>
                </div>

                <!-- Summary Cards -->
                <div class="row">
                    <div class="col-md-3 mb-4">
                        <div class="card text-white bg-primary h-100">
                            <div class="card-body">
                                <h5 class="card-title">Total Products</h5>
                                <h2><?php echo $total_products; ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card text-white bg-success h-100">
                            <div class="card-body">
                                <h5 class="card-title">Total Sales</h5>
                                <h2><?php echo $total_sales; ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card text-white bg-info h-100">
                            <div class="card-body">
                                <h5 class="card-title">Total Revenue</h5>
                                <h2>₦<?php echo number_format($total_revenue, 2); ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card text-white bg-warning h-100">
                            <div class="card-body">
                                <h5 class="card-title">Pending Orders</h5>
                                <h2><?php echo $pending_orders; ?></h2>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts -->
                <div class="row">
                    <div class="col-md-8 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5>Revenue (Last 30 Days)</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="revenueChart" height="100"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5>Top Selling Products</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($top_products)): ?>
                                    <p>No sales data available.</p>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table">
                                            <thead>
                                                <tr>
                                                    <th>Product</th>
                                                    <th>Sales</th>
                                                    <th>Revenue</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($top_products as $product): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($product['name']); ?></td>
                                                        <td><?php echo $product['sales_count']; ?></td>
                                                        <td>₦<?php echo number_format($product['product_revenue'], 2); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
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
    
    <script>
        // Revenue chart
        const ctx = document.getElementById('revenueChart').getContext('2d');
        const revenueData = {
            labels: [
                <?php 
                $dates = [];
                $revenues = [];
                foreach ($daily_sales as $sale) {
                    $dates[] = '"' . date('M j', strtotime($sale['sale_date'])) . '"';
                    $revenues[] = $sale['daily_revenue'];
                }
                echo implode(',', $dates);
                ?>
            ],
            datasets: [{
                label: 'Revenue (₦)',
                data: [<?php echo implode(',', $revenues); ?>],
                borderColor: 'rgb(54, 162, 235)',
                backgroundColor: 'rgba(54, 162, 235, 0.2)',
                tension: 0.1
            }]
        };

        const revenueChart = new Chart(ctx, {
            type: 'line',
            data: revenueData,
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '₦' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>