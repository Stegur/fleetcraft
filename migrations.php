<?php
declare(strict_types=1);

/**
 * Doctrine Migrations — конфигурация для CLI (без подключения к БД).
 * Подключение будет передано через опцию --db-configuration.
 */
return [
    'table_storage' => [
        'table_name'                 => 'doctrine_migration_versions',
        'version_column_name'        => 'version',
        'executed_at_column_name'    => 'executed_at',
        'execution_time_column_name' => 'execution_time',
    ],
    'migrations_paths' => [
        'App\\Migrations' => __DIR__ . '/database/migrations',
    ],
    'all_or_nothing'          => true,
    'check_database_platform' => false,
];
