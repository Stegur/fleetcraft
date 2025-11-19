<?php
declare(strict_types=1);

/**
 * Параметры подключения для Doctrine Migrations (DBAL).
 * CLI прочитает этот файл, создаст Connection и выполнит миграции.
 */
return [
    'driver' => 'pdo_sqlite',
    'path'   => __DIR__ . '/var/fleetcraft.sqlite',
];
