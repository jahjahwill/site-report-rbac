<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/permissions.php';

// login helper: sets session id and role
function login_user($user_id, $role) {
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user_id;
    $_SESSION['user_role'] = $role;
}

// is user logged in
function is_logged_in() {
    return !empty($_SESSION['user_id']);
}

// get current user row
function current_user() {
    global $pdo;
    if (!is_logged_in()) return null;
    $stmt = $pdo->prepare("SELECT id, name, email, role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// require login else redirect
function require_login() {
    if (!is_logged_in()) {
        header('Location: index.php');
        exit;
    }
}

// CSRF utilities
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf_token'];
}
function verify_csrf($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// file upload handling
function handle_uploads($files) {
    $config = require __DIR__ . '/config.php';
    $saved = [];
    if (!isset($files) || empty($files['name'][0])) {
        return $saved;
    }
    for ($i=0;$i<count($files['name']);$i++) {
        $tmp = $files['tmp_name'][$i];
        $name = $files['name'][$i];
        $err = $files['error'][$i];
        $size = $files['size'][$i];

        if ($err !== UPLOAD_ERR_OK) continue;
        if ($size > 8 * 1024 * 1024) { // 8MB
            throw new Exception("File too large: " . htmlspecialchars($name));
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $tmp);
        finfo_close($finfo);
        $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','application/pdf'=>'pdf'];
        if (!isset($allowed[$mime])) {
            throw new Exception("Unsupported file type: " . htmlspecialchars($name));
        }
        $ext = $allowed[$mime];
        $basename = bin2hex(random_bytes(10)) . '.' . $ext;
        $dest = rtrim($config['upload_dir'], '/') . '/' . $basename;
        if (!move_uploaded_file($tmp, $dest)) {
            throw new Exception("Failed to move uploaded file.");
        }
        $saved[] = $basename;
    }
    return $saved;
}
