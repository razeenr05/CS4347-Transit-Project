<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/vehicle_management.php');
}

$id = post_optional_int('vehicle_id');
if ($id === null) {
    flash_set('error', 'Missing vehicle ID.');
    redirect('/vehicle_management.php');
}

try {
    $refs = db_one(
        'SELECT (SELECT COUNT(*) FROM TRIP WHERE vehicle_id = ?) AS trips,
                (SELECT COUNT(*) FROM MAINTENANCE WHERE vehicle_id = ?) AS orders',
        [$id, $id]
    );
    if ($refs && ((int) $refs['trips'] > 0 || (int) $refs['orders'] > 0)) {
        throw new RuntimeException(
            "Vehicle #{$id} can't be deleted: referenced by {$refs['trips']} trip(s) and {$refs['orders']} work order(s). " .
            'Mark it Out of Service instead, or remove those records first.'
        );
    }

    $n = db_execute('DELETE FROM VEHICLE WHERE vehicle_id = ?', [$id]);
    if ($n === 0) {
        throw new RuntimeException("Vehicle #{$id} was not found.");
    }
    flash_set('success', "Vehicle #{$id} deleted.");
} catch (Throwable $e) {
    flash_set('error', $e instanceof RuntimeException ? $e->getMessage() : friendly_db_error($e));
}

redirect('/vehicle_management.php');
