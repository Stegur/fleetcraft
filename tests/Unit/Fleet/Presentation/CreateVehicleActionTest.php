<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use App\Fleet\Infrastructure\VehicleRepository;
use App\Fleet\Presentation\Http\Vehicle\CreateVehicleAction;

it('creates vehicle from valid JSON payload', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM vehicles');

    $repository = new VehicleRepository($connection);
    $action = new CreateVehicleAction($repository);

    $payload = [
        'vin' => 'WVWZZZ1JZXW000999',
        'reg_plate' => 'TST999',
        'brand' => 'Volvo',
        'model' => 'XC60',
        'fuel_type' => 'diesel',
        'year' => 2020,
    ];

    $request = new ServerRequest(
        'POST',
        '/vehicles',
        ['Content-Type' => 'application/json'],
        json_encode($payload, JSON_THROW_ON_ERROR),
    );

    $response = $action($request);

    expect($response->getStatusCode())->toBe(201);

    $body = (string) $response->getBody();
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    expect($data['id'])->toBeInt();
    expect($data['vin'])->toBe($payload['vin']);
    expect($data['reg_plate'])->toBe('TST999');
    expect($data['brand'])->toBe('Volvo');

    $row = $connection->fetchAssociative(
        'SELECT * FROM vehicles WHERE vin = :vin',
        ['vin' => $payload['vin']],
    );

    expect($row)->not()->toBeFalse();
});

it('returns 400 on invalid JSON', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM vehicles');

    $repository = new VehicleRepository($connection);
    $action = new CreateVehicleAction($repository);

    $invalidJson = '{"vin": "WVWZZZ1JZXW000999", "reg_plate": "TST999"';

    $request = new ServerRequest(
        'POST',
        '/vehicles',
        ['Content-Type' => 'application/json'],
        $invalidJson,
    );

    $response = $action($request);

    expect($response->getStatusCode())->toBe(400);

    $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

    expect($data['error'])->toBe('Invalid JSON payload');
});

it('returns 422 on invalid JSON with "Invalid vehicle data."', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM vehicles');

    $repository = new VehicleRepository($connection);
    $action = new CreateVehicleAction($repository);

    $payload = [
        'vin' => 'WVWZZZ1JZXW000999',
        'reg_plate' => 'T',
        'brand' => 'Volvo',
        'model' => 'XC60',
        'fuel_type' => 'diesel',
        'year' => 2020,
    ];

    $request = new ServerRequest(
        'POST',
        '/vehicles',
        ['Content-Type' => 'application/json'],
        json_encode($payload, JSON_THROW_ON_ERROR),
    );

    $response = $action($request);

    expect($response->getStatusCode())->toBe(422);

    $body = (string) $response->getBody();
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    expect($data['error'])->toBe('Invalid vehicle data.');
});

it('returns 422 on invalid JSON with duplicate Vin', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM vehicles');

    $repository = new VehicleRepository($connection);
    $action = new CreateVehicleAction($repository);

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

    $payload = [
        'vin' => 'WVWZZZ1JZXW000042',
        'reg_plate' => 'TST999',
        'brand' => 'Volvo',
        'model' => 'XC60',
        'fuel_type' => 'diesel',
        'year' => 2020,
    ];

    $request = new ServerRequest(
        'POST',
        '/vehicles',
        ['Content-Type' => 'application/json'],
        json_encode($payload, JSON_THROW_ON_ERROR),
    );

    $response = $action($request);

    expect($response->getStatusCode())->toBe(422);

    $body = (string) $response->getBody();
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    expect($data['error'])->toBe('Vehicle with same VIN or registration plate already exists.');
});

it('returns 422 on invalid JSON with duplicate registration plate', function () {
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

    $repository = new VehicleRepository($connection);
    $action = new CreateVehicleAction($repository);

    $payload = [
        'vin' => 'WVWZZZ1JZSW000042',
        'reg_plate' => 'XYZ999',
        'brand' => 'Volvo',
        'model' => 'XC60',
        'fuel_type' => 'diesel',
        'year' => 2020,
    ];

    $request = new ServerRequest(
        'POST',
        '/vehicles',
        ['Content-Type' => 'application/json'],
        json_encode($payload, JSON_THROW_ON_ERROR),
    );

    $response = $action($request);

    expect($response->getStatusCode())->toBe(422);

    $body = (string) $response->getBody();
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    expect($data['error'])->toBe('Vehicle with same VIN or registration plate already exists.');
});
