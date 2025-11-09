<?php
// signup.php
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) { header('Location: dashboard.php'); exit; }
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf($token)) $errors[] = "Invalid CSRF token.";
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';
    if (strlen($name) < 2) $errors[] = "Name too short.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email.";
    if (strlen($password) < 8) $errors[] = "Password must be at least 8 characters.";
    if ($password !== $password2) $errors[] = "Passwords do not match.";
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) $errors[] = "Email already registered.";
        else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,?)");
            $stmt->execute([$name,$email,$hash,'worker']);
            $id = $pdo->lastInsertId();
            login_user($id,'worker');
            header('Location: dashboard.php'); exit;
        }
    }
}
$token = csrf_token();
include __DIR__ . '/includes/header.php';
?>
<h2>Sign Up</h2>
<?php if ($errors): ?><div class="card errors"><?php foreach($errors as $e) echo "<div>".htmlspecialchars($e)."</div>"; ?></div><?php endif; ?>
<form method="post" class="card" novalidate>
  <input type="hidden" name="csrf_token" value="<?php echo $token; ?>">
  <label>Name<input type="text" name="name" required value="<?php echo htmlspecialchars($name ?? ''); ?>"></label>
  <label>Email<input type="email" name="email" required value="<?php echo htmlspecialchars($email ?? ''); ?>"></label>
  <label>Password<input type="password" name="password" required></label>
  <label>Confirm Password<input type="password" name="password2" required></label>
  <button class="btn">Create Account</button>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
