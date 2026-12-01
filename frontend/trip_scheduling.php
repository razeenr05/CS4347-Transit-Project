<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

$editId = get_optional_int('trip_id');
$edit = $editId ? db_one('SELECT * FROM TRIP WHERE trip_id = ?', [$editId]) : null;
if ($editId && !$edit) {
    flash_set('error', "Trip #{$editId} was not found.");
    redirect('trip_scheduling.php');
}

$routes = route_options();
$vehicles = vehicle_options();
$drivers = driver_options();
$trips = db_query(
    "SELECT trip_id, trip_date, trip_status, scheduled_departure, scheduled_arrival,
            route_name, serial_number, driver_name
     FROM v_trip_details
     ORDER BY trip_date DESC, scheduled_departure DESC
     LIMIT 40"
);

page_header('Trip Scheduling', 'Trips');
?>
    <h2>Trip Scheduling</h2>
    <p class="help">
      Schedule a new trip or edit an existing one. Arrival must be after departure.
      Active trips cannot use vehicles that are out of service or under maintenance,
      and cannot double-book a vehicle or driver.
    </p>

    <form id="trip-form" action="actions/trip_save.php" method="post">
      <fieldset>
        <legend>Identify existing trip (edit only)</legend>
        <div class="form-row">
          <label for="trip_id">Trip ID</label>
          <input type="number" id="trip_id" name="trip_id" min="1" step="1"
                 placeholder="Leave blank for a new trip"
                 value="<?= h($edit['trip_id'] ?? '') ?>">
        </div>
      </fieldset>

      <fieldset>
        <legend>Trip details</legend>
        <div class="form-row">
          <label for="trip_date" class="required">Trip date</label>
          <input type="date" id="trip_date" name="trip_date" required
                 value="<?= h($edit['trip_date'] ?? '') ?>">
        </div>
        <div class="form-row">
          <label for="scheduled_departure" class="required">Scheduled departure</label>
          <input type="time" id="scheduled_departure" name="scheduled_departure" required
                 value="<?= h(isset($edit['scheduled_departure']) ? substr((string) $edit['scheduled_departure'], 0, 5) : '') ?>">
        </div>
        <div class="form-row">
          <label for="scheduled_arrival" class="required">Scheduled arrival</label>
          <input type="time" id="scheduled_arrival" name="scheduled_arrival" required
                 value="<?= h(isset($edit['scheduled_arrival']) ? substr((string) $edit['scheduled_arrival'], 0, 5) : '') ?>">
        </div>
        <div class="form-row">
          <label for="route_id" class="required">Route</label>
          <select id="route_id" name="route_id" required>
            <option value="">— Select route —</option>
            <?php foreach ($routes as $r): ?>
              <option value="<?= (int) $r['route_id'] ?>"<?= selected($edit['route_id'] ?? '', $r['route_id']) ?>>
                <?= h($r['route_id'] . ' — ' . $r['route_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row">
          <label for="vehicle_id" class="required">Vehicle</label>
          <select id="vehicle_id" name="vehicle_id" required>
            <option value="">— Select vehicle —</option>
            <?php foreach ($vehicles as $v): ?>
              <option value="<?= (int) $v['vehicle_id'] ?>"<?= selected($edit['vehicle_id'] ?? '', $v['vehicle_id']) ?>>
                <?= h(label_vehicle($v)) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row">
          <label for="driver_id" class="required">Driver</label>
          <select id="driver_id" name="driver_id" required>
            <option value="">— Select driver —</option>
            <?php foreach ($drivers as $d): ?>
              <option value="<?= (int) $d['employee_id'] ?>"<?= selected($edit['driver_id'] ?? '', $d['employee_id']) ?>>
                <?= h($d['employee_id'] . ' — ' . $d['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row">
          <label for="trip_status" class="required">Trip status</label>
          <select id="trip_status" name="trip_status" required>
            <?php foreach (['Scheduled', 'Delayed', 'Completed', 'Canceled'] as $s): ?>
              <option value="<?= h($s) ?>"<?= selected($edit['trip_status'] ?? 'Scheduled', $s) ?>><?= h($s) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </fieldset>

      <div class="actions">
        <button type="submit"><?= $edit ? 'Update trip' : 'Schedule trip' ?></button>
        <?php if ($edit): ?>
          <a class="button secondary" href="trip_scheduling.php">Clear / new</a>
        <?php endif; ?>
      </div>
    </form>

    <h3>Recent trips</h3>
    <table>
      <thead>
        <tr>
          <th>ID</th><th>Date</th><th>Depart–Arrive</th><th>Route</th>
          <th>Vehicle</th><th>Driver</th><th>Status</th><th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($trips as $t): ?>
          <tr>
            <td><?= (int) $t['trip_id'] ?></td>
            <td><?= h($t['trip_date']) ?></td>
            <td><?= h(substr((string) $t['scheduled_departure'], 0, 5)) ?>–<?= h(substr((string) $t['scheduled_arrival'], 0, 5)) ?></td>
            <td><?= h($t['route_name']) ?></td>
            <td><?= h($t['serial_number']) ?></td>
            <td><?= h($t['driver_name']) ?></td>
            <td><?= h($t['trip_status']) ?></td>
            <td class="row-actions">
              <a href="trip_scheduling.php?trip_id=<?= (int) $t['trip_id'] ?>">Edit</a>
              <form action="actions/trip_delete.php" method="post" class="inline-form"
                    onsubmit="return confirm('Delete trip #<?= (int) $t['trip_id'] ?>?');">
                <input type="hidden" name="trip_id" value="<?= (int) $t['trip_id'] ?>">
                <button type="submit" class="linkish">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
<?php page_footer(); ?>
