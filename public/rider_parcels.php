<?php
/**
 * Lists the parcels assigned to the signed-in rider (Module M3, rider only).
 */
require_once __DIR__ . '/../app/bootstrap.php';
$me = require_role('rider');

// Open parcels. Recipient details are shown only to the assigned rider.
$open = db()->prepare(
    "SELECT id, tracking_no, current_status, recipient_name, recipient_phone, recipient_address
       FROM parcels
      WHERE rider_id = ? AND current_status IN ('Assigned', 'Out for Delivery')
      ORDER BY assigned_at"
);
$open->execute([$me['id']]);
$openParcels = $open->fetchAll();

// Completed parcels show the tracking number and outcome only.
$done = db()->prepare(
    "SELECT tracking_no, current_status
       FROM parcels
      WHERE rider_id = ? AND current_status IN ('Delivered', 'Failed')
      ORDER BY closed_at DESC
      LIMIT 10"
);
$done->execute([$me['id']]);
$doneParcels = $done->fetchAll();

$title = 'My parcels';
require __DIR__ . '/_header.php';
?>
<?php if (!$openParcels): ?>
  <p>You have no parcels to deliver.</p>
<?php endif; ?>

<?php foreach ($openParcels as $p): ?>
  <div class="card card-outline card-primary">
    <div class="card-body">
      <h5><?= e($p['tracking_no']) ?></h5>
      <p><strong>Status:</strong> <?= e($p['current_status']) ?></p>
      <p>
        <?= e($p['recipient_name']) ?><br>
        <?= e($p['recipient_phone']) ?><br>
        <?= e($p['recipient_address']) ?>
      </p>
      <a class="btn btn-primary" href="<?= e(BASE_URL . '/status_update.php?id=' . (int) $p['id']) ?>">Update status</a>
    </div>
  </div>
<?php endforeach; ?>

<?php if ($doneParcels): ?>
  <h5>Completed</h5>
  <ul>
    <?php foreach ($doneParcels as $p): ?>
      <li><?= e($p['tracking_no']) ?>: <?= e($p['current_status']) ?></li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
<?php require __DIR__ . '/_footer.php'; ?>