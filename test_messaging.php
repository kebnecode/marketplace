<?php
// Test script for messaging functionality
session_start();
include 'config/database.php';
include 'includes/message_functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "Please log in to test messaging functionality.";
    exit();
}

$user_id = $_SESSION['user_id'];

echo "<h1>Messaging Functionality Test</h1>";

// Test sending a message
echo "<h2>Testing Message Sending</h2>";

// Get another user to send message to
$stmt = $pdo->prepare("SELECT id, name FROM users WHERE id != ? LIMIT 1");
$stmt->execute([$user_id]);
$recipient = $stmt->fetch(PDO::FETCH_ASSOC);

if ($recipient) {
    $test_result = sendMessage($pdo, $user_id, $recipient['id'], "Test Subject", "This is a test message from the test script.");
    echo $test_result ? "Message sent successfully to " . htmlspecialchars($recipient['name']) . "!" : "Failed to send message.";
} else {
    echo "No other users found to send message to.";
}

echo "<h2>Testing Message Count</h2>";
$total_messages = getMessageCount($pdo, $user_id);
$unread_messages = getUnreadMessageCount($pdo, $user_id);

echo "Total messages: " . $total_messages . "<br>";
echo "Unread messages: " . $unread_messages . "<br>";

echo "<h2>Your Messages</h2>";
$stmt = $pdo->prepare("SELECT m.*, u.name as sender_name FROM messages m 
                      JOIN users u ON m.sender_id = u.id 
                      WHERE m.receiver_id = ? ORDER BY m.created_at DESC LIMIT 5");
$stmt->execute([$user_id]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($messages)) {
    echo "No messages found.";
} else {
    foreach ($messages as $message) {
        echo "<div style='border: 1px solid #ccc; padding: 10px; margin: 10px;'>";
        echo "<strong>From:</strong> " . htmlspecialchars($message['sender_name']) . "<br>";
        echo "<strong>Subject:</strong> " . htmlspecialchars($message['subject']) . "<br>";
        echo "<strong>Message:</strong> " . htmlspecialchars($message['message']) . "<br>";
        echo "<strong>Date:</strong> " . $message['created_at'] . "<br>";
        echo "<strong>Status:</strong> " . ($message['is_read'] ? 'Read' : 'Unread') . "<br>";
        echo "</div>";
    }
}

echo "<br><a href='messages.php'>Go to Messages</a>";
?>