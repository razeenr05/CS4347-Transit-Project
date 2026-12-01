<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

function page_header(string $title, string $subtitle = ''): void
{
    start_app_session();

    $nav = [
        'index.php' => 'Home',
        'vehicle_management.php' => 'Vehicles',
        'trip_scheduling.php' => 'Trips',
        'maintenance_work_order.php' => 'Maintenance',
        'vehicle_search.php' => 'Vehicle Search',
        'maintenance_history.php' => 'Maintenance History',
        'reports.php' => 'Reports',
        'sql_injection.php' => 'SQL Injection',
    ];
    $current = basename($_SERVER['PHP_SELF'] ?? '');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($title) ?> — City Transit Hub</title>
  <link rel="stylesheet" href="styles.css">
  <script src="validation.js" defer></script>
</head>
<body>
  <header>
    <h1>City Transit &amp; Fleet Maintenance Hub</h1>
    <p><?= h($subtitle !== '' ? $subtitle : $title) ?></p>
  </header>
  <nav>
    <?php foreach ($nav as $href => $label): ?>
      <a href="<?= h($href) ?>"<?= $current === $href ? ' class="active"' : '' ?>><?= h($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <main>
    <?php render_flash(); ?>
<?php
}

function page_footer(): void
{
    ?>
  </main>
  <footer>
    City Transit &amp; Fleet Maintenance Hub
  </footer>
</body>
</html>
<?php
}
