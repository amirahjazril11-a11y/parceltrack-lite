<?php
/**
 * Assigns registered parcels to riders (Module M3, administrator only).
 */
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/delivery.php';
$me = require_role('admin');

$errors = [];
$pdo    = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $parcelId = (int) ($_POST['parcel_id'] ?? 0);
    $riderId  = (int) ($_POST['rider_id'] ?? 0);

    // Confirm in the database that the selected user is an active rider.
    $check = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'rider' AND is_active = 1");
    $check->execute([$riderId]);

    if (!$check->fetch()) {
        $errors[] = 'Select a valid rider.';
    } else {
        // Update the parcel and record its history as a single transaction.
        $pdo->beginTransaction();

        // Only a parcel that is still 'Registered' may be assigned.
        $up = $pdo->prepare(
            "UPDATE parcels SET rider_id = ?, current_status = 'Assigned', assigned_at = NOW()
              WHERE id = ? AND current_status = 'Registered'"
        );
        $up->execute([$riderId, $parcelId]);

        if ($up->rowCount() === 1) {
            $pdo->prepare(
                "INSERT INTO status_history (parcel_id, status, changed_by) VALUES (?, 'Assigned', ?)"
            )->execute([$parcelId, $me['id']]);
            $pdo->commit();
            audit('parcel_assigned', (int) $me['id'], "parcel $parcelId rider $riderId");
            header('Location: ' . BASE_URL . '/assign.php?done=1');
            exit;
        }

        $pdo->rollBack();
        $errors[] = 'This parcel can no longer be assigned.';
    }
}

// No recipient data is selected on this page.
$parcels = $pdo->query(
    "SELECT id, tracking_no, weight_kg, created_at FROM parcels
      WHERE current_status = 'Registered' ORDER BY created_at"
)->fetchAll();

$riders = $pdo->query(
    "SELECT id, fullname FROM users WHERE role = 'rider' AND is_active = 1 ORDER BY fullname"
)->fetchAll();

$title = 'Assign riders';
require __DIR__ . '/_header.php';
?>
<?php if (isset($_GET['done'])): ?>
  <div class="alert alert-success" role="alert">Parcel assigned.</div>
<?php endif; ?>
<?php foreach ($errors as $msg): ?>
  <div class="alert alert-danger" role="alert"><?= e($msg) ?></div>
<?php endforeach; ?>

<div class="card card-outline card-primary">
  <div class="card-body table-responsive">
    <?php if (!$parcels): ?>
      <p>There are no parcels waiting to be assigned.</p>
    <?php else: ?>
      <table class="table table-striped">
        <thead>
          <tr><th>Tracking number</th><th>Weight (kg)</th><th>Registered on</th><th>Rider</th></tr>
        </thead>
        <tbody>
        <?php foreach ($parcels as $p): ?>
          <tr>
            <td><?= e($p['tracking_no']) ?></td>
            <td><?= e((string) $p['weight_kg']) ?></td>
            <td><?= e($p['created_at']) ?></td>
            <td>
              <form method="post" action="" class="form-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="parcel_id" value="<?= (int) $p['id'] ?>">
                <select name="rider_id" class="form-control mr-2" aria-label="Rider" required>
                  <option value="">Select rider</option>
                  <?php foreach ($riders as $r): ?>
                    <option value="<?= (int) $r['id'] ?>"><?= e($r['fullname']) ?></option>
                  <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary">Assign</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/_footer.php'; ?>