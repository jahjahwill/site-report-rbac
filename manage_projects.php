<?php
// manage_projects.php
require_once __DIR__ . '/includes/functions.php';
require_login();

if (!can('manage_projects')) { 
    echo "Not allowed"; 
    exit; 
}

// Handle delete request
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];

    // Only Admin or Project Manager can delete
    if (can('manage_projects')) {
        $stmt = $pdo->prepare("DELETE FROM projects WHERE id = ?");
        $stmt->execute([$delete_id]);
        header('Location: manage_projects.php?deleted=1');
        exit;
    } else {
        echo "Permission denied.";
        exit;
    }
}

// Handle add request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    if ($name) {
        $stmt = $pdo->prepare("INSERT INTO projects (name, description) VALUES (?, ?)");
        $stmt->execute([$name, $desc]);
        header('Location: manage_projects.php?added=1');
        exit;
    }
}

// Fetch all projects
$projects = $pdo->query("SELECT * FROM projects ORDER BY created_at DESC")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<h2>Manage Projects</h2>

<?php if (!empty($_GET['deleted'])): ?>
  <div class="card small success">✅ Project deleted successfully.</div>
<?php elseif (!empty($_GET['added'])): ?>
  <div class="card small success">✅ Project added successfully.</div>
<?php endif; ?>

<div class="card">
  <form method="post">
    <label>Project Name
      <input type="text" name="name" required>
    </label>
    <label>Description
      <textarea name="description"></textarea>
    </label>
    <button class="btn" type="submit">Add Project</button>
  </form>
</div>

<div class="card">
  <h3>Existing Projects</h3>
  <?php if (!$projects): ?>
    <p>No projects yet.</p>
  <?php else: ?>
    <table class="data-table">
      <thead>
        <tr>
          <th>Name</th>
          <th>Description</th>
          <th>Created At</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($projects as $p): ?>
          <tr>
            <td><?= htmlspecialchars($p['name']) ?></td>
            <td><?= htmlspecialchars($p['description']) ?></td>
            <td><?= htmlspecialchars($p['created_at']) ?></td>
            <td>
              <a href="manage_projects.php?delete=<?= $p['id'] ?>" 
                 class="btn-small delete-btn"
                 onclick="return confirm('Are you sure you want to delete this project?');">
                 Delete
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
