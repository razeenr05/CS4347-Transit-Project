<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

$serial = trim((string) ($_GET['serial_number'] ?? ''));
$manufacturer = trim((string) ($_GET['manufacturer'] ?? ''));
$status = trim((string) ($_GET['service_status'] ?? ''));
$submitted = isset($_GET['search']);

$rows = [];
$sql = "SELECT vehicle_id, serial_number, vehicle_type, manufacturer, model, mileage, service_status
FROM VEHICLE
WHERE serial_number = ?
  AND manufacturer = ?
  AND service_status = ?";
$error = '';

if ($submitted) {
    try {
        $rows = db_query($sql, [$serial, $manufacturer, $status]);
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

page_header('Secure Lookup', 'SQL Injection');
?>
    <h2>Secure lookup</h2>
    <p class="back-link"><a href="sql_injection.php">Back</a></p>

    <form method="get" action="sql_injection_secure.php">
      <input type="hidden" name="search" value="1">
      <div class="form-row">
        <label for="serial_number">Serial number</label>
        <input type="text" id="serial_number" name="serial_number"
               value="<?= h($serial) ?>">
      </div>
      <div class="form-row">
        <label for="manufacturer">Manufacturer</label>
        <input type="text" id="manufacturer" name="manufacturer"
               value="<?= h($manufacturer) ?>">
      </div>
      <div class="form-row">
        <label for="service_status">Service status</label>
        <input type="text" id="service_status" name="service_status"
               value="<?= h($status) ?>">
      </div>
      <div class="actions">
        <button type="submit">Search</button>
        <a class="button secondary" href="sql_injection_vulnerable.php">Vulnerable lookup</a>
      </div>
    </form>

    <?php if ($submitted): ?>
      <h3>SQL</h3>
      <pre class="demo-payload"><?= h($sql) ?>

Parameters:
  <?= h($serial) ?>

  <?= h($manufacturer) ?>

  <?= h($status) ?></pre>

      <?php if ($error !== ''): ?>
        <div class="flash flash-error"><?= h($error) ?></div>
      <?php else: ?>
        <h3>Results (<?= count($rows) ?>)</h3>
        <?php if (!$rows): ?>
          <p class="help">No rows returned.</p>
        <?php else: ?>
          <table>
            <thead>
              <tr>
                <th>Vehicle ID</th><th>Serial</th><th>Type</th>
                <th>Manufacturer</th><th>Model</th><th>Mileage</th><th>Status</th>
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
    <?php endif; ?>
<?php page_footer(); ?>
