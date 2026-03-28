<?php
declare(strict_types=1);

/**
 * ==========================================
 * FILE: includes/header.php  (FULL)
 * ==========================================
 */

if (!ob_get_level()) ob_start(); // ✅ prevent "headers already sent"

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
require_once __DIR__ . '/helpers.php';

$u = current_user();
$current = $_SERVER['REQUEST_URI'] ?? '';

function nav_active(string $needle, string $current): string {
  return str_contains($current, $needle) ? 'active' : '';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Dashboard</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

  <style>
    :root{
      --bg0:#07070A;
      --bg1:#0B0C12;

      --card: rgba(255,255,255,.06);
      --card2: rgba(255,255,255,.085);
      --border: rgba(255,255,255,.12);

      --text: rgba(255,255,255,.92);
      --muted: rgba(255,255,255,.62);

      --accent:#F97316;
      --accent2:#FB923C;

      --shadow: 0 26px 80px rgba(0,0,0,.55);
      --shadow2: 0 14px 40px rgba(0,0,0,.45);

      --r-xl: 22px;
      --r-lg: 16px;
    }

    body{
      background:
        radial-gradient(900px 520px at 18% 18%, rgba(249,115,22,.18), transparent 60%),
        radial-gradient(900px 520px at 82% 20%, rgba(251,146,60,.10), transparent 60%),
        radial-gradient(1100px 600px at 50% 95%, rgba(255,255,255,.05), transparent 65%),
        linear-gradient(180deg, var(--bg0), var(--bg1));
      min-height: 100vh;
      color: var(--text);
    }

    /* ===== TOPBAR ===== */
    .topbar{
      position: sticky;
      top: 0;
      z-index: 1030;
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      background: rgba(7,7,10,.66) !important;
      border-bottom: 1px solid rgba(255,255,255,.10);
    }
    .topbar::before{
      content:"";
      position:absolute;
      inset:0 0 auto 0;
      height: 2px;
      background: linear-gradient(90deg, var(--accent), var(--accent2), rgba(255,255,255,.12));
      opacity:.9;
    }

    .navbar-brand{
      font-weight: 900;
      letter-spacing: .2px;
      color: rgba(255,255,255,.92) !important;
      padding-right: .5rem;
    }

    /* ✅ icon before Dashboard */
    .brand-icon{
      width: 38px;
      height: 38px;
      border-radius: 14px;
      display:grid;
      place-items:center;
      background: rgba(249,115,22,.14);
      border: 1px solid rgba(249,115,22,.22);
      color: rgba(255,255,255,.92);
      box-shadow: 0 10px 22px rgba(0,0,0,.35);
    }

    /* ===== NAV PILLS ===== */
    .nav-pill .nav-link{
      border-radius: 999px;
      padding: .55rem .9rem;
      color: rgba(255,255,255,.82);
      font-weight: 700;
      border: 1px solid transparent;
      background: transparent;
    }

    .nav-pill .nav-link:hover{
      background: rgba(249,115,22,.08);
      border-color: rgba(249,115,22,.18);
      color: rgba(255,255,255,.92);
    }

    .nav-pill .nav-link.active{
      background: rgba(249,115,22,.12);
      color: rgba(255,255,255,.95) !important;
      border: 1px solid rgba(249,115,22,.24);
    }

    .container-page{ padding-top: 18px; }

    /* ===== USER DROPDOWN ===== */
    .user-trigger{
      border: 1px solid rgba(255,255,255,.14);
      background: rgba(0,0,0,.18);
      border-radius: 999px;
      padding: .35rem .7rem;
      transition: all .18s ease;
      color: rgba(255,255,255,.90);
    }
    .user-trigger:hover{
      background: rgba(0,0,0,.24);
      box-shadow: 0 10px 26px rgba(0,0,0,.35);
      border-color: rgba(249,115,22,.25);
    }

    .avatar-circle{
      width: 34px;
      height: 34px;
      border-radius: 50%;
      background: linear-gradient(135deg,var(--accent),var(--accent2));
      color:#0B0C12;
      display:grid;
      place-items:center;
      font-weight:900;
      font-size:14px;
      flex: 0 0 auto;
    }
    .avatar-lg{
      width: 48px;
      height: 48px;
      font-size:18px;
    }

    .user-dropdown{
      border: 1px solid rgba(255,255,255,.12);
      border-radius: 18px;
      padding: 0;
      min-width: 280px;
      overflow:hidden;
      background: rgba(7,7,10,.92);
      box-shadow: 0 18px 46px rgba(0,0,0,.55);
      animation: fadeIn .16s ease;
    }

    .dropdown-user{
      background:
        radial-gradient(560px 220px at 20% 20%, rgba(249,115,22,.16), transparent 60%),
        linear-gradient(180deg, rgba(255,255,255,.05), rgba(255,255,255,.03));
    }

    .dropdown-divider{ border-color: rgba(255,255,255,.10); }

    .dropdown-item{
      padding:.7rem 1rem;
      font-weight:600;
      border-radius:12px;
      margin: 4px 8px;
      transition: all .15s ease;
      color: rgba(255,255,255,.84);
    }

    .dropdown-item:hover{
      background: rgba(249,115,22,.10);
      color: rgba(255,255,255,.95);
    }

    .logout-item{
      color: rgba(239,68,68,.95) !important;
    }
    .logout-item:hover{
      background: rgba(239,68,68,.10) !important;
      color: rgba(239,68,68,.95) !important;
    }

    .badge-soft{
      background: rgba(255,255,255,.08) !important;
      border: 1px solid rgba(255,255,255,.14);
      color: rgba(255,255,255,.80) !important;
    }

    @keyframes fadeIn{
      from{opacity:0; transform: translateY(-4px);}
      to{opacity:1; transform: translateY(0);}
    }
  </style>
</head>

<body>
<nav class="navbar navbar-expand-lg topbar">
  <div class="container-fluid px-3 px-lg-4">

    <!-- ✅ ICON + Dashboard (no brand logo name other than this) -->
<a class="navbar-brand d-flex align-items-center gap-2" href="/doctor-system/dashboard.php">
      <span class="brand-badge"><i class="bi bi-hospital"></i></span>
      <span>Doctor System</span>
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0 nav-pill gap-1">
        <li class="nav-item">
          <a class="nav-link <?= nav_active('/dashboard.php', $current) ?>" href="/doctor-system/dashboard.php">
            <i class="bi bi-speedometer2 me-1"></i>Dashboard
          </a>
        </li>

        <li class="nav-item">
          <a class="nav-link <?= nav_active('/patients/', $current) ?>" href="/doctor-system/patients/index.php">
            <i class="bi bi-people me-1"></i>Patients
          </a>
        </li>

        <li class="nav-item">
          <a class="nav-link <?= nav_active('/appointments/', $current) ?>" href="/doctor-system/appointments/index.php">
            <i class="bi bi-calendar-check me-1"></i>Appointments
          </a>
        </li>

        <?php if ($u && $u['role'] === 'admin'): ?>
          <li class="nav-item">
            <a class="nav-link <?= nav_active('/doctors/', $current) ?>" href="/doctor-system/doctors/index.php">
              <i class="bi bi-person-badge me-1"></i>Doctors
            </a>
          </li>
        <?php endif; ?>
      </ul>

      <div class="d-flex align-items-center gap-2">
        <?php if ($u): ?>
          <div class="dropdown">
            <button class="btn user-trigger d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
              <div class="avatar-circle">
                <?= strtoupper(substr((string)$u['name'], 0, 1)) ?>
              </div>
              <div class="d-none d-md-flex flex-column text-start">
                <span class="fw-semibold small" style="color:rgba(255,255,255,.92)"><?= e($u['name']) ?></span>
                <span class="small" style="color:rgba(255,255,255,.60)"><?= e($u['role']) ?></span>
              </div>
              <i class="bi bi-chevron-down small" style="color:rgba(255,255,255,.60)"></i>
            </button>

            <ul class="dropdown-menu dropdown-menu-end user-dropdown">
              <li class="dropdown-user px-3 py-3">
                <div class="d-flex align-items-center gap-3">
                  <div class="avatar-circle avatar-lg">
                    <?= strtoupper(substr((string)$u['name'], 0, 1)) ?>
                  </div>
                  <div>
                    <div class="fw-semibold"><?= e($u['name']) ?></div>
                    <div class="small" style="color:rgba(255,255,255,.62)"><?= e($u['email'] ?? '') ?></div>
                    <span class="badge badge-soft mt-1"><?= e($u['role']) ?></span>
                  </div>
                </div>
              </li>

              <li><hr class="dropdown-divider"></li>

              <li>
                <a class="dropdown-item" href="/doctor-system/dashboard.php">
                  <i class="bi bi-speedometer2 me-2" style="color:rgba(249,115,22,.95)"></i>Dashboard
                </a>
              </li>

              <li>
                <a class="dropdown-item" href="/doctor-system/appointments/index.php">
                  <i class="bi bi-calendar-check me-2" style="color:rgba(34,197,94,.95)"></i>Appointments
                </a>
              </li>

              <li><hr class="dropdown-divider"></li>

              <li>
                <a class="dropdown-item logout-item" href="/doctor-system/auth/logout.php">
                  <i class="bi bi-box-arrow-right me-2"></i>Logout
                </a>
              </li>
            </ul>
          </div>
        <?php else: ?>
          <a class="btn btn-outline-accent" href="/doctor-system/auth/login.php" style="border-radius:14px;border:1px solid rgba(249,115,22,.55);color:rgba(255,255,255,.90);background:rgba(0,0,0,.14);">
            <i class="bi bi-box-arrow-in-right me-1"></i>Login
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<div class="container container-page">