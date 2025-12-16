<?php

declare(strict_types=1);

namespace App\Fleet\Presentation\Http\Vehicle;

use App\Fleet\Domain\Vehicle\Vehicle;
use Psr\Http\Message\ResponseInterface;
use App\Presentation\Http\AbstractJsonAction;
use App\Fleet\Infrastructure\VehicleRepository;
use App\Fleet\Presentation\Api\VehicleResponse;

final class ListVehiclesAction extends AbstractJsonAction
{
    public function __construct(
        private readonly VehicleRepository $vehicleRepository,
    ) {}

    /**
     * @return ResponseInterface
     */
    public function __invoke(): ResponseInterface
    {
        /** @var Vehicle[] $vehicles */
        $vehicles = $this->vehicleRepository->all();

        $payload = [];
        foreach ($vehicles as $vehicle) {
            $payload[] = VehicleResponse::fromVehicle($vehicle)->toArray();
        }

        return $this->json($payload, 200);
    }
}
