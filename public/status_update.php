<?php
/**
 * Updates the delivery status of a parcel (Module M3, rider only).
 */
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/delivery.php';
$me = require_role('rider');

$id = (int) ($_GET['id'] ?? $_POST['parcel_id'] ?? 0);

// A rider may only open a parcel assigned to them.
$stmt = db()->prepare('SELECT id, tracking_no, current_status FROM parcels WHERE id = ? AND rider_id = ?');
$stmt->execute([$id, $me['id']]);
$parcel = $stmt->fetch();

if (!$parcel) {
    audit('status_update_denied', (int) $me['id'], 'parcel_id=' . $id);
    http_response_code(404);
    exit('Parcel not found.');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $new  = (string) ($_POST['status'] ?? '');
    $note = trim((string) ($_POST['note'] ?? ''));

    // Refuse any status that is not a permitted next step.
    if (!in_array($new, NEXT_STATUS[$parcel['current_status']] ?? [], true)) {
        audit('status_invalid', (int) $me['id'], 'parcel_id=' . $id);
        http_response_code(400);
        exit('Invalid status.');
    }

    if (mb_strlen($note) > 255) {
        $errors[] = 'The note must be 255 characters or fewer.';
    }

    $isFinal = in_array($new, ['Delivered', 'Failed'], true);
    $photo   = null;

    // A proof photo is required to close a parcel.
    if (!$errors && $isFinal) {
        try {
            $photo = save_proof_photo($_FILES['photo'] ?? []);
        } catch (RuntimeException $ex) {
            error_log('Photo rejected: ' . $ex->getMessage());
            $errors[] = 'Upload a JPG or PNG under 2 MB.';
        }
    }

    if (!$errors) {
        $pdo      = db();
        $closedAt = $isFinal ? date('Y-m-d H:i:s') : null;

        try {
            $pdo->beginTransaction();

            // The owner and the old status are checked again during the update.
            $up = $pdo->prepare(
                'UPDATE parcels SET current_status = ?, closed_at = ?
                  WHERE id = ? AND rider_id = ? AND current_status = ?'
            );
            $up->execute([$new, $closedAt, $id, $me['id'], $parcel['current_status']]);

            if ($up->rowCount() === 1) {
                $pdo->prepare(
                    'INSERT INTO status_history (parcel_id, status, note, photo_file, changed_by)
                     VALUES (?, ?, ?, ?, ?)'
                )->execute([$id, $new, $note === '' ? null : $note, $photo, $me['id']]);
                $pdo->commit();
                audit('status_changed', (int) $me['id'], 'parcel_id=' . $id . ' to ' . $new);
                header('Location: ' . BASE_URL . '/rider_parcels.php');
                exit;
            }

            $pdo->rollBack();
            $errors[] = 'The parcel has already changed. Reload the page.';
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($photo !== null) {
                unlink(UPLOAD_DIR . '/' . $photo);
            }
            throw $ex;
        }

        // The update did not happen, so remove the saved photo.
        if ($photo !== null) {
            unlink(UPLOAD_DIR . '/' . $photo);
        }
    }
}

$choices = NEXT_STATUS[$parcel['current_status']] ?? [];

$title = 'Update status';
require __DIR__ . '/_header.php';
?>
<?php foreach ($errors as $msg): ?>
  <div class="alert alert-danger" role="alert"><?= e($msg) ?></div>
<?php endforeach; ?>

<div class="card card-outline card-primary">
  <div class="card-body">
    <h5><?= e($parcel['tracking_no']) ?></h5>
    <p><strong>Current status:</strong> <?= e($parcel['current_status']) ?></p>

    <?php if (!$choices): ?>
      <p>This parcel is closed.</p>
    <?php else: ?>
      <form method="post" action="<?= e(BASE_URL . '/status_update.php') ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="parcel_id" value="<?= (int) $parcel['id'] ?>">
        <div class="form-group">
          <label for="status">New status</label>
          <select class="form-control" id="status" name="status" required>
            <?php foreach ($choices as $c): ?>
              <option value="<?= e($c) ?>"><?= e($c) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="note">Note (optional)</label>
          <input type="text" class="form-control" id="note" name="note" maxlength="255">
        </div>
        <div class="form-group">
          <label for="photo">Proof photo (required for Delivered or Failed)</label>
          <input type="file" class="form-control-file" id="photo" name="photo" accept="image/jpeg,image/png">
        </div>
        <button type="submit" class="btn btn-primary">Save status</button>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/_footer.php'; ?>