<?php

declare(strict_types=1);

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;

function testConnection(): Connection
{
    static $connection = null;

    if ($connection instanceof Connection) {
        return $connection;
    }

    $connection = DriverManager::getConnection([
        'driver' => 'pdo_sqlite',
        'memory' => true,
    ]);

    createTestSchema($connection);

    return $connection;
}

function createTestSchema(Connection $connection): void
{
    // vehicles
    $connection->executeStatement(
        'CREATE TABLE IF NOT EXISTS vehicles (
            id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
            vin TEXT NOT NULL UNIQUE,
            reg_plate TEXT NOT NULL UNIQUE,
            brand TEXT NOT NULL,
            model TEXT NOT NULL,
            fuel_type TEXT NOT NULL,
            year INTEGER NOT NULL,
            odometer_km INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL
        )',
    );

    // drivers
    $connection->executeStatement(
        'CREATE TABLE IF NOT EXISTS drivers (
            id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
            name TEXT NOT NULL,
            license_number TEXT NOT NULL UNIQUE,
            phone TEXT,
            created_at TEXT NOT NULL
        )',
    );

    // assignments
    $connection->executeStatement(
        'CREATE TABLE assignments (
            id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
            driver_id INTEGER NOT NULL,
            vehicle_id INTEGER NOT NULL,
            started_at TEXT NOT NULL,
            ended_at TEXT,
            status TEXT NOT NULL,
            note TEXT,
            FOREIGN KEY(driver_id) REFERENCES drivers(id),
            FOREIGN KEY(vehicle_id) REFERENCES vehicles(id)
        )',
    );

    $connection->executeStatement('CREATE INDEX idx_assignments_driver_id ON assignments (driver_id)');
    $connection->executeStatement('CREATE INDEX idx_assignments_vehicle_id ON assignments (vehicle_id)');
    $connection->executeStatement('CREATE INDEX idx_assignments_status ON assignments (status)');
}
