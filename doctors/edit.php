<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/header.php';
require_role(['admin']);

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM doctors WHERE id = ?");
$stmt->execute([$id]);
$doc = $stmt->fetch();
if (!$doc) { echo "<div class='alert alert-danger'>Doctor not found.</div>"; require_once __DIR__ . '/../includes/footer.php'; exit; }

$errors = [];
$full_name = (string)$doc['full_name'];
$specialty = (string)$doc['specialty'];
$phone = (string)($doc['phone'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $full_name = trim((string)($_POST['full_name'] ?? ''));
  $specialty = trim((string)($_POST['specialty'] ?? ''));
  $phone = trim((string)($_POST['phone'] ?? ''));

  if ($full_name === '') $errors[] = "Full name required.";
  if ($specialty === '') $errors[] = "Specialty required.";

  if (!$errors) {
    $stmt = $pdo->prepare("UPDATE doctors SET full_name=?, specialty=?, phone=? WHERE id=?");
    $stmt->execute([$full_name, $specialty, $phone ?: null, $id]);
    redirect('/doctor-system/doctors/index.php');
  }
}
?>
<div class="card shadow-sm">
  <div class="card-body">
    <h5 class="mb-3">Edit doctor</h5>

    <?php if ($errors): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Full name</label>
        <input class="form-control" name="full_name" value="<?= e($full_name) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label">Specialty</label>
        <input class="form-control" name="specialty" value="<?= e($specialty) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label">Phone</label>
        <input class="form-control" name="phone" value="<?= e($phone) ?>">
      </div>
      <div class="col-12 d-flex gap-2">
        <button class="btn btn-primary">Update</button>
        <a class="btn btn-outline-secondary" href="/doctor-system/doctors/index.php">Cancel</a>
      </div>
    </form>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>