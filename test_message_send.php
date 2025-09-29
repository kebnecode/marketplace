<?php
// Test script to send a message directly
session_start();
include 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "Please log in to test messaging functionality.";
    exit();
}

$user_id = $_SESSION['user_id'];

// Get another user to send message to
$stmt = $pdo->prepare("SELECT id FROM users WHERE id != ? LIMIT 1");
$stmt->execute([$user_id]);
$recipient = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$recipient) {
    echo "No other users found to send message to.";
    exit();
}

$receiver_id = $recipient['id'];
$subject = "Test Message";
$message = "This is a test message sent at " . date('Y-m-d H:i:s');

try {
    // Test the fixed INSERT statement
    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, subject, message) VALUES (?, ?, ?, ?)");
    $result = $stmt->execute([$user_id, $receiver_id, $subject, $message]);
    
    if ($result) {
        echo "SUCCESS: Message sent successfully without order_id!";
        echo "<br><br>Message details:";
        echo "<br>Sender ID: " . $user_id;
        echo "<br>Receiver ID: " . $receiver_id;
        echo "<br>Subject: " . $subject;
        echo "<br>Message: " . $message;
    } else {
        echo "ERROR: Failed to send message.";
    }
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}

echo "<br><br><a href='messages.php'>Go to Messages</a>";
?>