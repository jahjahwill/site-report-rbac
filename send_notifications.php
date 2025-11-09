<?php
// send_notifications.php
require_once __DIR__ . '/includes/functions.php';
require_login();

// Check permission
if (!can('send_notifications')) { 
    echo "Not allowed"; 
    exit; 
}

// Delete notification logic (role-based)
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];

    // Admins can delete all notifications; others can delete their own
    if ($_SESSION['user_role'] === 'Admin') {
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ?");
        $stmt->execute([$delete_id]);
    } else {
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ? AND sender_id = ?");
        $stmt->execute([$delete_id, $_SESSION['user_id']]);
    }

    header('Location: send_notifications.php?deleted=1');
    exit;
}

// Fetch all users to send notifications
$users = $pdo->query("SELECT id, name, role FROM users ORDER BY name")->fetchAll();

// Handle sending notifications
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $recipient = (int)($_POST['recipient'] ?? 0);

    if ($title && $message && $recipient) {
        $stmt = $pdo->prepare("INSERT INTO notifications (sender_id, recipient_id, title, message) VALUES (?,?,?,?)");
        $stmt->execute([$_SESSION['user_id'], $recipient, $title, $message]);
        $sent = true;
    }
}

include __DIR__ . '/includes/header.php';
?>

<h2>Send Notification</h2>

<?php 
if (!empty($sent)) echo "<div class='card small success'>✅ Notification sent.</div>";
if (!empty($_GET['deleted'])) echo "<div class='card small success'>🗑️ Notification deleted successfully.</div>"; 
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

<div class="card">
  <h3>My Sent Notifications</h3>
  <?php
  if ($_SESSION['user_role'] === 'Admin') {
      // Admin sees all
      $stmt = $pdo->query("SELECT n.*, s.name AS sender_name, u.name AS recipient_name 
                           FROM notifications n 
                           JOIN users s ON n.sender_id = s.id 
                           JOIN users u ON n.recipient_id = u.id 
                           ORDER BY n.created_at DESC LIMIT 50");
  } else {
      // Others see only their own
      $stmt = $pdo->prepare("SELECT n.*, u.name AS recipient_name 
                             FROM notifications n 
                             JOIN users u ON n.recipient_id = u.id 
                             WHERE n.sender_id = ? 
                             ORDER BY n.created_at DESC LIMIT 20");
      $stmt->execute([$_SESSION['user_id']]);
  }

  $notes = $stmt->fetchAll();
  if (!$notes) {
      echo "<p>No sent notifications.</p>";
  } else {
      echo "<ul class='notifications-list'>";
      foreach ($notes as $no) {
          echo "<li>
              <strong>" . htmlspecialchars($no['title']) . "</strong> → " . htmlspecialchars($no['recipient_name']) . "
              <span class='small'>" . htmlspecialchars($no['created_at']) . "</span><br>
              " . nl2br(htmlspecialchars($no['message'])) . "<br>";

          echo "<a href='send_notifications.php?delete=" . $no['id'] . "' 
                  class='btn-small delete-btn' 
                  onclick='return confirm(\"Delete this notification?\");'>Delete</a>";

          echo "</li>";
      }
      echo "</ul>";
  }
  ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
