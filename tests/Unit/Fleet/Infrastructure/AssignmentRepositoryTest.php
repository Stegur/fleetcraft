<?php

declare(strict_types=1);

use App\Identity\Domain\DriverId;
use App\Fleet\Domain\Vehicle\VehicleId;
use App\Fleet\Domain\Assignment\Assignment;
use App\Fleet\Domain\Assignment\AssignmentId;
use App\Fleet\Infrastructure\AssignmentRepository;

it('saves a new assignment to the database', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM assignments');
    $connection->executeStatement('DELETE FROM drivers');
    $connection->executeStatement('DELETE FROM vehicles');

    $connection->insert('drivers', [
        'id' => 1,
        'name' => 'John Driver',
        'license_number' => 'D123456',
        'phone' => '555-0000',
        'created_at' => '2025-01-01 10:00:00',
    ]);

    $connection->insert('vehicles', [
        'id' => 1,
        'vin' => 'WVWZZZ1JZXW000001',
        'reg_plate' => 'ASS111',
        'brand' => 'Volvo',
        'model' => 'XC60',
        'fuel_type' => 'diesel',
        'year' => 2019,
        'odometer_km' => 0,
        'created_at' => '2025-01-01 10:00:00',
    ]);

    $repository = new AssignmentRepository($connection);

    $assignment = Assignment::createNew(
        new DriverId(1),
        new VehicleId(1),
        'Night shift',
    );

    $assignment = $repository->save($assignment);

    expect($assignment->id()->value())->toBeGreaterThan(0);

    $row = $connection->fetchAssociative(
        'SELECT * FROM assignments WHERE id = :id',
        ['id' => $assignment->id()->value()],
    );

    expect($row)->not()->toBeFalse();
    expect((int) $row['driver_id'])->toBe(1);
    expect((int) $row['vehicle_id'])->toBe(1);
    expect($row['status'])->toBe(Assignment::STATUS_ACTIVE);
    expect($row['note'])->toBe('Night shift');
});

it('loads assignment by id from the database', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM assignments');
    $connection->executeStatement('DELETE FROM drivers');
    $connection->executeStatement('DELETE FROM vehicles');

    $connection->insert('drivers', [
        'id' => 2,
        'name' => 'Jane Driver',
        'license_number' => 'D654321',
        'phone' => null,
        'created_at' => '2025-01-02 10:00:00',
    ]);

    $connection->insert('vehicles', [
        'id' => 2,
        'vin' => 'WVWZZZ1JZXW000002',
        'reg_plate' => 'ASS222',
        'brand' => 'BMW',
        'model' => 'X3',
        'fuel_type' => 'diesel',
        'year' => 2020,
        'odometer_km' => 5000,
        'created_at' => '2025-01-02 10:00:00',
    ]);

    $connection->insert('assignments', [
        'id' => 100,
        'driver_id' => 2,
        'vehicle_id' => 2,
        'started_at' => '2025-02-01 09:00:00',
        'ended_at' => null,
        'status' => Assignment::STATUS_ACTIVE,
        'note' => 'Morning route',
    ]);

    $repository = new AssignmentRepository($connection);

    $assignment = $repository->getById(new AssignmentId(100));

    expect($assignment->id()->value())->toBe(100);
    expect($assignment->driverId()->value())->toBe(2);
    expect($assignment->vehicleId()->value())->toBe(2);
    expect($assignment->status())->toBe(Assignment::STATUS_ACTIVE);
    expect($assignment->note())->toBe('Morning route');
    expect($assignment->startedAt()->format('Y-m-d H:i:s'))
        ->toBe('2025-02-01 09:00:00');
    expect($assignment->endedAt())->toBeNull();
});

it('throws exception when assignment not found', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM assignments');

    $repository = new AssignmentRepository($connection);

    $repository->getById(new AssignmentId(999));
})->throws(RuntimeException::class, 'Assignment was not found.');

it('returns array of 2 assignments', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM assignments');
    $connection->executeStatement('DELETE FROM drivers');
    $connection->executeStatement('DELETE FROM vehicles');

    $connection->insert('drivers', [
        'id' => 10,
        'name' => 'Alice Driver',
        'license_number' => 'DAAAAA1',
        'phone' => null,
        'created_at' => '2025-01-01 08:00:00',
    ]);

    $connection->insert('drivers', [
        'id' => 11,
        'name' => 'Bob Driver',
        'license_number' => 'DBBBBB2',
        'phone' => null,
        'created_at' => '2025-01-01 09:00:00',
    ]);

    $connection->insert('vehicles', [
        'id' => 10,
        'vin' => 'WVWZZZ1JZXW000010',
        'reg_plate' => 'ASG010',
        'brand' => 'Volvo',
        'model' => 'XC40',
        'fuel_type' => 'diesel',
        'year' => 2019,
        'odometer_km' => 1000,
        'created_at' => '2025-01-01 08:00:00',
    ]);

    $connection->insert('vehicles', [
        'id' => 11,
        'vin' => 'WVWZZZ1JZXW000011',
        'reg_plate' => 'ASG011',
        'brand' => 'Volvo',
        'model' => 'V60',
        'fuel_type' => 'diesel',
        'year' => 2020,
        'odometer_km' => 2000,
        'created_at' => '2025-01-01 09:00:00',
    ]);

    $connection->insert('assignments', [
        'id' => 1,
        'driver_id' => 10,
        'vehicle_id' => 10,
        'started_at' => '2025-02-01 09:00:00',
        'ended_at' => null,
        'status' => Assignment::STATUS_ACTIVE,
        'note' => 'First',
    ]);

    $connection->insert('assignments', [
        'id' => 2,
        'driver_id' => 11,
        'vehicle_id' => 11,
        'started_at' => '2025-02-02 10:00:00',
        'ended_at' => null,
        'status' => Assignment::STATUS_ACTIVE,
        'note' => 'Second',
    ]);

    $repository = new AssignmentRepository($connection);
    $assignments = $repository->all();

    expect($assignments)->toHaveCount(2);
    expect($assignments)->each->toBeInstanceOf(Assignment::class);

    expect($assignments[0]->id()->value())->toBe(1);
    expect($assignments[1]->id()->value())->toBe(2);
});

it('deletes assignment by id', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM assignments');
    $connection->executeStatement('DELETE FROM drivers');
    $connection->executeStatement('DELETE FROM vehicles');

    $connection->insert('drivers', [
        'id' => 20,
        'name' => 'Delete Me',
        'license_number' => 'DELDRV',
        'phone' => null,
        'created_at' => '2025-01-01 10:00:00',
    ]);

    $connection->insert('vehicles', [
        'id' => 20,
        'vin' => 'WVWZZZ1JZXW000020',
        'reg_plate' => 'DEL999',
        'brand' => 'Volvo',
        'model' => 'XC90',
        'fuel_type' => 'diesel',
        'year' => 2018,
        'odometer_km' => 3000,
        'created_at' => '2025-01-01 10:00:00',
    ]);

    $connection->insert('assignments', [
        'id' => 50,
        'driver_id' => 20,
        'vehicle_id' => 20,
        'started_at' => '2025-02-01 09:00:00',
        'ended_at' => null,
        'status' => Assignment::STATUS_ACTIVE,
        'note' => 'To be deleted',
    ]);

    $repository = new AssignmentRepository($connection);

    $repository->delete(new AssignmentId(50));

    $row = $connection->fetchAssociative(
        'SELECT * FROM assignments WHERE id = :id',
        ['id' => 50],
    );

    expect($row)->toBeFalse();
});
