<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/header.php';

$u = current_user();
$doctorId = (int)($u['doctor_id'] ?? 0);

$id = (int)($_GET['id'] ?? 0);

if ($u['role'] === 'admin') {
  $stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
  $stmt->execute([$id]);
} else {
  $stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ? AND doctor_id = ?");
  $stmt->execute([$id, $doctorId]);
}

$p = $stmt->fetch();
if (!$p) {
  echo "<div class='alert alert-danger'>Patient not found.</div>";
  require_once __DIR__ . '/../includes/footer.php';
  exit;
}

$errors = [];
$full_name = (string)$p['full_name'];
$email = (string)($p['email'] ?? '');
$phone = (string)($p['phone'] ?? '');
$dob = (string)($p['date_of_birth'] ?? '');
$gender = (string)($p['gender'] ?? '');
$notes = (string)($p['notes'] ?? '');
$assignedDoctorId = (int)$p['doctor_id'];

$doctors = [];
if ($u['role'] === 'admin') {
  $doctors = $pdo->query("SELECT id, full_name, specialty FROM doctors ORDER BY full_name ASC")->fetchAll();
}

function doctor_exists(PDO $pdo, int $id): bool {
  if ($id <= 0) return false;
  $st = $pdo->prepare("SELECT 1 FROM doctors WHERE id = ? LIMIT 1");
  $st->execute([$id]);
  return (bool)$st->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $full_name = trim((string)($_POST['full_name'] ?? ''));
  $email = trim((string)($_POST['email'] ?? ''));
  $phone = trim((string)($_POST['phone'] ?? ''));
  $dob = trim((string)($_POST['date_of_birth'] ?? ''));
  $gender = trim((string)($_POST['gender'] ?? ''));
  $notes = trim((string)($_POST['notes'] ?? ''));

  if ($full_name === '') $errors[] = "Full name required.";
  if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email.";

  if ($u['role'] === 'admin') {
    $assignedDoctorId = (int)($_POST['doctor_id'] ?? 0);
    if ($assignedDoctorId <= 0) $errors[] = "Please select a doctor.";
    if (!$errors && !doctor_exists($pdo, $assignedDoctorId)) $errors[] = "Selected doctor does not exist.";
  }

  if (!$errors) {
    $stmt = $pdo->prepare("
      UPDATE patients
      SET doctor_id=?, full_name=?, email=?, phone=?, date_of_birth=?, gender=?, notes=?
      WHERE id=?
    ");
    $stmt->execute([
      $assignedDoctorId,
      $full_name,
      $email !== '' ? $email : null,
      $phone !== '' ? $phone : null,
      $dob !== '' ? $dob : null,
      $gender !== '' ? $gender : null,
      $notes !== '' ? $notes : null,
      $id
    ]);
    redirect('/doctor-system/patients/index.php');
  }
}
?>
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

    --shadow2: 0 14px 40px rgba(0,0,0,.45);
    --r-xl: 26px;
  }

  .panel{
    border-radius: var(--r-xl);
    border: 1px solid var(--border);
    background: linear-gradient(180deg, var(--card2), rgba(255,255,255,.035));
    box-shadow: var(--shadow2);
    backdrop-filter: blur(12px);
    overflow:hidden;
    position: relative;
  }
  .panel::before{
    content:"";
    position:absolute;
    inset:0 0 auto 0;
    height:2px;
    background: linear-gradient(90deg, var(--accent), var(--accent2), rgba(255,255,255,.14));
    opacity:.9;
  }
  .panel-head{
    padding: 16px 16px 0 16px;
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap: 12px;
  }
  .panel-title{
    margin:0;
    font-weight: 950;
    letter-spacing: .2px;
    font-size: 1.1rem;
    color: var(--text);
  }
  .panel-sub{
    margin: 2px 0 0;
    color: var(--muted);
    font-size: .9rem;
  }
  .panel-body{ padding: 16px; }

  .btn-accent{
    border:0;
    border-radius: 14px;
    padding: .7rem 1rem;
    font-weight: 950;
    color: #0B0C12 !important;
    background: linear-gradient(90deg, var(--accent), var(--accent2));
    box-shadow: 0 16px 34px rgba(249,115,22,.18);
    transition: transform .15s ease, box-shadow .15s ease, filter .15s ease;
    white-space: nowrap;
  }
  .btn-accent:hover{ transform: translateY(-1px); filter: saturate(1.05); box-shadow: 0 22px 44px rgba(249,115,22,.22); }

  .btn-ghost{
    border-radius: 14px;
    border: 1px solid rgba(255,255,255,.14);
    background: rgba(0,0,0,.12);
    color: rgba(255,255,255,.86);
    padding: .7rem 1rem;
    font-weight: 900;
    white-space: nowrap;
  }
  .btn-ghost:hover{
    background: rgba(0,0,0,.20);
    border-color: rgba(255,255,255,.18);
    color: rgba(255,255,255,.95);
  }

  .control,
  .form-select{
    border-radius: 14px !important;
    border: 1px solid rgba(255,255,255,.12) !important;
    background: rgba(0,0,0,.16) !important;
    color: rgba(255,255,255,.92) !important;
    padding: .9rem 1rem;
  }
  .control::placeholder{ color: rgba(255,255,255,.45); }

  .control:focus,
  .form-select:focus{
    box-shadow: 0 0 0 .22rem rgba(249,115,22,.18) !important;
    border-color: rgba(249,115,22,.55) !important;
    background: rgba(0,0,0,.20) !important;
    color: rgba(255,255,255,.95) !important;
  }

  label.form-label{
    color: rgba(255,255,255,.72);
    font-weight: 900;
    margin-bottom: 6px;
  }

  .help{
    color: rgba(255,255,255,.55);
    font-size: .85rem;
  }

  .alert{
    border-radius: 18px;
    border: 1px solid rgba(255,255,255,.12);
    background: rgba(0,0,0,.18);
    color: rgba(255,255,255,.92);
  }
  .alert-danger{
    border-color: rgba(239,68,68,.35);
  }

  .divider{
    height:1px;
    background: rgba(255,255,255,.10);
    margin: 6px 0 2px;
  }
</style>

<div class="panel mb-3">
  <div class="panel-head">
    <div style="position:relative; z-index:1;">
      <h5 class="panel-title">Edit patient</h5>
      <div class="panel-sub">Update patient details and save changes</div>
    </div>
    <div class="d-flex gap-2 flex-wrap" style="position:relative; z-index:1;">
      <a class="btn btn-ghost" href="/doctor-system/patients/index.php">
        <i class="bi bi-arrow-left me-1"></i>Back
      </a>
    </div>
  </div>

  <div class="panel-body">
    <?php if ($errors): ?>
      <div class="alert alert-danger">
        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle me-1"></i>Please fix the following:</div>
        <ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>

    <form method="post" class="row g-3 mt-1">
      <?php if ($u['role'] === 'admin'): ?>
        <div class="col-md-6">
          <label class="form-label">Doctor</label>
          <select class="form-select" name="doctor_id" required>
            <option value="">Select doctor...</option>
            <?php foreach ($doctors as $d): ?>
              <option value="<?= (int)$d['id'] ?>" <?= ((int)$d['id'] === $assignedDoctorId) ? 'selected' : '' ?>>
                <?= e($d['full_name']) ?> — <?= e($d['specialty']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <div class="help mt-1">Only admins can re-assign a patient to another doctor.</div>
        </div>
      <?php endif; ?>

      <div class="col-md-6">
        <label class="form-label">Full name</label>
        <input class="form-control control" name="full_name" value="<?= e($full_name) ?>" required>
      </div>

      <div class="col-md-6">
        <label class="form-label">Email</label>
        <input class="form-control control" name="email" value="<?= e($email) ?>" placeholder="name@example.com">
      </div>

      <div class="col-md-6">
        <label class="form-label">Phone</label>
        <input class="form-control control" name="phone" value="<?= e($phone) ?>" placeholder="+389 ...">
      </div>

      <div class="col-md-4">
        <label class="form-label">Date of birth</label>
        <input class="form-control control" name="date_of_birth" type="date" value="<?= e($dob) ?>">
      </div>

      <div class="col-md-4">
        <label class="form-label">Gender</label>
        <select class="form-select" name="gender">
          <option value="">Select...</option>
          <option <?= $gender==='Male'?'selected':'' ?> value="Male">Male</option>
          <option <?= $gender==='Female'?'selected':'' ?> value="Female">Female</option>
          <option <?= $gender==='Other'?'selected':'' ?> value="Other">Other</option>
        </select>
      </div>

      <div class="col-12">
        <label class="form-label">Notes</label>
        <textarea class="form-control control" name="notes" rows="4" placeholder="Extra notes..."><?= e($notes) ?></textarea>
      </div>

      <div class="col-12">
        <div class="divider"></div>
      </div>

      <div class="col-12 d-flex flex-wrap gap-2">
        <button class="btn btn-accent">
          <i class="bi bi-save2 me-1"></i>Update
        </button>
        <a class="btn btn-ghost" href="/doctor-system/patients/index.php">
          <i class="bi bi-x-lg me-1"></i>Cancel
        </a>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>