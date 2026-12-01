<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/parcels.php';

$me = require_role('seller');
$title = 'Register parcel';
$errors = [];
$tracking = '';
$old = ['name' => '', 'phone' => '', 'address' => '', 'weight' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $old['name']    = trim((string) ($_POST['recipient_name'] ?? ''));
    $old['phone']   = trim((string) ($_POST['recipient_phone'] ?? ''));
    $old['address'] = trim((string) ($_POST['recipient_address'] ?? ''));
    $old['weight']  = trim((string) ($_POST['weight_kg'] ?? ''));

    $errors = validate_parcel($old['name'], $old['phone'], $old['address'], $old['weight']);

    if ($errors === []) {
        $tracking = new_tracking_no();
        db()->beginTransaction();

        db()->prepare(
            "INSERT INTO parcels
                (tracking_no, seller_id, recipient_name, recipient_phone, recipient_address, weight_kg, current_status)
             VALUES (?, ?, ?, ?, ?, ?, 'Registered')"
        )->execute([$tracking, $me['id'], $old['name'], $old['phone'], $old['address'], $old['weight']]);

        $parcelId = (int) db()->lastInsertId();

        db()->prepare("INSERT INTO status_history (parcel_id, status, changed_by) VALUES (?, 'Registered', ?)")
            ->execute([$parcelId, $me['id']]);

        db()->commit();
        audit('parcel_registered', (int) $me['id'], 'tracking_no=' . $tracking);
        $old = ['name' => '', 'phone' => '', 'address' => '', 'weight' => ''];
    }
}

require __DIR__ . '/_header.php';
?>


<?php if ($tracking !== ''): ?>
  <div class="alert alert-success">Parcel registered. Tracking number: <strong><?= e($tracking) ?></strong></div>
<?php endif; ?>

<?php foreach ($errors as $error): ?>
  <div class="alert alert-danger"><?= e($error) ?></div>
<?php endforeach; ?>

<form method="post" class="card card-body">
  <?= csrf_field() ?>
  <div class="form-group">
    <label for="n">Recipient name</label>
    <input id="n" name="recipient_name" class="form-control" maxlength="120" value="<?= e($old['name']) ?>">
  </div>
  <div class="form-group">
    <label for="p">Recipient phone</label>
    <input id="p" name="recipient_phone" class="form-control" maxlength="20" value="<?= e($old['phone']) ?>">
  </div>
  <div class="form-group">
    <label for="a">Delivery address</label>
    <textarea id="a" name="recipient_address" class="form-control" maxlength="255"><?= e($old['address']) ?></textarea>
  </div>
  <div class="form-group">
    <label for="w">Weight (kg)</label>
    <input id="w" name="weight_kg" class="form-control" inputmode="decimal" value="<?= e($old['weight']) ?>">
  </div>
  <button class="btn btn-primary">Register parcel</button>
</form>

<?php require __DIR__ . '/_footer.php'; ?>