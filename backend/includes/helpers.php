<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function h(null|string|int|float $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function start_app_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function flash_set(string $type, string $message): void
{
    start_app_session();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array
{
    start_app_session();
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function post_str(string $key): string
{
    return trim((string) ($_POST[$key] ?? ''));
}

function post_optional_int(string $key): ?int
{
    $raw = trim((string) ($_POST[$key] ?? ''));
    if ($raw === '') {
        return null;
    }
    if (!ctype_digit($raw)) {
        return null;
    }
    return (int) $raw;
}

function get_optional_int(string $key): ?int
{
    $raw = trim((string) ($_GET[$key] ?? ''));
    if ($raw === '') {
        return null;
    }
    if (!ctype_digit($raw)) {
        return null;
    }
    return (int) $raw;
}

function selected($current, $value): string
{
    return (string) $current === (string) $value ? ' selected' : '';
}

function render_flash(): void
{
    $flash = flash_get();
    if (!$flash) {
        return;
    }
    $cls = $flash['type'] === 'error' ? 'flash flash-error' : 'flash flash-success';
    echo '<div class="' . h($cls) . '">' . h($flash['message']) . '</div>';
}

function friendly_db_error(Throwable $e): string
{
    $msg = $e->getMessage();
    if (str_contains($msg, 'Duplicate') || str_contains($msg, '1062')) {
        return 'That value must be unique. A matching record already exists.';
    }
    if (str_contains($msg, '1451') || str_contains($msg, 'foreign key constraint')) {
        return 'Cannot delete this record because other rows still reference it.';
    }
    if (str_contains($msg, '1452')) {
        return 'A related record is missing (foreign key). Check your selections.';
    }
    if (str_contains($msg, 'CHECK')) {
        return 'A database check constraint rejected this data. Review the field values.';
    }
    return 'Database error: ' . $msg;
}

function vehicle_options(): array
{
    return db_query(
        "SELECT vehicle_id, serial_number, vehicle_type, manufacturer, model, service_status
         FROM VEHICLE ORDER BY vehicle_id"
    );
}

function route_options(): array
{
    return db_query("SELECT route_id, route_name FROM ROUTE ORDER BY route_id");
}

function driver_options(): array
{
    return db_query(
        "SELECT d.employee_id, CONCAT(e.first_name, ' ', e.last_name) AS name
         FROM DRIVER d
         JOIN EMPLOYEE e ON e.employee_id = d.employee_id
         ORDER BY d.employee_id"
    );
}

function mechanic_options(): array
{
    return db_query(
        "SELECT m.employee_id, CONCAT(e.first_name, ' ', e.last_name) AS name
         FROM MECHANIC m
         JOIN EMPLOYEE e ON e.employee_id = m.employee_id
         ORDER BY m.employee_id"
    );
}

function label_vehicle(array $v): string
{
    return sprintf(
        '%d — %s (%s %s) [%s]',
        $v['vehicle_id'],
        $v['serial_number'],
        $v['manufacturer'],
        $v['model'],
        $v['service_status']
    );
}
