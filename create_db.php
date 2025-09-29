<?php
// Simple script to create database and tables

// Database configuration
$host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'marketplace';

try {
    // Connect to MySQL
    $pdo = new PDO("mysql:host=$host", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name`");
    echo "Database 'marketplace' created successfully.\n";

    // Select database
    $pdo->exec("USE `$db_name`");

    // Read and execute schema
    $sql = file_get_contents('config/schema.sql');
    $pdo->exec($sql);
    echo "Tables created successfully.\n";

    // Insert admin user
    $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT IGNORE INTO users (name, email, password, user_type, is_verified) VALUES (?, ?, ?, 'admin', 1)");
    $stmt->execute(['Admin User', 'admin@marketplace.com', $admin_password]);
    echo "Admin user created (email: admin@marketplace.com, password: admin123)\n";

    // Insert delivery options
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM delivery_options");
    $stmt->execute();
    $count = $stmt->fetchColumn();

    if ($count == 0) {
        $delivery_options = [
            ['name' => 'Standard Delivery', 'description' => 'Delivery within 3-5 business days', 'cost' => 500, 'estimated_days' => 5],
            ['name' => 'Express Delivery', 'description' => 'Delivery within 1-2 business days', 'cost' => 1000, 'estimated_days' => 2],
            ['name' => 'Same Day Delivery', 'description' => 'Delivery within the same day', 'cost' => 1500, 'estimated_days' => 1]
        ];

        foreach ($delivery_options as $option) {
            $stmt = $pdo->prepare("INSERT INTO delivery_options (name, description, cost, estimated_days, is_active) VALUES (?, ?, ?, ?, 1)");
            $stmt->execute([$option['name'], $option['description'], $option['cost'], $option['estimated_days']]);
        }
        echo "Delivery options added.\n";
    }

    echo "\nDatabase initialization completed successfully!\n";
    echo "You can now access your marketplace at: http://localhost/marketplace/\n";
    echo "Admin panel: http://localhost/marketplace/admin/dashboard.php\n";
    echo "Login with admin@marketplace.com / admin123\n";

} catch(PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>