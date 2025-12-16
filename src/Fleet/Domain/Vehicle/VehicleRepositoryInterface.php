<?php

declare(strict_types=1);

namespace App\Fleet\Domain\Vehicle;

interface VehicleRepositoryInterface
{
    public function save(Vehicle $vehicle): Vehicle;

    public function getById(VehicleId $vehicleId): Vehicle;

    /** @return Vehicle[] */
    public function all(): array;

    public function delete(VehicleId $vehicleId): void;
}
