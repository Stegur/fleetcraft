<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use App\Identity\Infrastructure\DriverRepository;
use App\Identity\Presentation\Http\GetDriverAction;

it('returns driver as JSON by id', function () {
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
    $action = new GetDriverAction($repository);

    $request = new ServerRequest('GET', '/drivers/1');

    $response = $action($request, '1');

    expect($response->getStatusCode())->toBe(200);
    expect($response->getHeaderLine('Content-Type'))
        ->toBe('application/json; charset=utf-8');

    $body = (string) $response->getBody();

    /** @var array<string, mixed> $data */
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    expect($data['id'])->toBe(1);
    expect($data['name'])->toBe('John Doe');
    expect($data['license_number'])->toBe('D123456');
    expect($data['phone'])->toBe('555-1234');
    expect($data['created_at'])->toBe('2025-01-10 12:00:00');
});

it('returns 404 when driver not found', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM drivers');

    $repository = new DriverRepository($connection);
    $action = new GetDriverAction($repository);

    $request = new ServerRequest('GET', '/drivers/999');

    $response = $action($request, '999');

    expect($response->getStatusCode())->toBe(404);

    $body = (string) $response->getBody();
    /** @var array<string, mixed> $data */
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    expect($data['error'])->toBe('Driver not found.');
});
