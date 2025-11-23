<?php

declare(strict_types=1);

namespace App\Fleet\Domain;

interface VehicleRepositoryInterface
{
    public function save(Vehicle $vehicle): void;

    public function getById(VehicleId $vehicleId): Vehicle;

    /** @return Vehicle[] */
    public function all(): array;
}