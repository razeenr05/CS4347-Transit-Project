<?php
declare(strict_types=1);

return [
    'host' => getenv('DB_HOST') ?: 'mysql',
    'port' => (int) (getenv('DB_PORT') ?: 3306),
    'user' => getenv('DB_USER') ?: 'transit_app',
    'password' => getenv('DB_PASSWORD') ?: 'transit_app_pw',
    'database' => getenv('DB_NAME') ?: 'city_transit_hub',
];
