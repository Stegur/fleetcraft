<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use App\Fleet\Infrastructure\VehicleRepository;
use App\Fleet\Presentation\Http\Vehicle\GetVehicleAction;

it('returns vehicle as JSON by id', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM vehicles');

    $connection->insert('vehicles', [
        'id' => 42,
        'vin' => 'WVWZZZ1JZXW000042',
        'reg_plate' => 'TST042',
        'brand' => 'Volvo',
        'model' => 'XC60',
        'fuel_type' => 'diesel',
        'year' => 2019,
        'odometer_km' => 123000,
        'created_at' => '2025-01-01 10:00:00',
    ]);

    $repository = new VehicleRepository($connection);

    $action = new GetVehicleAction($repository);

    $request = new ServerRequest('GET', '/vehicles/42');

    $response = $action($request, '42');

    expect($response->getStatusCode())->toBe(200);

    expect($response->getHeaderLine('Content-Type'))
        ->toBe('application/json; charset=utf-8');

    $body = (string) $response->getBody();

    /** @var array<string, mixed> $data */
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    expect($data['id'])->toBe(42);
    expect($data['vin'])->toBe('WVWZZZ1JZXW000042');
    expect($data['reg_plate'])->toBe('TST042');
    expect($data['brand'])->toBe('Volvo');
    expect($data['model'])->toBe('XC60');
    expect($data['fuel_type'])->toBe('diesel');
    expect($data['year'])->toBe(2019);
    expect($data['odometer_km'])->toBe(123000);
    expect($data['created_at'])->toBe('2025-01-01 10:00:00');
});

it('returns 404 when vehicle not found', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM vehicles');

    $repository = new VehicleRepository($connection);

    $action = new GetVehicleAction($repository);

    $request = new ServerRequest('GET', '/vehicles/999');

    $response = $action($request, '999');

    expect($response->getStatusCode())->toBe(404);

    $body = (string) $response->getBody();

    /** @var array<string, mixed> $data */
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    expect($data['error'])->toBe('Vehicle not found.');
});
