<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/includes/header.php';

$u = current_user();
$doctorId = (int)($u['doctor_id'] ?? 0);

if ($u['role'] === 'doctor' && $doctorId <= 0) {
  echo "<div class='alert alert-danger'>Doctor profile missing.</div>";
  require_once __DIR__ . '/includes/footer.php';
  exit;
}

// Counts
if ($u['role'] === 'admin') {
  $doctorsCount  = (int)$pdo->query("SELECT COUNT(*) c FROM doctors")->fetch()['c'];
  $patientsCount = (int)$pdo->query("SELECT COUNT(*) c FROM patients")->fetch()['c'];
  $apptsCount    = (int)$pdo->query("SELECT COUNT(*) c FROM appointments")->fetch()['c'];
} else {
  $stmt = $pdo->prepare("SELECT COUNT(*) c FROM patients WHERE doctor_id = ?");
  $stmt->execute([$doctorId]);
  $patientsCount = (int)$stmt->fetch()['c'];

  $stmt = $pdo->prepare("SELECT COUNT(*) c FROM appointments WHERE doctor_id = ?");
  $stmt->execute([$doctorId]);
  $apptsCount = (int)$stmt->fetch()['c'];

  $doctorsCount = 1;
}

// Appointments per month (last 6 months)
$labels = [];
$data = [];
$now = new DateTimeImmutable('first day of this month');
for ($i = 5; $i >= 0; $i--) {
  $m = $now->sub(new DateInterval("P{$i}M"));
  $start = $m->format('Y-m-01 00:00:00');
  $end = $m->modify('last day of this month')->format('Y-m-t 23:59:59');
  $labels[] = $m->format('M Y');

  if ($u['role'] === 'admin') {
    $stmt = $pdo->prepare("SELECT COUNT(*) c FROM appointments WHERE starts_at BETWEEN ? AND ?");
    $stmt->execute([$start, $end]);
  } else {
    $stmt = $pdo->prepare("SELECT COUNT(*) c FROM appointments WHERE doctor_id = ? AND starts_at BETWEEN ? AND ?");
    $stmt->execute([$doctorId, $start, $end]);
  }
  $data[] = (int)$stmt->fetch()['c'];
}

// Upcoming appointments (next 7)
if ($u['role'] === 'admin') {
  $stmt = $pdo->prepare("
    SELECT a.*, p.full_name AS patient_name, d.full_name AS doctor_name
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN doctors d ON d.id = a.doctor_id
    WHERE a.starts_at >= NOW()
    ORDER BY a.starts_at ASC
    LIMIT 7
  ");
  $stmt->execute();
} else {
  $stmt = $pdo->prepare("
    SELECT a.*, p.full_name AS patient_name
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    WHERE a.doctor_id = ? AND a.starts_at >= NOW()
    ORDER BY a.starts_at ASC
    LIMIT 7
  ");
  $stmt->execute([$doctorId]);
}
$upcoming = $stmt->fetchAll();

$roleLabel = $u['role'] === 'admin' ? 'Admin' : 'Doctor';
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

    --r-xl: 26px;
    --r-lg: 18px;

    --shadow: 0 26px 80px rgba(0,0,0,.55);
    --shadow2: 0 14px 40px rgba(0,0,0,.45);
  }

  body{
    background:
      radial-gradient(900px 520px at 18% 18%, rgba(249,115,22,.18), transparent 60%),
      radial-gradient(900px 520px at 82% 20%, rgba(251,146,60,.10), transparent 60%),
      radial-gradient(1100px 600px at 50% 95%, rgba(255,255,255,.05), transparent 65%),
      linear-gradient(180deg, var(--bg0), var(--bg1));
    color: var(--text);
  }

  /* HERO */
  .hero{
    border-radius: var(--r-xl);
    padding: 18px 18px;
    border: 1px solid var(--border);
    background: linear-gradient(180deg, var(--card2), rgba(255,255,255,.04));
    box-shadow: var(--shadow);
    backdrop-filter: blur(12px);
    position: relative;
    overflow: hidden;
  }
  .hero::before{
    content:"";
    position:absolute;
    inset:0 0 auto 0;
    height: 3px;
    background: linear-gradient(90deg, var(--accent), var(--accent2), rgba(255,255,255,.18));
    opacity:.95;
  }
  .hero::after{
    content:"";
    position:absolute;
    inset:-120px -120px auto -120px;
    height: 220px;
    background:
      radial-gradient(circle at 28% 55%, rgba(249,115,22,.20), transparent 60%),
      radial-gradient(circle at 72% 45%, rgba(255,255,255,.08), transparent 62%);
    filter: blur(18px);
    pointer-events:none;
  }

  .badge-soft{
    background: rgba(255,255,255,.08) !important;
    color: rgba(255,255,255,.82) !important;
    border: 1px solid rgba(255,255,255,.14);
    border-radius: 999px;
    padding: .35rem .6rem;
  }

  .hero-title{
    font-weight: 950;
    letter-spacing: .2px;
    font-size: 1.25rem;
    margin: 6px 0 0;
  }
  .hero-sub{
    color: var(--muted);
    margin: 0;
  }

  /* BUTTONS */
  .btn-accent{
    border:0;
    border-radius: 14px;
    padding: .65rem .9rem;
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
  .btn-outline-accent{
    border-radius: 14px;
    border: 1px solid rgba(249,115,22,.55);
    background: rgba(0,0,0,.14);
    color: rgba(255,255,255,.90);
  }
  .btn-outline-accent:hover{
    background: rgba(249,115,22,.08);
    border-color: rgba(249,115,22,.75);
    color: rgba(255,255,255,.95);
  }

  /* KPI */
  .kpi{
    border-radius: var(--r-xl);
    border: 1px solid rgba(255,255,255,.12);
    background:
      radial-gradient(420px 240px at 20% 0%, rgba(249,115,22,.14), transparent 62%),
      linear-gradient(180deg, var(--card2), rgba(255,255,255,.04));
    box-shadow: var(--shadow2);
    overflow:hidden;
    transition: transform .18s ease, box-shadow .18s ease;
    position: relative;
  }
  .kpi:hover{
    transform: translateY(-2px);
    box-shadow: 0 18px 52px rgba(0,0,0,.55);
  }
  .kpi::before{
    content:"";
    position:absolute;
    inset:0 0 auto 0;
    height: 2px;
    background: linear-gradient(90deg, rgba(249,115,22,.95), rgba(251,146,60,.65), rgba(255,255,255,.12));
    opacity:.9;
  }
  .kpi-label{ color: var(--muted); font-size: .85rem; }
  .kpi-value{ font-size: 2rem; font-weight: 950; letter-spacing: .2px; }
  .kpi-hint{ color: rgba(255,255,255,.55); font-size: .85rem; }

  .icon-pill{
    width: 48px; height: 48px;
    border-radius: 16px;
    display:grid;
    place-items:center;
    border: 1px solid rgba(249,115,22,.22);
    background: rgba(249,115,22,.12);
    color: rgba(255,255,255,.92);
  }

  /* PANELS */
  .panel{
    border-radius: var(--r-xl);
    border: 1px solid rgba(255,255,255,.12);
    background: linear-gradient(180deg, var(--card2), rgba(255,255,255,.04));
    box-shadow: var(--shadow2);
    backdrop-filter: blur(12px);
    overflow:hidden;
  }
  .panel-head{
    padding: 16px 16px 0 16px;
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap: 10px;
  }
  .panel-title{
    font-weight: 950;
    margin:0;
    letter-spacing:.2px;
  }
  .panel-sub{
    margin: 2px 0 0;
    color: var(--muted);
    font-size: .9rem;
  }
  .panel-body{ padding: 16px; }

  .chart-wrap{
    border-radius: var(--r-lg);
    border: 1px solid rgba(255,255,255,.12);
    background: rgba(0,0,0,.16);
    padding: 12px;
  }

  .appt-item{
    border-radius: var(--r-lg);
    border: 1px solid rgba(255,255,255,.12);
    background: rgba(0,0,0,.16);
    padding: 14px;
    margin-bottom: 10px;
    box-shadow: 0 10px 22px rgba(0,0,0,.22);
  }
  .appt-meta{ color: rgba(255,255,255,.60); font-size:.85rem; }
  .appt-status{
    border-radius: 999px;
    padding: .35rem .6rem;
    border: 1px solid rgba(255,255,255,.14);
    background: rgba(255,255,255,.08);
    color: rgba(255,255,255,.82);
    font-size: .75rem;
    letter-spacing: .6px;
  }

  .empty-state{
    border-radius: var(--r-lg);
    border: 1px dashed rgba(255,255,255,.18);
    background: rgba(0,0,0,.10);
    padding: 22px;
    text-align:center;
    color: rgba(255,255,255,.70);
  }
</style>

<div class="row g-3">

  <!-- HERO (NO BRAND) -->
  <div class="col-12">
    <div class="hero d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3">
      <div style="position:relative; z-index:1;">
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <span class="badge-soft"><?= e($roleLabel) ?></span>
        </div>
        <div class="hero-title">Dashboard</div>
        <p class="hero-sub">Overview, key metrics & upcoming schedule</p>
      </div>

      <div class="d-flex gap-2" style="position:relative; z-index:1;">
        <a class="btn btn-outline-accent" href="/doctor-system/patients/index.php">
          <i class="bi bi-people me-1"></i> Patients
        </a>
        <a class="btn btn-accent" href="/doctor-system/appointments/add.php">
          <i class="bi bi-plus-lg me-1"></i> New appointment
        </a>
      </div>
    </div>
  </div>

  <!-- KPI -->
  <div class="col-md-4">
    <div class="kpi p-4 d-flex justify-content-between align-items-center">
      <div>
        <div class="kpi-label">Doctors</div>
        <div class="kpi-value"><?= (int)$doctorsCount ?></div>
        <div class="kpi-hint">Total available</div>
      </div>
      <div class="icon-pill"><i class="bi bi-person-badge fs-4"></i></div>
    </div>
  </div>

  <div class="col-md-4">
    <div class="kpi p-4 d-flex justify-content-between align-items-center">
      <div>
        <div class="kpi-label">Patients</div>
        <div class="kpi-value"><?= (int)$patientsCount ?></div>
        <div class="kpi-hint"><?= $u['role']==='admin' ? 'All patients' : 'Your patients' ?></div>
      </div>
      <div class="icon-pill"><i class="bi bi-people fs-4"></i></div>
    </div>
  </div>

  <div class="col-md-4">
    <div class="kpi p-4 d-flex justify-content-between align-items-center">
      <div>
        <div class="kpi-label">Appointments</div>
        <div class="kpi-value"><?= (int)$apptsCount ?></div>
        <div class="kpi-hint"><?= $u['role']==='admin' ? 'All appointments' : 'Your appointments' ?></div>
      </div>
      <div class="icon-pill"><i class="bi bi-calendar-check fs-4"></i></div>
    </div>
  </div>

  <!-- CHART -->
  <div class="col-lg-7">
    <div class="panel">
      <div class="panel-head">
        <div>
          <p class="panel-title">Appointments (last 6 months)</p>
          <p class="panel-sub">Monthly overview</p>
        </div>
        <a class="btn btn-sm btn-outline-accent" href="/doctor-system/appointments/index.php">
          <i class="bi bi-arrow-right me-1"></i> View all
        </a>
      </div>
      <div class="panel-body">
        <div class="chart-wrap">
          <canvas id="apptsChart" height="120"></canvas>
        </div>
      </div>
    </div>
  </div>

  <!-- UPCOMING -->
  <div class="col-lg-5">
    <div class="panel">
      <div class="panel-head">
        <div>
          <p class="panel-title">Upcoming appointments</p>
          <p class="panel-sub">Next 7 scheduled</p>
        </div>
        <a class="btn btn-sm btn-accent" href="/doctor-system/appointments/add.php">
          <i class="bi bi-plus-lg"></i> Add
        </a>
      </div>

      <div class="panel-body">
        <?php if (!$upcoming): ?>
          <div class="empty-state">
            <div class="mb-2"><i class="bi bi-calendar2-x fs-2"></i></div>
            <div class="fw-semibold">No upcoming appointments</div>
            <div class="small" style="color:rgba(255,255,255,.60)">Create one to get started.</div>
          </div>
        <?php else: ?>
          <?php foreach ($upcoming as $a): ?>
            <?php
              $start = new DateTime($a['starts_at']);
              $end   = new DateTime($a['ends_at']);
              $status = (string)($a['status'] ?? 'scheduled');
            ?>
            <div class="appt-item">
              <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                  <div class="fw-semibold"><?= e($a['patient_name']) ?></div>
                  <div class="appt-meta mt-1">
                    <i class="bi bi-clock me-1"></i>
                    <?= e($start->format('d M Y H:i')) ?> – <?= e($end->format('H:i')) ?>
                    <?php if ($u['role'] === 'admin'): ?>
                      <span style="color:rgba(255,255,255,.50)"> • </span>
                      <i class="bi bi-person-badge me-1"></i>
                      Dr. <?= e($a['doctor_name']) ?>
                    <?php endif; ?>
                  </div>
                </div>
                <span class="appt-status text-uppercase"><?= e($status) ?></span>
              </div>

              <?php if (!empty($a['reason'])): ?>
                <div class="small mt-2" style="color:rgba(255,255,255,.78)">
                  <i class="bi bi-chat-left-text me-1" style="color:rgba(255,255,255,.55)"></i>
                  <?= e($a['reason']) ?>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div>

<!-- Chart.js (safe include if header.php s'e ka) -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

<script>
const labels = <?= json_encode($labels) ?>;
const data = <?= json_encode($data) ?>;

const el = document.getElementById('apptsChart');
if (el && window.Chart) {
  new Chart(el, {
    type: 'bar',
    data: {
      labels,
      datasets: [{
        label: 'Appointments',
        data,
        borderRadius: 10
      }]
    },
    options: {
      responsive: true,
      plugins: {
        legend: { labels: { color: 'rgba(255,255,255,.78)' } }
      },
      scales: {
        x: {
          ticks: { color: 'rgba(255,255,255,.68)' },
          grid: { color: 'rgba(255,255,255,.08)' }
        },
        y: {
          beginAtZero: true,
          ticks: { color: 'rgba(255,255,255,.68)' },
          grid: { color: 'rgba(255,255,255,.08)' }
        }
      }
    }
  });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>