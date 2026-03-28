<?php
declare(strict_types=1);
session_start();
session_destroy();
header("Location: /doctor-system/auth/login.php");
exit;