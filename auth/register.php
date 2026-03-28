<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$errors = [];
$success = '';
$name = '';
$email = '';
$doctor_id = '';
$specialty = '';
$password = '';
$password2 = '';

if (isset($_SESSION['user'])) {
  redirect('/doctor-system/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim((string)($_POST['name'] ?? ''));
  $email = trim((string)($_POST['email'] ?? ''));
  $doctor_id = trim((string)($_POST['doctor_id'] ?? ''));
  $specialty = trim((string)($_POST['specialty'] ?? ''));
  $password = (string)($_POST['password'] ?? '');
  $password2 = (string)($_POST['password2'] ?? '');

  if ($name === '' || $email === '' || $doctor_id === '' || $specialty === '' || $password === '' || $password2 === '') {
    $errors[] = "All fields are required.";
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Please enter a valid email.";
  } elseif (strlen($password) < 8) {
    $errors[] = "Password must be at least 8 characters.";
  } elseif ($password !== $password2) {
    $errors[] = "Passwords do not match.";
  } else {
    // email exists?
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
      $errors[] = "This email is already registered.";
    } else {
      $hash = password_hash($password, PASSWORD_DEFAULT);

      // insert user (doctor)
      $stmt = $pdo->prepare("INSERT INTO users (doctor_id, name, email, password_hash, role) VALUES (?, ?, ?, ?, 'doctor')");
      $stmt->execute([$doctor_id, $name, $email, $hash]);

      // if you have doctors table, you can also insert there (optional)
      // $stmt2 = $pdo->prepare("INSERT INTO doctors (doctor_id, name, email, specialty) VALUES (?, ?, ?, ?)");
      // $stmt2->execute([$doctor_id, $name, $email, $specialty]);

      redirect('/doctor-system/auth/login.php?registered=1');
    }
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Register - Doctor System</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

  <style>
    :root{
      --bg0:#07070A;
      --bg1:#0B0C12;

      --card: rgba(255,255,255,.06);
      --card2: rgba(255,255,255,.08);
      --border: rgba(255,255,255,.12);
      --text: rgba(255,255,255,.92);
      --muted: rgba(255,255,255,.62);

      --accent:#F97316;      /* orange */
      --accent2:#FB923C;     /* soft orange */
      --ok:#22C55E;
      --bad:#EF4444;

      --r-xl: 26px;
      --r-lg: 18px;

      --shadow: 0 30px 90px rgba(0,0,0,.60);
      --shadow2: 0 16px 40px rgba(0,0,0,.55);
    }

    body{
      min-height:100vh;
      color: var(--text);
      background:
        radial-gradient(900px 520px at 18% 18%, rgba(249,115,22,.20), transparent 60%),
        radial-gradient(900px 520px at 82% 20%, rgba(251,146,60,.12), transparent 60%),
        radial-gradient(1100px 600px at 50% 95%, rgba(255,255,255,.06), transparent 65%),
        linear-gradient(180deg, var(--bg0), var(--bg1));
      overflow-x:hidden;
    }

    .page{
      min-height:100vh;
      display:flex;
      align-items:center;
      padding: 32px 0;
      position:relative;
    }

    .page::before{
      content:"";
      position:absolute;
      inset:0;
      background-image:
        linear-gradient(rgba(255,255,255,.04) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255,255,255,.04) 1px, transparent 1px);
      background-size: 46px 46px;
      mask-image: radial-gradient(closest-side at 50% 35%, rgba(0,0,0,.85), transparent 72%);
      pointer-events:none;
    }

    .auth-shell{
      position:relative;
      z-index:1;
      border-radius: var(--r-xl);
      border: 1px solid var(--border);
      background: linear-gradient(180deg, var(--card), rgba(255,255,255,.04));
      box-shadow: var(--shadow);
      overflow:hidden;
      backdrop-filter: blur(14px);
      -webkit-backdrop-filter: blur(14px);
    }

    .auth-shell::before{
      content:"";
      position:absolute;
      inset:0 0 auto 0;
      height: 3px;
      background: linear-gradient(90deg, rgba(249,115,22,.95), rgba(251,146,60,.85), rgba(255,255,255,.22));
      opacity: .95;
    }

    .pane{
      padding: 28px;
    }

    .left-pane{
      background:
        radial-gradient(560px 360px at 30% 20%, rgba(249,115,22,.22), transparent 60%),
        radial-gradient(560px 360px at 40% 70%, rgba(255,255,255,.10), transparent 65%),
        linear-gradient(180deg, rgba(255,255,255,.04), rgba(255,255,255,.02));
      border-right: 1px solid rgba(255,255,255,.10);
      min-height:100%;
    }

    .brand{
      display:flex;
      align-items:center;
      gap: 12px;
      margin-bottom: 18px;
    }

    .logo{
      width: 54px;
      height: 54px;
      border-radius: 18px;
      display:grid;
      place-items:center;
      background: linear-gradient(135deg, rgba(249,115,22,.22), rgba(255,255,255,.06));
      border: 1px solid rgba(249,115,22,.25);
      box-shadow: var(--shadow2);
      color: rgba(255,255,255,.95);
    }

    .brand h1{
      margin:0;
      font-size: 1.25rem;
      font-weight: 900;
      letter-spacing: .2px;
      line-height: 1.15;
    }
    .brand p{
      margin: 2px 0 0;
      color: var(--muted);
      font-size: .92rem;
    }

    .right-title{
      font-weight: 900;
      font-size: 1.05rem;
      margin: 0 0 2px;
    }
    .right-sub{
      color: var(--muted);
      font-size: .9rem;
      margin: 0 0 16px;
    }

    .form-label{
      font-weight: 800;
      color: rgba(255,255,255,.86);
      margin-bottom: 8px;
    }

    .input-group-text{
      border-radius: 14px;
      background: rgba(0,0,0,.20);
      border-color: rgba(255,255,255,.12);
      color: rgba(255,255,255,.78);
      padding-left: 14px;
      padding-right: 14px;
    }

    .form-control{
      border-radius: 14px;
      padding: .92rem 1rem;
      background: rgba(0,0,0,.18);
      border-color: rgba(255,255,255,.12);
      color: var(--text);
    }
    .form-control::placeholder{ color: rgba(255,255,255,.40); }

    .form-control:focus{
      background: rgba(0,0,0,.22);
      border-color: rgba(249,115,22,.55);
      box-shadow: 0 0 0 .22rem rgba(249,115,22,.18);
      color: var(--text);
    }

    .btn-primary-pro{
      border: 0;
      border-radius: 14px;
      padding: .95rem 1rem;
      font-weight: 950;
      letter-spacing: .2px;
      color: #0B0C12;
      background: linear-gradient(90deg, var(--accent), var(--accent2));
      box-shadow: 0 18px 34px rgba(249,115,22,.18);
      transition: transform .15s ease, filter .15s ease, box-shadow .15s ease;
    }
    .btn-primary-pro:hover{
      transform: translateY(-1px);
      filter: saturate(1.05);
      box-shadow: 0 22px 44px rgba(249,115,22,.22);
      color: #0B0C12;
    }

    .muted-link{
      color: var(--muted);
      font-size: .92rem;
    }
    .muted-link a{
      color: rgba(255,255,255,.90);
      font-weight: 900;
      text-decoration: none;
      border-bottom: 1px dashed rgba(249,115,22,.45);
    }
    .muted-link a:hover{
      border-bottom-color: rgba(249,115,22,.85);
      color: rgba(255,255,255,.95);
    }

    .divider{
      height: 1px;
      background: rgba(255,255,255,.10);
      margin: 18px 0 14px;
    }

    .footer-note{
      color: rgba(255,255,255,.50);
      font-size: .86rem;
    }

    .alert{
      border-radius: 16px;
      border: 1px solid rgba(255,255,255,.14);
      background: rgba(0,0,0,.22);
      color: rgba(255,255,255,.88);
    }
    .alert-success{ border-color: rgba(34,197,94,.28) !important; }
    .alert-danger{ border-color: rgba(239,68,68,.28) !important; }

    @media (max-width: 991px){
      .left-pane{ border-right: 0; border-bottom: 1px solid rgba(255,255,255,.10); }
    }
    @media (max-width: 575px){
      .pane{ padding: 20px; }
    }
  </style>
</head>

<body>
  <div class="page">
    <div class="container" style="max-width: 980px;">
      <div class="auth-shell">
        <div class="row g-0">
          <!-- LEFT -->
          <div class="col-lg-5">
            <div class="pane left-pane h-100">
              <div class="brand">
                <div class="logo">
                  <i class="bi bi-person-plus-fill fs-4"></i>
                </div>
                <div>
                  <h1>Register</h1>
                  <p>Create doctor account</p>
                </div>
              </div>

              <div class="divider"></div>
              <div class="footer-note">© <?= date('Y') ?> Doctor System • All rights reserved</div>
            </div>
          </div>

          <!-- RIGHT -->
          <div class="col-lg-7">
            <div class="pane">
              <div class="mb-3">
                <div class="right-title">Create account</div>
                <div class="right-sub">Register as a doctor to use the system.</div>
              </div>

              <?php if ($errors): ?>
                <div class="alert alert-danger" role="alert">
                  <div class="fw-semibold mb-2 d-flex align-items-center gap-2">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span>Please fix the following:</span>
                  </div>
                  <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?>
                  </ul>
                </div>
              <?php endif; ?>

              <form method="post" class="vstack gap-3 mt-3" novalidate>
                <div>
                  <label class="form-label">Full name</label>
                  <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input name="name" class="form-control" placeholder="Dr. John Doe" value="<?= e($name) ?>" required>
                  </div>
                </div>

                <div>
                  <label class="form-label">Email</label>
                  <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input name="email" type="email" class="form-control" placeholder="doctor@example.com" value="<?= e($email) ?>" required>
                  </div>
                </div>

                <div class="row g-3">
                  <div class="col-md-6">
                    <label class="form-label">Doctor ID</label>
                    <div class="input-group">
                      <span class="input-group-text"><i class="bi bi-fingerprint"></i></span>
                      <input name="doctor_id" class="form-control" placeholder="DOC-001" value="<?= e($doctor_id) ?>" required>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label">Specialty</label>
                    <div class="input-group">
                      <span class="input-group-text"><i class="bi bi-clipboard2-pulse"></i></span>
                      <input name="specialty" class="form-control" placeholder="Cardiology" value="<?= e($specialty) ?>" required>
                    </div>
                  </div>
                </div>

                <div class="row g-3">
                  <div class="col-md-6">
                    <label class="form-label">Password</label>
                    <div class="input-group">
                      <span class="input-group-text"><i class="bi bi-shield-lock"></i></span>
                      <input name="password" id="password" type="password" class="form-control" placeholder="••••••••" required>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label">Confirm password</label>
                    <div class="input-group">
                      <span class="input-group-text"><i class="bi bi-shield-lock-fill"></i></span>
                      <input name="password2" id="password2" type="password" class="form-control" placeholder="••••••••" required>
                    </div>
                  </div>
                </div>

                <button class="btn btn-primary-pro w-100">
                  <i class="bi bi-person-check-fill me-2"></i>Create account
                </button>

                <div class="text-center muted-link">
                  Already have an account? <a href="/doctor-system/auth/login.php">Login</a>
                </div>

                <div class="divider"></div>
                <div class="text-center">
                  <span class="footer-note">By creating an account, you agree to the system rules.</span>
                </div>
              </form>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>
</body>
</html>