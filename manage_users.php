<?php
// manage_users.php
require_once __DIR__ . '/includes/functions.php';
require_login();
if (!can('manage_users')) { echo "Access denied"; exit; }
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_role'])) {
    $uid = (int)($_POST['user_id'] ?? 0);
    $role = $_POST['role'] ?? 'worker';
    $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
    $stmt->execute([$role,$uid]);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    $uid = (int)($_POST['user_id'] ?? 0);
    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$uid]);
}
$users = $pdo->query("SELECT id,name,email,role,created_at FROM users ORDER BY created_at DESC")->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<h2>Manage Users</h2>
<div class="card">
  <table class="table"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Joined</th><th>Actions</th></tr></thead>
  <tbody>
    <?php foreach($users as $u): ?>
      <tr>
        <td><?php echo htmlspecialchars($u['name']); ?></td>
        <td><?php echo htmlspecialchars($u['email']); ?></td>
        <td><?php echo htmlspecialchars($u['role']); ?></td>
        <td><?php echo htmlspecialchars($u['created_at']); ?></td>
        <td>
          <form method="post" style="display:inline">
            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
            <select name="role">
              <option value="admin" <?php echo $u['role']=='admin'?'selected':''; ?>>Admin</option>
              <option value="manager" <?php echo $u['role']=='manager'?'selected':''; ?>>Project Manager</option>
              <option value="supervisor" <?php echo $u['role']=='supervisor'?'selected':''; ?>>Site Supervisor</option>
              <option value="worker" <?php echo $u['role']=='worker'?'selected':''; ?>>Field Worker</option>
            </select>
            <button type="submit" name="change_role" class="btn">Change</button>
          </form>
          <form method="post" style="display:inline" onsubmit="return confirm('Delete user?');">
            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
            <button type="submit" name="delete_user" class="btn" style="background:#c0392b">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody></table>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
