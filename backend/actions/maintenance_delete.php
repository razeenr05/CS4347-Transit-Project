<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/maintenance_work_order.php');
}

$id = post_optional_int('maintenance_id');
if ($id === null) {
    flash_set('error', 'Missing maintenance ID.');
    redirect('/maintenance_work_order.php');
}

try {
    $n = db_execute('DELETE FROM MAINTENANCE WHERE maintenance_id = ?', [$id]);
    if ($n === 0) {
        throw new RuntimeException("Work order #{$id} was not found.");
    }
    flash_set('success', "Work order #{$id} deleted.");
} catch (Throwable $e) {
    flash_set('error', $e instanceof RuntimeException ? $e->getMessage() : friendly_db_error($e));
}

redirect('/maintenance_work_order.php');
