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