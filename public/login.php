<?php
require_once __DIR__ . '/../app/bootstrap.php';
session_boot();

if (current_user() !== null) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $email    = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $key      = strtolower($email) . '|' . client_ip();

    if (rate_count('login', $key, 900) >= 5) {
        audit('login_blocked', null, $email);
        $error = 'Too many failed attempts. Please try again in 15 minutes.';
    } else {
        $st = db()->prepare(
            'SELECT id, fullname, password_hash, role, is_active FROM users WHERE email = ?'
        );
        $st->execute([$email]);
        $u = $st->fetch();

        if ($u && (int) $u['is_active'] === 1 && password_verify($password, $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'   => (int) $u['id'],
                'name' => $u['fullname'],
                'role' => $u['role'],
            ];
            rate_clear('login', $key);
            audit('login_success', (int) $u['id']);
            header('Location: ' . BASE_URL . '/index.php');
            exit;
        }

        rate_hit('login', $key);
        audit('login_failed', null, $email);
        $error = 'Invalid email or password.';
    }
}
?>
<?php
$title = 'Log in';
$stub  = [
    'register.php'        => 'Create a seller account',
    'forgot_password.php' => 'Forgot your password?',
    'track.php'           => 'Track a parcel without logging in',
];
require __DIR__ . '/_auth_top.php';
?>
<?php if ($error !== ''): ?>
  <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<form method="post" action="">
  <?= csrf_field() ?>
  <div class="form-group">
    <label for="email">Email</label>
    <input type="email" class="form-control" id="email" name="email" required
           value="<?= e($_POST['email'] ?? '') ?>">
  </div>
  <div class="form-group">
    <label for="password">Password</label>
    <input type="password" class="form-control" id="password" name="password" required>
  </div>
  <button type="submit" class="btn btn-primary btn-block">Log in</button>
</form>
<?php require __DIR__ . '/_auth_bottom.php'; ?>