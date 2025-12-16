<?php

declare(strict_types=1);

use App\Fleet\Infrastructure\VehicleRepository;
use App\Fleet\Presentation\Http\Vehicle\ListVehiclesAction;

it('returns list of vehicles as JSON', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM vehicles');

    $connection->insert('vehicles', [
        'id' => 1,
        'vin' => 'WVWZZZ1JZXW000001',
        'reg_plate' => 'AAA111',
        'brand' => 'Volvo',
        'model' => 'XC60',
        'fuel_type' => 'diesel',
        'year' => 2019,
        'odometer_km' => 10000,
        'created_at' => '2025-01-01 10:00:00',
    ]);

    $connection->insert('vehicles', [
        'id' => 2,
        'vin' => 'WVWZZZ1JZXW000002',
        'reg_plate' => 'BBB222',
        'brand' => 'BMW',
        'model' => 'X3',
        'fuel_type' => 'diesel',
        'year' => 2020,
        'odometer_km' => 20000,
        'created_at' => '2025-02-01 11:00:00',
    ]);

    $repository = new VehicleRepository($connection);

    $action = new ListVehiclesAction($repository);

    $response = $action->__invoke();

    expect($response->getStatusCode())->toBe(200);
    expect($response->getHeaderLine('Content-Type'))
        ->toBe('application/json; charset=utf-8');

    $body = (string) $response->getBody();

    /** @var array<int, array<string, mixed>> $data */
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    expect($data)->toHaveCount(2);

    expect($data[0]['id'])->toBe(1);
    expect($data[0]['vin'])->toBe('WVWZZZ1JZXW000001');
    expect($data[0]['reg_plate'])->toBe('AAA111');

    expect($data[1]['id'])->toBe(2);
    expect($data[1]['vin'])->toBe('WVWZZZ1JZXW000002');
    expect($data[1]['reg_plate'])->toBe('BBB222');
});

it('returns empty array when no vehicles', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM vehicles');

    $repository = new VehicleRepository($connection);
    $action = new ListVehiclesAction($repository);

    $response = $action->__invoke();

    expect($response->getStatusCode())->toBe(200);

    $body = (string) $response->getBody();

    /** @var array<int, array<string, mixed>> $data */
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    expect($data)->toBeArray();
    expect($data)->toHaveCount(0);
});
