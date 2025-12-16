<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use App\Identity\Infrastructure\DriverRepository;
use App\Identity\Presentation\Http\UpdateDriverAction;

it('updates driver with full payload', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM drivers');

    $connection->insert('drivers', [
        'id' => 1,
        'name' => 'John Doe',
        'license_number' => 'D123456',
        'phone' => '555-1234',
        'created_at' => '2025-01-10 12:00:00',
    ]);

    $repository = new DriverRepository($connection);
    $action = new UpdateDriverAction($repository);

    $payload = [
        'name' => 'John Updated',
        'license_number' => 'D123456',
        'phone' => '555-9999',
    ];

    $request = new ServerRequest(
        'PUT',
        '/drivers/1',
        ['Content-Type' => 'application/json'],
        json_encode($payload, JSON_THROW_ON_ERROR),
    );

    $response = $action($request, '1');

    expect($response->getStatusCode())->toBe(200);

    $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

    expect($data['id'])->toBe(1);
    expect($data['name'])->toBe('John Updated');
    expect($data['license_number'])->toBe('D123456');
    expect($data['phone'])->toBe('555-9999');

    $row = $connection->fetchAssociative(
        'SELECT * FROM drivers WHERE id = :id',
        ['id' => 1],
    );

    expect($row['name'])->toBe('John Updated');
    expect($row['license_number'])->toBe('D123456');
    expect($row['phone'])->toBe('555-9999');
});

it('returns 404 when updating non-existing driver', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM drivers');

    $repository = new DriverRepository($connection);
    $action = new UpdateDriverAction($repository);

    $payload = [
        'name' => 'Someone',
        'license_number' => 'X000001',
        'phone' => '555-0000',
    ];

    $request = new ServerRequest(
        'PUT',
        '/drivers/999',
        ['Content-Type' => 'application/json'],
        json_encode($payload, JSON_THROW_ON_ERROR),
    );

    $response = $action($request, '999');

    expect($response->getStatusCode())->toBe(404);

    $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

    expect($data['error'])->toBe('Driver not found.');
});

it('returns 400 on invalid JSON', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM drivers');

    $connection->insert('drivers', [
        'id' => 2,
        'name' => 'Json Target',
        'license_number' => 'J123456',
        'phone' => '555-0000',
        'created_at' => '2025-01-10 12:00:00',
    ]);

    $repository = new DriverRepository($connection);
    $action = new UpdateDriverAction($repository);

    $request = new ServerRequest(
        'PUT',
        '/drivers/2',
        ['Content-Type' => 'application/json'],
        '{invalid-json',
    );

    $response = $action($request, '2');

    expect($response->getStatusCode())->toBe(400);

    $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

    expect($data['error'])->toBe('Invalid JSON payload');
});

it('returns 422 on invalid driver data', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM drivers');

    $connection->insert('drivers', [
        'id' => 3,
        'name' => 'Jack Smith',
        'license_number' => 'V123456',
        'phone' => '555-0000',
        'created_at' => '2025-01-10 12:00:00',
    ]);

    $repository = new DriverRepository($connection);
    $action = new UpdateDriverAction($repository);

    $payload = [
        'name' => 'Kevin Brown',
        'license_number' => '789',
        'phone' => '555-1111',
    ];

    $request = new ServerRequest(
        'PUT',
        '/drivers/3',
        ['Content-Type' => 'application/json'],
        json_encode($payload, JSON_THROW_ON_ERROR),
    );

    $response = $action($request, '3');

    expect($response->getStatusCode())->toBe(422);

    $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

    expect($data['error'])->toBe('Invalid driver data.');
    expect($data)->toHaveKey('details');
});

it('returns 422 when updating driver with duplicate license number', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM drivers');

    $connection->insert('drivers', [
        'id' => 10,
        'name' => 'Alex Gates',
        'license_number' => 'L111111',
        'phone' => '555-0001',
        'created_at' => '2025-01-10 12:00:00',
    ]);

    $connection->insert('drivers', [
        'id' => 11,
        'name' => 'Anna Gates',
        'license_number' => 'L222222',
        'phone' => '555-0002',
        'created_at' => '2025-01-10 12:10:00',
    ]);

    $repository = new DriverRepository($connection);
    $action = new UpdateDriverAction($repository);

    $payload = [
        'name' => 'Anna Gates',
        'license_number' => 'L111111',
        'phone' => '555-9999',
    ];

    $request = new ServerRequest(
        'PUT',
        '/drivers/11',
        ['Content-Type' => 'application/json'],
        json_encode($payload, JSON_THROW_ON_ERROR),
    );

    $response = $action($request, '11');

    expect($response->getStatusCode())->toBe(422);

    $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

    expect($data['error'])->toBe('Driver with same license number already exists.');
});
