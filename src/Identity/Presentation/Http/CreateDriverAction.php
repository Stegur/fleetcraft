<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http;

use JsonException;
use App\Identity\Domain\Driver;
use App\Identity\Domain\LicenseNumber;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use App\Presentation\Http\AbstractJsonAction;
use App\Identity\Infrastructure\DriverRepository;
use App\Identity\Presentation\Api\DriverResponse;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

final class CreateDriverAction extends AbstractJsonAction
{
    public function __construct(
        private readonly DriverRepository $driverRepository,
    ) {
    }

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

        try {
            $phone = array_key_exists('phone', $data) && $data['phone'] !== ''
                ? (string) $data['phone']
                : null;

            $driver = Driver::createNew(
                (string) ($data['name'] ?? ''),
                new LicenseNumber((string) ($data['license_number'] ?? '')),
                $phone,
            );
        } catch (\Throwable $th) {
            return $this->json([
                'error' => 'Invalid driver data.',
                'details' => $th->getMessage(),
            ], 422);
        }

        try {
            $driver = $this->driverRepository->save($driver);
        } catch (UniqueConstraintViolationException $e) {
            return $this->json([
                'error' => 'Driver with same license number already exists.',
            ], 422);
        }
        
        $responseDto = DriverResponse::fromDriver($driver);

        return $this->json($responseDto->toArray(), 201);
    }
}