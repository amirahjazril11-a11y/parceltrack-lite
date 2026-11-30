<?php
require_once __DIR__ . '/../app/bootstrap.php';
session_boot();

$token = (string) ($_POST['token'] ?? $_GET['token'] ?? '');

$st = db()->prepare(
    'SELECT id, user_id FROM password_resets
     WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()'
);
$st->execute([hash('sha256', $token)]);
$row = $st->fetch();

$errors = [];
$done   = false;

if ($row && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $new  = (string) ($_POST['new'] ?? '');
    $new2 = (string) ($_POST['new2'] ?? '');

    if (mb_strlen($new) < 10) {
        $errors[] = 'Password must be at least 10 characters.';
    }
    if ($new !== $new2) {
        $errors[] = 'The two passwords do not match.';
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $mark = $pdo->prepare(
                'UPDATE password_resets SET used_at = NOW() WHERE id = ? AND used_at IS NULL'
            );
            $mark->execute([(int) $row['id']]);

            if ($mark->rowCount() !== 1) {
                $pdo->rollBack();
                $errors[] = 'This link has already been used.';
            } else {
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                    ->execute([password_hash($new, PASSWORD_DEFAULT), (int) $row['user_id']]);
                $pdo->commit();
                audit('password_reset_done', (int) $row['user_id']);
                $done = true;
            }
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
    }
}

$title = 'Choose a new password';
$stub  = ['login.php' => 'Back to log in'];
require __DIR__ . '/_auth_top.php';
?>
<?php if ($done): ?>
  <div class="alert alert-success" role="status">Your password has been changed. You can now log in.</div>
<?php elseif (!$row): ?>
  <div class="alert alert-danger" role="alert">This link is invalid or has expired.</div>
<?php else: ?>
  <?php foreach ($errors as $msg): ?>
    <div class="alert alert-danger" role="alert"><?= e($msg) ?></div>
  <?php endforeach; ?>
  <form method="post" action="">
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <div class="form-group">
      <label for="new">New password</label>
      <input type="password" class="form-control" id="new" name="new" minlength="10" required>
      <small class="form-text text-muted">At least 10 characters.</small>
    </div>
    <div class="form-group">
      <label for="new2">Repeat new password</label>
      <input type="password" class="form-control" id="new2" name="new2" minlength="10" required>
    </div>
    <button type="submit" class="btn btn-primary btn-block">Save new password</button>
  </form>
<?php endif; ?>
<?php require __DIR__ . '/_auth_bottom.php'; ?>