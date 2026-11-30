<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Kuala_Lumpur');

$CFG = require __DIR__ . '/../config/secrets.php';

define('APP_ROOT',   dirname(__DIR__));
define('UPLOAD_DIR', $CFG['upload_dir']);
define('BASE_URL',   $CFG['base_url']);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', $CFG['log_dir'] . '/php-error.log');
error_reporting(E_ALL);

set_exception_handler(function (Throwable $e): void {
    error_log('[uncaught] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo 'Sorry, something went wrong. Please try again, or contact the administrator.';
    exit;
});

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/auth.php';