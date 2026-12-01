<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

$byVehicle = db_query(
    'SELECT vehicle_id, serial_number, vehicle_type, total_work_orders, open_work_orders, total_repair_cost
     FROM v_vehicle_maintenance_summary
     ORDER BY total_repair_cost DESC, vehicle_id'
);
$drivers = db_query(
    'SELECT driver_id, driver_name, total_trips, completed_trips, upcoming_trips, miles_driven
     FROM v_driver_workload
     ORDER BY total_trips DESC, driver_id'
);
$routes = db_query(
    'SELECT route_id, route_name, distance, total_trips, completed_trips, delayed_trips, canceled_trips
     FROM v_route_utilization
     ORDER BY total_trips DESC, route_id'
);

page_header('Reports', 'Fleet reports');
?>
    <h2>Fleet Reports</h2>
    <p class="help">
      Fleet-wide summaries for repair costs, driver workload, and route use.
    </p>

    <h3>Repair cost by vehicle</h3>
    <table>
      <thead>
        <tr>
          <th>Vehicle</th><th>Type</th><th>Work orders</th><th>Open</th><th>Total repair cost</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($byVehicle as $r): ?>
          <tr>
            <td><?= (int) $r['vehicle_id'] ?> (<?= h($r['serial_number']) ?>)</td>
            <td><?= h($r['vehicle_type']) ?></td>
            <td><?= (int) $r['total_work_orders'] ?></td>
            <td><?= (int) $r['open_work_orders'] ?></td>
            <td>$<?= h(number_format((float) $r['total_repair_cost'], 2)) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <h3>Driver workload</h3>
    <table>
      <thead>
        <tr>
          <th>Driver</th><th>Total trips</th><th>Completed</th><th>Upcoming</th><th>Miles driven</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($drivers as $d): ?>
          <tr>
            <td><?= (int) $d['driver_id'] ?> — <?= h($d['driver_name']) ?></td>
            <td><?= (int) $d['total_trips'] ?></td>
            <td><?= (int) $d['completed_trips'] ?></td>
            <td><?= (int) $d['upcoming_trips'] ?></td>
            <td><?= h(number_format((float) $d['miles_driven'], 1)) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <h3>Route utilization</h3>
    <table>
      <thead>
        <tr>
          <th>Route</th><th>Distance</th><th>Total</th><th>Completed</th><th>Delayed</th><th>Canceled</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($routes as $r): ?>
          <tr>
            <td><?= (int) $r['route_id'] ?> — <?= h($r['route_name']) ?></td>
            <td><?= h(number_format((float) $r['distance'], 1)) ?></td>
            <td><?= (int) $r['total_trips'] ?></td>
            <td><?= (int) $r['completed_trips'] ?></td>
            <td><?= (int) $r['delayed_trips'] ?></td>
            <td><?= (int) $r['canceled_trips'] ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
<?php page_footer(); ?>
