<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

$editId = get_optional_int('vehicle_id');
$edit = $editId ? db_one('SELECT * FROM VEHICLE WHERE vehicle_id = ?', [$editId]) : null;
if ($editId && !$edit) {
    flash_set('error', "Vehicle #{$editId} was not found.");
    redirect('vehicle_management.php');
}

$vehicles = db_query(
    'SELECT vehicle_id, serial_number, vehicle_type, manufacturer, model, model_year,
            mileage, service_status FROM VEHICLE ORDER BY vehicle_id'
);

page_header('Vehicle Management', 'Vehicles');
?>
    <h2>Vehicle Management</h2>
    <p class="help">
      Add a new vehicle or update an existing one. Leave Vehicle ID blank to add.
      Serial number must be unique. Deletes are blocked when trips or work orders reference the vehicle.
    </p>

    <form id="vehicle-form" action="actions/vehicle_save.php" method="post">
      <fieldset>
        <legend>Identify existing vehicle (update only)</legend>
        <div class="form-row">
          <label for="vehicle_id">Vehicle ID</label>
          <input type="number" id="vehicle_id" name="vehicle_id" min="1" step="1"
                 placeholder="Leave blank for a new vehicle"
                 value="<?= h($edit['vehicle_id'] ?? '') ?>">
        </div>
      </fieldset>

      <fieldset>
        <legend>Vehicle details</legend>
        <div class="form-row">
          <label for="serial_number" class="required">Serial number</label>
          <input type="text" id="serial_number" name="serial_number" required
                 maxlength="50" placeholder="e.g. BUS-2020-104"
                 value="<?= h($edit['serial_number'] ?? '') ?>">
        </div>
        <div class="form-row">
          <label for="vehicle_type" class="required">Vehicle type</label>
          <select id="vehicle_type" name="vehicle_type" required>
            <option value="">— Select type —</option>
            <option value="Bus"<?= selected($edit['vehicle_type'] ?? '', 'Bus') ?>>Bus</option>
            <option value="Light Rail"<?= selected($edit['vehicle_type'] ?? '', 'Light Rail') ?>>Light Rail</option>
          </select>
        </div>
        <div class="form-row">
          <label for="manufacturer" class="required">Manufacturer</label>
          <input type="text" id="manufacturer" name="manufacturer" required maxlength="100"
                 value="<?= h($edit['manufacturer'] ?? '') ?>">
        </div>
        <div class="form-row">
          <label for="model" class="required">Model</label>
          <input type="text" id="model" name="model" required maxlength="100"
                 value="<?= h($edit['model'] ?? '') ?>">
        </div>
        <div class="form-row">
          <label for="model_year" class="required">Model year</label>
          <input type="number" id="model_year" name="model_year" required min="1980" max="2100" step="1"
                 value="<?= h((string) ($edit['model_year'] ?? '')) ?>">
        </div>
        <div class="form-row">
          <label for="mileage" class="required">Mileage</label>
          <input type="number" id="mileage" name="mileage" required min="0" step="0.1"
                 value="<?= h((string) ($edit['mileage'] ?? '0')) ?>">
        </div>
        <div class="form-row">
          <label for="service_status" class="required">Service status</label>
          <select id="service_status" name="service_status" required>
            <?php foreach (['Available', 'Assigned', 'Under Maintenance', 'Out of Service'] as $s): ?>
              <option value="<?= h($s) ?>"<?= selected($edit['service_status'] ?? 'Available', $s) ?>><?= h($s) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </fieldset>

      <div class="actions">
        <button type="submit"><?= $edit ? 'Update vehicle' : 'Save vehicle' ?></button>
        <?php if ($edit): ?>
          <a class="button secondary" href="vehicle_management.php">Clear / new</a>
        <?php endif; ?>
      </div>
    </form>

    <h3>Fleet roster</h3>
    <table>
      <thead>
        <tr>
          <th>ID</th><th>Serial</th><th>Type</th><th>Make / model</th>
          <th>Year</th><th>Mileage</th><th>Status</th><th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($vehicles as $v): ?>
          <tr>
            <td><?= (int) $v['vehicle_id'] ?></td>
            <td><?= h($v['serial_number']) ?></td>
            <td><?= h($v['vehicle_type']) ?></td>
            <td><?= h($v['manufacturer'] . ' ' . $v['model']) ?></td>
            <td><?= (int) $v['model_year'] ?></td>
            <td><?= h((string) $v['mileage']) ?></td>
            <td><?= h($v['service_status']) ?></td>
            <td class="row-actions">
              <a href="vehicle_management.php?vehicle_id=<?= (int) $v['vehicle_id'] ?>">Edit</a>
              <form action="actions/vehicle_delete.php" method="post" class="inline-form"
                    onsubmit="return confirm('Delete vehicle #<?= (int) $v['vehicle_id'] ?>?');">
                <input type="hidden" name="vehicle_id" value="<?= (int) $v['vehicle_id'] ?>">
                <button type="submit" class="linkish">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
<?php page_footer(); ?>
