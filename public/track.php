<?php
require_once __DIR__ . '/../app/bootstrap.php';

session_boot();                      // needed for the CSRF token; no login required
$number  = '';
$message = '';
$parcel  = null;
$history = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $number = strtoupper(trim((string) ($_POST['tracking_no'] ?? '')));

    if (rate_count('track', client_ip(), 300) >= 10) {
        http_response_code(429);
        $message = 'Too many searches. Please wait a few minutes.';
    } else {
        rate_hit('track', client_ip());

        // Only what the public may see: no name, phone or address
        $st = db()->prepare('SELECT id, tracking_no, current_status FROM parcels WHERE tracking_no = ?');
        $st->execute([$number]);
        $parcel = $st->fetch();

        if ($parcel) {
            $st = db()->prepare('SELECT status, changed_at FROM status_history WHERE parcel_id = ? ORDER BY changed_at, id');
            $st->execute([$parcel['id']]);
            $history = $st->fetchAll();
        } else {
            $message = 'No parcel found.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Track a parcel | ParcelTrack Lite</title>
  <link rel="stylesheet" href="<?= e(BASE_URL . '/assets/dist/css/adminlte.min.css') ?>">
  <link rel="stylesheet" href="<?= e(BASE_URL . '/css/parceltrack.css') ?>">
</head>
<body>
<div class="container py-4">
  <h1>Track a parcel</h1>

  <form method="post" class="card card-body">
    <?= csrf_field() ?>
    <label for="t">Tracking number</label>
    <input id="t" name="tracking_no" class="form-control mb-2" maxlength="16" value="<?= e($number) ?>">
    <button class="btn btn-primary">Track</button>
  </form>

  <?php if ($message !== ''): ?>
    <div class="alert alert-danger"><?= e($message) ?></div>
  <?php endif; ?>

  <?php if ($parcel): ?>
    <p><strong><?= e($parcel['tracking_no']) ?></strong>: <?= e($parcel['current_status']) ?></p>
    <table class="table table-bordered bg-white">
      <tr><th>Status</th><th>Date</th><th>Time</th></tr>
      <?php foreach ($history as $h): ?>
        <tr>
          <td><?= e($h['status']) ?></td>
          <td><?= e(date('d M Y', strtotime($h['changed_at']))) ?></td>
          <td><?= e(date('H:i', strtotime($h['changed_at']))) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>

  <p><a href="<?= e(BASE_URL . '/login.php') ?>">Staff and seller login</a></p>
</div>
</body>
</html>