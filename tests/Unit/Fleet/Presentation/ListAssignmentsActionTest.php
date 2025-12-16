<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use App\Fleet\Infrastructure\AssignmentRepository;
use App\Fleet\Presentation\Http\Assignment\ListAssignmentsAction;

it('returns list of assignments as JSON', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM assignments');

    $connection->insert('assignments', [
        'id' => 1,
        'driver_id' => 1,
        'vehicle_id' => 10,
        'started_at' => '2025-01-15 09:00:00',
        'ended_at' => null,
        'status' => 'active',
        'note' => null,
    ]);

    $connection->insert('assignments', [
        'id' => 2,
        'driver_id' => 2,
        'vehicle_id' => 11,
        'started_at' => '2025-01-16 09:00:00',
        'ended_at' => '2025-01-16 18:00:00',
        'status' => 'completed',
        'note' => 'Day shift',
    ]);

    $repository = new AssignmentRepository($connection);
    $action = new ListAssignmentsAction($repository);

    $request = new ServerRequest('GET', '/assignments');
    $response = $action($request);

    expect($response->getStatusCode())->toBe(200);

    $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

    expect($data)->toHaveCount(2);

    expect($data[0]['id'])->toBe(1);
    expect($data[0]['status'])->toBe('active');

    expect($data[1]['id'])->toBe(2);
    expect($data[1]['status'])->toBe('completed');
    expect($data[1]['note'])->toBe('Day shift');
});

it('returns empty array when no assignments', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM assignments');

    $repository = new AssignmentRepository($connection);
    $action = new ListAssignmentsAction($repository);

    $request = new ServerRequest('GET', '/assignments');
    $response = $action($request);

    expect($response->getStatusCode())->toBe(200);

    $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

    expect($data)->toBeArray();
    expect($data)->toHaveCount(0);
});
