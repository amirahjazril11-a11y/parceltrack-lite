<?php
require_once __DIR__ . '/../app/bootstrap.php';
session_boot();

$sent  = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim((string) ($_POST['email'] ?? ''));

    if (rate_count('reset', client_ip(), 3600) >= 5) {
        $error = 'Too many requests. Please try again in an hour.';
    } else {
        rate_hit('reset', client_ip());

        $st = db()->prepare('SELECT id FROM users WHERE email = ? AND is_active = 1');
        $st->execute([$email]);
        $userId = $st->fetchColumn();

        if ($userId !== false) {
            $token = bin2hex(random_bytes(32));
            db()->prepare(
                'INSERT INTO password_resets (user_id, token_hash, expires_at)
                 VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 60 MINUTE))'
            )->execute([(int) $userId, hash('sha256', $token)]);

            // No mail server: the link goes to a log file instead.
            $link = BASE_URL . '/reset_password.php?token=' . $token;
            file_put_contents(
                $CFG['log_dir'] . '/password_resets.log',
                date('Y-m-d H:i:s') . ' ' . $email . ' ' . $link . PHP_EOL,
                FILE_APPEND | LOCK_EX
            );
        }
        audit('password_reset_requested', $userId !== false ? (int) $userId : null, $email);
        $sent = true;
    }
}

$title = 'Reset your password';
$stub  = ['login.php' => 'Back to log in'];
require __DIR__ . '/_auth_top.php';
?>
<?php if ($error !== ''): ?>
  <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($sent): ?>
  <div class="alert alert-success" role="status">
    If that email belongs to an active account, a reset link has been created.
  </div>
<?php else: ?>
  <form method="post" action="">
    <?= csrf_field() ?>
    <div class="form-group">
      <label for="email">Email</label>
      <input type="email" class="form-control" id="email" name="email" required>
    </div>
    <button type="submit" class="btn btn-primary btn-block">Create reset link</button>
  </form>
<?php endif; ?>
<?php require __DIR__ . '/_auth_bottom.php'; ?>