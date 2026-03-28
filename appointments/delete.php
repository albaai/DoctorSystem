<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth_guard.php';

$u = current_user();
$doctorId = (int)($u['doctor_id'] ?? 0);
$id = (int)($_GET['id'] ?? 0);

if ($u['role'] === 'admin') {
  $stmt = $pdo->prepare("DELETE FROM appointments WHERE id = ?");
  $stmt->execute([$id]);
} else {
  $stmt = $pdo->prepare("DELETE FROM appointments WHERE id = ? AND doctor_id = ?");
  $stmt->execute([$id, $doctorId]);
}

header("Location: /doctor-system/appointments/index.php");
exit;