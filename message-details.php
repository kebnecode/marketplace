<?php
session_start();
include 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$message_id = $_GET['id'] ?? null;

if (!$message_id || !is_numeric($message_id)) {
    header('Location: messages.php');
    exit();
}

// Fetch the message with details
$stmt = $pdo->prepare("SELECT m.*, u.name as sender_name, u2.name as receiver_name FROM messages m 
                      JOIN users u ON m.sender_id = u.id 
                      JOIN users u2 ON m.receiver_id = u2.id 
                      WHERE m.id = ? AND (m.sender_id = ? OR m.receiver_id = ?)");
$stmt->execute([$message_id, $user_id, $user_id]);
$message = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$message) {
    header('Location: messages.php');
    exit();
}

// Mark message as read if current user is the receiver
if ($message['receiver_id'] == $user_id && !$message['is_read']) {
    $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ?");
    $stmt->execute([$message_id]);
    $message['is_read'] = 1;
}

// Handle reply to message
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reply_message'])) {
    $reply_content = trim($_POST['reply_content'] ?? '');
    
    if (!empty($reply_content)) {
        // Determine who should receive the reply (the original sender)
        $receiver_id = $message['sender_id'];
        
        // Create subject for reply
        $subject = $message['subject'];
        if (strpos($subject, 'Re:') !== 0) {
            $subject = 'Re: ' . $subject;
        }
        
        try {
            // Handle NULL order_id properly to avoid foreign key constraint violation
            if ($message['order_id'] && is_numeric($message['order_id'])) {
                $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, subject, message, order_id) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$user_id, $receiver_id, $subject, $reply_content, $message['order_id']]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, subject, message) VALUES (?, ?, ?, ?)");
                $stmt->execute([$user_id, $receiver_id, $subject, $reply_content]);
            }
            
            $_SESSION['message'] = "Reply sent successfully!";
            $_SESSION['message_type'] = "success";
            header("Location: message-details.php?id=" . $message_id);
            exit();
        } catch (Exception $e) {
            error_log("Message reply error: " . $e->getMessage());
            $error = "Error sending reply. Please try again.";
        }
    } else {
        $error = "Reply message cannot be empty.";
    }
}

// Fetch message thread (all related messages with same subject)
$stmt = $pdo->prepare("SELECT m.*, u.name as sender_name FROM messages m 
                      JOIN users u ON m.sender_id = u.id 
                      WHERE m.subject = ? AND (m.sender_id = ? OR m.receiver_id = ?)
                      ORDER BY m.created_at ASC");
$stmt->execute([$message['subject'], $user_id, $user_id]);
$message_thread = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Message Details - Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/navbar.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <a href="messages.php" class="btn btn-secondary mb-3">
                    <i class="fas fa-arrow-left"></i> Back to Messages
                </a>
                <h2>Message Details</h2>
                <p class="lead">Subject: <?php echo htmlspecialchars($message['subject']); ?></p>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <!-- Facebook-like Message Thread -->
                <div class="message-thread">
                    <div class="message-thread-header">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($message['sender_name']); ?>&background=random" 
                             alt="<?php echo htmlspecialchars($message['sender_name']); ?>" 
                             class="avatar">
                        <div>
                            <h5 class="mb-0"><?php echo htmlspecialchars($message['sender_name']); ?></h5>
                            <small class="text-muted">Online</small>
                        </div>
                        <div class="ms-auto">
                            <span class="badge bg-<?php echo $message['is_read'] ? 'success' : 'warning'; ?> me-2">
                                <?php echo $message['is_read'] ? 'Read' : 'Unread'; ?>
                            </span>
                            <?php if ($message['order_id']): ?>
                                <a href="order-details.php?id=<?php echo $message['order_id']; ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-shopping-cart"></i> View Order
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="message-thread-messages">
                        <?php foreach ($message_thread as $thread_message): ?>
                            <div class="message-bubble <?php echo $thread_message['sender_id'] == $user_id ? 'sent' : 'received'; ?>">
                                <div><?php echo nl2br(htmlspecialchars($thread_message['message'])); ?></div>
                                <div class="message-time"><?php echo date('g:i A', strtotime($thread_message['created_at'])); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="message-input-container">
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="input-group">
                                <input type="text" class="form-control" id="reply_content" name="reply_content" placeholder="Type a message..." required>
                                <button type="submit" name="reply_message" class="btn btn-primary">
                                    <i class="fas fa-paper-plane"></i>
                                </button>
                            </div>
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