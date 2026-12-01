<?php
require_once __DIR__ . '/../app/bootstrap.php';

$me = require_role('seller', 'admin');
$title = 'Parcel details';
$id = (int) ($_GET['id'] ?? 0);

// A seller can only load a parcel that is their own
if ($me['role'] === 'admin') {
    $st = db()->prepare('SELECT * FROM parcels WHERE id = ?');
    $st->execute([$id]);
} else {
    $st = db()->prepare('SELECT * FROM parcels WHERE id = ? AND seller_id = ?');
    $st->execute([$id, $me['id']]);
}
$parcel = $st->fetch();

if (!$parcel) {
    audit('parcel_view_denied', (int) $me['id'], 'parcel_id=' . $id);
    http_response_code(404);
    exit('Parcel not found.');
}

$st = db()->prepare(
    'SELECT id, status, note, changed_at, photo_file
       FROM status_history WHERE parcel_id = ? ORDER BY changed_at, id'
);
$st->execute([$id]);
$history = $st->fetchAll();

require __DIR__ . '/_header.php';
?>

<div class="card card-body">
  <p><strong>Tracking number:</strong> <?= e($parcel['tracking_no']) ?></p>
  <p><strong>Status:</strong> <?= e($parcel['current_status']) ?></p>
  <p><strong>Recipient:</strong> <?= e($parcel['recipient_name']) ?></p>
  <p><strong>Phone:</strong> <?= e($parcel['recipient_phone']) ?></p>
  <p><strong>Address:</strong><br><?= nl2br(e($parcel['recipient_address'])) ?></p>
  <p><strong>Weight:</strong> <?= e((string) $parcel['weight_kg']) ?> kg</p>
</div>

<h2>History</h2>
<table class="table table-bordered bg-white">
  <tr><th>Date and time</th><th>Status</th><th>Note</th><th>Proof</th></tr>
  <?php foreach ($history as $h): ?>
    <tr>
      <td><?= e($h['changed_at']) ?></td>
      <td><?= e($h['status']) ?></td>
      <td><?= e($h['note']) ?></td>
      <td>
        <?php if (!empty($h['photo_file'])): ?>
          <a href="photo.php?h=<?= (int) $h['id'] ?>">View photo</a>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
</table>

<?php require __DIR__ . '/_footer.php'; ?>