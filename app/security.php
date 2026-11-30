<?php
function e(?string $raw): string
{
    return htmlspecialchars((string) $raw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = (string) ($_POST['csrf'] ?? '');
    if (!hash_equals((string) ($_SESSION['csrf'] ?? ''), $sent)) {
        http_response_code(400);
        echo 'Your session expired. Please go back and try again.';
        exit;
    }
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

function audit(string $event, ?int $userId = null, string $detail = ''): void
{
    try {
        db()->prepare('INSERT INTO audit_log (user_id, event, detail, ip) VALUES (?,?,?,?)')
            ->execute([$userId, $event, mb_substr($detail, 0, 255), client_ip()]);
    } catch (Throwable $e) {
        error_log('[audit] ' . $e->getMessage());
    }
}

function rate_hit(string $bucket, string $key): void
{
    db()->prepare('INSERT INTO rate_limits (bucket, ref_key, ip) VALUES (?,?,?)')
        ->execute([$bucket, mb_substr($key, 0, 190), client_ip()]);
}

function rate_count(string $bucket, string $key, int $seconds): int
{
    $cutoff = date('Y-m-d H:i:s', time() - $seconds);
    $st = db()->prepare(
        'SELECT COUNT(*) FROM rate_limits WHERE bucket = ? AND ref_key = ? AND created_at > ?'
    );
    $st->execute([$bucket, mb_substr($key, 0, 190), $cutoff]);
    return (int) $st->fetchColumn();
}

function rate_clear(string $bucket, string $key): void
{
    db()->prepare('DELETE FROM rate_limits WHERE bucket = ? AND ref_key = ?')
        ->execute([$bucket, mb_substr($key, 0, 190)]);
}