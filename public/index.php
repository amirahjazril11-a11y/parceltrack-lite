<?php
require_once __DIR__ . '/../app/bootstrap.php';

session_boot();
if (current_user() === null) {
    header('Location: ' . BASE_URL . '/track.php');
    exit;
}
$me = require_login();

$home = match ($me['role']) {
    'admin'  => '/dashboard.php',
    'seller' => '/parcel_list.php',
    'rider'  => '/rider_parcels.php',
};
header('Location: ' . BASE_URL . $home);
exit;