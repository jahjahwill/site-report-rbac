<?php
// edit_report.php
require_once __DIR__ . '/includes/functions.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM reports WHERE id = ?");
$stmt->execute([$id]);
$report = $stmt->fetch();
if (!$report) { header('Location: view_reports.php'); exit; }
$user = current_user();
// Only owner or someone with edit_report permission may edit:
if (!($report['user_id']==$user['id'] || can('edit_report'))) {
    echo "Not allowed"; exit;
}
$errors = []; $success = false;
$projects = $pdo->query("SELECT id,name FROM projects ORDER BY name")->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf($token)) $errors[] = "Invalid CSRF token.";
    $site_name = trim($_POST['site_name'] ?? '');
    $project_id = (int)($_POST['project_id'] ?? 0);
    $report_date = $_POST['report_date'] ?? '';
    $weather = trim($_POST['weather'] ?? '');
    $progress = trim($_POST['progress'] ?? '');
    $safety = trim($_POST['safety'] ?? '');
    $status = $_POST['status'] ?? $report['status'];
    if (empty($site_name) || empty($report_date) || !$project_id) $errors[] = "Site, date and project required.";
    if (empty($errors)) {
        try {
            $existing = json_decode($report['images'] ?? '[]', true) ?: [];
            $keep = $_POST['keep_images'] ?? [];
            $keep = is_array($keep) ? $keep : [];
            foreach($existing as $ex) {
                if (!in_array($ex,$keep)) {
                    @unlink(__DIR__ . '/uploads/' . $ex);
                }
            }
            $new_imgs = handle_uploads($_FILES['images'] ?? null);
            $final = array_values(array_merge($keep,$new_imgs));
            $stmt = $pdo->prepare("UPDATE reports SET project_id=?, site_name=?, report_date=?, weather=?, progress=?, safety_issues=?, images=?, status=? WHERE id = ?");
            $stmt->execute([$project_id,$site_name,$report_date,$weather,$progress,$safety,json_encode($final),$status,$id]);
            $success = true;
            // reload
            $stmt = $pdo->prepare("SELECT * FROM reports WHERE id = ?");
            $stmt->execute([$id]); $report = $stmt->fetch();
        } catch (Exception $e) {
            $errors[] = $e->getMessage();
        }
    }
}
$token = csrf_token();
include __DIR__ . '/includes/header.php';
?>
<h2>Edit Report</h2>
<?php if ($errors): ?><div class="card errors"><?php foreach($errors as $e) echo "<div>".htmlspecialchars($e)."</div>"; ?></div><?php endif; ?>
<?php if ($success): ?><div class="card"><div class="small">Saved.</div></div><?php endif; ?>

<form method="post" class="card" enctype="multipart/form-data">
  <input type="hidden" name="csrf_token" value="<?php echo $token; ?>">
  <label>Project
    <select name="project_id" required>
      <?php foreach($projects as $p) echo "<option value='{$p['id']}' ".($p['id']==$report['project_id']?'selected':'').">".htmlspecialchars($p['name'])."</option>"; ?>
    </select>
  </label>
  <label>Site Name<input type="text" name="site_name" required value="<?php echo htmlspecialchars($report['site_name']); ?>"></label>
  <label>Report Date<input type="date" name="report_date" required value="<?php echo htmlspecialchars($report['report_date']); ?>"></label>
  <label>Weather<input type="text" name="weather" value="<?php echo htmlspecialchars($report['weather']); ?>"></label>
  <label>Progress<textarea name="progress" rows="5"><?php echo htmlspecialchars($report['progress']); ?></textarea></label>
  <label>Safety Issues<textarea name="safety" rows="4"><?php echo htmlspecialchars($report['safety_issues']); ?></textarea></label>
  <label>Status
    <select name="status">
      <option value="draft" <?php echo $report['status']=='draft'?'selected':''; ?>>Draft</option>
      <option value="submitted" <?php echo $report['status']=='submitted'?'selected':''; ?>>Submitted</option>
      <option value="approved" <?php echo $report['status']=='approved'?'selected':''; ?>>Approved</option>
      <option value="rejected" <?php echo $report['status']=='rejected'?'selected':''; ?>>Rejected</option>
    </select>
  </label>

  <?php $imgs = json_decode($report['images'] ?? '[]', true) ?: []; if($imgs): ?>
    <div><strong>Existing attachments (check to keep)</strong>
      <div class="attachments">
        <?php foreach($imgs as $im): $url = 'uploads/'.$im; $ext = strtolower(pathinfo($im,PATHINFO_EXTENSION)); ?>
          <label class="keep-file">
            <input type="checkbox" name="keep_images[]" value="<?php echo htmlspecialchars($im); ?>" checked>
            <?php if (in_array($ext,['jpg','jpeg','png','gif'])): ?>
              <img src="<?php echo $url; ?>" class="thumb">
            <?php else: echo htmlspecialchars($im); endif; ?>
          </label>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <label>Upload more<input type="file" name="images[]" accept="image/*,application/pdf" multiple></label>
  <button class="btn" type="submit">Save Changes</button>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
