<?php

declare(strict_types=1);

namespace App\Fleet\Presentation\Http\Vehicle;

use RuntimeException;
use Nyholm\Psr7\Response;
use App\Fleet\Domain\Vehicle\VehicleId;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use App\Presentation\Http\AbstractJsonAction;
use App\Fleet\Infrastructure\VehicleRepository;

final class DeleteVehicleAction extends AbstractJsonAction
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
            $existing = $this->vehicleRepository->getById(new VehicleId((int) $vehicleId));
        } catch (RuntimeException $e) {
            return $this->json([
                'error' => 'Vehicle not found.',
            ], 404);
        }

        $this->vehicleRepository->delete($existing->id());

        return new Response(204);
    }
}
