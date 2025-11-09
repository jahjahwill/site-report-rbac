<?php
// components/sidebar.php
$user = current_user();
?>
<aside class="sidebar">
  <div class="card">
    <h3><?php echo htmlspecialchars($user['name']); ?></h3>
    <div class="small">Role: <?php echo htmlspecialchars($user['role']); ?></div>
    <hr>
    <ul>
      <li><a href="dashboard.php">Overview</a></li>
      <li><a href="submit_report.php">New Report</a></li>
      <li><a href="view_reports.php">My Reports</a></li>
    </ul>
  </div>
</aside>
