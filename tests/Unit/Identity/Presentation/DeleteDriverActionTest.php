<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use App\Identity\Infrastructure\DriverRepository;
use App\Identity\Presentation\Http\DeleteDriverAction;

it('deletes existing driver and returns 204', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM drivers');

    $connection->insert('drivers', [
        'id' => 30,
        'name' => 'Sarah Connor',
        'license_number' => 'DEL999',
        'phone' => '555-0000',
        'created_at' => '2025-01-10 12:00:00',
    ]);

    $repository = new DriverRepository($connection);
    $action = new DeleteDriverAction($repository);

    $request = new ServerRequest('DELETE', '/drivers/30');

    $response = $action($request, '30');

    expect($response->getStatusCode())->toBe(204);
    expect((string) $response->getBody())->toBe('');

    $row = $connection->fetchAssociative(
        'SELECT * FROM drivers WHERE id = :id',
        ['id' => 30],
    );

    expect($row)->toBeFalse();
});

it('returns 404 when driver does not exist', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM drivers');

    $repository = new DriverRepository($connection);
    $action = new DeleteDriverAction($repository);

    $request = new ServerRequest('DELETE', '/drivers/999');

    $response = $action($request, '999');

    expect($response->getStatusCode())->toBe(404);

    $body = (string) $response->getBody();
    /** @var array<string, mixed> $data */
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    expect($data['error'])->toBe('Driver not found.');
});
