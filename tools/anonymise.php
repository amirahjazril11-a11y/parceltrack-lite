<?php
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/../app/bootstrap.php';

$st = db()->prepare(
    "SELECT id, tracking_no FROM parcels
      WHERE current_status IN ('Delivered', 'Failed')
        AND closed_at < DATE_SUB(NOW(), INTERVAL 12 MONTH)
        AND anonymised_at IS NULL"
);
$st->execute();
$rows = $st->fetchAll();


foreach ($rows as $r) {
    $id = (int) $r['id'];

    // 1. Delete the proof photos
    $st = db()->prepare('SELECT photo_file FROM status_history WHERE parcel_id = ? AND photo_file IS NOT NULL');
    $st->execute([$id]);
    foreach ($st->fetchAll() as $h) {
        $path = UPLOAD_DIR . '/' . basename($h['photo_file']);
        if (is_file($path) && !unlink($path)) {
            echo 'Could not delete a photo for ' . $r['tracking_no'] . PHP_EOL;
            continue 2;
        }
    }

    // 2. Clear the notes and photo names
    db()->prepare('UPDATE status_history SET note = NULL, photo_file = NULL WHERE parcel_id = ?')
        ->execute([$id]);

    // 3. Replace the recipient's details
    db()->prepare(
        "UPDATE parcels
            SET recipient_name = 'anonymised', recipient_phone = 'anonymised',
                recipient_address = 'anonymised', anonymised_at = NOW()
          WHERE id = ?"
    )->execute([$id]);

    // 4. Record it
    audit('parcel_anonymised', null, 'tracking_no=' . $r['tracking_no']);
    echo 'Anonymised ' . $r['tracking_no'] . PHP_EOL;
}

echo 'Done: ' . count($rows) . PHP_EOL;