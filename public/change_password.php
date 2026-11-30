<?php
require_once __DIR__ . '/../app/bootstrap.php';
$me = require_login();

$errors = [];
$done = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $current = (string) ($_POST['current'] ?? '');
    $new     = (string) ($_POST['new'] ?? '');
    $new2    = (string) ($_POST['new2'] ?? '');

    $st = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
    $st->execute([$me['id']]);
    $hash = (string) $st->fetchColumn();

    if (!password_verify($current, $hash)) {
        $errors[] = 'Your current password is wrong.';
    }
    if (mb_strlen($new) < 10) {
        $errors[] = 'New password must be at least 10 characters.';
    }
    if ($new !== $new2) {
        $errors[] = 'The two new passwords do not match.';
    }
    if ($new === $current) {
        $errors[] = 'New password must be different from the current one.';
    }

    if (!$errors) {
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($new, PASSWORD_DEFAULT), $me['id']]);
        session_regenerate_id(true);
        audit('password_changed', (int) $me['id']);
        $done = true;
    }
}

$title = 'Change password';
require __DIR__ . '/_header.php';
?>
<?php if ($done): ?>
  <div class="alert alert-success">Your password has been changed.</div>
<?php endif; ?>
<?php foreach ($errors as $msg): ?>
  <div class="alert alert-danger"><?= e($msg) ?></div>
<?php endforeach; ?>

<div class="card card-outline card-primary">
  <div class="card-body">
    <form method="post" action="">
      <?= csrf_field() ?>
      <div class="form-group">
        <label for="current">Current password</label>
        <input type="password" class="form-control" id="current" name="current" required>
      </div>
      <div class="form-group">
        <label for="new">New password (at least 10 characters)</label>
        <input type="password" class="form-control" id="new" name="new" minlength="10" required>
      </div>
      <div class="form-group">
        <label for="new2">Repeat new password</label>
        <input type="password" class="form-control" id="new2" name="new2" minlength="10" required>
      </div>
      <button type="submit" class="btn btn-primary">Change password</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/_footer.php'; ?>