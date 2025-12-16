<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use App\Fleet\Infrastructure\VehicleRepository;
use App\Identity\Infrastructure\DriverRepository;
use App\Fleet\Infrastructure\AssignmentRepository;
use App\Fleet\Presentation\Http\Assignment\CreateAssignmentAction;

it('creates assignment from valid JSON payload', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM drivers');
    $connection->executeStatement('DELETE FROM vehicles');
    $connection->executeStatement('DELETE FROM assignments');

    // driver
    $connection->insert('drivers', [
        'id' => 1,
        'name' => 'John Doe',
        'license_number' => 'D123456',
        'phone' => '555-1234',
        'created_at' => '2025-01-10 12:00:00',
    ]);

    // vehicle
    $connection->insert('vehicles', [
        'id' => 10,
        'vin' => 'WVWZZZ1JZXW000010',
        'reg_plate' => 'ASS100',
        'brand' => 'Volvo',
        'model' => 'XC60',
        'fuel_type' => 'diesel',
        'year' => 2019,
        'odometer_km' => 50000,
        'created_at' => '2025-01-01 10:00:00',
    ]);

    $assignmentRepository = new AssignmentRepository($connection);
    $driverRepository = new DriverRepository($connection);
    $vehicleRepository = new VehicleRepository($connection);

    $action = new CreateAssignmentAction(
        $assignmentRepository,
        $driverRepository,
        $vehicleRepository,
    );

    $payload = [
        'driver_id' => 1,
        'vehicle_id' => 10,
        'note' => 'Night shift',
    ];

    $request = new ServerRequest(
        'POST',
        '/assignments',
        ['Content-Type' => 'application/json'],
        json_encode($payload, JSON_THROW_ON_ERROR),
    );

    $response = $action($request);

    expect($response->getStatusCode())->toBe(201);
    expect($response->getHeaderLine('Content-Type'))
        ->toBe('application/json; charset=utf-8');

    $body = (string) $response->getBody();

    /** @var array<string, mixed> $data */
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    expect($data['id'])->toBeInt();
    expect($data['driver_id'])->toBe(1);
    expect($data['vehicle_id'])->toBe(10);
    expect($data['status'])->toBe('active');
    expect($data['note'])->toBe('Night shift');

    $row = $connection->fetchAssociative(
        'SELECT * FROM assignments WHERE id = :id',
        ['id' => $data['id']],
    );

    expect($row)->not()->toBeFalse();
    expect((int) $row['driver_id'])->toBe(1);
    expect((int) $row['vehicle_id'])->toBe(10);
    expect($row['status'])->toBe('active');
});

it('returns 400 on invalid JSON', function () {
    $connection = testConnection();

    $assignmentRepository = new AssignmentRepository($connection);
    $driverRepository = new DriverRepository($connection);
    $vehicleRepository = new VehicleRepository($connection);

    $action = new CreateAssignmentAction(
        $assignmentRepository,
        $driverRepository,
        $vehicleRepository,
    );

    $request = new ServerRequest(
        'POST',
        '/assignments',
        ['Content-Type' => 'application/json'],
        '{invalid json',
    );

    $response = $action($request);

    expect($response->getStatusCode())->toBe(400);

    $body = (string) $response->getBody();
    /** @var array<string, mixed> $data */
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    expect($data['error'])->toBe('Invalid JSON payload');
});

it('returns 404 when driver not found', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM drivers');
    $connection->executeStatement('DELETE FROM vehicles');
    $connection->executeStatement('DELETE FROM assignments');

    $connection->insert('vehicles', [
        'id' => 10,
        'vin' => 'WVWZZZ1JZXW000010',
        'reg_plate' => 'ASS100',
        'brand' => 'Volvo',
        'model' => 'XC60',
        'fuel_type' => 'diesel',
        'year' => 2019,
        'odometer_km' => 50000,
        'created_at' => '2025-01-01 10:00:00',
    ]);

    $assignmentRepository = new AssignmentRepository($connection);
    $driverRepository = new DriverRepository($connection);
    $vehicleRepository = new VehicleRepository($connection);

    $action = new CreateAssignmentAction(
        $assignmentRepository,
        $driverRepository,
        $vehicleRepository,
    );

    $payload = [
        'driver_id' => 999,
        'vehicle_id' => 10,
    ];

    $request = new ServerRequest(
        'POST',
        '/assignments',
        ['Content-Type' => 'application/json'],
        json_encode($payload, JSON_THROW_ON_ERROR),
    );

    $response = $action($request);

    expect($response->getStatusCode())->toBe(404);

    $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
    expect($data['error'])->toBe('Driver not found.');
});

it('returns 404 when vehicle not found', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM drivers');
    $connection->executeStatement('DELETE FROM vehicles');
    $connection->executeStatement('DELETE FROM assignments');

    $connection->insert('drivers', [
        'id' => 1,
        'name' => 'John Doe',
        'license_number' => 'D123456',
        'phone' => '555-1234',
        'created_at' => '2025-01-10 12:00:00',
    ]);

    $assignmentRepository = new AssignmentRepository($connection);
    $driverRepository = new DriverRepository($connection);
    $vehicleRepository = new VehicleRepository($connection);

    $action = new CreateAssignmentAction(
        $assignmentRepository,
        $driverRepository,
        $vehicleRepository,
    );

    $payload = [
        'driver_id' => 1,
        'vehicle_id' => 999,
    ];

    $request = new ServerRequest(
        'POST',
        '/assignments',
        ['Content-Type' => 'application/json'],
        json_encode($payload, JSON_THROW_ON_ERROR),
    );

    $response = $action($request);

    expect($response->getStatusCode())->toBe(404);

    $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
    expect($data['error'])->toBe('Vehicle not found.');
});

it('returns 422 when driver already has active assignment', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM drivers');
    $connection->executeStatement('DELETE FROM vehicles');
    $connection->executeStatement('DELETE FROM assignments');

    $connection->insert('drivers', [
        'id' => 1,
        'name' => 'John Doe',
        'license_number' => 'D123456',
        'phone' => '555-1234',
        'created_at' => '2025-01-10 12:00:00',
    ]);

    $connection->insert('vehicles', [
        'id' => 10,
        'vin' => 'WVWZZZ1JZXW000010',
        'reg_plate' => 'ASS100',
        'brand' => 'Volvo',
        'model' => 'XC60',
        'fuel_type' => 'diesel',
        'year' => 2019,
        'odometer_km' => 50000,
        'created_at' => '2025-01-01 10:00:00',
    ]);

    $connection->insert('vehicles', [
        'id' => 11,
        'vin' => 'WVWZZZ1JZXW000011',
        'reg_plate' => 'ASS101',
        'brand' => 'Volvo',
        'model' => 'XC40',
        'fuel_type' => 'diesel',
        'year' => 2020,
        'odometer_km' => 30000,
        'created_at' => '2025-01-02 10:00:00',
    ]);

    $connection->insert('assignments', [
        'id' => 1,
        'driver_id' => 1,
        'vehicle_id' => 10,
        'started_at' => '2025-01-15 09:00:00',
        'ended_at' => null,
        'status' => 'active',
        'note' => null,
    ]);

    $assignmentRepository = new AssignmentRepository($connection);
    $driverRepository = new DriverRepository($connection);
    $vehicleRepository = new VehicleRepository($connection);

    $action = new CreateAssignmentAction(
        $assignmentRepository,
        $driverRepository,
        $vehicleRepository,
    );

    $payload = [
        'driver_id' => 1,
        'vehicle_id' => 11,
    ];

    $request = new ServerRequest(
        'POST',
        '/assignments',
        ['Content-Type' => 'application/json'],
        json_encode($payload, JSON_THROW_ON_ERROR),
    );

    $response = $action($request);

    expect($response->getStatusCode())->toBe(422);

    $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
    expect($data['error'])->toBe('Driver already has an active assignment.');
});

it('returns 422 when vehicle already has active assignment', function () {
    $connection = testConnection();

    $connection->executeStatement('DELETE FROM drivers');
    $connection->executeStatement('DELETE FROM vehicles');
    $connection->executeStatement('DELETE FROM assignments');

    $connection->insert('drivers', [
        'id' => 1,
        'name' => 'John Doe',
        'license_number' => 'D123456',
        'phone' => '555-1234',
        'created_at' => '2025-01-10 12:00:00',
    ]);

    $connection->insert('drivers', [
        'id' => 2,
        'name' => 'Jane Smith',
        'license_number' => 'S654321',
        'phone' => '555-5678',
        'created_at' => '2025-01-11 12:00:00',
    ]);

    $connection->insert('vehicles', [
        'id' => 10,
        'vin' => 'WVWZZZ1JZXW000010',
        'reg_plate' => 'ASS100',
        'brand' => 'Volvo',
        'model' => 'XC60',
        'fuel_type' => 'diesel',
        'year' => 2019,
        'odometer_km' => 50000,
        'created_at' => '2025-01-01 10:00:00',
    ]);

    $connection->insert('assignments', [
        'id' => 1,
        'driver_id' => 1,
        'vehicle_id' => 10,
        'started_at' => '2025-01-15 09:00:00',
        'ended_at' => null,
        'status' => 'active',
        'note' => null,
    ]);

    $assignmentRepository = new AssignmentRepository($connection);
    $driverRepository = new DriverRepository($connection);
    $vehicleRepository = new VehicleRepository($connection);

    $action = new CreateAssignmentAction(
        $assignmentRepository,
        $driverRepository,
        $vehicleRepository,
    );

    $payload = [
        'driver_id' => 2,
        'vehicle_id' => 10,
    ];

    $request = new ServerRequest(
        'POST',
        '/assignments',
        ['Content-Type' => 'application/json'],
        json_encode($payload, JSON_THROW_ON_ERROR),
    );

    $response = $action($request);

    expect($response->getStatusCode())->toBe(422);

    $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
    expect($data['error'])->toBe('Vehicle already has an active assignment.');
});
