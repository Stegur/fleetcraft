<?php

declare(strict_types=1);

namespace App\Identity\Domain;

interface DriverRepositoryInterface
{
    public function save(Driver $driver): void;

    public function getById(DriverId $driverId): Driver;

    /** @return Driver[] */
    public function all(): array;
}