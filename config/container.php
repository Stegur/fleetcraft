<?php

declare(strict_types=1);

use Monolog\Level;
use Monolog\Logger;
use DI\ContainerBuilder;
use Psr\Log\LoggerInterface;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Monolog\Handler\StreamHandler;
use Psr\Container\ContainerInterface;

return (function (): ContainerInterface{
    $builder = new ContainerBuilder();
    $builder->addDefinitions([
        'project.dir' => fn() => dirname(__DIR__),
        LoggerInterface::class => function (ContainerInterface $container) {
            $log = new Logger('app');
            $log->pushHandler(new StreamHandler($container->get('project.dir') . '/var/app.log', Level::Debug));
            return $log;
        },
        Connection::class => function (ContainerInterface $container) {
            $projectDir = $container->get('project.dir');

            return DriverManager::getConnection([
                'driver' => 'pdo_sqlite',
                'path'   => $projectDir . '/var/fleetcraft.sqlite',
            ]);
        }

    ]);
    return $builder->build();
})();