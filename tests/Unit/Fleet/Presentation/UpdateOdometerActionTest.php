<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use App\Fleet\Infrastructure\VehicleRepository;
use App\Fleet\Presentation\Http\Vehicle\UpdateOdometerAction;

it('updates odometer with valid value', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM vehicles');

    $connection->insert('vehicles', [
        'id' => 7,
        'vin' => 'WVWZZZ1JZXW000777',
        'reg_plate' => 'ODO777',
        'brand' => 'Volvo',
        'model' => 'XC60',
        'fuel_type' => 'diesel',
        'year' => 2018,
        'odometer_km' => 10000,
        'created_at' => '2025-01-01 10:00:00',
    ]);

    $repository = new VehicleRepository($connection);
    $action = new UpdateOdometerAction($repository);

    $payload = [
        'odometer_km' => 15000,
    ];

    $request = new ServerRequest(
        'PATCH',
        '/vehicles/7/odometer',
        ['Content-Type' => 'application/json'],
        json_encode($payload, JSON_THROW_ON_ERROR),
    );

    $response = $action($request, '7');

    expect($response->getStatusCode())->toBe(200);

    $body = (string) $response->getBody();
    /** @var array<string, mixed> $data */
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    expect($data['id'])->toBe(7);
    expect($data['odometer_km'])->toBe(15000);

    $row = $connection->fetchAssociative(
        'SELECT odometer_km FROM vehicles WHERE id = :id',
        ['id' => 7],
    );

    expect($row)->not()->toBeFalse();
    expect((int) $row['odometer_km'])->toBe(15000);
});

it('returns 404 when vehicle not found', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM vehicles');

    $repository = new VehicleRepository($connection);
    $action = new UpdateOdometerAction($repository);

    $payload = [
        'odometer_km' => 15000,
    ];

    $request = new ServerRequest(
        'PATCH',
        '/vehicles/999/odometer',
        ['Content-Type' => 'application/json'],
        json_encode($payload, JSON_THROW_ON_ERROR),
    );

    $response = $action($request, '999');

    expect($response->getStatusCode())->toBe(404);

    $body = (string) $response->getBody();
    /** @var array<string, mixed> $data */
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    expect($data['error'])->toBe('Vehicle not found.');
});

it('returns 400 when odometer_km field is missing', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM vehicles');

    $connection->insert('vehicles', [
        'id' => 8,
        'vin' => 'WVWZZZ1JZXW000888',
        'reg_plate' => 'ODO888',
        'brand' => 'Volvo',
        'model' => 'XC40',
        'fuel_type' => 'diesel',
        'year' => 2019,
        'odometer_km' => 5000,
        'created_at' => '2025-01-01 10:00:00',
    ]);

    $repository = new VehicleRepository($connection);
    $action = new UpdateOdometerAction($repository);

    $request = new ServerRequest(
        'PATCH',
        '/vehicles/8/odometer',
        ['Content-Type' => 'application/json'],
        json_encode([], JSON_THROW_ON_ERROR),
    );

    $response = $action($request, '8');

    expect($response->getStatusCode())->toBe(400);

    $body = (string) $response->getBody();
    /** @var array<string, mixed> $data */
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    expect($data['error'])->toBe('Field "odometer_km" is required.');
});

it('returns 422 when new odometer is less than current', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM vehicles');

    $connection->insert('vehicles', [
        'id' => 9,
        'vin' => 'WVWZZZ1JZXW000999',
        'reg_plate' => 'ODO999',
        'brand' => 'Volvo',
        'model' => 'XC90',
        'fuel_type' => 'diesel',
        'year' => 2020,
        'odometer_km' => 20000,
        'created_at' => '2025-01-01 10:00:00',
    ]);

    $repository = new VehicleRepository($connection);
    $action = new UpdateOdometerAction($repository);

    $payload = [
        'odometer_km' => 15000,
    ];

    $request = new ServerRequest(
        'PATCH',
        '/vehicles/9/odometer',
        ['Content-Type' => 'application/json'],
        json_encode($payload, JSON_THROW_ON_ERROR),
    );

    $response = $action($request, '9');

    expect($response->getStatusCode())->toBe(422);

    $body = (string) $response->getBody();
    /** @var array<string, mixed> $data */
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    expect($data['error'])->toBe('Invalid odometer value.');
    expect($data['details'])->toBeString();
});
