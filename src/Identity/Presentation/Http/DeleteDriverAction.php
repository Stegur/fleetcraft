<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http;

use RuntimeException;
use Nyholm\Psr7\Response;
use App\Identity\Domain\DriverId;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use App\Presentation\Http\AbstractJsonAction;
use App\Identity\Infrastructure\DriverRepository;

final class DeleteDriverAction extends AbstractJsonAction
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
            $existing = $this->driverRepository->getById(new DriverId((int) $driverId));
        } catch (RuntimeException $e) {
            return $this->json([
                'error' => 'Driver not found.',
            ], 404);
        }

        $this->driverRepository->delete($existing->id());

        return new Response(204);
    }
}
