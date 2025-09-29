<?php
// This file contains the Facebook-like message sidebar component
// It should be included in messaging pages

// Group messages by conversation (sender-receiver pairs)
$conversations = [];

// Create a lookup for user names
$user_names = [];
foreach ($messages as $message) {
    $other_user_id = ($message['sender_id'] == $user_id) ? $message['receiver_id'] : $message['sender_id'];
    if (!isset($user_names[$other_user_id])) {
        $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
        $stmt->execute([$other_user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        $user_names[$other_user_id] = $user ? $user['name'] : 'Unknown User';
    }
}

// Group messages into conversations
foreach ($messages as $message) {
    $other_user_id = ($message['sender_id'] == $user_id) ? $message['receiver_id'] : $message['sender_id'];
    $conversation_key = min($user_id, $other_user_id) . '_' . max($user_id, $other_user_id);
    
    if (!isset($conversations[$conversation_key])) {
        $conversations[$conversation_key] = [
            'id' => $conversation_key,
            'user_id' => $other_user_id,
            'name' => $user_names[$other_user_id],
            'last_message' => $message['message'],
            'last_message_time' => $message['created_at'],
            'unread_count' => 0,
            'is_online' => false // In a real app, this would come from user status
        ];
    } else {
        // Update with newer message
        if (strtotime($message['created_at']) > strtotime($conversations[$conversation_key]['last_message_time'])) {
            $conversations[$conversation_key]['last_message'] = $message['message'];
            $conversations[$conversation_key]['last_message_time'] = $message['created_at'];
        }
    }
    
    // Count unread messages
    if ($message['receiver_id'] == $user_id && !$message['is_read']) {
        $conversations[$conversation_key]['unread_count']++;
    }
}

// Sort conversations by last message time (newest first)
uasort($conversations, function($a, $b) {
    return strtotime($b['last_message_time']) - strtotime($a['last_message_time']);
});
?>

<!-- Facebook-like Message Sidebar -->
<div class="message-sidebar">
    <div class="message-header">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Messages</h5>
            <div class="message-actions">
                <button class="btn btn-sm btn-outline-light rounded-circle me-1" data-bs-toggle="modal" data-bs-target="#newMessageModal">
                    <i class="fas fa-edit"></i>
                </button>
                <button class="btn btn-sm btn-outline-light rounded-circle">
                    <i class="fas fa-cog"></i>
                </button>
            </div>
        </div>
        
        <div class="search-container mb-3">
            <div class="input-group">
                <span class="input-group-text bg-light border-0">
                    <i class="fas fa-search"></i>
                </span>
                <input type="text" class="form-control border-0 bg-light" placeholder="Search messages...">
            </div>
        </div>
    </div>
    
    <div class="message-list">
        <?php foreach ($conversations as $conversation): ?>
        <div class="message-item <?php echo (isset($active_conversation_id) && $conversation['id'] == $active_conversation_id) ? 'active' : ''; ?>" 
             data-conversation-id="<?php echo $conversation['id']; ?>"
             onclick="loadConversation(<?php echo $conversation['user_id']; ?>)">
            <div class="message-avatar">
                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($conversation['name']); ?>&background=random" 
                     alt="<?php echo htmlspecialchars($conversation['name']); ?>" 
                     class="rounded-circle">
                <?php if ($conversation['is_online']): ?>
                    <span class="online-indicator"></span>
                <?php endif; ?>
            </div>
            <div class="message-content flex-grow-1">
                <div class="d-flex justify-content-between">
                    <h6 class="mb-0"><?php echo htmlspecialchars($conversation['name']); ?></h6>
                    <small class="text-muted"><?php echo date('M j', strtotime($conversation['last_message_time'])); ?></small>
                </div>
                <div class="d-flex justify-content-between">
                    <p class="mb-0 text-truncate" style="max-width: 70%;">
                        <?php echo htmlspecialchars(substr($conversation['last_message'], 0, 30)) . (strlen($conversation['last_message']) > 30 ? '...' : ''); ?>
                    </p>
                    <?php if ($conversation['unread_count'] > 0): ?>
                        <span class="badge bg-primary rounded-pill"><?php echo $conversation['unread_count']; ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
function loadConversation(userId) {
    // In a real implementation, this would load the conversation via AJAX
    // For now, we'll redirect to the message details page
    window.location.href = 'message-details.php?user=' + userId;
}
</script>