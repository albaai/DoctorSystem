<?php
declare(strict_types=1);
session_start();

if (isset($_SESSION['user'])) {
  header("Location: /doctor-system/dashboard.php");
  exit;
}
header("Location: /doctor-system/auth/login.php");
exit;