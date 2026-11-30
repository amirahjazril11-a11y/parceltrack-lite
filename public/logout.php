<?php
require_once __DIR__ . '/../app/bootstrap.php';
session_boot();

$u = current_user();
if ($u !== null) {
    audit('logout', (int) $u['id']);
}

session_kill();
header('Location: ' . BASE_URL . '/login.php');
exit;