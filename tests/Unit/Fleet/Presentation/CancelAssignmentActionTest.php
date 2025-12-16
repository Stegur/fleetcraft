<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use App\Fleet\Infrastructure\AssignmentRepository;
use App\Fleet\Presentation\Http\Assignment\CancelAssignmentAction;

it('cancels active assignment with reason', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM assignments');

    $connection->insert('assignments', [
        'id' => 1,
        'driver_id' => 1,
        'vehicle_id' => 10,
        'started_at' => '2025-01-15 09:00:00',
        'ended_at' => null,
        'status' => 'active',
        'note' => 'Initial note',
    ]);

    $repository = new AssignmentRepository($connection);
    $action = new CancelAssignmentAction($repository);

    $payload = [
        'reason' => 'Driver is sick',
    ];

    $request = new ServerRequest(
        'PATCH',
        '/assignments/1/cancel',
        ['Content-Type' => 'application/json'],
        json_encode($payload, JSON_THROW_ON_ERROR),
    );

    $response = $action($request, '1');

    expect($response->getStatusCode())->toBe(200);

    $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

    expect($data['status'])->toBe('cancelled');
    expect($data['ended_at'])->not()->toBeNull();
    expect($data['note'])->toContain('Initial note');
    expect($data['note'])->toContain('Driver is sick');
});

it('returns 404 when cancelling non-existing assignment', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM assignments');

    $repository = new AssignmentRepository($connection);
    $action = new CancelAssignmentAction($repository);

    $request = new ServerRequest('PATCH', '/assignments/999/cancel');
    $response = $action($request, '999');

    expect($response->getStatusCode())->toBe(404);

    $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
    expect($data['error'])->toBe('Assignment not found.');
});

it('returns 422 when cancelling non-active assignment', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM assignments');

    $connection->insert('assignments', [
        'id' => 2,
        'driver_id' => 1,
        'vehicle_id' => 10,
        'started_at' => '2025-01-15 09:00:00',
        'ended_at' => '2025-01-15 18:00:00',
        'status' => 'completed',
        'note' => null,
    ]);

    $repository = new AssignmentRepository($connection);
    $action = new CancelAssignmentAction($repository);

    $request = new ServerRequest('PATCH', '/assignments/2/cancel');
    $response = $action($request, '2');

    expect($response->getStatusCode())->toBe(422);

    $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
    expect($data['error'])->toBe('Invalid assignment state.');
});
