<?php

declare(strict_types=1);

use App\Identity\Infrastructure\DriverRepository;
use App\Identity\Presentation\Http\ListDriversAction;

it('returns list of drivers as JSON', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM drivers');

    $connection->insert('drivers', [
        'id' => 1,
        'name' => 'Alice Johnson',
        'license_number' => 'A111111',
        'phone' => '555-0001',
        'created_at' => '2024-03-15 08:00:00',
    ]);

    $connection->insert('drivers', [
        'id' => 2,
        'name' => 'Bob Brown',
        'license_number' => 'B222222',
        'phone' => null,
        'created_at' => '2024-04-20 09:30:00',
    ]);

    $repository = new DriverRepository($connection);
    $action = new ListDriversAction($repository);

    $response = $action();

    expect($response->getStatusCode())->toBe(200);
    expect($response->getHeaderLine('Content-Type'))
        ->toBe('application/json; charset=utf-8');

    $body = (string) $response->getBody();

    /** @var array<int, array<string, mixed>> $data */
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    expect($data)->toHaveCount(2);

    expect($data[0]['id'])->toBe(1);
    expect($data[0]['name'])->toBe('Alice Johnson');
    expect($data[0]['license_number'])->toBe('A111111');

    expect($data[1]['id'])->toBe(2);
    expect($data[1]['name'])->toBe('Bob Brown');
    expect($data[1]['license_number'])->toBe('B222222');
});

it('returns empty array when no drivers', function () {
    $connection = testConnection();
    $connection->executeStatement('DELETE FROM drivers');

    $repository = new DriverRepository($connection);
    $action = new ListDriversAction($repository);

    $response = $action();

    expect($response->getStatusCode())->toBe(200);

    $body = (string) $response->getBody();

    /** @var array<int, array<string, mixed>> $data */
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    expect($data)->toBeArray();
    expect($data)->toHaveCount(0);
});
