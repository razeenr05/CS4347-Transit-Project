<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

$type = trim((string) ($_GET['vehicle_type'] ?? ''));
$status = trim((string) ($_GET['service_status'] ?? ''));
$run = isset($_GET['vehicle_type']) || isset($_GET['service_status']) || isset($_GET['search']);

$rows = [];
if ($run) {
    $where = [];
    $params = [];
    if ($type !== '') {
        $where[] = 'vehicle_type = ?';
        $params[] = $type;
    }
    if ($status !== '') {
        $where[] = 'service_status = ?';
        $params[] = $status;
    }
    $sql = 'SELECT vehicle_id, serial_number, vehicle_type, manufacturer, model, mileage, service_status FROM VEHICLE'
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . ' ORDER BY vehicle_id';
    $rows = db_query($sql, $params);
}

page_header('Vehicle Search');
?>
    <h2>Vehicle Search</h2>
    <p class="help">
      Filter vehicles by type and service status. Choose Any to ignore a filter.
    </p>

    <form action="vehicle_search.php" method="get">
      <input type="hidden" name="search" value="1">
      <div class="form-row">
        <label for="vehicle_type">Vehicle type</label>
        <select id="vehicle_type" name="vehicle_type">
          <option value="">Any</option>
          <option value="Bus"<?= selected($type, 'Bus') ?>>Bus</option>
          <option value="Light Rail"<?= selected($type, 'Light Rail') ?>>Light Rail</option>
        </select>
      </div>
      <div class="form-row">
        <label for="service_status">Service status</label>
        <select id="service_status" name="service_status">
          <option value="">Any</option>
          <?php foreach (['Available', 'Assigned', 'Under Maintenance', 'Out of Service'] as $s): ?>
            <option value="<?= h($s) ?>"<?= selected($status, $s) ?>><?= h($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="actions">
        <button type="submit">Search</button>
      </div>
    </form>

    <?php if ($run): ?>
      <h3>Results (<?= count($rows) ?>)</h3>
      <?php if (!$rows): ?>
        <p class="help">No vehicles matched those filters.</p>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>Vehicle ID</th><th>Serial number</th><th>Type</th>
              <th>Manufacturer</th><th>Model</th><th>Mileage</th><th>Service status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td><?= (int) $r['vehicle_id'] ?></td>
                <td><?= h($r['serial_number']) ?></td>
                <td><?= h($r['vehicle_type']) ?></td>
                <td><?= h($r['manufacturer']) ?></td>
                <td><?= h($r['model']) ?></td>
                <td><?= h((string) $r['mileage']) ?></td>
                <td><?= h($r['service_status']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    <?php endif; ?>
<?php page_footer(); ?>
