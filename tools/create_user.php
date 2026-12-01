<?php
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/../app/bootstrap.php';

[, $role, $email, $name, $phone] = $argv + [1 => '', 2 => '', 3 => '', 4 => ''];

echo 'Password (10 or more characters): ';
$pass = trim((string) fgets(STDIN));

if (!in_array($role, ['admin', 'seller', 'rider'], true) || $email === '' || mb_strlen($pass) < 10) {
    exit("Not created. Check the role, email and password length.\n");
}
db()->prepare('INSERT INTO users (fullname, email, phone, password_hash, role) VALUES (?,?,?,?,?)')
    ->execute([$name, $email, $phone, password_hash($pass, PASSWORD_DEFAULT), $role]);
echo "Created $role $email\n";