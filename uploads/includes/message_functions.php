<?php
/**
 * Message Functions for Marketplace
 * Provides helper functions for sending messages between users
 */

/**
 * Send a message from one user to another
 * 
 * @param PDO $pdo Database connection
 * @param int $sender_id ID of the user sending the message
 * @param int $receiver_id ID of the user receiving the message
 * @param string $subject Subject of the message
 * @param string $message Content of the message
 * @param int|null $order_id Optional order ID related to the message
 * @return bool True if message was sent successfully, false otherwise
 */
function sendMessage($pdo, $sender_id, $receiver_id, $subject, $message, $order_id = null) {
    try {
        // Handle NULL order_id properly to avoid foreign key constraint violation
        if ($order_id && is_numeric($order_id)) {
            $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, subject, message, order_id) VALUES (?, ?, ?, ?, ?)");
            $result = $stmt->execute([$sender_id, $receiver_id, $subject, $message, $order_id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, subject, message) VALUES (?, ?, ?, ?)");
            $result = $stmt->execute([$sender_id, $receiver_id, $subject, $message]);
        }
        return $result;
    } catch (Exception $e) {
        error_log("Error sending message: " . $e->getMessage());
        return false;
    }
}

/**
 * Get message count for a user
 * 
 * @param PDO $pdo Database connection
 * @param int $user_id ID of the user
 * @param bool $unread_only Whether to count only unread messages
 * @return int Number of messages
 */
function getMessageCount($pdo, $user_id, $unread_only = false) {
    try {
        if ($unread_only) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
            $stmt->execute([$user_id]);
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ?");
            $stmt->execute([$user_id]);
        }
        return $stmt->fetchColumn();
    } catch (Exception $e) {
        error_log("Error getting message count: " . $e->getMessage());
        return 0;
    }
}

/**
 * Get unread message count for a user
 * 
 * @param PDO $pdo Database connection
 * @param int $user_id ID of the user
 * @return int Number of unread messages
 */
function getUnreadMessageCount($pdo, $user_id) {
    return getMessageCount($pdo, $user_id, true);
}