<?php

declare(strict_types=1);

/**
 * Doctrine Migrations settings, loaded by the DependencyFactory entry
 * in config/definitions.php.
 */

return [
    // Migration classes live in migrations/ under this namespace.
    'migrations_paths' => [
        'Makamay\StockFlow\Migrations' => dirname(__DIR__) . '/migrations',
    ],

    // Table in which Doctrine records which migrations have already run.
    'table_storage' => [
        'table_name' => 'doctrine_migration_versions',
    ],
];
