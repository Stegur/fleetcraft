<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use App\Fleet\Infrastructure\VehicleRepository;
use App\Fleet\Presentation\Http\Vehicle\UpdateVehicleAction;

it('updates vehicle with full payload', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM vehicles');

    $connection->insert('vehicles', [
        'id' => 7,
        'vin' => 'WVWZZZ1JZXW000777',
        'reg_plate' => 'OLD777',
        'brand' => 'Volvo',
        'model' => 'XC60',
        'fuel_type' => 'diesel',
        'year' => 2018,
        'odometer_km' => 100000,
        'created_at' => '2025-01-01 10:00:00',
    ]);

    $repository = new VehicleRepository($connection);
    $action = new UpdateVehicleAction($repository);

    $payload = [
        'vin' => 'WVWZZZ1JZXW000888',
        'reg_plate' => 'NEW777',
        'brand' => 'BMW',
        'model' => 'X5',
        'fuel_type' => 'diesel',
        'year' => 2021,
    ];

    $request = new ServerRequest(
        'PUT',
        '/vehicles/7',
        ['Content-Type' => 'application/json'],
        json_encode($payload, JSON_THROW_ON_ERROR),
    );

    $response = $action($request, '7');

    expect($response->getStatusCode())->toBe(200);

    $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

    expect($data['id'])->toBe(7);
    expect($data['brand'])->toBe('BMW');
    expect($data['model'])->toBe('X5');

    $row = $connection->fetchAssociative(
        'SELECT * FROM vehicles WHERE id = :id',
        ['id' => 7],
    );

    expect($row['vin'])->toBe('WVWZZZ1JZXW000888');
    expect($row['reg_plate'])->toBe('NEW777');
});

it('returns 404 when updating non-existing vehicle', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM vehicles');

    $repository = new VehicleRepository($connection);
    $action = new UpdateVehicleAction($repository);

    $payload = [
        'vin' => 'WVWZZZ1JZXW000999',
        'reg_plate' => 'NOPE999',
        'brand' => 'BMW',
        'model' => 'X5',
        'fuel_type' => 'diesel',
        'year' => 2021,
    ];

    $request = new ServerRequest(
        'PUT',
        '/vehicles/999',
        ['Content-Type' => 'application/json'],
        json_encode($payload, JSON_THROW_ON_ERROR),
    );

    $response = $action($request, '999');

    expect($response->getStatusCode())->toBe(404);

    $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
    expect($data['error'])->toBe('Vehicle not found.');
});


it('returns 422 when updating vehicle with duplicate registration plate', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM vehicles');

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

    $connection->insert('vehicles', [
        'id' => 43,
        'vin' => 'WVWZZZ1JAXW000042',
        'reg_plate' => 'XYA999',
        'brand' => 'Tesla',
        'model' => 'Model 3',
        'fuel_type' => 'electric',
        'year' => 2021,
        'odometer_km' => 15000,
        'created_at' => '2025-01-02 03:04:05',
    ]);

    $repository = new VehicleRepository($connection);
    $action = new UpdateVehicleAction($repository);

    $payload = [
        'vin' => 'WVWZZZ1JZSW000042',
        'reg_plate' => 'XYA999',
        'brand' => 'Volvo',
        'model' => 'XC60',
        'fuel_type' => 'diesel',
        'year' => 2020,
    ];

    $request = new ServerRequest(
        'PUT',
        '/vehicles/42',
        ['Content-Type' => 'application/json'],
        json_encode($payload, JSON_THROW_ON_ERROR),
    );

    $response = $action($request, '42');

    expect($response->getStatusCode())->toBe(422);

    $body = (string) $response->getBody();
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    expect($data['error'])->toBe('Vehicle with same VIN or registration plate already exists.');
});
