<?php
// delete_report.php
require_once __DIR__ . '/includes/functions.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM reports WHERE id = ?");
$stmt->execute([$id]); $r = $stmt->fetch();
if (!$r) { header('Location: view_reports.php'); exit; }
$user = current_user();
if (!($r['user_id']==$user['id'] || can('delete_report'))){ echo "Not allowed"; exit; }
// delete files
$imgs = json_decode($r['images'] ?? '[]', true) ?: [];
foreach($imgs as $im) @unlink(__DIR__ . '/uploads/' . $im);
$pdo->prepare("DELETE FROM reports WHERE id = ?")->execute([$id]);
header('Location: view_reports.php'); exit;
