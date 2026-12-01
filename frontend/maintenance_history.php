<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

$vehicleId = get_optional_int('vehicle_id');
$run = isset($_GET['vehicle_id']);
$vehicle = null;
$rows = [];
$totalCost = 0.0;

if ($run) {
    if ($vehicleId === null) {
        flash_set('error', 'Enter a valid Vehicle ID.');
        redirect('maintenance_history.php');
    }
    $vehicle = db_one('SELECT * FROM VEHICLE WHERE vehicle_id = ?', [$vehicleId]);
    if (!$vehicle) {
        flash_set('error', "Vehicle #{$vehicleId} was not found.");
        redirect('maintenance_history.php');
    }
    $rows = db_query(
        'SELECT maintenance_id, vehicle_id, service_date, maintenance_type, problem_description,
                priority, status, repair_cost, completion_date, mechanic_name
         FROM v_maintenance_details
         WHERE vehicle_id = ?
         ORDER BY COALESCE(service_date, completion_date) DESC, maintenance_id DESC',
        [$vehicleId]
    );
    foreach ($rows as $r) {
        if ($r['repair_cost'] !== null) {
            $totalCost += (float) $r['repair_cost'];
        }
    }
}

page_header('Maintenance History');
?>
    <h2>Maintenance History</h2>
    <p class="help">
      Enter a Vehicle ID to look up its work orders.
    </p>

    <form action="maintenance_history.php" method="get">
      <div class="form-row">
        <label for="vehicle_id" class="required">Vehicle ID</label>
        <input type="number" id="vehicle_id" name="vehicle_id" required min="1" step="1"
               placeholder="e.g. 101" value="<?= h($vehicleId !== null ? (string) $vehicleId : '') ?>">
      </div>
      <div class="actions">
        <button type="submit">Search</button>
      </div>
    </form>

    <?php if ($run && $vehicle): ?>
      <h3>
        History for vehicle #<?= (int) $vehicle['vehicle_id'] ?>
        (<?= h($vehicle['serial_number']) ?>)
      </h3>
      <p class="help">
        <?= h($vehicle['vehicle_type'] . ' · ' . $vehicle['manufacturer'] . ' ' . $vehicle['model']) ?>
        · status <?= h($vehicle['service_status']) ?>
        · <?= count($rows) ?> work order(s)
        · total repair cost $<?= h(number_format($totalCost, 2)) ?>
      </p>
      <?php if (!$rows): ?>
        <p class="help">No work orders for this vehicle.</p>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>Work order ID</th><th>Service date</th><th>Type</th><th>Problem</th>
              <th>Priority</th><th>Status</th><th>Mechanic</th><th>Repair cost</th><th>Completed</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td><?= (int) $r['maintenance_id'] ?></td>
                <td><?= h($r['service_date'] ?? '') ?></td>
                <td><?= h($r['maintenance_type']) ?></td>
                <td><?= h($r['problem_description']) ?></td>
                <td><?= h($r['priority']) ?></td>
                <td><?= h($r['status']) ?></td>
                <td><?= h($r['mechanic_name'] ?? '') ?></td>
                <td><?= $r['repair_cost'] !== null ? h(number_format((float) $r['repair_cost'], 2)) : '' ?></td>
                <td><?= h($r['completion_date'] ?? '') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    <?php endif; ?>
<?php page_footer(); ?>
