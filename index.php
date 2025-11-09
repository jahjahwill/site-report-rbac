<?php
// index.php

require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) {
    header('Location: dashboard.php'); exit;
}
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf($token)) {
        $errors[] = 'Invalid CSRF token.';
    } elseif (empty($email) || empty($password)) {
        $errors[] = 'Email and password required.';
    } else {
        $stmt = $pdo->prepare("SELECT id, password_hash, role, name FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $u = $stmt->fetch();
        if ($u && password_verify($password, $u['password_hash'])) {
            login_user($u['id'], $u['role']);
            header('Location: dashboard.php'); exit;
        } else {
            $errors[] = 'Invalid credentials.';
        }
    }
}
$token = csrf_token();
include __DIR__ . '/includes/header.php';
?>
<h2>Login</h2>
<?php if ($errors): ?><div class="card errors"><?php foreach($errors as $e) echo "<div>".htmlspecialchars($e)."</div>"; ?></div><?php endif; ?>

<form method="post" class="card" novalidate>
  <input type="hidden" name="csrf_token" value="<?php echo $token; ?>">
  <label>Email<input type="email" name="email" required></label>
  <label>Password<input type="password" name="password" required></label>
  <button class="btn" type="submit">Login</button>
</form>
<p>Don't have an account? <a href="signup.php">Sign up</a></p>
<?php include __DIR__ . '/includes/footer.php'; ?>
