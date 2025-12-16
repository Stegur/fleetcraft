<?php

declare(strict_types=1);

namespace App\Fleet\Presentation\Http\Vehicle;

use JsonException;
use RuntimeException;
use App\Fleet\Domain\Vin;
use App\Fleet\Domain\Vehicle\Vehicle;
use App\Fleet\Domain\Vehicle\VehicleId;
use App\Fleet\Domain\RegistrationPlate;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use App\Presentation\Http\AbstractJsonAction;
use App\Fleet\Infrastructure\VehicleRepository;
use App\Fleet\Presentation\Api\VehicleResponse;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

final class UpdateVehicleAction extends AbstractJsonAction
{
    public function __construct(
        private readonly VehicleRepository $vehicleRepository,
    ) {}

    public function __invoke(ServerRequestInterface $request, string $vehicleId): ResponseInterface
    {
        try {
            $existing = $this->vehicleRepository->getById(new VehicleId((int) $vehicleId));
        } catch (RuntimeException $e) {
            return $this->json([
                'error' => 'Vehicle not found.',
            ], 404);
        }

        $rawBody = (string) $request->getBody();

        try {
            /** @var array<string, mixed> $data */
            $data = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            return $this->json([
                'error' => 'Invalid JSON payload',
            ], 400);
        }

        try {
            $updated = Vehicle::restore(
                $existing->id(),
                new Vin((string) ($data['vin'] ?? '')),
                new RegistrationPlate((string) ($data['reg_plate'] ?? '')),
                (string) ($data['brand'] ?? ''),
                (string) ($data['model'] ?? ''),
                (string) ($data['fuel_type'] ?? ''),
                (int) ($data['year'] ?? 0),
                $existing->odometerKm(),
                $existing->createdAt(),
            );
        } catch (\Throwable $th) {
            return $this->json([
                'error' => 'Invalid vehicle data.',
                'details' => $th->getMessage(),
            ], 422);
        }

        try {
            $updated = $this->vehicleRepository->save($updated);
        } catch (UniqueConstraintViolationException $e) {
            return $this->json([
                'error' => 'Vehicle with same VIN or registration plate already exists.',
            ], 422);
        }

        $responseDto = VehicleResponse::fromVehicle($updated);

        return $this->json($responseDto->toArray(), 200);
    }
}
