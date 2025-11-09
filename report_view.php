<?php
// report_view.php
require_once __DIR__ . '/includes/functions.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT r.*, u.name as author, p.name as project_name FROM reports r JOIN users u ON r.user_id=u.id JOIN projects p ON r.project_id=p.id WHERE r.id = ?");
$stmt->execute([$id]);
$report = $stmt->fetch();
if (!$report) { echo "Report not found."; exit; }
include __DIR__ . '/includes/header.php';
?>
<h2>Report - <?php echo htmlspecialchars($report['site_name']); ?></h2>
<div class="card">
  <div><strong>Project:</strong> <?php echo htmlspecialchars($report['project_name']); ?></div>
  <div><strong>Date:</strong> <?php echo htmlspecialchars($report['report_date']); ?></div>
  <div><strong>Author:</strong> <?php echo htmlspecialchars($report['author']); ?></div>
  <div><strong>Weather:</strong> <?php echo htmlspecialchars($report['weather']); ?></div>
  <div><strong>Progress:</strong><p><?php echo nl2br(htmlspecialchars($report['progress'])); ?></p></div>
  <div><strong>Safety Issues:</strong><p><?php echo nl2br(htmlspecialchars($report['safety_issues'])); ?></p></div>
  <?php
  $images = json_decode($report['images'] ?? '[]', true);
  if (!empty($images)): ?>
    <div><strong>Attachments:</strong>
      <div class="attachments">
      <?php foreach($images as $img): $url = 'uploads/' . $img; $ext=strtolower(pathinfo($img,PATHINFO_EXTENSION)); ?>
        <?php if (in_array($ext,['jpg','jpeg','png','gif'])): ?>
          <a href="<?php echo $url; ?>" target="_blank"><img class="thumb" src="<?php echo $url; ?>" alt=""></a>
        <?php else: ?>
          <a href="<?php echo $url; ?>" target="_blank">Download <?php echo htmlspecialchars($img); ?></a>
        <?php endif; ?>
      <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
