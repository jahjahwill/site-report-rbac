<?php
// view_reports.php
require_once __DIR__ . '/includes/functions.php';
require_login();
$user = current_user();
$perPage = 12;
$page = max(1,(int)($_GET['page'] ?? 1));
$offset = ($page-1)*$perPage;

if (can('view_all_reports')) {
    $total = $pdo->query("SELECT COUNT(*) FROM reports")->fetchColumn();
    $stmt = $pdo->prepare("SELECT r.*, u.name as author, p.name as project_name FROM reports r JOIN users u ON r.user_id=u.id JOIN projects p ON r.project_id=p.id ORDER BY r.report_date DESC LIMIT ? OFFSET ?");
    $stmt->bindValue(1,$perPage,PDO::PARAM_INT);
    $stmt->bindValue(2,$offset,PDO::PARAM_INT);
    $stmt->execute();
    $reports = $stmt->fetchAll();
} else {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM reports WHERE user_id = ?");
    $stmt->execute([$user['id']]);
    $total = $stmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT r.*, u.name as author, p.name as project_name FROM reports r JOIN users u ON r.user_id=u.id JOIN projects p ON r.project_id=p.id WHERE r.user_id = ? ORDER BY r.report_date DESC LIMIT ? OFFSET ?");
    $stmt->bindValue(1,$user['id'],PDO::PARAM_INT);
    $stmt->bindValue(2,$perPage,PDO::PARAM_INT);
    $stmt->bindValue(3,$offset,PDO::PARAM_INT);
    $stmt->execute();
    $reports = $stmt->fetchAll();
}
include __DIR__ . '/includes/header.php';
?>
<h2>Reports</h2>
<div class="card">
  <?php if (!$reports) echo "<p>No reports found.</p>"; else { ?>
    <table class="table">
      <thead><tr><th>Site</th><th>Project</th><th>Date</th><th>Author</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach($reports as $r): ?>
        <tr>
          <td><?php echo htmlspecialchars($r['site_name']); ?></td>
          <td><?php echo htmlspecialchars($r['project_name']); ?></td>
          <td><?php echo htmlspecialchars($r['report_date']); ?></td>
          <td><?php echo htmlspecialchars($r['author']); ?></td>
          <td><?php echo htmlspecialchars($r['status']); ?></td>
          <td>
            <a href="report_view.php?id=<?php echo $r['id']; ?>">View</a>
            <?php if ((can('edit_report') && ($r['user_id']==$user['id'] || can('view_all_reports'))) || can('edit_report') ): ?>
              | <a href="edit_report.php?id=<?php echo $r['id']; ?>">Edit</a>
            <?php endif; ?>
            <?php if (can('delete_report')): ?> | <a href="delete_report.php?id=<?php echo $r['id']; ?>" onclick="return confirm('Delete?')">Delete</a><?php endif; ?>
            <?php if (can('approve_report') && $r['status'] !== 'approved'): ?> | <a href="approve_report.php?id=<?php echo $r['id']; ?>">Approve</a><?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php
    $totalPages = (int)ceil($total/$perPage);
    if ($totalPages>1){
      echo '<div class="pagination">';
      for($i=1;$i<=$totalPages;$i++){
        $cls = $i===$page ? 'active' : '';
        echo "<a class='$cls' href='?page=$i'>$i</a> ";
      }
      echo '</div>';
    }
    ?>
  <?php } ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
