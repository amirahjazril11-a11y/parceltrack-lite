<?php
function session_boot(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();

    if (isset($_SESSION['last_seen']) && time() - (int) $_SESSION['last_seen'] > 1800) {
        session_kill();
        session_start();
    }
    $_SESSION['last_seen'] = time();
}

function session_kill(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        setcookie(session_name(), '', time() - 42000, '/');
    }
    session_destroy();
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    session_boot();
    $u = current_user();
    if ($u === null) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
    // A disabled account is thrown out on its next click.
    $st = db()->prepare('SELECT is_active FROM users WHERE id = ?');
    $st->execute([$u['id']]);
    if ((int) $st->fetchColumn() !== 1) {
        session_kill();
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
    return $u;
}

function require_role(string ...$roles): array
{
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) {
        audit('access_denied', (int) $u['id'], ($_SERVER['REQUEST_URI'] ?? '?') . ' as ' . $u['role']);
        http_response_code(403);
        echo 'You do not have permission to open this page.';
        exit;
    }
    return $u;
}