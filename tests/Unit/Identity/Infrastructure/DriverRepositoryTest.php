<?php

declare(strict_types=1);

use App\Identity\Domain\Driver;
use App\Identity\Domain\DriverId;
use App\Identity\Domain\LicenseNumber;
use App\Identity\Infrastructure\DriverRepository;

it('saves a new driver to the database', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM drivers');

    $repository = new DriverRepository($connection);

    $driver = Driver::createNew(
        'John Doe',
        new LicenseNumber('D123456'),
        '555-1234',
    );

    $repository->save($driver);

    $row = $connection->fetchAssociative(
        'SELECT * FROM drivers WHERE license_number = :license_number',
        ['license_number' => 'D123456'],
    );

    expect($row)->not()->toBeFalse();
    expect($row['name'])->toBe('John Doe');
    expect($row['license_number'])->toBe('D123456');
    expect($row['phone'])->toBe('555-1234');
});

it('loads driver from the databese by id', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM drivers');

    $connection->insert('drivers', [
        'id' => 13,
        'name' => 'Jane Smith',
        'license_number' => 'S654321',
        'created_at' => '2024-05-01 10:20:30'
    ]);

    $repository = new DriverRepository($connection);

    $driver = $repository->getById(new DriverId(13));

    expect($driver->id()->value())->toBe(13);
    expect($driver->name())->toBe('Jane Smith');
    expect($driver->licenseNumber()->value())->toBe('S654321');
    expect($driver->phone())->toBeNull();
    expect($driver->createdAt()->format('Y-m-d H:i:s'))->toBe('2024-05-01 10:20:30');
});

it('throws exection when driver not found', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM drivers');

    $repository = new DriverRepository($connection);

    $repository->getById(new DriverId(999));
})->throws(RuntimeException::class, 'Driver was not found.');

it('returns array of 2 drivers', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM drivers');

    $connection->insert('drivers', 
        [
            'id' => 1,
            'name' => 'Alice Johnson',
            'license_number' => 'A111111',
            'created_at' => '2024-03-15 08:00:00'
        ],
    );

    $connection->insert('drivers', 
        [
        'id' => 2,
        'name' => 'Bob Brown',
        'license_number' => 'B222222',
        'created_at' => '2024-04-20 09:30:00'
    ],
    );

    $repository = new DriverRepository($connection);

    $drivers = $repository->all();

    expect(count($drivers))->toBe(2);
    expect($drivers)->each->toBeInstanceOf(Driver::class);

    expect($drivers[0]->id()->value())->toBe(1);
    expect($drivers[0]->name())->toBe('Alice Johnson');
    expect($drivers[0]->licenseNumber()->value())->toBe('A111111');
    expect($drivers[0]->phone())->toBeNull();
    expect($drivers[0]->createdAt()->format('Y-m-d H:i:s'))->toBe('2024-03-15 08:00:00');

    expect($drivers[1]->id()->value())->toBe(2);
    expect($drivers[1]->name())->toBe('Bob Brown');
    expect($drivers[1]->licenseNumber()->value())->toBe('B222222');
    expect($drivers[1]->phone())->toBeNull();
    expect($drivers[1]->createdAt()->format('Y-m-d H:i:s'))->toBe('2024-04-20 09:30:00');
});