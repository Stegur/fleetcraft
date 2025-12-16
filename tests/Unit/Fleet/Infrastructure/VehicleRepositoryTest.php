<?php

declare(strict_types=1);

use App\Fleet\Domain\Vin;
use App\Fleet\Domain\Vehicle\Vehicle;
use App\Fleet\Domain\RegistrationPlate;
use App\Fleet\Domain\Vehicle\VehicleId;
use App\Fleet\Infrastructure\VehicleRepository;

it('saves a new vehicle to the database', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM vehicles');

    $repository = new VehicleRepository($connection);

    $vehicle = Vehicle::createNew(
        new Vin('WVWZZZ1JZXW000001'),
        new RegistrationPlate('ABC123'),
        'Volvo',
        'XC60',
        'diesel',
        2019,
    );

    $repository->save($vehicle);

    $row = $connection->fetchAssociative(
        'SELECT * FROM vehicles WHERE vin = :vin',
        ['vin' => 'WVWZZZ1JZXW000001'],
    );

    expect($row)->not()->toBeFalse();
    expect($row['vin'])->toBe('WVWZZZ1JZXW000001');
    expect($row['reg_plate'])->toBe('ABC123');
    expect($row['brand'])->toBe('Volvo');
    expect($row['model'])->toBe('XC60');
    expect((int) $row['year'])->toBe(2019);
    expect($row['fuel_type'])->toBe('diesel');
    expect((int) $row['odometer_km'])->toBe(0);
});

it('assigns id when saving a new vehicle', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM vehicles');

    $repository = new VehicleRepository($connection);

    $vehicle = Vehicle::createNew(
        new Vin('WVWZZZ1JZXW100001'),
        new RegistrationPlate('TST111'),
        'Volvo',
        'XC60',
        'diesel',
        2019,
    );

    $saved = $repository->save($vehicle);

    expect($saved->id()->value())->toBeInt();
    expect($saved->id()->value())->toBeGreaterThan(0);

    $row = $connection->fetchAssociative(
        'SELECT * FROM vehicles WHERE id = :id',
        ['id' => $saved->id()->value()],
    );

    expect($row)->not()->toBeFalse();
    expect($row['vin'])->toBe('WVWZZZ1JZXW100001');
    expect($row['reg_plate'])->toBe('TST111');
});

it('loads vehicle by id from the database', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE from vehicles');

    $connection->insert('vehicles', [
        'id' => 42,
        'vin' => 'WVWZZZ1JZXW000042',
        'reg_plate' => 'XYZ999',
        'brand' => 'Tesla',
        'model' => 'Model 3',
        'fuel_type' => 'electric',
        'year' => 2021,
        'odometer_km' => 15000,
        'created_at' => '2025-01-02 03:04:05',
    ]);

    $repository = new VehicleRepository($connection);

    $vehicle = $repository->getById(new VehicleId(42));

    expect($vehicle->id()->value())->toBe(42);
    expect($vehicle->vin()->value())->toBe('WVWZZZ1JZXW000042');
    expect($vehicle->registrationPlate()->value())->toBe('XYZ999');
    expect($vehicle->brand())->toBe('Tesla');
    expect($vehicle->model())->toBe('Model 3');
    expect($vehicle->fuelType())->toBe('electric');
    expect($vehicle->year())->toBe(2021);
    expect($vehicle->odometerKm())->toBe(15000);
    expect($vehicle->createdAt()->format('Y-m-d H:i:s'))->toBe('2025-01-02 03:04:05');
});

it('updates existing vehicle and keeps the same id', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM vehicles');

    $repository = new VehicleRepository($connection);

    $vehicle = Vehicle::createNew(
        new Vin('WVWZZZ1JZXW200001'),
        new RegistrationPlate('UPD123'),
        'Volvo',
        'XC60',
        'diesel',
        2018,
    );

    $saved = $repository->save($vehicle);
    $savedId = $saved->id();

    $updated = Vehicle::restore(
        $savedId,
        $saved->vin(),
        $saved->registrationPlate(),
        'Tesla',
        'Model 3',
        'electric',
        2021,
        12345,
        $saved->createdAt(),
    );

    $result = $repository->save($updated);

    expect($result->id()->value())->toBe($savedId->value());

    $row = $connection->fetchAssociative(
        'SELECT * FROM vehicles WHERE id = :id',
        ['id' => $savedId->value()],
    );

    expect($row)->not()->toBeFalse();
    expect($row['brand'])->toBe('Tesla');
    expect($row['model'])->toBe('Model 3');
    expect((int) $row['year'])->toBe(2021);
    expect((int) $row['odometer_km'])->toBe(12345);
});

it('throws exception when vehicle not found', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM vehicles');

    $repository = new VehicleRepository($connection);

    $repository->getById(new VehicleId(999));
})->throws(RuntimeException::class, 'Vehicle was not found.');

it('returns array of 2 vehicles', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM vehicles');

    $connection->insert('vehicles', [
        'id' => 43,
        'vin' => 'WVWZZZ1JZXW000042',
        'reg_plate' => 'XYZ999',
        'brand' => 'Tesla',
        'model' => 'Model 3',
        'fuel_type' => 'electric',
        'year' => 2021,
        'odometer_km' => 15000,
        'created_at' => '2025-01-02 03:04:05',
    ]);

    $connection->insert('vehicles', [
        'id' => 44,
        'vin' => 'WVWZZZ1XKLW000042',
        'reg_plate' => 'ASA2019',
        'brand' => 'Mercedes-Benz',
        'model' => 'X250d',
        'fuel_type' => 'diesel',
        'year' => 2020,
        'odometer_km' => 19000,
        'created_at' => '2025-01-22 05:04:05',
    ]);

    $repository = new VehicleRepository($connection);

    $vehicles = $repository->all();

    expect(count($vehicles))->toBe(2);
    expect($vehicles)->each->toBeInstanceOf(Vehicle::class);

    expect($vehicles[0]->id()->value())->toBe(43);
    expect($vehicles[0]->vin()->value())->toBe('WVWZZZ1JZXW000042');
    expect($vehicles[0]->registrationPlate()->value())->toBe('XYZ999');
    expect($vehicles[0]->brand())->toBe('Tesla');
    expect($vehicles[0]->model())->toBe('Model 3');
    expect($vehicles[0]->fuelType())->toBe('electric');
    expect($vehicles[0]->year())->toBe(2021);
    expect($vehicles[0]->odometerKm())->toBe(15000);
    expect($vehicles[0]->createdAt()->format('Y-m-d H:i:s'))->toBe('2025-01-02 03:04:05');

    expect($vehicles[1]->id()->value())->toBe(44);
    expect($vehicles[1]->vin()->value())->toBe('WVWZZZ1XKLW000042');
    expect($vehicles[1]->registrationPlate()->value())->toBe('ASA2019');
    expect($vehicles[1]->brand())->toBe('Mercedes-Benz');
    expect($vehicles[1]->model())->toBe('X250d');
    expect($vehicles[1]->fuelType())->toBe('diesel');
    expect($vehicles[1]->year())->toBe(2020);
    expect($vehicles[1]->odometerKm())->toBe(19000);
    expect($vehicles[1]->createdAt()->format('Y-m-d H:i:s'))->toBe('2025-01-22 05:04:05');
});

it('deletes vehicle by id', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM vehicles');

    $connection->insert('vehicles', [
        'id' => 10,
        'vin' => 'WVWZZZ1JZXW000999',
        'reg_plate' => 'DEL123',
        'brand' => 'Volvo',
        'model' => 'XC40',
        'fuel_type' => 'diesel',
        'year' => 2020,
        'odometer_km' => 50000,
        'created_at' => '2025-01-01 10:00:00',
    ]);

    $repository = new VehicleRepository($connection);

    $repository->delete(new VehicleId(10));

    $row = $connection->fetchAssociative(
        'SELECT * FROM vehicles WHERE id = :id',
        ['id' => 10],
    );

    expect($row)->toBeFalse();
});
