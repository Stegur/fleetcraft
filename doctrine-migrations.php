<?php
declare(strict_types=1);

use Doctrine\DBAL\DriverManager;
use Doctrine\Migrations\Configuration\Connection\ExistingConnection;
use Doctrine\Migrations\Configuration\Migration\ConfigurationArray;
use Doctrine\Migrations\DependencyFactory;

$projectDir = __DIR__;

require $projectDir . '/vendor/autoload.php';

// .env опционален; если .env есть — можем подтянуть, если нет — ничего страшного
if (is_file($projectDir . '/.env')) {
    (new Symfony\Component\Dotenv\Dotenv())->usePutenv()->load($projectDir . '/.env');
}

$sqlitePath = $projectDir . '/var/fleetcraft.sqlite';

$connection = DriverManager::getConnection([
    'driver' => 'pdo_sqlite',
    'path' => $sqlitePath,
]);

$config = new ConfigurationArray([
    'table_storage' => [
        'table_name' => 'doctrine_migration_versions',
        'version_column_name' => 'version',
        'executed_at_column_name' => 'executed_at',
        'execution_time_column_name' => 'execution_time',
    ],
    'migrations_paths' => [
        'App\\Migrations' => $projectDir . '/database/migrations',
    ],
    'all_or_nothing' => true,
    'check_database_platform' => false,
]);

return DependencyFactory::fromConnection($config, new ExistingConnection($connection));
