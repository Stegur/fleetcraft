<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http;

use RuntimeException;
use App\Identity\Domain\Driver;
use App\Identity\Domain\DriverId;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use App\Presentation\Http\AbstractJsonAction;
use App\Identity\Infrastructure\DriverRepository;
use App\Identity\Presentation\Api\DriverResponse;

final class GetDriverAction extends AbstractJsonAction
{
    public function __construct(
        private readonly DriverRepository $driverRepository,
    ) {}

    /**
     * @param string $driverId
     *
     * @return ResponseInterface
     */
    public function __invoke(ServerRequestInterface $request, string $driverId): ResponseInterface
    {
        try {
            /** @var Driver $driver */
            $driver = $this->driverRepository->getById(new DriverId((int) $driverId));
        } catch (RuntimeException $e) {
            return $this->json([
                'error' => 'Driver not found.',
            ], 404);
        }

        $responseDto = DriverResponse::fromDriver($driver);

        return $this->json($responseDto->toArray(), 200);
    }
}
