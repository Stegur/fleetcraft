<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http;

use JsonException;
use RuntimeException;
use App\Identity\Domain\Driver;
use App\Identity\Domain\DriverId;
use App\Identity\Domain\LicenseNumber;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use App\Presentation\Http\AbstractJsonAction;
use App\Identity\Infrastructure\DriverRepository;
use App\Identity\Presentation\Api\DriverResponse;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

final class UpdateDriverAction extends AbstractJsonAction
{
        public function __construct(
        private readonly DriverRepository $driverRepository,
    ) {}

    public function __invoke(ServerRequestInterface $request, string $driverId): ResponseInterface
    {
        try {
            $existing = $this->driverRepository->getById(new DriverId((int) $driverId));
        } catch (RuntimeException $e) {
            return $this->json([
                'error' => 'Driver not found.',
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
            $phone = array_key_exists('phone', $data)
                ? (string) $data['phone']
                : $existing->phone();


            $updated = Driver::restore(
                $existing->id(),
                (string) ($data['name'] ?? ''),
                new LicenseNumber((string) ($data['license_number'] ?? '')),
                $phone,
                $existing->createdAt(),
            );
        } catch (\Throwable $th) {
            return $this->json([
                'error' => 'Invalid driver data.',
                'details' => $th->getMessage(),
            ], 422);
        }

        try {
            $updated = $this->driverRepository->save($updated);
        } catch (UniqueConstraintViolationException $e) {
            return $this->json([
                'error' => 'Driver with same license number already exists.',
            ], 422);
        }

        $responseDto = DriverResponse::fromDriver($updated);

        return $this->json($responseDto->toArray(), 200);
    }
}