<?php
declare(strict_types=1);

/**
 * ==========================================
 * FILE: includes/helpers.php  (FULL)
 * ==========================================
 */

function e(string $value): string {
  return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Safe redirect:
 * - Works normally when headers are not sent
 * - Falls back to JS + meta refresh if any output already happened
 */
function redirect(string $path): void {
  if (!headers_sent()) {
    header("Location: {$path}");
    exit;
  }

  echo '<script>window.location.href=' . json_encode($path) . ';</script>';
  echo '<noscript><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($path, ENT_QUOTES, 'UTF-8') . '"></noscript>';
  exit;
}

function current_user(): ?array {
  return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool {
  return isset($_SESSION['user']);
}

function require_role(array $roles): void {
  $u = current_user();
  if (!$u || !in_array($u['role'], $roles, true)) {
    http_response_code(403);
    echo "Forbidden";
    exit;
  }
}