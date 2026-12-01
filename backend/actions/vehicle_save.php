<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/vehicle_management.php');
}

$vehicleId = post_optional_int('vehicle_id');
$serial = strtoupper(post_str('serial_number'));
$type = post_str('vehicle_type');
$manufacturer = post_str('manufacturer');
$model = post_str('model');
$modelYear = post_optional_int('model_year');
$mileageRaw = post_str('mileage');
$status = post_str('service_status');

$allowedTypes = ['Bus', 'Light Rail'];
$allowedStatuses = ['Available', 'Assigned', 'Under Maintenance', 'Out of Service'];

try {
    if ($serial === '' || !preg_match('/^[A-Za-z0-9-]+$/', $serial)) {
        throw new RuntimeException('Serial number is required and may only contain letters, numbers, and hyphens.');
    }
    if (!in_array($type, $allowedTypes, true)) {
        throw new RuntimeException('Choose a valid vehicle type.');
    }
    if ($manufacturer === '' || $model === '') {
        throw new RuntimeException('Manufacturer and model are required.');
    }
    if ($modelYear === null || $modelYear < 1980 || $modelYear > 2100) {
        throw new RuntimeException('Model year must be between 1980 and 2100.');
    }
    if ($mileageRaw === '' || !is_numeric($mileageRaw) || (float) $mileageRaw < 0) {
        throw new RuntimeException('Mileage must be a nonnegative number.');
    }
    if (!in_array($status, $allowedStatuses, true)) {
        throw new RuntimeException('Choose a valid service status.');
    }
    $mileage = (float) $mileageRaw;

    $dupe = db_one(
        'SELECT vehicle_id FROM VEHICLE WHERE serial_number = ? AND vehicle_id <> ?',
        [$serial, $vehicleId ?? 0]
    );
    if ($dupe) {
        throw new RuntimeException("Serial {$serial} already belongs to vehicle #{$dupe['vehicle_id']}.");
    }

    if ($vehicleId !== null) {
        $current = db_one('SELECT service_status FROM VEHICLE WHERE vehicle_id = ?', [$vehicleId]);
        if (!$current) {
            throw new RuntimeException("Vehicle #{$vehicleId} no longer exists.");
        }

        $goingOffline = in_array($status, ['Out of Service', 'Under Maintenance'], true)
            && $current['service_status'] !== $status;
        if ($goingOffline) {
            $upcoming = db_query(
                "SELECT trip_id FROM TRIP
                 WHERE vehicle_id = ? AND trip_status IN ('Scheduled','Delayed')
                 ORDER BY trip_date LIMIT 5",
                [$vehicleId]
            );
            if ($upcoming) {
                $ids = implode(', ', array_map(static fn($r) => '#' . $r['trip_id'], $upcoming));
                throw new RuntimeException("Vehicle still has upcoming trips ({$ids}). Reassign or cancel them first.");
            }
        }

        db_execute(
            'UPDATE VEHICLE SET serial_number = ?, vehicle_type = ?, manufacturer = ?, model = ?,
             model_year = ?, mileage = ?, service_status = ? WHERE vehicle_id = ?',
            [$serial, $type, $manufacturer, $model, $modelYear, $mileage, $status, $vehicleId]
        );
        flash_set('success', "Vehicle #{$vehicleId} updated.");
        redirect('/vehicle_management.php?vehicle_id=' . $vehicleId);
    }

    db_execute(
        'INSERT INTO VEHICLE (serial_number, vehicle_type, manufacturer, model, model_year, mileage, service_status)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$serial, $type, $manufacturer, $model, $modelYear, $mileage, $status]
    );
    $newId = (int) db()->lastInsertId();
    flash_set('success', "Vehicle #{$newId} ({$serial}) added to the fleet.");
    redirect('/vehicle_management.php');
} catch (Throwable $e) {
    flash_set('error', $e instanceof RuntimeException ? $e->getMessage() : friendly_db_error($e));
    redirect('/vehicle_management.php' . ($vehicleId ? '?vehicle_id=' . $vehicleId : ''));
}
