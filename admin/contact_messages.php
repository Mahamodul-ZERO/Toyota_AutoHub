
<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

admin_only();

// Update message status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    $message_id = (int)($_POST['message_id'] ?? 0);
    $status = $_POST['status'] ?? '';

    $allowed_statuses = ['New', 'Read', 'Replied'];

    if ($message_id > 0 && in_array($status, $allowed_statuses, true)) {

        $update = $pdo->prepare("
            UPDATE contact_messages
            SET status=?
            WHERE id=?
        ");

        $update->execute([$status, $message_id]);

        flash('Message status updated successfully.');

    } else {
        flash('Invalid message status.', 'error');
    }

    redirect('contact_messages.php');
}

// Get all contact messages
$messages = $pdo->query("
    SELECT *
    FROM contact_messages
    ORDER BY created_at DESC
")->fetchAll();

$total_messages = count($messages);

$new_count = 0;

foreach ($messages as $message) {
    if ($message['status'] === 'New') {
        $new_count++;
    }
}

$page_title = 'Contact Messages';

require __DIR__.'/../includes/admin_header.php';
?>

<style>
.contact-stats {
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(180px,1fr));
    gap:18px;
    margin-bottom:25px;
}

.contact-stat {
    background:white;
    padding:20px;
    border-radius:12px;
    border:1px solid #e5e5e5;
}

.contact-stat h2 {
    margin:8px 0 0;
}

.message-card {
    background:white;
    padding:22px;
    border-radius:12px;
    border:1px solid #e5e5e5;
    margin-bottom:18px;
}

.message-card h3 {
    margin-top:0;
}

.message-meta {
    color:#666;
    font-size:14px;
    line-height:1.8;
}

.message-content {
    background:#f7f7f7;
    padding:15px;
    border-radius:8px;
    margin:15px 0;
    white-space:pre-wrap;
    overflow-wrap:anywhere;
}

.status-form {
    display:flex;
    gap:10px;
    flex-wrap:wrap;
    align-items:center;
}

.status-form select {
    padding:10px;
    border:1px solid #ddd;
    border-radius:6px;
}

.empty-messages {
    background:white;
    padding:35px;
    border-radius:12px;
    text-align:center;
}
</style>

<div class="contact-stats">

    <div class="contact-stat">
        <h3>Total Messages</h3>
        <h2><?= $total_messages ?></h2>
    </div>

    <div class="contact-stat">
        <h3>New Messages</h3>
        <h2><?= $new_count ?></h2>
    </div>

</div>

<h2>Customer Messages</h2>

<?php if ($messages): ?>

    <?php foreach ($messages as $message): ?>

        <div class="message-card">

            <h3>
                <?= e($message['subject']) ?>
            </h3>

            <div class="message-meta">
                <strong>Name:</strong>
                <?= e($message['name']) ?>
                <br>

                <strong>Email:</strong>
                <?= e($message['email']) ?>
                <br>

                <strong>Phone:</strong>
                <?= e($message['phone'] ?: 'Not provided') ?>
                <br>

                <strong>Date:</strong>
                <?= e($message['created_at']) ?>
                <br>

                <strong>Status:</strong>
                <?= e($message['status']) ?>
            </div>

            <div class="message-content"><?= e($message['message']) ?></div>

            <form method="POST" class="status-form">

                <?= csrf_token() ?>

                <input type="hidden"
                       name="message_id"
                       value="<?= (int)$message['id'] ?>">

                <select name="status" required>

                    <option value="New"
                        <?= $message['status'] === 'New' ? 'selected' : '' ?>>
                        New
                    </option>

                    <option value="Read"
                        <?= $message['status'] === 'Read' ? 'selected' : '' ?>>
                        Read
                    </option>

                    <option value="Replied"
                        <?= $message['status'] === 'Replied' ? 'selected' : '' ?>>
                        Replied
                    </option>

                </select>

                <button type="submit" class="btn">
                    Update Status
                </button>

            </form>

        </div>

    <?php endforeach; ?>

<?php else: ?>

    <div class="empty-messages">
        <h3>No Messages Yet</h3>
        <p>Customer messages will appear here.</p>
    </div>

<?php endif; ?>

<?php require __DIR__.'/../includes/admin_footer.php'; ?>
