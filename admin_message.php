<?php
require 'includes/db.php';

// Handle delete requests
if (isset($_GET['delete_message']) && isset($_GET['message_id'])) {
    $message_id = (int)$_GET['message_id'];
    try {
        $stmt = $conn->prepare("DELETE FROM messages WHERE id = :id");
        $stmt->execute(['id' => $message_id]);
        $messageSuccess = "Message deleted successfully!";
    } catch (PDOException $e) {
        $messageError = "Failed to delete message: " . $e->getMessage();
    }
}

// Fetch messages
try {
    $messagesStmt = $conn->prepare("SELECT * FROM messages ORDER BY created_at DESC");
    $messagesStmt->execute();
    $messages = $messagesStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $messages = [];
}
?>

<h2>Messages</h2>
<?php if (isset($messageSuccess)): ?>
    <div class='alert alert-success'><?php echo htmlspecialchars($messageSuccess); ?></div>
<?php endif; ?>
<?php if (isset($messageError)): ?>
    <div class='alert alert-danger'><?php echo htmlspecialchars($messageError); ?></div>
<?php endif; ?>
<?php if (empty($messages)): ?>
    <p>No messages found.</p>
<?php else: ?>
    <div class='row'>
        <?php foreach ($messages as $message): ?>
            <div class='col-md-4 mb-3'>
                <div class='card'>
                    <div class='card-header'>Message ID: <?php echo htmlspecialchars($message['id']); ?> - <?php echo htmlspecialchars($message['created_at']); ?></div>
                    <div class='card-body'>
                        <p class='card-text'><strong>Name:</strong> <?php echo htmlspecialchars($message['name']); ?></p>
                        <p class='card-text'><strong>Email:</strong> <?php echo htmlspecialchars($message['email']); ?></p>
                        <p class='card-text'><strong>Phone:</strong> <?php echo htmlspecialchars($message['phone']); ?></p>
                        <p class='card-text'><strong>Subject:</strong> <?php echo htmlspecialchars($message['subject']); ?></p>
                        <p class='card-text'><strong>Message:</strong> <?php echo htmlspecialchars($message['message']); ?></p>
                        <a href='admin_panel.php?page=message&delete_message=1&message_id=<?php echo htmlspecialchars($message['id']); ?>' class='btn btn-delete' onclick='return confirm("Are you sure you want to delete this message?");'>Delete</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>