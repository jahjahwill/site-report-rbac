<?php
// dashboard.php
require_once __DIR__ . '/includes/functions.php';
require_login();
$user = current_user();

include __DIR__ . '/includes/header.php';
?>
<div class="main-content">
  <?php include __DIR__ . '/components/sidebar.php'; ?>
  <section>
    <h2>Dashboard</h2>
    <div class="card">
      <h3>Welcome, <?php echo htmlspecialchars($user['name']); ?> (<?php echo htmlspecialchars($user['role']); ?>)</h3>
      <p class="small">Use the menu to navigate. Role-based features are enabled.</p>
    </div>

    <div class="card">
      <h3>Recent reports</h3>
      <?php
      // If role can view_all_reports show all, else only own:
      if (can('view_all_reports')) {
        $stmt = $pdo->query("SELECT r.*, u.name as author FROM reports r JOIN users u ON r.user_id = u.id ORDER BY r.report_date DESC LIMIT 6");
        $reports = $stmt->fetchAll();
      } else {
        $stmt = $pdo->prepare("SELECT r.*, u.name as author FROM reports r JOIN users u ON r.user_id = u.id WHERE r.user_id = ? ORDER BY r.report_date DESC LIMIT 6");
        $stmt->execute([$user['id']]);
        $reports = $stmt->fetchAll();
      }
      if (!$reports) echo "<p>No reports yet.</p>"; else {
        echo "<ul class='report-list'>";
        foreach($reports as $r) {
          echo "<li><a href='report_view.php?id={$r['id']}'>".htmlspecialchars($r['site_name'])."</a> - ".htmlspecialchars($r['report_date'])." - <span class='small'>".htmlspecialchars($r['status'])." by ".htmlspecialchars($r['author'])."</span></li>";
        }
        echo "</ul>";
      }
      ?>
    </div>
  </section>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
