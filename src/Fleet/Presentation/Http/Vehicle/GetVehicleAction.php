<?php

declare(strict_types=1);

namespace App\Fleet\Presentation\Http\Vehicle;

use RuntimeException;
use App\Fleet\Domain\Vehicle\Vehicle;
use App\Fleet\Domain\Vehicle\VehicleId;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use App\Presentation\Http\AbstractJsonAction;
use App\Fleet\Infrastructure\VehicleRepository;
use App\Fleet\Presentation\Api\VehicleResponse;

final class GetVehicleAction extends AbstractJsonAction
{
    public function __construct(
        private readonly VehicleRepository $vehicleRepository,
    ) {}

    /**
     * @param string $vehicleId
     *
     * @return ResponseInterface
     */
    public function __invoke(ServerRequestInterface $request, string $vehicleId): ResponseInterface
    {
        try {
            /** @var Vehicle $vehicle */
            $vehicle = $this->vehicleRepository->getById(new VehicleId((int) $vehicleId));
        } catch (RuntimeException $e) {
            return $this->json([
                'error' => 'Vehicle not found.',
            ], 404);
        }

        $responseDto = VehicleResponse::fromVehicle($vehicle);

        return $this->json($responseDto->toArray(), 200);
    }
}
