<?php
/** @var array $me */
/** @var string $title */
$title = $title ?? 'ParcelTrack Lite';
$role = $me['role'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> | ParcelTrack Lite</title>
  <link rel="stylesheet" href="<?= e(BASE_URL . '/assets/dist/css/adminlte.min.css') ?>">
</head>
<body class="hold-transition layout-top-nav">
<div class="wrapper">

  <nav class="main-header navbar navbar-expand navbar-secondary navbar-dark">
    <ul class="navbar-nav">
      <li class="nav-item">
        <a class="nav-link text-white" href="<?= e(BASE_URL . '/index.php') ?>"><b>ParcelTrack Lite</b></a>
      </li>

      <?php if ($role === 'seller'): ?>
        <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL . '/parcel_new.php') ?>">New parcel</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL . '/parcel_list.php') ?>">My parcels</a></li>
      <?php elseif ($role === 'rider'): ?>
        <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL . '/rider_parcels.php') ?>">My deliveries</a></li>
      <?php elseif ($role === 'admin'): ?>
        <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL . '/dashboard.php') ?>">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL . '/assign.php') ?>">Assign riders</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL . '/user_list.php') ?>">Users</a></li>
      <?php endif; ?>
    </ul>

    <ul class="navbar-nav ml-auto">
      <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL . '/change_password.php') ?>">Change password</a></li>
      <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL . '/logout.php') ?>">Log out</a></li>
    </ul>
  </nav>

  <div class="content-wrapper">
    <section class="content-header">
      <div class="container">
        <h1><?= e($title) ?></h1>
      </div>
    </section>
    <section class="content">
      <div class="container">