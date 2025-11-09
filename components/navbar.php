<?php
// components/navbar.php
require_once __DIR__ . '/../includes/functions.php';
$user = current_user();
?>
<header class="topbar">
  <div class="container topbar-inner">
    <div class="brand"><a href="dashboard.php">CONSTRUCTION REPORTS</a></div>
    <nav class="nav">
      <?php if ($user): ?>
        <a href="dashboard.php"><i class="fa-solid fa-gauge"></i>Dashboard</a>
        <a href="submit_report.php">Submit Report</a>
        <a href="view_reports.php">Reports</a>
        <?php if (role_has($user['role'],'manage_projects')): ?>
          <a href="manage_projects.php">Projects</a>
        <?php endif; ?>
        <?php if (role_has($user['role'],'manage_users')): ?>
          <a href="manage_users.php">Users</a>
        <?php endif; ?>
        <a href="send_notifications.php">Notifications</a>
        <a href="logout.php">Logout (<?php echo htmlspecialchars($user['name']); ?>)</a>
      <?php else: ?>
        <a href="index.php">Login</a>
        <a href="signup.php">Sign Up</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
