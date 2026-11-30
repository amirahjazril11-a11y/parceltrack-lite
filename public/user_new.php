<?php
require_once __DIR__ . '/../app/bootstrap.php';
$me = require_role('admin');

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
            db()->prepare(
                "INSERT INTO users (fullname, email, phone, password_hash, role)
                 VALUES (?, ?, ?, ?, 'rider')"
            )->execute([$name, $email, $phone, password_hash($pass, PASSWORD_DEFAULT)]);
            audit('rider_created', (int) $me['id'], $email);
            header('Location: ' . BASE_URL . '/user_list.php');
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

$title = 'Add a rider';
require __DIR__ . '/_header.php';
?>
<?php foreach ($errors as $msg): ?>
  <div class="alert alert-danger" role="alert"><?= e($msg) ?></div>
<?php endforeach; ?>

<div class="card card-outline card-primary">
  <div class="card-body">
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
        <label for="password">Password</label>
        <input type="password" class="form-control" id="password" name="password" minlength="10" required>
        <small class="form-text text-muted">At least 10 characters. Give it to the rider in person.</small>
      </div>
      <div class="form-group">
        <label for="password2">Repeat password</label>
        <input type="password" class="form-control" id="password2" name="password2" minlength="10" required>
      </div>
      <button type="submit" class="btn btn-primary">Add rider</button>
      <a class="btn btn-default" href="<?= e(BASE_URL . '/user_list.php') ?>">Cancel</a>
    </form>
  </div>
</div>
<?php require __DIR__ . '/_footer.php'; ?>