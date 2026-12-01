<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

$counts = [
    'vehicles' => 0,
    'trips' => 0,
    'open_orders' => 0,
    'routes' => 0,
];
$dbOk = true;
$dbError = '';

try {
    $counts['vehicles'] = (int) (db_one('SELECT COUNT(*) AS n FROM VEHICLE')['n'] ?? 0);
    $counts['trips'] = (int) (db_one('SELECT COUNT(*) AS n FROM TRIP')['n'] ?? 0);
    $counts['open_orders'] = (int) (db_one("SELECT COUNT(*) AS n FROM MAINTENANCE WHERE status <> 'Completed'")['n'] ?? 0);
    $counts['routes'] = (int) (db_one('SELECT COUNT(*) AS n FROM ROUTE')['n'] ?? 0);
    $upcoming = db_query(
        "SELECT trip_id, trip_date, scheduled_departure, route_name, driver_name, serial_number
         FROM v_trip_details
         WHERE trip_status IN ('Scheduled','Delayed') AND trip_date >= CURDATE()
         ORDER BY trip_date, scheduled_departure
         LIMIT 5"
    );
    $urgent = db_query(
        "SELECT maintenance_id, vehicle_id, serial_number, priority, status, problem_description
         FROM v_maintenance_details
         WHERE status <> 'Completed' AND priority IN ('High','Critical')
         ORDER BY FIELD(priority,'Critical','High'), maintenance_id
         LIMIT 5"
    );
} catch (Throwable $e) {
    $dbOk = false;
    $dbError = $e->getMessage();
    $upcoming = [];
    $urgent = [];
}

page_header('Home', 'Fleet operations overview');
?>
    <h2>Home</h2>
    <p class="lead">
      Manage buses and light rail vehicles, schedule trips, track maintenance
      work orders, and look up fleet information.
    </p>

    <?php if (!$dbOk): ?>
      <div class="flash flash-error">
        Unable to reach the fleet database right now. Please try again shortly.
      </div>
    <?php else: ?>
      <p class="db-badge">Systems online</p>
      <ul class="stat-row">
        <li><strong><?= $counts['vehicles'] ?></strong> vehicles</li>
        <li><strong><?= $counts['trips'] ?></strong> trips</li>
        <li><strong><?= $counts['open_orders'] ?></strong> open work orders</li>
        <li><strong><?= $counts['routes'] ?></strong> routes</li>
      </ul>
    <?php endif; ?>

    <h3>Operations</h3>
    <ul class="home-links">
      <li><a href="vehicle_management.php">Vehicle Management</a> — add, update, or delete a vehicle</li>
      <li><a href="trip_scheduling.php">Trip Scheduling</a> — schedule, edit, or delete a trip</li>
      <li><a href="maintenance_work_order.php">Maintenance Work Orders</a> — open or update a work order</li>
      <li><a href="vehicle_search.php">Vehicle Search</a> — filter by type and service status</li>
      <li><a href="maintenance_history.php">Maintenance History</a> — look up work orders for a vehicle</li>
      <li><a href="reports.php">Reports</a> — route use, driver workload, repair costs</li>
      <li><a href="sql_injection.php">SQL Injection</a> — vulnerable and secure vehicle lookup</li>
    </ul>

    <?php if ($dbOk): ?>
      <h3>Upcoming trips</h3>
      <?php if (!$upcoming): ?>
        <p class="help">No upcoming scheduled or delayed trips.</p>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>Trip</th><th>Date</th><th>Depart</th><th>Route</th><th>Driver</th><th>Vehicle</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($upcoming as $t): ?>
              <tr>
                <td><?= (int) $t['trip_id'] ?></td>
                <td><?= h($t['trip_date']) ?></td>
                <td><?= h(substr((string) $t['scheduled_departure'], 0, 5)) ?></td>
                <td><?= h($t['route_name']) ?></td>
                <td><?= h($t['driver_name']) ?></td>
                <td><?= h($t['serial_number']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>

      <h3>Urgent open work orders</h3>
      <?php if (!$urgent): ?>
        <p class="help">No high/critical open work orders.</p>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>WO</th><th>Vehicle</th><th>Priority</th><th>Status</th><th>Problem</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($urgent as $m): ?>
              <tr>
                <td><?= (int) $m['maintenance_id'] ?></td>
                <td><?= (int) $m['vehicle_id'] ?> (<?= h($m['serial_number']) ?>)</td>
                <td><?= h($m['priority']) ?></td>
                <td><?= h($m['status']) ?></td>
                <td><?= h($m['problem_description']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    <?php endif; ?>
<?php page_footer(); ?>
