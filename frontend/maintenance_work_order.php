<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

$editId = get_optional_int('maintenance_id');
$edit = $editId ? db_one('SELECT * FROM MAINTENANCE WHERE maintenance_id = ?', [$editId]) : null;
if ($editId && !$edit) {
    flash_set('error', "Work order #{$editId} was not found.");
    redirect('maintenance_work_order.php');
}

$vehicles = vehicle_options();
$mechanics = mechanic_options();
$orders = db_query(
    "SELECT maintenance_id, vehicle_id, serial_number, service_date, maintenance_type,
            priority, status, repair_cost, mechanic_name, problem_description
     FROM v_maintenance_details
     ORDER BY maintenance_id DESC
     LIMIT 40"
);

page_header('Maintenance Work Order', 'Maintenance');
?>
    <h2>Maintenance Work Order</h2>
    <p class="help">
      Open a new work order or update an existing one. A completion date is required
      when status is Completed. Optionally sync the vehicle’s service status when saving.
    </p>

    <form id="maintenance-form" action="actions/maintenance_save.php" method="post">
      <fieldset>
        <legend>Identify existing work order (update only)</legend>
        <div class="form-row">
          <label for="maintenance_id">Maintenance ID</label>
          <input type="number" id="maintenance_id" name="maintenance_id" min="1" step="1"
                 placeholder="Leave blank for a new work order"
                 value="<?= h($edit['maintenance_id'] ?? '') ?>">
        </div>
      </fieldset>

      <fieldset>
        <legend>Work order details</legend>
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
          <label for="service_date">Service date</label>
          <input type="date" id="service_date" name="service_date"
                 value="<?= h($edit['service_date'] ?? '') ?>">
        </div>
        <div class="form-row">
          <label for="maintenance_type" class="required">Maintenance type</label>
          <select id="maintenance_type" name="maintenance_type" required>
            <option value="">— Select type —</option>
            <?php foreach (['Inspection', 'Service', 'Repair'] as $t): ?>
              <option value="<?= h($t) ?>"<?= selected($edit['maintenance_type'] ?? '', $t) ?>><?= h($t) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row">
          <label for="problem_description" class="required">Problem description</label>
          <textarea id="problem_description" name="problem_description" required maxlength="500"
                    placeholder="Describe the issue or requested work"><?= h($edit['problem_description'] ?? '') ?></textarea>
        </div>
        <div class="form-row">
          <label for="priority" class="required">Priority</label>
          <select id="priority" name="priority" required>
            <?php foreach (['Low', 'Medium', 'High', 'Critical'] as $p): ?>
              <option value="<?= h($p) ?>"<?= selected($edit['priority'] ?? 'Medium', $p) ?>><?= h($p) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row">
          <label for="status" class="required">Status</label>
          <select id="status" name="status" required>
            <?php foreach (['Open', 'In Progress', 'Completed'] as $s): ?>
              <option value="<?= h($s) ?>"<?= selected($edit['status'] ?? 'Open', $s) ?>><?= h($s) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row">
          <label for="mechanic_id">Mechanic</label>
          <select id="mechanic_id" name="mechanic_id">
            <option value="">Unassigned</option>
            <?php foreach ($mechanics as $m): ?>
              <option value="<?= (int) $m['employee_id'] ?>"<?= selected($edit['mechanic_id'] ?? '', $m['employee_id']) ?>>
                <?= h($m['employee_id'] . ' — ' . $m['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row">
          <label for="repair_cost">Repair cost</label>
          <input type="number" id="repair_cost" name="repair_cost" min="0" step="0.01"
                 placeholder="Optional; must be nonnegative"
                 value="<?= h($edit['repair_cost'] ?? '') ?>">
        </div>
        <div class="form-row">
          <label for="completion_date">Completion date</label>
          <input type="date" id="completion_date" name="completion_date"
                 value="<?= h($edit['completion_date'] ?? '') ?>">
        </div>
        <div class="form-row checkbox-group">
          <label>
            <input type="checkbox" name="sync_vehicle_status" value="on" checked>
            Update the vehicle’s service status from this work order
          </label>
        </div>
      </fieldset>

      <div class="actions">
        <button type="submit"><?= $edit ? 'Update work order' : 'Save work order' ?></button>
        <?php if ($edit): ?>
          <a class="button secondary" href="maintenance_work_order.php">Clear / new</a>
        <?php endif; ?>
      </div>
    </form>

    <h3>Recent work orders</h3>
    <table>
      <thead>
        <tr>
          <th>ID</th><th>Vehicle</th><th>Type</th><th>Priority</th>
          <th>Status</th><th>Mechanic</th><th>Cost</th><th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td><?= (int) $o['maintenance_id'] ?></td>
            <td><?= (int) $o['vehicle_id'] ?> (<?= h($o['serial_number']) ?>)</td>
            <td><?= h($o['maintenance_type']) ?></td>
            <td><?= h($o['priority']) ?></td>
            <td><?= h($o['status']) ?></td>
            <td><?= h($o['mechanic_name'] ?? '—') ?></td>
            <td><?= $o['repair_cost'] !== null ? h(number_format((float) $o['repair_cost'], 2)) : '' ?></td>
            <td class="row-actions">
              <a href="maintenance_work_order.php?maintenance_id=<?= (int) $o['maintenance_id'] ?>">Edit</a>
              <form action="actions/maintenance_delete.php" method="post" class="inline-form"
                    onsubmit="return confirm('Delete work order #<?= (int) $o['maintenance_id'] ?>?');">
                <input type="hidden" name="maintenance_id" value="<?= (int) $o['maintenance_id'] ?>">
                <button type="submit" class="linkish">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
<?php page_footer(); ?>
