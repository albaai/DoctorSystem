<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/header.php';

$u = current_user();
$doctorId = (int)($u['doctor_id'] ?? 0);

$id = (int)($_GET['id'] ?? 0);

if ($u['role'] === 'admin') {
  $stmt = $pdo->prepare("SELECT * FROM appointments WHERE id = ?");
  $stmt->execute([$id]);
} else {
  $stmt = $pdo->prepare("SELECT * FROM appointments WHERE id = ? AND doctor_id = ?");
  $stmt->execute([$id, $doctorId]);
}
$a = $stmt->fetch();
if (!$a) {
  echo "<div class='alert alert-danger'>Appointment not found.</div>";
  require_once __DIR__ . '/../includes/footer.php';
  exit;
}

$errors = [];
$selectedDoctorId = (int)$a['doctor_id'];
$patient_id = (string)$a['patient_id'];
$starts_at = (new DateTime($a['starts_at']))->format('Y-m-d\TH:i');
$ends_at   = (new DateTime($a['ends_at']))->format('Y-m-d\TH:i');
$reason = (string)($a['reason'] ?? '');
$status = (string)$a['status'];

$doctors = [];
if ($u['role'] === 'admin') {
  $doctors = $pdo->query("SELECT id, full_name, specialty FROM doctors ORDER BY full_name ASC")->fetchAll();
}

function load_patients2(PDO $pdo, array $u, int $doctorId, int $selectedDoctorId): array {
  $target = ($u['role'] === 'admin') ? $selectedDoctorId : $doctorId;
  $stmt = $pdo->prepare("SELECT id, full_name FROM patients WHERE doctor_id = ? ORDER BY full_name ASC");
  $stmt->execute([$target]);
  return $stmt->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if ($u['role'] === 'admin') {
    $selectedDoctorId = (int)($_POST['doctor_id'] ?? 0);
    if ($selectedDoctorId <= 0) $errors[] = "Select doctor.";
  }

  $patient_id = trim((string)($_POST['patient_id'] ?? ''));
  $starts_at  = trim((string)($_POST['starts_at'] ?? ''));
  $ends_at    = trim((string)($_POST['ends_at'] ?? ''));
  $reason     = trim((string)($_POST['reason'] ?? ''));
  $status     = trim((string)($_POST['status'] ?? 'Scheduled'));

  if ($patient_id === '') $errors[] = "Select patient.";
  if ($starts_at === '' || $ends_at === '') $errors[] = "Start and end required.";

  if (!$errors) {
    $st = DateTime::createFromFormat('Y-m-d\TH:i', $starts_at);
    $en = DateTime::createFromFormat('Y-m-d\TH:i', $ends_at);
    if (!$st || !$en) {
      $errors[] = "Invalid date/time format.";
    } elseif ($en <= $st) {
      $errors[] = "End must be after start.";
    } else {
      $targetDoctor = ($u['role'] === 'admin') ? $selectedDoctorId : $doctorId;

      $stmt = $pdo->prepare("
        SELECT COUNT(*) c FROM appointments
        WHERE doctor_id = ?
          AND id <> ?
          AND status <> 'Cancelled'
          AND (starts_at < ? AND ends_at > ?)
      ");
      $stmt->execute([
        $targetDoctor,
        $id,
        $en->format('Y-m-d H:i:s'),
        $st->format('Y-m-d H:i:s')
      ]);
      if ((int)$stmt->fetch()['c'] > 0) $errors[] = "Time overlaps with another appointment.";
    }
  }

  if (!$errors) {
    $targetDoctor = ($u['role'] === 'admin') ? $selectedDoctorId : $doctorId;

    $stmt = $pdo->prepare("
      UPDATE appointments
      SET doctor_id=?, patient_id=?, starts_at=?, ends_at=?, reason=?, status=?
      WHERE id=?
    ");
    $stmt->execute([
      $targetDoctor,
      (int)$patient_id,
      DateTime::createFromFormat('Y-m-d\TH:i', $starts_at)->format('Y-m-d H:i:s'),
      DateTime::createFromFormat('Y-m-d\TH:i', $ends_at)->format('Y-m-d H:i:s'),
      $reason ?: null,
      in_array($status, ['Scheduled','Completed','Cancelled'], true) ? $status : 'Scheduled',
      $id
    ]);
    redirect('/doctor-system/appointments/index.php');
  }
}

$patients = load_patients2($pdo, $u, $doctorId, $selectedDoctorId);
?>

<style>
  :root{
    --card: rgba(255,255,255,.06);
    --card2: rgba(255,255,255,.085);
    --border: rgba(255,255,255,.12);
    --text: rgba(255,255,255,.92);
    --muted: rgba(255,255,255,.62);
    --accent:#F97316;
    --accent2:#FB923C;
    --shadow2: 0 14px 40px rgba(0,0,0,.45);
    --r-xl: 26px;
    --r-lg: 18px;
  }

  .panel{
    border-radius: var(--r-xl);
    border: 1px solid var(--border);
    background: linear-gradient(180deg, var(--card2), rgba(255,255,255,.035));
    box-shadow: var(--shadow2);
    backdrop-filter: blur(12px);
    overflow:hidden;
    position: relative;
    margin-bottom: 14px;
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
    justify-content:space-between;
    gap:12px;
    flex-wrap:wrap;
    align-items:flex-start;
  }
  .title{
    margin:0;
    font-weight: 950;
    letter-spacing:.2px;
  }
  .sub{
    margin: 2px 0 0;
    color: var(--muted);
    font-size: .92rem;
  }
  .panel-body{ padding: 16px; }

  .control, .input-group-text{
    border-radius: 14px !important;
    border: 1px solid rgba(255,255,255,.12) !important;
    background: rgba(0,0,0,.16) !important;
    color: rgba(255,255,255,.90) !important;
    padding: .9rem 1rem;
  }
  .control::placeholder{ color: rgba(255,255,255,.45); }
  .control:focus{
    box-shadow: 0 0 0 .22rem rgba(249,115,22,.18) !important;
    border-color: rgba(249,115,22,.55) !important;
    background: rgba(0,0,0,.20) !important;
    color: rgba(255,255,255,.92) !important;
  }
  .form-label{
    color: rgba(255,255,255,.82);
    font-weight: 900;
    margin-bottom: 8px;
  }
  .form-text{ color: rgba(255,255,255,.55) !important; }

  .btn-accent{
    border:0;
    border-radius: 14px;
    padding: .75rem 1rem;
    font-weight: 950;
    color: #0B0C12 !important;
    background: linear-gradient(90deg, var(--accent), var(--accent2));
    box-shadow: 0 16px 34px rgba(249,115,22,.18);
    transition: transform .15s ease, box-shadow .15s ease, filter .15s ease;
  }
  .btn-accent:hover{
    transform: translateY(-1px);
    filter: saturate(1.05);
    box-shadow: 0 22px 44px rgba(249,115,22,.22);
  }
  .btn-ghost{
    border-radius: 14px;
    border: 1px solid rgba(255,255,255,.14);
    background: rgba(0,0,0,.12);
    color: rgba(255,255,255,.86);
    padding: .75rem 1rem;
    font-weight: 950;
  }
  .btn-ghost:hover{
    background: rgba(0,0,0,.20);
    border-color: rgba(255,255,255,.18);
    color: rgba(255,255,255,.95);
  }

  /* ✅ FIX: Back & New buttons (header actions) */
  .header-actions{
    display:flex;
    gap:10px;
    align-items:center;
    flex-wrap:wrap;
  }
  .action-btn{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:10px;
    height:44px;
    padding: 0 14px;
    border-radius: 14px;
    font-weight: 950;
    letter-spacing: .2px;
    border: 1px solid rgba(255,255,255,.14);
    background: rgba(0,0,0,.14);
    color: rgba(255,255,255,.88);
    transition: transform .15s ease, background .15s ease, border-color .15s ease, box-shadow .15s ease;
    text-decoration:none;
    user-select:none;
    white-space:nowrap;
  }
  .action-btn:hover{
    transform: translateY(-1px);
    background: rgba(0,0,0,.20);
    border-color: rgba(255,255,255,.20);
    color: rgba(255,255,255,.96);
    box-shadow: 0 14px 30px rgba(0,0,0,.25);
    text-decoration:none;
  }
  .action-btn:focus{
    outline: none;
    box-shadow: 0 0 0 .22rem rgba(249,115,22,.18), 0 14px 30px rgba(0,0,0,.25);
    border-color: rgba(249,115,22,.55);
  }
  .action-btn--primary{
    border: 0;
    color: #0B0C12 !important;
    background: linear-gradient(90deg, var(--accent), var(--accent2));
    box-shadow: 0 16px 34px rgba(249,115,22,.18);
  }
  .action-btn--primary:hover{
    filter: saturate(1.05);
    box-shadow: 0 22px 44px rgba(249,115,22,.22);
  }
  .action-btn i{
    font-size: 1.05rem;
    line-height: 1;
  }
  @media (max-width: 520px){
    .panel-head{
      align-items:stretch;
    }
    .header-actions{
      width:100%;
    }
    .action-btn{
      flex:1;
    }
  }

  .alert{
    border-radius: 18px;
    border: 1px solid rgba(255,255,255,.14);
    background: rgba(0,0,0,.18);
    color: rgba(255,255,255,.90);
  }
  .alert-danger{ border-color: rgba(239,68,68,.28) !important; }

  .pill{
    display:inline-flex; align-items:center; gap:8px;
    border-radius: 999px;
    padding:.35rem .65rem;
    border: 1px solid rgba(255,255,255,.14);
    background: rgba(0,0,0,.12);
    color: rgba(255,255,255,.78);
    font-weight: 900;
    font-size:.8rem;
  }

  .help-card{
    border-radius: var(--r-xl);
    border: 1px solid rgba(255,255,255,.12);
    background: rgba(0,0,0,.12);
    padding: 14px;
  }
  .help-title{ font-weight: 950; margin:0 0 6px; }
  .help-text{ margin:0; color: rgba(255,255,255,.62); font-size:.9rem; line-height:1.35; }
</style>

<!-- HERO -->
<div class="panel">
  <div class="panel-head">
    <div>
      <div class="d-flex gap-2 flex-wrap mb-2">
        <span class="pill"><i class="bi bi-pencil-square"></i> Edit</span>
        <span class="pill"><i class="bi bi-hash"></i> #<?= (int)$id ?></span>
      </div>
      <h5 class="title">Edit appointment</h5>
      <p class="sub">Update schedule, patient and status.</p>
    </div>

    <!-- ✅ FIXED BUTTONS -->
    <div class="header-actions">
      <a class="action-btn" href="/doctor-system/appointments/index.php">
        <i class="bi bi-arrow-left"></i> Back
      </a>
      <a class="action-btn action-btn--primary" href="/doctor-system/appointments/add.php">
        <i class="bi bi-plus-lg"></i> New
      </a>
    </div>
  </div>

  <div class="panel-body">
    <?php if ($errors): ?>
      <div class="alert alert-danger">
        <div class="fw-semibold mb-2 d-flex align-items-center gap-2">
          <i class="bi bi-exclamation-triangle-fill"></i>
          <span>Please fix the following:</span>
        </div>
        <ul class="mb-0 ps-3">
          <?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?>
        </ul>
      </div>
      <div class="mb-3"></div>
    <?php endif; ?>

    <form method="post" class="row g-3">

      <?php if ($u['role'] === 'admin'): ?>
        <div class="col-lg-6">
          <label class="form-label">Doctor</label>
          <select class="form-select control" name="doctor_id" required onchange="this.form.submit()">
            <option value="">Select doctor...</option>
            <?php foreach ($doctors as $d): ?>
              <option value="<?= (int)$d['id'] ?>" <?= ((int)$d['id'] === (int)$selectedDoctorId) ? 'selected' : '' ?>>
                <?= e($d['full_name']) ?> — <?= e($d['specialty']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <div class="form-text">Changing doctor reloads patients list.</div>
        </div>
      <?php endif; ?>

      <div class="col-lg-6">
        <label class="form-label">Patient</label>
        <select class="form-select control" name="patient_id" required>
          <option value="">Select patient...</option>
          <?php foreach ($patients as $p): ?>
            <option value="<?= (int)$p['id'] ?>" <?= ((string)$p['id'] === (string)$patient_id) ? 'selected' : '' ?>>
              <?= e($p['full_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-lg-6">
        <label class="form-label">Starts at</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-clock"></i></span>
          <input class="form-control control" type="datetime-local" name="starts_at" value="<?= e($starts_at) ?>" required>
        </div>
      </div>

      <div class="col-lg-6">
        <label class="form-label">Ends at</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-clock-fill"></i></span>
          <input class="form-control control" type="datetime-local" name="ends_at" value="<?= e($ends_at) ?>" required>
        </div>
      </div>

      <div class="col-lg-6">
        <label class="form-label">Status</label>
        <select class="form-select control" name="status">
          <option value="Scheduled" <?= $status==='Scheduled'?'selected':'' ?>>Scheduled</option>
          <option value="Completed" <?= $status==='Completed'?'selected':'' ?>>Completed</option>
          <option value="Cancelled" <?= $status==='Cancelled'?'selected':'' ?>>Cancelled</option>
        </select>
      </div>

      <div class="col-lg-6">
        <div class="help-card h-100">
          <p class="help-title"><i class="bi bi-shield-check me-1"></i> Overlap protection</p>
          <p class="help-text">System checks if another appointment exists for this doctor in the same time window (excluding Cancelled).</p>
        </div>
      </div>

      <div class="col-12">
        <label class="form-label">Reason (optional)</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-chat-left-text"></i></span>
          <input class="form-control control" name="reason" value="<?= e($reason) ?>" placeholder="e.g., Checkup, Flu symptoms...">
        </div>
      </div>

      <div class="col-12 d-flex flex-wrap gap-2">
        <button class="btn btn-accent" type="submit">
          <i class="bi bi-check2-circle me-1"></i>Update
        </button>
        <a class="btn btn-ghost" href="/doctor-system/appointments/index.php">
          <i class="bi bi-x-lg me-1"></i>Cancel
        </a>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>