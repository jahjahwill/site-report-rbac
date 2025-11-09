<?php
// approve_report.php
require_once __DIR__ . '/includes/functions.php';
require_login();
if (!can('approve_report')) { echo "Not allowed"; exit; }
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("UPDATE reports SET status = 'approved' WHERE id = ?");
$stmt->execute([$id]);
header('Location: view_reports.php'); exit;
