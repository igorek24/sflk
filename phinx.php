<?php

/**
 * Phinx database migration configuration.
 *
 * Uses the same database settings as the application.
 */

declare(strict_types=1);

$env = fn (string $key, mixed $default = null): mixed => $_ENV[$key] ?? getenv($key) ?: $default;

return [
    'paths' => [
        'migrations' => '%%PHINX_CONFIG_DIR%%/database/migrations',
        'seeds' => '%%PHINX_CONFIG_DIR%%/database/seeds',
    ],
    'environments' => [
        'default_migration_table' => 'phinxlog',
        'default_environment' => 'default',
        'default' => [
            'adapter' => 'mysql',
            'host' => $env('DB_HOST', 'localhost'),
            'port' => (int) $env('DB_PORT', 3306),
            'name' => $env('DB_NAME', 'shortener'),
            'user' => $env('DB_USER', 'shortener'),
            'pass' => $env('DB_PASS', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
        ],
    ],
    'version_order' => 'creation',
];
