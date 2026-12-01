<?php
/**
 * Serves a proof-of-delivery photo to authorised users only (Module M3).
 */
require_once __DIR__ . '/../app/bootstrap.php';
$me = require_login();

// The address carries a history row id, never a file name.
$h = (int) ($_GET['h'] ?? 0);

$stmt = db()->prepare(
    'SELECT s.photo_file, p.seller_id, p.rider_id
       FROM status_history s
       JOIN parcels p ON p.id = s.parcel_id
      WHERE s.id = ?'
);
$stmt->execute([$h]);
$row = $stmt->fetch();

// Only the administrator, the assigned rider or the seller may view it.
$allowed = $row && (
    $me['role'] === 'admin'
    || (int) $row['rider_id'] === (int) $me['id']
    || (int) $row['seller_id'] === (int) $me['id']
);

if (!$allowed || empty($row['photo_file'])) {
    audit('photo_denied', (int) $me['id'], 'history_id=' . $h);
    http_response_code(404);
    exit('Not found.');
}

$path = UPLOAD_DIR . '/' . basename($row['photo_file']);

if (!is_file($path)) {
    http_response_code(404);
    exit('Not found.');
}

$isPng = pathinfo($path, PATHINFO_EXTENSION) === 'png';

header('Content-Type: ' . ($isPng ? 'image/png' : 'image/jpeg'));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private');
readfile($path);
