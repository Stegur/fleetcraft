<?php

declare(strict_types=1);

use DI\ContainerBuilder;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use Psr\Log\LoggerInterface;

return (function (): \Psr\Container\ContainerInterface{
    $builder = new ContainerBuilder();
    $builder->addDefinitions([
        'project.dir' => fn() => dirname(__DIR__),
        LoggerInterface::class => function (\Psr\Container\ContainerInterface $container) {
            $log = new Logger('app');
            $log->pushHandler(new StreamHandler($container->get('project.dir') . '/var/app.log', Level::Debug));
            return $log;
        },
        Connection::class => function (\Psr\Container\ContainerInterface $container) {
            $projectDir = $container->get('project.dir');
            $dbUrl = getenv('DB_URL') ?: 'sqlite:///' . $projectDir . '/var/fleetcraft.sqlite';
            $dbUrl = str_replace('%kernel.project_dir%', $projectDir, $dbUrl);
            return DriverManager::getConnection([
                'url' => $dbUrl,
                'driver' => 'pdo_sqlite',
            ]);
        }
    ]);
    return $builder->build();
})();