<?php
declare(strict_types=1);

$backendRoot = getenv('BACKEND_PATH') ?: dirname(__DIR__) . '/backend';
if (!is_dir($backendRoot)) {
    $backendRoot = '/var/www/backend';
}

define('BACKEND_ROOT', $backendRoot);
require_once BACKEND_ROOT . '/includes/layout.php';
