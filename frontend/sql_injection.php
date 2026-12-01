<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

page_header('SQL Injection', 'Vehicle lookup');
?>
    <h2>SQL Injection</h2>
    <ul class="home-links">
      <li><a href="sql_injection_vulnerable.php">Vulnerable lookup</a></li>
      <li><a href="sql_injection_secure.php">Secure lookup</a></li>
    </ul>
<?php page_footer(); ?>
