<?php

declare(strict_types=1);

namespace App\Fleet\Presentation\Http\Vehicle;

use JsonException;
use RuntimeException;
use App\Fleet\Domain\Vehicle\Vehicle;
use App\Fleet\Domain\Vehicle\VehicleId;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use App\Presentation\Http\AbstractJsonAction;
use App\Fleet\Infrastructure\VehicleRepository;
use App\Fleet\Presentation\Api\VehicleResponse;

final class UpdateOdometerAction extends AbstractJsonAction
{
    public function __construct(
        private readonly VehicleRepository $vehicleRepository,
    ) {}

    public function __invoke(ServerRequestInterface $request, string $vehicleId): ResponseInterface
    {
        try {
            /** @var Vehicle $existing */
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

        if (!array_key_exists('odometer_km', $data)) {
            return $this->json([
                'error' => 'Field "odometer_km" is required.',
            ], 400);
        }

        $newOdometerKm = (int) $data['odometer_km'];

        try {
            $updated = $existing->withOdometerKm($newOdometerKm);
        } catch (\Throwable $th) {
            return $this->json([
                'error' => 'Invalid odometer value.',
                'details' => $th->getMessage(),
            ], 422);
        }

        $updated = $this->vehicleRepository->save($updated);

        $responseDto = VehicleResponse::fromVehicle($updated);

        return $this->json($responseDto->toArray(), 200);
    }
}
