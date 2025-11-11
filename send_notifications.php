<?php
// send_notifications.php
require_once __DIR__ . '/includes/functions.php';
require_login();

// Check permission
if (!can('send_notifications')) { 
    echo "Not allowed"; 
    exit; 
}

// Roles with full control
$full_control_roles = ['Admin', 'Manager', 'Supervisor'];

// Delete notification
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    if (in_array($_SESSION['user_role'], $full_control_roles)) {
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ?");
        $stmt->execute([$delete_id]);
    } else {
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ? AND sender_id = ?");
        $stmt->execute([$delete_id, $_SESSION['user_id']]);
    }
    header('Location: send_notifications.php?deleted=1');
    exit;
}

// Edit notification
$edit_note = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['title'], $_POST['message'])) {
        $title = trim($_POST['title']);
        $message = trim($_POST['message']);
        if (in_array($_SESSION['user_role'], $full_control_roles)) {
            $stmt = $pdo->prepare("UPDATE notifications SET title = ?, message = ? WHERE id = ?");
            $stmt->execute([$title, $message, $edit_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE notifications SET title = ?, message = ? WHERE id = ? AND sender_id = ?");
            $stmt->execute([$title, $message, $edit_id, $_SESSION['user_id']]);
        }
        header('Location: send_notifications.php?edited=1');
        exit;
    }
    if (in_array($_SESSION['user_role'], $full_control_roles)) {
        $stmt = $pdo->prepare("SELECT * FROM notifications WHERE id = ?");
        $stmt->execute([$edit_id]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM notifications WHERE id = ? AND sender_id = ?");
        $stmt->execute([$edit_id, $_SESSION['user_id']]);
    }
    $edit_note = $stmt->fetch();
}

// Fetch all users to send notifications
$users = $pdo->query("SELECT id, name, role FROM users ORDER BY name")->fetchAll();

// Handle sending notification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_GET['edit'])) {
    $title = trim($_POST['title'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $recipient = (int)($_POST['recipient'] ?? 0);
    if ($title && $message && $recipient) {
        $stmt = $pdo->prepare("INSERT INTO notifications (sender_id, recipient_id, title, message) VALUES (?,?,?,?)");
        $stmt->execute([$_SESSION['user_id'], $recipient, $title, $message]);
        $sent = true;
    }
}

// Fetch notifications with optional search
$search = trim($_GET['q'] ?? '');
if ($search) {
    $stmt = $pdo->prepare("SELECT n.*, s.name AS sender_name, u.name AS recipient_name
                           FROM notifications n
                           JOIN users s ON n.sender_id = s.id
                           JOIN users u ON n.recipient_id = u.id
                           WHERE n.title LIKE ? OR n.message LIKE ?
                           ORDER BY n.created_at DESC LIMIT 50");
    $stmt->execute(["%$search%", "%$search%"]);
} else {
    $stmt = $pdo->query("SELECT n.*, s.name AS sender_name, u.name AS recipient_name
                         FROM notifications n
                         JOIN users s ON n.sender_id = s.id
                         JOIN users u ON n.recipient_id = u.id
                         ORDER BY n.created_at DESC LIMIT 50");
}
$notes = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<?php
// Full-page view for a notification
if (isset($_GET['view'])):
    $view_id = (int)$_GET['view'];
    $stmt = $pdo->prepare("SELECT n.*, s.name AS sender_name, u.name AS recipient_name
                           FROM notifications n
                           JOIN users s ON n.sender_id = s.id
                           JOIN users u ON n.recipient_id = u.id
                           WHERE n.id = ?");
    $stmt->execute([$view_id]);
    $view_note = $stmt->fetch();
    if ($view_note):
?>
<div class="card full-view">
    <h2><?= htmlspecialchars($view_note['title']) ?></h2>
    <p><strong>From:</strong> <?= htmlspecialchars($view_note['sender_name']) ?></p>
    <p><strong>Sent at:</strong> <?= htmlspecialchars($view_note['created_at']) ?></p>
    <p><?= nl2br(htmlspecialchars($view_note['message'])) ?></p>
    <a href="send_notifications.php" class="btn">Back</a>
</div>
<?php
    endif;
else:
?>

<h2>Send Notification</h2>

<?php 
if (!empty($sent)) echo "<div class='card small success'>✅ Notification sent.</div>";
if (!empty($_GET['deleted'])) echo "<div class='card small success'>🗑️ Notification deleted successfully.</div>";
if (!empty($_GET['edited'])) echo "<div class='card small success'>✏️ Notification updated successfully.</div>";
?>

<div class="card">
    <form method="post">
        <label>Recipient
            <select name="recipient" required>
                <?php foreach($users as $u): ?>
                    <option value="<?= $u['id']; ?>"><?= htmlspecialchars($u['name'].' ('.$u['role'].')'); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Title<input type="text" name="title" required></label>
        <label>Message<textarea name="message" required></textarea></label>
        <button class="btn" type="submit">Send</button>
    </form>
</div>

<?php if (!empty($edit_note)): ?>
<div class="card">
    <h3>Edit Notification</h3>
    <form method="post">
        <label>Title
            <input type="text" name="title" value="<?= htmlspecialchars($edit_note['title']) ?>" required>
        </label>
        <label>Message
            <textarea name="message" required><?= htmlspecialchars($edit_note['message']) ?></textarea>
        </label>
        <button class="btn" type="submit">Update</button>
        <a href="send_notifications.php" class="btn">Cancel</a>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <form method="get">
        <label>Search Notifications
            <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search by title or message">
        </label>
        <button class="btn" type="submit">Search</button>
    </form>
</div>

<div class="card">
    <h3>All Sent Notifications</h3>
    <?php
    if (!$notes) {
        echo "<p>No sent notifications.</p>";
    } else {
        echo "<ul class='notifications-list'>";
        foreach ($notes as $no) {
            echo "<li>
                    <strong>" . htmlspecialchars($no['title']) . "</strong> → " . htmlspecialchars($no['recipient_name']) . "
                    <span class='small'>" . htmlspecialchars($no['created_at']) . "</span><br>
                    <a href='?view=" . $no['id'] . "' class='btn-small view-btn'>View</a> ";
            // Admin, Manager, Supervisor or sender can edit/delete
            if (in_array($_SESSION['user_role'], $full_control_roles) || $_SESSION['user_id'] === $no['sender_id']) {
                echo "<a href='?edit=" . $no['id'] . "' class='btn-small edit-btn'>Edit</a> ";
                echo "<a href='?delete=" . $no['id'] . "' class='btn-small delete-btn' onclick='return confirm(\"Delete this notification?\");'>Delete</a>";
            }
            echo "</li>";
        }
        echo "</ul>";
    }
    ?>
</div>

<?php endif; // end view check ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
