<?php
/** @var string $title */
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
<body class="pt-auth">
<main class="pt-label">
  <div class="pt-label-top">
    <span class="pt-brand"><span class="pt-mark" aria-hidden="true"></span>ParcelTrack Lite</span>
  </div>
  <div class="pt-label-body">
    <h1 class="pt-label-title"><?= e($title) ?></h1>