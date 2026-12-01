<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/maintenance_work_order.php');
}

$id = post_optional_int('maintenance_id');
$vehicleId = post_optional_int('vehicle_id');
$serviceDate = post_str('service_date');
$type = post_str('maintenance_type');
$problem = post_str('problem_description');
$priority = post_str('priority');
$status = post_str('status');
$mechanicId = post_optional_int('mechanic_id');
$costRaw = post_str('repair_cost');
$completion = post_str('completion_date');
$syncVehicle = isset($_POST['sync_vehicle_status']);

$types = ['Inspection', 'Service', 'Repair'];
$priorities = ['Low', 'Medium', 'High', 'Critical'];
$statuses = ['Open', 'In Progress', 'Completed'];

try {
    if ($vehicleId === null) {
        throw new RuntimeException('Choose a vehicle.');
    }
    if (!in_array($type, $types, true)) {
        throw new RuntimeException('Choose a valid maintenance type.');
    }
    if (strlen($problem) < 5) {
        throw new RuntimeException('Describe the problem in at least 5 characters.');
    }
    if (!in_array($priority, $priorities, true) || !in_array($status, $statuses, true)) {
        throw new RuntimeException('Priority or status is invalid.');
    }
    if ($status === 'Completed' && $completion === '') {
        throw new RuntimeException('A completion date is required when status is Completed.');
    }
    if ($status !== 'Completed' && $completion !== '') {
        throw new RuntimeException('Only completed work orders have a completion date.');
    }
    if ($status === 'In Progress' && $mechanicId === null) {
        throw new RuntimeException('Assign a mechanic before marking the order In Progress.');
    }
    if ($status !== 'Open' && $serviceDate === '') {
        throw new RuntimeException('A service date is required once work has started.');
    }
    if ($serviceDate !== '' && $completion !== '' && $completion < $serviceDate) {
        throw new RuntimeException("Completion date can't be before the service date.");
    }

    $cost = null;
    if ($costRaw !== '') {
        if (!is_numeric($costRaw) || (float) $costRaw < 0) {
            throw new RuntimeException('Repair cost must be a nonnegative number.');
        }
        $cost = (float) $costRaw;
    }

    if (!db_one('SELECT vehicle_id FROM VEHICLE WHERE vehicle_id = ?', [$vehicleId])) {
        throw new RuntimeException('That vehicle no longer exists.');
    }
    if ($mechanicId !== null && !db_one('SELECT employee_id FROM MECHANIC WHERE employee_id = ?', [$mechanicId])) {
        throw new RuntimeException('That employee is not a mechanic.');
    }

    $serviceDateVal = $serviceDate !== '' ? $serviceDate : null;
    $completionVal = $completion !== '' ? $completion : null;

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $previousVehicle = null;
        if ($id !== null) {
            $before = db_one('SELECT vehicle_id FROM MAINTENANCE WHERE maintenance_id = ?', [$id]);
            if (!$before) {
                throw new RuntimeException("Work order #{$id} no longer exists.");
            }
            $previousVehicle = (int) $before['vehicle_id'];
            db_execute(
                'UPDATE MAINTENANCE SET service_date = ?, status = ?, maintenance_type = ?, problem_description = ?,
                 priority = ?, repair_cost = ?, completion_date = ?, vehicle_id = ?, mechanic_id = ?
                 WHERE maintenance_id = ?',
                [
                    $serviceDateVal, $status, $type, $problem, $priority, $cost, $completionVal,
                    $vehicleId, $mechanicId, $id,
                ]
            );
        } else {
            db_execute(
                'INSERT INTO MAINTENANCE (service_date, status, maintenance_type, problem_description, priority,
                                          repair_cost, completion_date, vehicle_id, mechanic_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $serviceDateVal, $status, $type, $problem, $priority, $cost, $completionVal,
                    $vehicleId, $mechanicId,
                ]
            );
            $id = (int) $pdo->lastInsertId();
        }

        $newVehicleStatus = null;
        if ($syncVehicle) {
            $newVehicleStatus = sync_vehicle_status($vehicleId);
            if ($previousVehicle !== null && $previousVehicle !== $vehicleId) {
                sync_vehicle_status($previousVehicle);
            }
        }

        $pdo->commit();
    } catch (Throwable $inner) {
        $pdo->rollBack();
        throw $inner;
    }

    $verb = isset($_POST['maintenance_id']) && trim((string) $_POST['maintenance_id']) !== '' ? 'updated' : 'opened';
    $tail = $newVehicleStatus ? " Vehicle #{$vehicleId} is now \"{$newVehicleStatus}\"." : '';
    flash_set('success', "Work order #{$id} {$verb}.{$tail}");
    redirect('/maintenance_work_order.php?maintenance_id=' . $id);
} catch (Throwable $e) {
    flash_set('error', $e instanceof RuntimeException ? $e->getMessage() : friendly_db_error($e));
    redirect('/maintenance_work_order.php' . ($id ? '?maintenance_id=' . $id : ''));
}

function sync_vehicle_status(int $vehicleId): ?string
{
    $row = db_one(
        "SELECT (SELECT COUNT(*) FROM MAINTENANCE WHERE vehicle_id = ? AND status <> 'Completed') AS active,
                service_status AS status
         FROM VEHICLE WHERE vehicle_id = ?",
        [$vehicleId, $vehicleId]
    );
    if (!$row || $row['status'] === 'Out of Service') {
        return null;
    }
    if ((int) $row['active'] > 0 && $row['status'] !== 'Under Maintenance') {
        db_execute("UPDATE VEHICLE SET service_status = 'Under Maintenance' WHERE vehicle_id = ?", [$vehicleId]);
        return 'Under Maintenance';
    }
    if ((int) $row['active'] === 0 && $row['status'] === 'Under Maintenance') {
        db_execute("UPDATE VEHICLE SET service_status = 'Available' WHERE vehicle_id = ?", [$vehicleId]);
        return 'Available';
    }
    return null;
}
