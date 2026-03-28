<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/header.php';

$u = current_user();
$doctorId = (int)($u['doctor_id'] ?? 0);

$q = trim((string)($_GET['q'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));
$date = trim((string)($_GET['date'] ?? ''));

$where = [];
$params = [];

if ($u['role'] !== 'admin') {
  $where[] = "a.doctor_id = ?";
  $params[] = $doctorId;
}

if ($q !== '') {
  $where[] = "(p.full_name LIKE ? OR a.reason LIKE ?)";
  $like = "%{$q}%";
  $params[] = $like;
  $params[] = $like;
}

if ($status !== '') {
  $where[] = "a.status = ?";
  $params[] = $status;
}

if ($date !== '') {
  $where[] = "DATE(a.starts_at) = ?";
  $params[] = $date;
}

$sql = "
  SELECT a.*, p.full_name AS patient_name, d.full_name AS doctor_name
  FROM appointments a
  JOIN patients p ON p.id = a.patient_id
  JOIN doctors d ON d.id = a.doctor_id
";
if ($where) $sql .= " WHERE " . implode(" AND ", $where);
$sql .= " ORDER BY a.starts_at DESC LIMIT 200";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

function status_badge_class(string $s): string {
  return match ($s) {
    'Scheduled' => 'st st-scheduled',
    'Completed' => 'st st-completed',
    'Cancelled' => 'st st-cancelled',
    default => 'st st-default',
  };
}

function has_filters(string $q, string $status, string $date): bool {
  return $q !== '' || $status !== '' || $date !== '';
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

    --shadow: 0 26px 80px rgba(0,0,0,.55);
    --shadow2: 0 14px 40px rgba(0,0,0,.45);

    --r-xl: 26px;
    --r-lg: 18px;
  }

  /* ===== SECTION CARD ===== */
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
    color:#fff;
  }
  .panel-sub{
    margin: 2px 0 0;
    color: rgba(255,255,255,.72);
    font-size: .9rem;
  }
  .panel-body{ padding: 16px; }

  /* ===== BUTTONS ===== */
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
    padding: .7rem 1rem;
    font-weight: 900;
    white-space: nowrap;
  }
  .btn-outline-accent:hover{
    background: rgba(249,115,22,.08);
    border-color: rgba(249,115,22,.75);
    color: rgba(255,255,255,.95);
  }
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

  /* ===== FILTERS ===== */
  .filters{ display:grid; gap: 10px; }
  .control,
  .filters .input-group-text{
    border-radius: 14px !important;
    border: 1px solid rgba(255,255,255,.12) !important;
    background: rgba(0,0,0,.16) !important;
    color: rgba(255,255,255,.92) !important;
    padding: .9rem 1rem;
  }
  .control::placeholder{ color: rgba(255,255,255,.45); }
  .control:focus{
    box-shadow: 0 0 0 .22rem rgba(249,115,22,.18) !important;
    border-color: rgba(249,115,22,.55) !important;
    background: rgba(0,0,0,.20) !important;
    color: rgba(255,255,255,.98) !important;
  }

  .chips{ display:flex; gap:8px; flex-wrap:wrap; margin-top: 10px; }
  .chip{
    display:inline-flex; align-items:center; gap:8px;
    border-radius: 999px;
    padding: .38rem .65rem;
    border: 1px solid rgba(255,255,255,.14);
    background: rgba(0,0,0,.14);
    color: rgba(255,255,255,.85);
    font-size: .8rem;
    font-weight: 900;
  }

  /* ===== TABLE WRAP ===== */
  .table-wrap{
    border-radius: var(--r-xl);
    border: 1px solid rgba(255,255,255,.10);
    background: rgba(0,0,0,.10);
    overflow:hidden;
  }

  /* Make rows look like “cards” */
  .table{
    color: #ffffff !important;
    margin:0;
    border-collapse: separate !important;
    border-spacing: 0 12px;
  }
  .table thead th{
    position: sticky;
    top: 0;
    z-index: 3;
    background: rgba(0,0,0,.55);
    border-bottom: 1px solid rgba(255,255,255,.10);
    color: #ffffff !important; /* ✅ WHITE HEADERS */
    font-size: .82rem;
    font-weight: 950;
    letter-spacing: .35px;
    padding: 14px 14px;
  }

  .table tbody td{
    border: 0 !important;
    padding: 16px 16px;
    vertical-align: middle;
    background: rgba(255,255,255,.06);
    box-shadow: 0 18px 45px rgba(0,0,0,.35);
    color: #ffffff !important; /* ✅ WHITE CELLS */
  }
  .table tbody tr:hover td{
    background: rgba(255,255,255,.075);
    transform: translateY(-1px);
    transition: .15s ease;
    box-shadow: 0 25px 60px rgba(249,115,22,.08);
  }

  /* Rounded corners for “row card” */
  .table tbody tr td:first-child{
    border-top-left-radius: 22px;
    border-bottom-left-radius: 22px;
  }
  .table tbody tr td:last-child{
    border-top-right-radius: 22px;
    border-bottom-right-radius: 22px;
  }

  .muted{ color: rgba(255,255,255,.72) !important; }
  .reason-trunc{
    max-width: 380px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    color: rgba(255,255,255,.86) !important;
  }

  /* ID bubble */
  .id-bubble{
    width: 44px;
    height: 44px;
    border-radius: 999px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    font-weight: 950;
    color: #ffffff !important;
    background: rgba(255,255,255,.12);
    border: 1px solid rgba(255,255,255,.16);
  }

  /* Doctor chip ✅ WHITE TEXT */
  .doc-chip{
    display:inline-flex;
    align-items:center;
    gap:8px;
    border-radius: 999px;
    padding:.42rem .7rem;
    border: 1px solid rgba(255,255,255,.20);
    background: rgba(255,255,255,.08);
    color: #ffffff !important;
    font-weight: 900;
    font-size:.82rem;
  }

  /* Status pill + dot */
  .st{
    display:inline-flex;
    align-items:center;
    gap:.5rem;
    padding:.46rem .78rem;
    border-radius: 999px;
    font-weight: 950;
    font-size: .74rem;
    border: 1px solid transparent;
    letter-spacing: .6px;
    text-transform: uppercase;
    white-space: nowrap;
  }
  .st::before{
    content:"";
    width:8px;height:8px;border-radius:999px;display:inline-block;
  }

  .st-scheduled{
    background: rgba(251,146,60,.14);
    border-color: rgba(251,146,60,.22);
    color: #ffffff !important;
  }
  .st-scheduled::before{ background: rgba(251,146,60,.95); }

  .st-completed{
    background: rgba(34,197,94,.14);
    border-color: rgba(34,197,94,.22);
    color: rgba(34,197,94,.95) !important;
  }
  .st-completed::before{ background: rgba(34,197,94,.95); }

  .st-cancelled{
    background: rgba(239,68,68,.14);
    border-color: rgba(239,68,68,.22);
    color: rgba(239,68,68,.95) !important;
  }
  .st-cancelled::before{ background: rgba(239,68,68,.95); }

  .st-default{
    background: rgba(148,163,184,.14);
    border-color: rgba(148,163,184,.22);
    color: rgba(148,163,184,.95) !important;
  }
  .st-default::before{ background: rgba(148,163,184,.95); }

  /* Action buttons */
  .btn-mini{
    border-radius: 14px;
    padding: .62rem .9rem;
    font-weight: 950;
    border: 1px solid rgba(255,255,255,.14);
    background: rgba(0,0,0,.12);
    color: rgba(255,255,255,.92) !important;
    white-space: nowrap;
    display:inline-flex;
    align-items:center;
    gap:.45rem;
  }
  .btn-mini:hover{
    background: rgba(0,0,0,.20);
    color: #ffffff !important;
    border-color: rgba(255,255,255,.18);
  }

  .btn-mini-muted{
    background: rgba(255,255,255,.10);
    border-color: rgba(255,255,255,.14);
    color: #ffffff !important;
  }
  .btn-mini-muted:hover{
    background: rgba(255,255,255,.12);
    color: #ffffff !important;
  }

  .btn-mini-danger{
    background: transparent !important;
    border-color: rgba(239,68,68,.38) !important;
    color: rgba(239,68,68,.95) !important;
  }
  .btn-mini-danger:hover{
    background: rgba(239,68,68,.10) !important;
    border-color: rgba(239,68,68,.55) !important;
  }

  .btn-mini-disabled{
    opacity: .55;
    cursor: not-allowed;
    pointer-events: none;
  }

  /* EMPTY */
  .empty{
    border:1px dashed rgba(255,255,255,.18);
    border-radius: var(--r-xl);
    padding: 24px;
    text-align:center;
    color: rgba(255,255,255,.80);
    background: rgba(0,0,0,.10);
  }

  /* Responsive */
  @media (max-width: 576px){
    .reason-trunc{ max-width: 220px; }
    .actions-stack{
      display:flex;
      flex-direction:column;
      gap:8px;
      align-items:flex-end;
    }
    .table{ border-spacing: 0 10px; }
  }
</style>

<!-- HERO -->
<div class="panel mb-3">
  <div class="panel-head">
    <div style="position:relative; z-index:1;">
      <h5 class="panel-title">Appointments</h5>
      <div class="panel-sub">Search, filter and manage appointments</div>
    </div>

    <div class="d-flex gap-2 flex-wrap" style="position:relative; z-index:1;">
      <?php if (has_filters($q,$status,$date)): ?>
        <a class="btn btn-ghost" href="/doctor-system/appointments/index.php">
          <i class="bi bi-x-lg me-1"></i>Clear filters
        </a>
      <?php endif; ?>
      <a class="btn btn-outline-accent" href="/doctor-system/appointments/index.php">
        <i class="bi bi-arrow-clockwise me-1"></i>Refresh
      </a>
      <a class="btn btn-accent" href="/doctor-system/appointments/add.php">
        <i class="bi bi-plus-lg me-1"></i>Add appointment
      </a>
    </div>
  </div>

  <div class="panel-body">
    <!-- FILTERS -->
    <form method="get" class="filters">
      <div class="row g-2 align-items-center">
        <div class="col-lg-5">
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input class="form-control control" name="q" value="<?= e($q) ?>" placeholder="Search patient or reason...">
          </div>
        </div>

        <div class="col-lg-3">
          <select class="form-select control" name="status">
            <option value="">All statuses</option>
            <option value="Scheduled" <?= $status==='Scheduled'?'selected':'' ?>>Scheduled</option>
            <option value="Completed" <?= $status==='Completed'?'selected':'' ?>>Completed</option>
            <option value="Cancelled" <?= $status==='Cancelled'?'selected':'' ?>>Cancelled</option>
          </select>
        </div>

        <div class="col-lg-3">
          <input class="form-control control" type="date" name="date" value="<?= e($date) ?>">
        </div>

        <div class="col-lg-1 d-grid">
          <button class="btn btn-outline-accent" title="Apply filters" style="padding:.9rem 0;border-radius:14px;">
            <i class="bi bi-funnel"></i>
          </button>
        </div>
      </div>

      <?php if (has_filters($q,$status,$date)): ?>
        <div class="chips">
          <?php if ($q !== ''): ?><span class="chip"><i class="bi bi-search"></i><?= e($q) ?></span><?php endif; ?>
          <?php if ($status !== ''): ?><span class="chip"><i class="bi bi-flag"></i><?= e($status) ?></span><?php endif; ?>
          <?php if ($date !== ''): ?><span class="chip"><i class="bi bi-calendar3"></i><?= e($date) ?></span><?php endif; ?>
        </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<!-- LIST -->
<div class="panel">
  <div class="panel-head">
    <div style="position:relative; z-index:1;">
      <p class="panel-title" style="font-size:1rem;">Latest results</p>
      <p class="panel-sub"><?= count($rows) ?> result(s) • showing up to 200</p>
    </div>
  </div>

  <div class="panel-body">
    <?php if (!$rows): ?>
      <div class="empty">
        <div class="mb-2"><i class="bi bi-calendar2-x fs-2"></i></div>
        <div class="fw-semibold">No appointments found</div>
        <div class="small" style="color:rgba(255,255,255,.62)">Try changing filters or add a new appointment.</div>
        <div class="mt-3">
          <a class="btn btn-accent" href="/doctor-system/appointments/add.php">
            <i class="bi bi-plus-lg me-1"></i>Add appointment
          </a>
        </div>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <div class="table-responsive" style="max-height: 70vh; padding: 6px 8px 12px;">
          <table class="table align-middle">
            <thead>
              <tr>
                <th style="width:92px">ID</th>
                <th>Patient</th>
                <?php if ($u['role'] === 'admin'): ?><th>Doctor</th><?php endif; ?>
                <th style="width:210px">Starts</th>
                <th style="width:90px">Ends</th>
                <th style="width:170px">Status</th>
                <th>Reason</th>
                <th class="text-end" style="width:240px">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $a): ?>
                <?php
                  $start = new DateTime($a['starts_at']);
                  $end   = new DateTime($a['ends_at']);
                  $st    = (string)($a['status'] ?? '');
                  $canEdit = ($st !== 'Cancelled');
                ?>
                <tr>
                  <td>
                    <span class="id-bubble">#<?= (int)$a['id'] ?></span>
                  </td>

                  <td>
                    <div class="fw-semibold text-white" style="font-size:1.05rem; color:#fff !important;">
                      <?= e($a['patient_name']) ?>
                    </div>
                    <div class="small muted"><i class="bi bi-clipboard2-pulse me-1"></i>Appointment</div>
                  </td>

                  <?php if ($u['role'] === 'admin'): ?>
                    <td>
                      <span class="doc-chip">
                        <i class="bi bi-person-badge"></i><?= e($a['doctor_name']) ?>
                      </span>
                    </td>
                  <?php endif; ?>

                  <td class="muted">
                    <i class="bi bi-clock me-1"></i><?= e($start->format('d M Y H:i')) ?>
                  </td>

                  <td class="muted"><?= e($end->format('H:i')) ?></td>

                  <td>
                    <span class="<?= status_badge_class($st) ?>"><?= e($st) ?></span>
                  </td>

                  <td>
                    <div class="reason-trunc" title="<?= e((string)($a['reason'] ?? '')) ?>">
                      <?= e((string)($a['reason'] ?? '')) ?>
                    </div>
                  </td>

                  <td class="text-end">
                    <div class="d-inline-flex gap-2 actions-stack">
                      <?php if ($canEdit): ?>
                        <a class="btn-mini btn-mini-muted" href="/doctor-system/appointments/edit.php?id=<?= (int)$a['id'] ?>">
                          <i class="bi bi-pencil-square"></i> Edit
                        </a>
                      <?php else: ?>
                        <span class="btn-mini btn-mini-muted btn-mini-disabled" title="Cannot edit a cancelled appointment">
                          <i class="bi bi-pencil-square"></i> Edit
                        </span>
                      <?php endif; ?>

                      <a class="btn-mini btn-mini-danger" href="/doctor-system/appointments/delete.php?id=<?= (int)$a['id'] ?>"
                         onclick="return confirm('Delete this appointment?');">
                        <i class="bi bi-trash"></i> Delete
                      </a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>