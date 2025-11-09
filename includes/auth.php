<?php
// includes/auth.php
require_once __DIR__ . '/functions.php';
function require_permission($perm) {
    if (!can($perm)) {
        http_response_code(403);
        echo "<h2>403 - Access Denied</h2><p>You don't have permission to access this page.</p>";
        exit;
    }
}
