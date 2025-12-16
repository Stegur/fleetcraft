<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use App\Identity\Infrastructure\DriverRepository;
use App\Identity\Presentation\Http\CreateDriverAction;

it('creates driver from valid JSON payload', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM drivers');

    $repository = new DriverRepository($connection);
    $action = new CreateDriverAction($repository);

    $payload = [
        'name' => 'Samanta Smith',
        'license_number' => 'ASA345TU',
    ];

    $request = new ServerRequest(
        'POST',
        '/drivers',
        ['Content-Type' => 'application/json'],
        json_encode($payload, JSON_THROW_ON_ERROR),
    );

    $response = $action($request);

    expect($response->getStatusCode())->toBe(201);

    $body = (string) $response->getBody();
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    expect($data['id'])->toBeInt();
    expect($data['name'])->toBe($payload['name']);
    expect($data['license_number'])->toBe('ASA345TU');
    expect($data['phone'])->toBeNull();

    $row = $connection->fetchAssociative(
        'SELECT * FROM drivers WHERE id = :id',
        ['id' => $data['id']],
    );

    expect($row)->not()->toBeFalse();
});

it('returns 400 on invalid JSON', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM drivers');

    $repository = new DriverRepository($connection);
    $action = new CreateDriverAction($repository);

    $invalidJson = '{"name": "Sam Gates", "license_number": "SAJK765"';

    $request = new ServerRequest(
        'POST',
        '/drivers',
        ['Content-Type' => 'application/json'],
        $invalidJson,
    );

    $response = $action($request);

    expect($response->getStatusCode())->toBe(400);

    $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

    expect($data['error'])->toBe('Invalid JSON payload');
});

it('returns 422 on invalid JSON with "Invalid driver data."', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM drivers');

    $repository = new DriverRepository($connection);
    $action = new CreateDriverAction($repository);

    $payload = [
        'name' => 'Samanta Smith',
        'license_number' => 1,
    ];

    $request = new ServerRequest(
        'POST',
        '/drivers',
        ['Content-Type' => 'application/json'],
        json_encode($payload, JSON_THROW_ON_ERROR),
    );

    $response = $action($request);

    expect($response->getStatusCode())->toBe(422);

    $body = (string) $response->getBody();
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    expect($data['error'])->toBe('Invalid driver data.');
});

it('returns 422 on invalid JSON with duplicate License number', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM drivers');

    $repository = new DriverRepository($connection);
    $action = new CreateDriverAction($repository);

    $connection->insert('drivers', [
        'id' => 43,
        'name' => 'Samanta Smith',
        'license_number' => 'ASA345TU',
        'created_at' => '2025-01-02 03:04:05',
    ]);

    $payload = [
        'name' => 'Samanta Gates',
        'license_number' => 'ASA345TU',
    ];

    $request = new ServerRequest(
        'POST',
        '/drivers',
        ['Content-Type' => 'application/json'],
        json_encode($payload, JSON_THROW_ON_ERROR),
    );

    $response = $action($request);

    expect($response->getStatusCode())->toBe(422);

    $body = (string) $response->getBody();
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    expect($data['error'])->toBe('Driver with same license number already exists.');
});
