<?php
// submit_report.php
require_once __DIR__ . '/includes/functions.php';
require_login();
if (!can('create_report')) {
    echo "You don't have permission to create reports."; exit;
}
$user = current_user();
$errors = []; $success = false;

// get projects for selection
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

    if (empty($site_name) || empty($report_date) || !$project_id) $errors[] = "Site, date and project are required.";

    if (empty($errors)) {
        try {
            $images = handle_uploads($_FILES['images'] ?? null);
            $images_json = json_encode($images);
            $stmt = $pdo->prepare("INSERT INTO reports (user_id, project_id, site_name, report_date, weather, progress, safety_issues, images, status) VALUES (?,?,?,?,?,?,?,?,?)");
            // default status: submitted or draft? we set submitted
            $stmt->execute([$user['id'],$project_id,$site_name,$report_date,$weather,$progress,$safety,$images_json,'submitted']);
            $success = true;
        } catch (Exception $e) {
            $errors[] = $e->getMessage();
        }
    }
}
$token = csrf_token();
include __DIR__ . '/includes/header.php';
?>
<h2>Submit Report</h2>
<?php if ($errors): ?><div class="card errors"><?php foreach($errors as $e) echo "<div>".htmlspecialchars($e)."</div>"; ?></div><?php endif; ?>
<?php if ($success): ?><div class="card"><div class="small">Report submitted successfully. <a href="view_reports.php">View reports</a></div></div><?php endif; ?>

<form method="post" class="card" enctype="multipart/form-data">
  <input type="hidden" name="csrf_token" value="<?php echo $token; ?>">
  <label>Project
    <select name="project_id" required>
      <option value="">-- select project --</option>
      <?php foreach($projects as $p) echo "<option value='{$p['id']}'>".htmlspecialchars($p['name'])."</option>"; ?>
    </select>
  </label>
  <label>Site Name<input type="text" name="site_name" required></label>
  <label>Report Date<input type="date" name="report_date" required value="<?php echo date('Y-m-d'); ?>"></label>
  <label>Weather<input type="text" name="weather"></label>
  <label>Progress<textarea name="progress" rows="5"></textarea></label>
  <label>Safety Issues<textarea name="safety" rows="4"></textarea></label>
  <label>Attachments (images or PDF, max 8MB each)<input type="file" name="images[]" accept="image/*,application/pdf" multiple></label>
  <button class="btn" type="submit">Submit Report</button>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
