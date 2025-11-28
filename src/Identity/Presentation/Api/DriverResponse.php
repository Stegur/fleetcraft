<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Api;

use App\Identity\Domain\Driver;

final class DriverResponse
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $licenseNumber,
        public readonly ?string $phone,
        public readonly string $createdAt,
    ) {}

    /**
     * @param Driver $driver
     * 
     * @return DriverResponse
     */
    public static function fromDriver(Driver $driver): self
    {
        return new self(
            $driver->id()->value(),
            $driver->name(),
            $driver->licenseNumber()->value(),
            $driver->phone(),
            $driver->createdAt()->format('Y-m-d H:i:s'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'license_number' => $this->licenseNumber,
            'phone' => $this->phone,
            'created_at' => $this->createdAt,
        ];
    }
}
