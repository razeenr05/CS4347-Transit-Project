<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/trip_scheduling.php');
}

$tripId = post_optional_int('trip_id');
$tripDate = post_str('trip_date');
$dep = post_str('scheduled_departure');
$arr = post_str('scheduled_arrival');
$routeId = post_optional_int('route_id');
$vehicleId = post_optional_int('vehicle_id');
$driverId = post_optional_int('driver_id');
$status = post_str('trip_status');

$allowed = ['Scheduled', 'Delayed', 'Completed', 'Canceled'];

try {
    if ($tripDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tripDate)) {
        throw new RuntimeException('Trip date is required.');
    }
    if ($dep === '' || $arr === '') {
        throw new RuntimeException('Departure and arrival times are required.');
    }
    $depCmp = substr($dep, 0, 5);
    $arrCmp = substr($arr, 0, 5);
    if ($arrCmp <= $depCmp) {
        throw new RuntimeException('Arrival time must be after departure time.');
    }
    if ($routeId === null || $vehicleId === null || $driverId === null) {
        throw new RuntimeException('Route, vehicle, and driver are required.');
    }
    if (!in_array($status, $allowed, true)) {
        throw new RuntimeException('Choose a valid trip status.');
    }

    $route = db_one('SELECT route_id FROM ROUTE WHERE route_id = ?', [$routeId]);
    $vehicle = db_one('SELECT service_status, serial_number FROM VEHICLE WHERE vehicle_id = ?', [$vehicleId]);
    $driver = db_one(
        "SELECT d.license_expiration, CONCAT(e.first_name,' ',e.last_name) AS name
         FROM DRIVER d JOIN EMPLOYEE e ON e.employee_id = d.employee_id
         WHERE d.employee_id = ?",
        [$driverId]
    );
    if (!$route) {
        throw new RuntimeException('That route no longer exists.');
    }
    if (!$vehicle) {
        throw new RuntimeException('That vehicle no longer exists.');
    }
    if (!$driver) {
        throw new RuntimeException('That employee is not a driver.');
    }

    $active = in_array($status, ['Scheduled', 'Delayed'], true);
    if ($active) {
        if (in_array($vehicle['service_status'], ['Out of Service', 'Under Maintenance'], true)) {
            throw new RuntimeException(
                "Vehicle {$vehicle['serial_number']} is \"{$vehicle['service_status']}\" and can't be scheduled."
            );
        }
        if ($driver['license_expiration'] < $tripDate) {
            throw new RuntimeException(
                "{$driver['name']}'s license expires {$driver['license_expiration']}, before this trip."
            );
        }
    }

    if ($status !== 'Canceled') {
        $overlapSql = "trip_date = ? AND trip_status <> 'Canceled' AND trip_id <> ?
                       AND scheduled_departure < ? AND scheduled_arrival > ?";
        $args = [$tripDate, $tripId ?? 0, $arr, $dep];

        $vehicleClash = db_one(
            "SELECT trip_id, route_name, scheduled_departure, scheduled_arrival
             FROM v_trip_details WHERE vehicle_id = ? AND {$overlapSql} LIMIT 1",
            array_merge([$vehicleId], $args)
        );
        if ($vehicleClash) {
            throw new RuntimeException(
                "Double-booked: vehicle is already on trip #{$vehicleClash['trip_id']} ({$vehicleClash['route_name']})."
            );
        }

        $driverClash = db_one(
            "SELECT trip_id, route_name, scheduled_departure, scheduled_arrival
             FROM v_trip_details WHERE driver_id = ? AND {$overlapSql} LIMIT 1",
            array_merge([$driverId], $args)
        );
        if ($driverClash) {
            throw new RuntimeException(
                "Double-booked: driver is already on trip #{$driverClash['trip_id']} ({$driverClash['route_name']})."
            );
        }
    }

    $values = [$tripDate, $status, $dep, $arr, $routeId, $vehicleId, $driverId];
    if ($tripId !== null) {
        $n = db_execute(
            'UPDATE TRIP SET trip_date = ?, trip_status = ?, scheduled_departure = ?, scheduled_arrival = ?,
             route_id = ?, vehicle_id = ?, driver_id = ? WHERE trip_id = ?',
            array_merge($values, [$tripId])
        );
        if ($n === 0) {
            throw new RuntimeException("Trip #{$tripId} no longer exists.");
        }
        flash_set('success', "Trip #{$tripId} updated.");
        redirect('/trip_scheduling.php?trip_id=' . $tripId);
    }

    db_execute(
        'INSERT INTO TRIP (trip_date, trip_status, scheduled_departure, scheduled_arrival, route_id, vehicle_id, driver_id)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
        $values
    );
    $newId = (int) db()->lastInsertId();
    flash_set('success', "Trip #{$newId} scheduled for {$tripDate}.");
    redirect('/trip_scheduling.php');
} catch (Throwable $e) {
    flash_set('error', $e instanceof RuntimeException ? $e->getMessage() : friendly_db_error($e));
    redirect('/trip_scheduling.php' . ($tripId ? '?trip_id=' . $tripId : ''));
}
