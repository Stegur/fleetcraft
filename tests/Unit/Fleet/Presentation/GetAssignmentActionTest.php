<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use App\Fleet\Infrastructure\AssignmentRepository;
use App\Fleet\Presentation\Http\Assignment\GetAssignmentAction;

it('returns assignment as JSON by id', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM assignments');

    $connection->insert('assignments', [
        'id' => 100,
        'driver_id' => 1,
        'vehicle_id' => 10,
        'started_at' => '2025-01-15 09:00:00',
        'ended_at' => null,
        'status' => 'active',
        'note' => 'Night shift',
    ]);

    $repository = new AssignmentRepository($connection);
    $action = new GetAssignmentAction($repository);

    $request = new ServerRequest('GET', '/assignments/100');
    $response = $action($request, '100');

    expect($response->getStatusCode())->toBe(200);
    expect($response->getHeaderLine('Content-Type'))
        ->toBe('application/json; charset=utf-8');

    $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

    expect($data['id'])->toBe(100);
    expect($data['driver_id'])->toBe(1);
    expect($data['vehicle_id'])->toBe(10);
    expect($data['status'])->toBe('active');
    expect($data['note'])->toBe('Night shift');
});

it('returns 404 when assignment not found', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM assignments');

    $repository = new AssignmentRepository($connection);
    $action = new GetAssignmentAction($repository);

    $request = new ServerRequest('GET', '/assignments/999');
    $response = $action($request, '999');

    expect($response->getStatusCode())->toBe(404);

    $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
    expect($data['error'])->toBe('Assignment not found.');
});
