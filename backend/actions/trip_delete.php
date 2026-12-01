<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/trip_scheduling.php');
}

$id = post_optional_int('trip_id');
if ($id === null) {
    flash_set('error', 'Missing trip ID.');
    redirect('/trip_scheduling.php');
}

try {
    $n = db_execute('DELETE FROM TRIP WHERE trip_id = ?', [$id]);
    if ($n === 0) {
        throw new RuntimeException("Trip #{$id} was not found.");
    }
    flash_set('success', "Trip #{$id} deleted.");
} catch (Throwable $e) {
    flash_set('error', $e instanceof RuntimeException ? $e->getMessage() : friendly_db_error($e));
}

redirect('/trip_scheduling.php');
