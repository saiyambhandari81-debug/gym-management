<?php
/**
 * MySQL connection — edit credentials for your environment.
 * Default DB name matches sql/schema.sql
 */
declare(strict_types=1);

return [
    'host' => getenv('GYM_DB_HOST') ?: '127.0.0.1',
    'port' => getenv('GYM_DB_PORT') ?: '3306',
    'database' => getenv('GYM_DB_NAME') ?: 'fitlife_gym',
    'username' => getenv('GYM_DB_USER') ?: 'root',
    'password' => getenv('GYM_DB_PASS') ?: '',
    'charset' => 'utf8mb4',
];
