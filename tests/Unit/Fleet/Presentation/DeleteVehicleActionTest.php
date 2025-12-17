<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use App\Fleet\Infrastructure\VehicleRepository;
use App\Fleet\Presentation\Http\Vehicle\DeleteVehicleAction;

it('deletes existing vehicle and returns 204', function () {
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

    $action = new DeleteVehicleAction($repository);

    $request = new ServerRequest('DELETE', '/vehicles/10');

    $response = $action($request, '10');

    expect($response->getStatusCode())->toBe(204);

    expect((string) $response->getBody())->toBe('');

    $row = $connection->fetchAssociative(
        'SELECT * FROM vehicles WHERE id = :id',
        ['id' => 10],
    );

    expect($row)->toBeFalse();
});

it('returns 404 when vehicle does not exist', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM vehicles');

    $repository = new VehicleRepository($connection);

    $action = new DeleteVehicleAction($repository);

    $request = new ServerRequest('DELETE', '/vehicles/999');

    $response = $action($request, '999');

    expect($response->getStatusCode())->toBe(404);

    $body = (string) $response->getBody();

    /** @var array<string, mixed> $data */
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    expect($data['error'])->toBe('Vehicle not found.');
});
