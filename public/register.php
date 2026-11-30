<?php
require_once __DIR__ . '/../app/bootstrap.php';
session_boot();

if (current_user() !== null) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$errors = [];
$name = $email = $phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $name  = trim((string) ($_POST['fullname'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $pass  = (string) ($_POST['password'] ?? '');
    $pass2 = (string) ($_POST['password2'] ?? '');

    $len = mb_strlen($name);
    if ($len < 1 || $len > 120) {
        $errors[] = 'Full name must be 1 to 120 characters.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    if (!preg_match('/^[0-9+\- ]{9,20}$/', $phone)) {
        $errors[] = 'Phone must be 9 to 20 characters: digits, +, - or spaces.';
    }
    if (mb_strlen($pass) < 10) {
        $errors[] = 'Password must be at least 10 characters.';
    }
    if ($pass !== $pass2) {
        $errors[] = 'The two passwords do not match.';
    }

    if (!$errors) {
        try {
            $st = db()->prepare(
                "INSERT INTO users (fullname, email, phone, password_hash, role)
                 VALUES (?, ?, ?, ?, 'seller')"
            );
            $st->execute([$name, $email, $phone, password_hash($pass, PASSWORD_DEFAULT)]);
            audit('register_seller', (int) db()->lastInsertId(), $email);
            header('Location: ' . BASE_URL . '/login.php');
            exit;
        } catch (PDOException $ex) {
            if ((string) $ex->getCode() === '23000') {
                $errors[] = 'That email is already registered.';
            } else {
                throw $ex;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Register | ParcelTrack Lite</title>
  <link rel="stylesheet" href="<?= e(BASE_URL . '/assets/dist/css/adminlte.min.css') ?>">
</head>
<body class="hold-transition register-page">
<div class="register-box">
  <div class="card card-outline card-primary">
    <div class="card-header text-center"><h1 class="h3"><b>Seller</b> registration</h1></div>
    <div class="card-body">
      <?php foreach ($errors as $msg): ?>
        <div class="alert alert-danger"><?= e($msg) ?></div>
      <?php endforeach; ?>

      <form method="post" action="">
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="fullname">Full name</label>
          <input type="text" class="form-control" id="fullname" name="fullname" maxlength="120" required value="<?= e($name) ?>">
        </div>
        <div class="form-group">
          <label for="email">Email</label>
          <input type="email" class="form-control" id="email" name="email" required value="<?= e($email) ?>">
        </div>
        <div class="form-group">
          <label for="phone">Phone</label>
          <input type="text" class="form-control" id="phone" name="phone" required value="<?= e($phone) ?>">
        </div>
        <div class="form-group">
          <label for="password">Password (at least 10 characters)</label>
          <input type="password" class="form-control" id="password" name="password" minlength="10" required>
        </div>
        <div class="form-group">
          <label for="password2">Repeat password</label>
          <input type="password" class="form-control" id="password2" name="password2" minlength="10" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Register</button>
      </form>
      <p class="mt-3 mb-0"><a href="<?= e(BASE_URL . '/login.php') ?>">I already have an account</a></p>
    </div>
  </div>
</div>
</body>
</html>