<?php

declare(strict_types=1);

namespace App\Fleet\Presentation\Http\Assignment;

use JsonException;
use RuntimeException;
use App\Identity\Domain\DriverId;
use App\Fleet\Domain\Vehicle\VehicleId;
use Psr\Http\Message\ResponseInterface;
use App\Fleet\Domain\Assignment\Assignment;
use Psr\Http\Message\ServerRequestInterface;
use App\Presentation\Http\AbstractJsonAction;
use App\Fleet\Infrastructure\VehicleRepository;
use App\Identity\Infrastructure\DriverRepository;
use App\Fleet\Infrastructure\AssignmentRepository;
use App\Fleet\Presentation\Api\AssignmentResponse;

final class CreateAssignmentAction extends AbstractJsonAction
{
    public function __construct(
        private readonly AssignmentRepository $assignmentRepository,
        private readonly DriverRepository $driverRepository,
        private readonly VehicleRepository $vehicleRepository,
    ) {}

    public function __invoke(ServerRequestInterface $request): ResponseInterface
    {
        $rawBody = (string) $request->getBody();

        try {
            /** @var array<string, mixed> $data */
            $data = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            return $this->json([
                'error' => 'Invalid JSON payload',
            ], 400);
        }

        $driverIdValue = (int) ($data['driver_id'] ?? 0);
        $vehicleIdValue = (int) ($data['vehicle_id'] ?? 0);
        $note = $data['note'] ?? null;

        if ($driverIdValue <= 0 || $vehicleIdValue <= 0) {
            return $this->json([
                'error' => 'Invalid assignment data.',
                'details' => 'driver_id and vehicle_id must be positive integers.',
            ], 422);
        }

        $driverId = new DriverId($driverIdValue);
        $vehicleId = new VehicleId($vehicleIdValue);

        try {
            $this->driverRepository->getById($driverId);
        } catch (RuntimeException $e) {
            return $this->json([
                'error' => 'Driver not found.',
            ], 404);
        }

        try {
            $this->vehicleRepository->getById($vehicleId);
        } catch (RuntimeException $e) {
            return $this->json([
                'error' => 'Vehicle not found.',
            ], 404);
        }

        if ($this->assignmentRepository->hasActiveForDriver($driverId)) {
            return $this->json([
                'error' => 'Driver already has an active assignment.',
            ], 422);
        }

        if ($this->assignmentRepository->hasActiveForVehicle($vehicleId)) {
            return $this->json([
                'error' => 'Vehicle already has an active assignment.',
            ], 422);
        }

        try {
            $assignment = Assignment::createNew(
                $driverId,
                $vehicleId,
                $note !== null ? (string) $note : null,
            );
        } catch (\Throwable $th) {
            return $this->json([
                'error' => 'Invalid assignment data.',
                'details' => $th->getMessage(),
            ], 422);
        }

        $assignment = $this->assignmentRepository->save($assignment);

        $responseDto = AssignmentResponse::fromAssignment($assignment);

        return $this->json($responseDto->toArray(), 201);
    }
}
