<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http;

use App\Identity\Domain\Driver;
use Psr\Http\Message\ResponseInterface;
use App\Presentation\Http\AbstractJsonAction;
use App\Identity\Infrastructure\DriverRepository;
use App\Identity\Presentation\Api\DriverResponse;

final class ListDriversAction extends AbstractJsonAction
{
    public function __construct(
        private readonly DriverRepository $driverRepository,
    ) {
    }

    /**
     * @return ResponseInterface
     */
    public function __invoke(): ResponseInterface
    {
        /** @var Driver[] $drivers */
        $drivers = $this->driverRepository->all();

        $payload = [];
        foreach ($drivers as $driver) {
            $payload[] = DriverResponse::fromDriver($driver)->toArray();
        }

        return $this->json($payload, 200);
    }
}