<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/header.php';

$u = current_user();
$doctorId = (int)($u['doctor_id'] ?? 0);
$q = trim((string)($_GET['q'] ?? ''));

if ($u['role'] === 'admin') {
  if ($q !== '') {
    $like = "%{$q}%";
    $stmt = $pdo->prepare("
      SELECT p.*, d.full_name AS doctor_name
      FROM patients p JOIN doctors d ON d.id=p.doctor_id
      WHERE p.full_name LIKE ? OR p.email LIKE ? OR p.phone LIKE ?
      ORDER BY p.id DESC
    ");
    $stmt->execute([$like,$like,$like]);
  } else {
    $stmt = $pdo->query("
      SELECT p.*, d.full_name AS doctor_name
      FROM patients p JOIN doctors d ON d.id=p.doctor_id
      ORDER BY p.id DESC
    ");
  }
} else {
  if ($q !== '') {
    $like = "%{$q}%";
    $stmt = $pdo->prepare("
      SELECT * FROM patients
      WHERE doctor_id = ? AND (full_name LIKE ? OR email LIKE ? OR phone LIKE ?)
      ORDER BY id DESC
    ");
    $stmt->execute([$doctorId,$like,$like,$like]);
  } else {
    $stmt = $pdo->prepare("SELECT * FROM patients WHERE doctor_id = ? ORDER BY id DESC");
    $stmt->execute([$doctorId]);
  }
}
$patients = $stmt->fetchAll();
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
  }

  /* ===== PANEL ===== */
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

  /* ===== SEARCH ===== */
  .control,
  .input-group-text{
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

  .chips{
    display:flex;
    gap:8px;
    flex-wrap:wrap;
    margin-top: 10px;
  }
  .chip{
    display:inline-flex;
    align-items:center;
    gap:8px;
    border-radius: 999px;
    padding: .38rem .65rem;
    border: 1px solid rgba(255,255,255,.14);
    background: rgba(0,0,0,.14);
    color: rgba(255,255,255,.78);
    font-size: .8rem;
    font-weight: 900;
  }

  /* ===== TABLE (row cards) ===== */
  .table-wrap{
    border-radius: var(--r-xl);
    border: 1px solid rgba(255,255,255,.10);
    background: rgba(0,0,0,.10);
    overflow:hidden;
  }
  .table{
    color: rgba(255,255,255,.88) !important;
    margin:0;
    border-collapse: separate !important;
    border-spacing: 0 12px;
  }
  .table thead th{
    position: sticky;
    top: 0;
    z-index: 3;
    background: rgba(0,0,0,.55) !important;
    border-bottom: 1px solid rgba(255,255,255,.10) !important;
    color: rgba(255,255,255,.70) !important;
    font-size: .82rem;
    font-weight: 950;
    letter-spacing: .35px;
    padding: 14px 14px;
  }
  .table tbody td{
    border: 0 !important;
    padding: 16px 16px;
    vertical-align: middle;
    background: rgba(255,255,255,.06) !important;
    box-shadow: 0 18px 45px rgba(0,0,0,.35);
    color: rgba(255,255,255,.90) !important;
  }
  .table tbody tr:hover td{
    background: rgba(249,115,22,.07) !important;
    transform: translateY(-1px);
    transition: .15s ease;
  }
  .table tbody tr td:first-child{
    border-top-left-radius: 22px;
    border-bottom-left-radius: 22px;
  }
  .table tbody tr td:last-child{
    border-top-right-radius: 22px;
    border-bottom-right-radius: 22px;
  }

  .id-bubble{
    width: 44px;height: 44px;border-radius: 999px;
    display:inline-flex;align-items:center;justify-content:center;
    font-weight: 950;
    color: rgba(255,255,255,.85);
    background: rgba(255,255,255,.12);
    border: 1px solid rgba(255,255,255,.16);
  }

  .name{
    color: rgba(255,255,255,.96) !important;
    font-weight: 950;
    font-size: 1.02rem;
  }
  .sub{
    color: rgba(255,255,255,.62) !important;
    font-size: .85rem;
  }

  .doc-chip{
    display:inline-flex; align-items:center; gap:8px;
    border-radius: 999px;
    padding:.42rem .7rem;
    border: 1px solid rgba(255,255,255,.14);
    background: rgba(0,0,0,.14);
    color: rgba(255,255,255,.84) !important;
    font-weight: 900;
    font-size:.8rem;
  }

  .muted{ color: rgba(255,255,255,.70) !important; }

  .btn-mini{
    border-radius: 14px;
    padding: .62rem .9rem;
    font-weight: 950;
    border: 1px solid rgba(255,255,255,.14);
    background: rgba(0,0,0,.12);
    color: rgba(255,255,255,.90) !important;
    white-space: nowrap;
    display:inline-flex;
    align-items:center;
    gap:.45rem;
  }
  .btn-mini:hover{
    background: rgba(0,0,0,.20);
    color: rgba(255,255,255,.98) !important;
    border-color: rgba(255,255,255,.18);
  }
  .btn-mini-danger{
    background: transparent !important;
    border-color: rgba(239,68,68,.40) !important;
    color: rgba(239,68,68,.95) !important;
  }
  .btn-mini-danger:hover{
    background: rgba(239,68,68,.10) !important;
    border-color: rgba(239,68,68,.55) !important;
  }

  .empty{
    border:1px dashed rgba(255,255,255,.18);
    border-radius: var(--r-xl);
    padding: 24px;
    text-align:center;
    color: rgba(255,255,255,.72);
    background: rgba(0,0,0,.10);
  }

  @media (max-width: 576px){
    .actions-stack{ display:flex; flex-direction:column; gap:8px; align-items:flex-end; }
    .table{ border-spacing: 0 10px; }
  }
</style>

<!-- HERO -->
<div class="panel mb-3">
  <div class="panel-head">
    <div style="position:relative; z-index:1;">
      <h5 class="panel-title">Patients</h5>
      <div class="panel-sub">
        <?= $u['role']==='admin' ? 'All patients' : 'My patients' ?> • search and manage patient records
      </div>
    </div>

    <div class="d-flex gap-2 flex-wrap" style="position:relative; z-index:1;">
      <?php if ($q !== ''): ?>
        <a class="btn btn-ghost" href="/doctor-system/patients/index.php">
          <i class="bi bi-x-lg me-1"></i>Clear
        </a>
      <?php endif; ?>
      <a class="btn btn-outline-accent" href="/doctor-system/patients/index.php">
        <i class="bi bi-arrow-clockwise me-1"></i>Refresh
      </a>
      <a class="btn btn-accent" href="/doctor-system/patients/add.php">
        <i class="bi bi-plus-lg me-1"></i>Add patient
      </a>
    </div>
  </div>

  <div class="panel-body">
    <form method="get">
      <div class="row g-2 align-items-center">
        <div class="col-lg-10">
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input class="form-control control" name="q" value="<?= e($q) ?>" placeholder="Search by name, email, phone...">
          </div>
        </div>
        <div class="col-lg-2 d-grid">
          <button class="btn btn-outline-accent" style="padding:.9rem 0;border-radius:14px;">
            <i class="bi bi-funnel me-1"></i>Search
          </button>
        </div>
      </div>

      <?php if ($q !== ''): ?>
        <div class="chips">
          <span class="chip"><i class="bi bi-search"></i><?= e($q) ?></span>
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
      <p class="panel-sub"><?= count($patients) ?> patient(s)</p>
    </div>
  </div>

  <div class="panel-body">
    <?php if (!$patients): ?>
      <div class="empty">
        <div class="mb-2"><i class="bi bi-people fs-2"></i></div>
        <div class="fw-semibold" style="color:rgba(255,255,255,.9)">No patients found</div>
        <div class="small" style="color:rgba(255,255,255,.62)">Try changing search or add a new patient.</div>
        <div class="mt-3">
          <a class="btn btn-accent" href="/doctor-system/patients/add.php">
            <i class="bi bi-plus-lg me-1"></i>Add patient
          </a>
        </div>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <div class="table-responsive" style="max-height: 70vh; padding: 6px 8px 12px;">
          <table class="table align-middle mb-0">
            <thead>
              <tr>
                <th style="width:90px">ID</th>
                <th>Patient</th>
                <?php if ($u['role'] === 'admin'): ?><th>Doctor</th><?php endif; ?>
                <th>Email</th>
                <th>Phone</th>
                <th class="text-end" style="width:240px">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($patients as $p): ?>
                <tr>
                  <td><span class="id-bubble">#<?= (int)$p['id'] ?></span></td>

                  <td>
                    <div class="name"><?= e($p['full_name']) ?></div>
                    <div class="sub"><i class="bi bi-person-heart me-1"></i>Patient record</div>
                  </td>

                  <?php if ($u['role'] === 'admin'): ?>
                    <td>
                      <span class="doc-chip">
                        <i class="bi bi-person-badge"></i><?= e($p['doctor_name']) ?>
                      </span>
                    </td>
                  <?php endif; ?>

                  <td class="muted"><?= e($p['email'] ?? '') ?></td>
                  <td class="muted"><?= e($p['phone'] ?? '') ?></td>

                  <td class="text-end">
                    <div class="d-inline-flex gap-2 actions-stack">
                      <a class="btn-mini" href="/doctor-system/patients/edit.php?id=<?= (int)$p['id'] ?>">
                        <i class="bi bi-pencil-square"></i> Edit
                      </a>
                      <a class="btn-mini btn-mini-danger" href="/doctor-system/patients/delete.php?id=<?= (int)$p['id'] ?>"
                         onclick="return confirm('Delete this patient?');">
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