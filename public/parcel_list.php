<?php
require_once __DIR__ . '/../app/bootstrap.php';

$me = require_role('seller');
$title = 'My parcels';
$q = trim((string) ($_GET['q'] ?? ''));

// Always only this seller's parcels
$sql = 'SELECT id, tracking_no, recipient_name, current_status, created_at
          FROM parcels WHERE seller_id = ?';
$params = [(int) $me['id']];

if ($q !== '') {
    $like = '%' . $q . '%';
    $sql .= ' AND (tracking_no LIKE ? OR recipient_name LIKE ? OR recipient_phone LIKE ?)';
    array_push($params, $like, $like, $like);
}

$st = db()->prepare($sql . ' ORDER BY id DESC');
$st->execute($params);
$parcels = $st->fetchAll();

require __DIR__ . '/_header.php';
?>

<form method="get" class="form-inline mb-3">
  <input name="q" class="form-control mr-2" placeholder="Tracking number, name or phone" value="<?= e($q) ?>">
  <button class="btn btn-primary">Search</button>
</form>

<?php if ($parcels === []): ?>
  <p>No parcels found.</p>
<?php else: ?>
  <table class="table table-bordered bg-white">
    <tr><th>Tracking number</th><th>Recipient</th><th>Status</th><th>Registered</th><th></th></tr>
    <?php foreach ($parcels as $p): ?>
      <tr>
        <td><?= e($p['tracking_no']) ?></td>
        <td><?= e($p['recipient_name']) ?></td>
        <td><?= e($p['current_status']) ?></td>
        <td><?= e($p['created_at']) ?></td>
        <td><a href="parcel_view.php?id=<?= (int) $p['id'] ?>">View</a></td>
      </tr>
    <?php endforeach; ?>
  </table>
<?php endif; ?>

<?php require __DIR__ . '/_footer.php'; ?>