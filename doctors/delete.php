<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth_guard.php';
require_role(['admin']);

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("DELETE FROM doctors WHERE id = ?");
$stmt->execute([$id]);

header("Location: /doctor-system/doctors/index.php");
exit;