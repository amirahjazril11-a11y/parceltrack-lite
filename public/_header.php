<?php
/** @var array $me */
/** @var string $title */
$title = $title ?? 'ParcelTrack Lite';
$role  = $me['role'];
$page  = basename($_SERVER['SCRIPT_NAME']);

$menu = match ($role) {
    'seller' => ['parcel_new.php' => 'New parcel', 'parcel_list.php' => 'My parcels'],
    'rider'  => ['rider_parcels.php' => 'My deliveries'],
    'admin'  => ['dashboard.php' => 'Dashboard', 'assign.php' => 'Assign riders', 'user_list.php' => 'Users'],
    default  => [],
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> | ParcelTrack Lite</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;600;700&display=swap">
  <link rel="stylesheet" href="<?= e(BASE_URL . '/assets/dist/css/adminlte.min.css') ?>">
  <link rel="stylesheet" href="<?= e(BASE_URL . '/css/parceltrack.css') ?>">
</head>
<body class="hold-transition layout-top-nav">
<div class="wrapper">

  <nav class="pt-nav" aria-label="Main">
    <a class="pt-brand" href="<?= e(BASE_URL . '/index.php') ?>">
      <span class="pt-mark" aria-hidden="true"></span>ParcelTrack Lite
    </a>

    <ul class="pt-links">
      <?php foreach ($menu as $file => $label): ?>
        <li><a href="<?= e(BASE_URL . '/' . $file) ?>"<?= $page === $file ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a></li>
      <?php endforeach; ?>
    </ul>

    <div class="pt-user">
      <span><?= e($me['name']) ?></span>
      <span class="pt-role"><?= e(ucfirst($role)) ?></span>
      <a href="<?= e(BASE_URL . '/change_password.php') ?>">Change password</a>
      <a href="<?= e(BASE_URL . '/logout.php') ?>">Log out</a>
    </div>
  </nav>

  <div class="content-wrapper">
    <section class="content-header">
      <div class="container">
        <h1><?= e($title) ?></h1>
      </div>
    </section>
    <section class="content">
      <div class="container">