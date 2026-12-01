<?php
/**
 * Shows the number of parcels in each status (Module M3, administrator only).
 */
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/parcels.php';
$me = require_role('admin');

// Start every status at zero so that empty ones are still shown.
$counts = array_fill_keys(PARCEL_STATUSES, 0);

// Only totals are read. No recipient data is selected.
$rows = db()->query('SELECT current_status, COUNT(*) AS n FROM parcels GROUP BY current_status');

foreach ($rows as $row) {
    $counts[$row['current_status']] = (int) $row['n'];
}

$title = 'Dashboard';
require __DIR__ . '/_header.php';
?>
<div class="row">
  <?php foreach ($counts as $status => $n): ?>
    <div class="col-6 col-md">
      <div class="card card-outline card-primary">
        <div class="card-body text-center">
          <h2><?= (int) $n ?></h2>
          <p class="mb-0"><?= e($status) ?></p>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/_footer.php'; ?>