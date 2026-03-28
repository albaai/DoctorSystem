<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/header.php';
require_role(['admin']);

$q = trim((string)($_GET['q'] ?? ''));

if ($q !== '') {
  $stmt = $pdo->prepare("SELECT * FROM doctors WHERE full_name LIKE ? OR specialty LIKE ? ORDER BY id DESC");
  $like = "%{$q}%";
  $stmt->execute([$like, $like]);
} else {
  $stmt = $pdo->query("SELECT * FROM doctors ORDER BY id DESC");
}
$doctors = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h5 class="mb-0">Doctors</h5>
    <div class="text-muted small">Search + manage</div>
  </div>
  <a class="btn btn-primary" href="/doctor-system/doctors/add.php"><i class="bi bi-plus"></i> Add doctor</a>
</div>

<form class="row g-2 mb-3" method="get">
  <div class="col-md-10">
    <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search by name or specialty...">
  </div>
  <div class="col-md-2 d-grid">
    <button class="btn btn-outline-dark"><i class="bi bi-search"></i> Search</button>
  </div>
</form>

<div class="card shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr>
            <th>#</th>
            <th>Name</th>
            <th>Specialty</th>
            <th>Phone</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($doctors as $d): ?>
            <tr>
              <td><?= (int)$d['id'] ?></td>
              <td><?= e($d['full_name']) ?></td>
              <td><?= e($d['specialty']) ?></td>
              <td><?= e($d['phone'] ?? '') ?></td>
              <td class="text-end">
                <a class="btn btn-sm btn-outline-primary" href="/doctor-system/doctors/edit.php?id=<?= (int)$d['id'] ?>">Edit</a>
                <a class="btn btn-sm btn-outline-danger" href="/doctor-system/doctors/delete.php?id=<?= (int)$d['id'] ?>"
                   onclick="return confirm('Delete this doctor? This will also delete patients/appointments via cascade.');">Delete</a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$doctors): ?>
            <tr><td colspan="5" class="text-muted">No doctors found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>