<?php
session_start();
include 'config/database.php';
include 'includes/message_functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

// Check if we're sending a message to a specific user
$to_user_id = $_GET['to'] ?? null;
$subject = $_GET['subject'] ?? '';

// Handle sending a new message
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_message'])) {
    $receiver_id = $_POST['receiver_id'] ?? null;
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $order_id = $_POST['order_id'] ?? null;

    // Validation
    if (!$receiver_id || !is_numeric($receiver_id)) {
        $error = "Invalid receiver";
    } elseif (empty($subject)) {
        $error = "Subject is required";
    } elseif (empty($message)) {
        $error = "Message is required";
    } else {
        // Check if receiver exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
        $stmt->execute([$receiver_id]);
        $receiver = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$receiver) {
            $error = "Invalid receiver";
        } else {
            try {
                // Handle NULL order_id properly to avoid foreign key constraint violation
                if ($order_id && is_numeric($order_id)) {
                    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, subject, message, order_id) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$user_id, $receiver_id, $subject, $message, $order_id]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, subject, message) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$user_id, $receiver_id, $subject, $message]);
                }

                $success = "Message sent successfully!";
            } catch (Exception $e) {
                error_log("Message sending error: " . $e->getMessage());
                $error = "Error sending message. Please try again.";
            }
        }
    }
}

// Fetch user's messages
$stmt = $pdo->prepare("SELECT m.*, u.name as sender_name FROM messages m 
                      JOIN users u ON m.sender_id = u.id 
                      WHERE m.receiver_id = ? ORDER BY m.created_at DESC");
$stmt->execute([$user_id]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mark messages as read
foreach ($messages as $message) {
    if (!$message['is_read']) {
        $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ?");
        $stmt->execute([$message['id']]);
    }
}

// Get unread message count (should be 0 after marking as read)
$unread_count = getUnreadMessageCount($pdo, $user_id);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/navbar.php'; ?>
    
    <script>
        // Update message count in navbar
        document.addEventListener('DOMContentLoaded', function() {
            const messageLink = document.querySelector('a[href="messages.php"]');
            if (messageLink && <?php echo $unread_count; ?> > 0) {
                const badge = document.createElement('span');
                badge.className = 'position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger';
                badge.innerHTML = '<?php echo $unread_count; ?><span class="visually-hidden">unread messages</span>';
                messageLink.style.position = 'relative';
                messageLink.appendChild(badge);
            }
        });
    </script>

    <div class="container-fluid">
        <div class="row">
            <!-- Main Sidebar -->
            <?php include 'includes/sidebar.php'; ?>

            <!-- Message Sidebar -->
            <div class="col-md-4 col-lg-3 px-0 border-end">
                <?php include 'includes/message_sidebar.php'; ?>
            </div>

            <!-- Main Content -->
            <main class="col-md-8 col-lg-9 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Messages</h1>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newMessageModal">
                        <i class="fas fa-plus"></i> New Message
                    </button>
                </div>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <?php if (empty($messages)): ?>
                    <div class="alert alert-info">
                        <p>You don't have any messages yet.</p>
                    </div>
                <?php else: ?>
                    <div class="message-thread">
                        <div class="message-thread-header">
                            <h5>Select a conversation to view messages</h5>
                        </div>
                        <div class="message-thread-messages">
                            <div class="text-center mt-5">
                                <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                                <p class="text-muted">Select a conversation from the sidebar to start messaging</p>
                            </div>
                        </div>
                        <div class="message-input-container">
                            <div class="input-group">
                                <input type="text" class="form-control" placeholder="Type a message..." disabled>
                                <button class="btn btn-primary" type="button" disabled>
                                    <i class="fas fa-paper-plane"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <!-- New Message Modal -->
    <div class="modal fade" id="newMessageModal" tabindex="-1" aria-labelledby="newMessageModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="newMessageModalLabel">New Message</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="receiver_id" class="form-label">To</label>
                            <select class="form-control" id="receiver_id" name="receiver_id" required>
                                <option value="">Select recipient</option>
                                <?php
                                // Fetch all users except current user
                                $stmt = $pdo->prepare("SELECT id, name, user_type FROM users WHERE id != ? ORDER BY name");
                                $stmt->execute([$user_id]);
                                $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                
                                foreach ($users as $user):
                                ?>
                                    <option value="<?php echo $user['id']; ?>" <?php echo ($to_user_id == $user['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($user['name']); ?> 
                                        (<?php echo ucfirst($user['user_type']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="subject" class="form-label">Subject</label>
                            <input type="text" class="form-control" id="subject" name="subject" value="<?php echo htmlspecialchars($subject); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="message" class="form-label">Message</label>
                            <textarea class="form-control" id="message" name="message" rows="5" required></textarea>
                        </div>
                        
                        <input type="hidden" name="order_id" id="order_id" value="">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="send_message" class="btn btn-primary">Send Message</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <?php if ($to_user_id): ?>
    <script>
        // Auto open modal when sending to specific user
        document.addEventListener('DOMContentLoaded', function() {
            var newMessageModal = new bootstrap.Modal(document.getElementById('newMessageModal'));
            newMessageModal.show();
        });
    </script>
    <?php endif; ?>
</body>
</html>